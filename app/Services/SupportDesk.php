<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Help desk for seniors: complaints and questions become tickets with a random number the senior can
 * track. A Support agent answers them; what needs an override (record, password, access) goes to the
 * System Admin. Answers reach the senior by their registered email (SMS later, see CHANNEL setting).
 */
class SupportDesk
{
    public const CATEGORIES = [
        'archived' => 'Hindi na makapasok / na-archive ang account',
        'account' => 'Login, password o account',
        'service' => 'Service o application',
        'pension' => 'Pension o allowance',
        'record' => 'Mali sa aking record',
        'inquiry' => 'Ibang tanong',
    ];

    public const STATUSES = [
        'open' => 'Bago',
        'in_progress' => 'Inaasikaso',
        'escalated' => 'Nasa System Admin',
        'resolved' => 'Naayos na',
        'closed' => 'Sarado',
    ];

    /** Letters and digits that are not easily mixed up (no 0/O, 1/I/L). */
    private const TICKET_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public static function ready(): bool
    {
        return Schema::hasTable('support_tickets') && Schema::hasTable('support_ticket_messages');
    }

    public static function newTicketNo(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= self::TICKET_ALPHABET[random_int(0, strlen(self::TICKET_ALPHABET) - 1)];
            }
            $ticketNo = 'SC-' . $code;
        } while (DB::table('support_tickets')->where('ticket_no', $ticketNo)->exists());

        return $ticketNo;
    }

    public static function normalizeTicketNo(?string $value): string
    {
        $value = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $value));
        if (str_starts_with($value, 'SC')) {
            $value = substr($value, 2);
        }

        return $value === '' ? '' : 'SC-' . $value;
    }

    /** The senior record a ticket is about: the logged-in senior, or the one with that OSCA ID. */
    public static function findSenior(?int $seniorId, ?string $oscaId): ?object
    {
        if ($seniorId) {
            return DB::table('seniors')->where('id', $seniorId)->first();
        }
        $normalized = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $oscaId));
        if ($normalized === '') {
            return null;
        }

        return DB::table('seniors')
            ->when(Schema::hasColumn('seniors', 'osca_id_normalized'),
                fn ($q) => $q->where('osca_id_normalized', $normalized)->orWhere('osca_id_no', trim((string) $oscaId)),
                fn ($q) => $q->where('osca_id_no', trim((string) $oscaId)))
            ->first();
    }

    public static function create(array $data, ?int $seniorId, string $source): object
    {
        $senior = self::findSenior($seniorId, $data['osca_id_no'] ?? null);
        $ticketNo = self::newTicketNo();

        $id = DB::transaction(function () use ($data, $senior, $source, $ticketNo) {
            $id = DB::table('support_tickets')->insertGetId([
                'ticket_no' => $ticketNo,
                'senior_id' => $senior->id ?? null,
                'name' => trim($data['name']),
                'osca_id_no' => trim((string) ($data['osca_id_no'] ?? '')) ?: ($senior->osca_id_no ?? null),
                'phone' => trim((string) ($data['phone'] ?? '')) ?: ($senior->phone ?? null),
                // Answers go to the email on the senior's record.
                'email' => $senior->email ?? null,
                'category' => $data['category'],
                'message' => trim($data['message']),
                'source' => $source,
                'application_id' => $data['application_id'] ?? null,
                'status' => 'open',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('support_ticket_messages')->insert([
                'ticket_id' => $id,
                'author_type' => 'requester',
                'author_name' => trim($data['name']),
                'body' => trim($data['message']),
                'internal' => false,
                'created_at' => now(),
            ]);

            return $id;
        });

        $ticket = DB::table('support_tickets')->find($id);
        Notification::notifyAdminsForRole('support_agent', 'support_ticket', 'New ticket ' . $ticketNo,
            self::CATEGORIES[$ticket->category] . ' · ' . $ticket->name, Route::has('admin.support.show') ? route('admin.support.show', $id) : null);
        self::tellRequester($ticket, 'Natanggap ang iyong ticket ' . $ticketNo,
            'Natanggap namin ang iyong concern. Ang ticket number mo ay ' . $ticketNo . '. Itago ito para ma-track ang update sa "Need help? > I-track ang ticket".');

        return $ticket;
    }

    /**
     * Adds an answer (or an internal note) and, when it is not internal, sends it to the senior.
     * $status changes the ticket status at the same time.
     */
    public static function reply(object $ticket, string $body, string $authorType, ?string $status = null, bool $internal = false): void
    {
        DB::table('support_ticket_messages')->insert([
            'ticket_id' => $ticket->id,
            'author_type' => $authorType,
            'author_id' => session('admin_id'),
            'author_name' => session('full_name') ?: ($authorType === 'system_admin' ? 'System Admin' : 'SeniorCare Support'),
            'body' => trim($body),
            'internal' => $internal,
            'sent_via' => $internal ? null : self::channel(),
            'created_at' => now(),
        ]);
        $update = ['updated_at' => now()];
        if ($status && isset(self::STATUSES[$status])) {
            $update['status'] = $status;
            if (in_array($status, ['resolved', 'closed'], true)) {
                $update['resolved_at'] = now();
            }
            if ($status === 'escalated') {
                $update['escalated_at'] = now();
            }
        } elseif ($ticket->status === 'open' && !$internal) {
            $update['status'] = 'in_progress';
        }
        if (!$ticket->assigned_to && session('role') === 'support_agent') {
            $update['assigned_to'] = session('admin_id');
        }
        DB::table('support_tickets')->where('id', $ticket->id)->update($update);

        if (!$internal) {
            $fresh = DB::table('support_tickets')->find($ticket->id);
            self::tellRequester($fresh, 'Update sa ticket ' . $ticket->ticket_no, trim($body)
                . ' (Status: ' . self::STATUSES[$fresh->status] . ')');
        }
    }

    public static function escalate(object $ticket, string $note): void
    {
        self::reply($ticket, $note, 'agent', 'escalated', true);
        Notification::notifyAdminsForRole('system_admin', 'support_ticket_escalated', 'Ticket ' . $ticket->ticket_no . ' needs you',
            'The Support agent escalated it: ' . Str::limit($note, 120), Route::has('admin.system.support.show') ? route('admin.system.support.show', $ticket->id) : null);
    }

    /** How answers reach the senior. Only email is set up for now; SMS can replace it later. */
    public static function channel(): string
    {
        return SystemSettingsService::get('support_reply_channel', 'email') === 'sms' ? 'sms' : 'email';
    }

    private static function tellRequester(object $ticket, string $title, string $message): void
    {
        if ($ticket->senior_id) {
            Notification::notifySenior((int) $ticket->senior_id, 'support_ticket', $title, $message, null, false);
        }
        if (self::channel() === 'email' && $ticket->email) {
            app(SeniorEmailNotificationService::class)->sendToSeniors(
                [(object) ['id' => $ticket->senior_id, 'first_name' => $ticket->name, 'email' => $ticket->email]],
                $title,
                $message,
                ['Ticket' => $ticket->ticket_no, 'I-track' => route('help.track', ['ticket' => $ticket->ticket_no])]
            );
        }
    }

    /** What the senior sees when tracking: the ticket and the answers (internal notes are hidden). */
    public static function track(string $ticketNo): ?array
    {
        $ticket = DB::table('support_tickets')->where('ticket_no', self::normalizeTicketNo($ticketNo))->first();
        if (!$ticket) {
            return null;
        }
        $messages = DB::table('support_ticket_messages')->where('ticket_id', $ticket->id)->where('internal', false)->orderBy('id')->get();

        return ['ticket' => $ticket, 'messages' => $messages];
    }
}
