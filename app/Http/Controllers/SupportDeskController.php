<?php

namespace App\Http\Controllers;

use App\Mail\SeniorTemporaryPasswordMail;
use App\Models\Senior;
use App\Services\AuditLogService;
use App\Services\AuthLockoutService;
use App\Services\SupportDesk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Tickets for the Support agent (answers common issues and questions) and the System Admin
 * (escalated tickets, with overrides: restore access, unlock, reset password, correct the record).
 */
class SupportDeskController extends Controller
{
    private function isSystemAdmin(): bool
    {
        return session('role') === 'system_admin';
    }

    private function view(string $name, array $data)
    {
        $system = $this->isSystemAdmin();

        return view($name, $data + [
            'layout' => $system ? 'layouts.system_admin' : 'admin.support.layout',
            'routePrefix' => $system ? 'admin.system.support' : 'admin.support',
            'isSystemAdmin' => $system,
        ]);
    }

    private function ticket(int $id): object
    {
        $ticket = DB::table('support_tickets')->find($id);
        abort_if(!$ticket, 404);

        return $ticket;
    }

    public function index(Request $request)
    {
        abort_unless(SupportDesk::ready(), 503, 'Run the help desk SQL first.');
        $status = $request->query('status', $this->isSystemAdmin() ? 'escalated' : 'active');
        $search = trim((string) $request->query('q', ''));

        $tickets = DB::table('support_tickets')
            ->when($status === 'active', fn ($q) => $q->whereIn('status', ['open', 'in_progress', 'escalated']))
            ->when(isset(SupportDesk::STATUSES[$status]), fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('ticket_no', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")->orWhere('osca_id_no', 'like', "%{$search}%")))
            ->orderByRaw("CASE status WHEN 'escalated' THEN 0 WHEN 'open' THEN 1 WHEN 'in_progress' THEN 2 ELSE 3 END")
            ->orderByDesc('updated_at')
            ->paginate(25)
            ->withQueryString();
        $counts = DB::table('support_tickets')->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status');

        return $this->view('admin.support.index', compact('tickets', 'counts', 'status', 'search'));
    }

    public function show(int $id)
    {
        $ticket = $this->ticket($id);
        $messages = DB::table('support_ticket_messages')->where('ticket_id', $id)->orderBy('id')->get();
        $senior = $ticket->senior_id ? DB::table('seniors')->find($ticket->senior_id) : null;
        // For service complaints: every application of the senior, with its status and history.
        $applications = $senior
            ? DB::table('service_applications')->where('senior_id', $senior->id)->orderByDesc('created_at')->limit(15)->get()
            : collect();
        $history = $applications->isNotEmpty() && Schema::hasTable('service_application_status_logs')
            ? DB::table('service_application_status_logs')->whereIn('application_id', $applications->pluck('id'))->orderBy('created_at')->get()->groupBy('application_id')
            : collect();
        $barangays = DB::table('barangays')->orderBy('name')->get(['id', 'name']);
        $locked = $senior ? app(AuthLockoutService::class)->isLocked('seniors', (int) $senior->id) : false;

        return $this->view('admin.support.show', compact('ticket', 'messages', 'senior', 'applications', 'history', 'barangays', 'locked'));
    }

    public function reply(Request $request, int $id)
    {
        $ticket = $this->ticket($id);
        $data = $request->validate([
            'body' => 'required|string|max:3000',
            'status' => ['nullable', Rule::in(array_keys(SupportDesk::STATUSES))],
            'internal' => 'nullable|boolean',
        ]);
        SupportDesk::reply($ticket, $data['body'], $this->isSystemAdmin() ? 'system_admin' : 'agent', $data['status'] ?? null, (bool) ($data['internal'] ?? false));

        return back()->with('success', !empty($data['internal']) ? 'Internal note saved.' : 'Reply sent to the senior.');
    }

    public function escalate(Request $request, int $id)
    {
        abort_if($this->isSystemAdmin(), 403);
        $ticket = $this->ticket($id);
        $data = $request->validate(['note' => 'required|string|max:1000']);
        SupportDesk::escalate($ticket, $data['note']);

        return back()->with('success', 'Sent to the System Admin.');
    }

    // ── System Admin overrides ──────────────────────────────────────

    private function seniorOf(object $ticket): Senior
    {
        abort_unless($this->isSystemAdmin(), 403);
        abort_unless($ticket->senior_id, 422, 'This ticket is not linked to a senior record.');

        return Senior::findOrFail($ticket->senior_id);
    }

    public function restoreAccess(int $id)
    {
        $ticket = $this->ticket($id);
        $senior = $this->seniorOf($ticket);
        $senior->active = 1;
        $senior->is_deceased = 0;
        foreach (['deactivation_reason', 'deactivated_at'] as $column) {
            if (Schema::hasColumn('seniors', $column)) {
                $senior->{$column} = null;
            }
        }
        $senior->save();
        app(AuditLogService::class)->log('support_restore_access', 'senior', $senior->id, null, 'Restored from ticket ' . $ticket->ticket_no . '.');
        SupportDesk::reply($ticket, 'Naibalik na ang iyong record at maaari ka nang mag-log in muli sa SeniorCare.', 'system_admin', 'resolved');

        return back()->with('success', 'Access restored. The senior was told.');
    }

    public function unlock(int $id)
    {
        $ticket = $this->ticket($id);
        $senior = $this->seniorOf($ticket);
        app(AuthLockoutService::class)->resetAttempts('seniors', (int) $senior->id);
        app(AuditLogService::class)->log('support_unlock', 'senior', $senior->id, null, 'Unlocked from ticket ' . $ticket->ticket_no . '.');
        SupportDesk::reply($ticket, 'Na-unlock na ang iyong account. Maaari ka nang mag-log in muli.', 'system_admin', 'resolved');

        return back()->with('success', 'Account unlocked. The senior was told.');
    }

    public function resetPassword(int $id)
    {
        $ticket = $this->ticket($id);
        $senior = $this->seniorOf($ticket);
        if (!filter_var((string) $senior->email, FILTER_VALIDATE_EMAIL)) {
            return back()->with('error', 'The record has no email for the temporary password. Correct the email first.');
        }
        // Meets the senior password rules: capital, number, special character, 12 characters.
        $temporary = 'Sc-' . strtoupper(\Illuminate\Support\Str::random(4)) . random_int(10, 99) . strtolower(\Illuminate\Support\Str::random(3));
        $previous = $senior->password;
        $senior->password = Hash::make($temporary);
        $senior->save();
        try {
            Mail::to($senior->email)->send(new SeniorTemporaryPasswordMail($senior, $temporary));
        } catch (\Throwable $exception) {
            $senior->password = $previous;
            $senior->save();
            report($exception);

            return back()->with('error', 'The email could not be sent, so the password was not changed.');
        }
        app(AuthLockoutService::class)->resetAttempts('seniors', (int) $senior->id);
        app(AuditLogService::class)->log('support_reset_password', 'senior', $senior->id, null, 'Temporary password sent from ticket ' . $ticket->ticket_no . '.');
        SupportDesk::reply($ticket, 'Nagpadala kami ng temporary password sa iyong email. Gamitin ito sa pag-log in at palitan agad sa Account Settings.', 'system_admin', 'resolved');

        return back()->with('success', 'Temporary password emailed. The senior was told.');
    }

    public function updateRecord(Request $request, int $id)
    {
        $ticket = $this->ticket($id);
        $senior = $this->seniorOf($ticket);
        $data = $request->validate([
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'birthdate' => 'required|date|before_or_equal:today',
            'barangay_id' => 'required|exists:barangays,id',
            'phone' => 'nullable|string|max:30',
            'email' => ['nullable', 'email', 'max:255', Rule::unique('seniors', 'email')->ignore($senior->id)],
        ]);

        $changes = [];
        foreach ($data as $field => $value) {
            $old = $field === 'birthdate' ? substr((string) $senior->{$field}, 0, 10) : (string) $senior->{$field};
            if ((string) $value !== $old) {
                $changes[] = "{$field}: {$old} → {$value}";
                $senior->{$field} = $value;
            }
        }
        if (!$changes) {
            return back()->with('error', 'Nothing was changed.');
        }
        $senior->save();
        app(AuditLogService::class)->log('support_record_corrected', 'senior', $senior->id, null, 'From ticket ' . $ticket->ticket_no . ': ' . implode('; ', $changes));
        SupportDesk::reply($ticket, 'Naitama na ang iyong record ayon sa iyong concern.', 'system_admin', 'resolved');

        return back()->with('success', 'Record corrected. The senior was told.');
    }
}
