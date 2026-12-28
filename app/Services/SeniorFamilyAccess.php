<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Family access: one family member per senior signs in to the senior's portal with their own
 * username and password, after the senior's Barangay approves the request. The family member
 * sees what the senior sees and can apply or answer "Dadalo ako" for the senior; what they send
 * is marked as sent by a family member. Account settings, contact details and saved
 * representatives stay with the senior.
 */
class SeniorFamilyAccess
{
    public const SESSION_KEY = 'family_account_id';

    public const STATUSES = [
        'pending' => 'Waiting for approval',
        'approved' => 'Approved',
        'rejected' => 'Not approved',
        'revoked' => 'Access removed',
    ];

    /** Senior pages a family member cannot open. */
    public const BLOCKED_ROUTES = [
        'senior.account.*',
        'senior.profile.edit',
        'senior.profile.update',
        'senior.profile.verify_contact*',
        'senior.representatives.*',
    ];

    public static function ready(): bool
    {
        return Schema::hasTable('senior_family_accounts');
    }

    public static function relations(): array
    {
        return array_values(array_diff(\App\Http\Controllers\PayoutDayController::relations(), ['Caregiver']));
    }

    /** The request that is open (pending) or in force (approved) for the senior, if any. */
    public static function current(int $seniorId): ?object
    {
        if (!self::ready()) {
            return null;
        }

        return DB::table('senior_family_accounts')
            ->where('senior_id', $seniorId)
            ->whereIn('status', ['pending', 'approved'])
            ->orderByDesc('id')
            ->first();
    }

    public static function isFamilySession(): bool
    {
        return (int) session(self::SESSION_KEY, 0) > 0;
    }

    /** "Family member Ana Mendoza (Daughter)": written as "sent by" on what the family member sends. */
    public static function label(object $account): string
    {
        return "Family member {$account->full_name} ({$account->relation})";
    }

    public static function submittedBy(): ?string
    {
        return self::isFamilySession() ? (string) session('family_label') : null;
    }

    public static function usernameTaken(string $username): bool
    {
        return self::ready() && DB::table('senior_family_accounts')
            ->whereRaw('LOWER(username) = ?', [mb_strtolower($username)])
            ->whereIn('status', ['pending', 'approved'])
            ->exists();
    }

    /**
     * The senior for the OSCA ID and birthdate the family member typed: Approved, active,
     * matched on the ID without dashes or spaces. Null when nothing (or more than one) matches.
     */
    public static function findSenior(string $oscaId, string $birthdate): ?object
    {
        $normalized = strtoupper(preg_replace('/[^a-z0-9]/i', '', $oscaId));
        if ($normalized === '' || !Schema::hasColumn('seniors', 'osca_id_no')) {
            return null;
        }
        $column = "UPPER(REPLACE(REPLACE(REPLACE(REPLACE(osca_id_no, '-', ''), ' ', ''), '.', ''), '/', ''))";
        $matches = DB::table('seniors')
            ->whereNotNull('osca_id_no')
            ->whereRaw("{$column} = ?", [$normalized])
            ->whereDate('birthdate', $birthdate)
            ->where('active', 1)
            ->where('status', 'Approved')
            ->limit(2)
            ->get(['id', 'first_name', 'middle_name', 'last_name', 'barangay_id']);

        return $matches->count() === 1 ? $matches->first() : null;
    }

    /** Saves a new pending request and tells the Barangay and the senior. Returns its id. */
    public static function request(object $senior, array $data): int
    {
        $now = now();
        $id = DB::table('senior_family_accounts')->insertGetId([
            'senior_id' => $senior->id,
            'full_name' => trim($data['full_name']),
            'relation' => $data['relation'],
            'phone' => isset($data['phone']) ? trim($data['phone']) : null,
            'username' => trim($data['username']),
            'password' => Hash::make($data['password']),
            'status' => 'pending',
            'consented_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $seniorName = trim("{$senior->first_name} {$senior->last_name}");
        if ($senior->barangay_id) {
            Notification::notifyBarangayAdmins((int) $senior->barangay_id, 'family_access',
                'Family access request',
                "{$data['full_name']} ({$data['relation']}) asks to sign in for {$seniorName}.",
                route('barangay.family_access', ['focus' => $id]));
        }
        Notification::notifySenior((int) $senior->id, 'family_access', 'May humiling ng access bilang kapamilya',
            "{$data['full_name']} ({$data['relation']}) ay humiling na makapag-sign in para sa iyo. Susuriin ito ng inyong barangay. Kung hindi mo ito kilala, sabihan agad ang barangay.",
            route('senior.dashboard'), false);
        app(AuditLogService::class)->log('family_access_requested', 'senior', $senior->id, $seniorName,
            "Family access requested by {$data['full_name']} ({$data['relation']}).");

        return $id;
    }

    /** Barangay decision: approve, reject or revoke. Returns false when the request cannot take it. */
    public static function decide(object $account, string $decision, ?string $note, string $byName, ?int $byId = null): bool
    {
        $allowed = ['approve' => ['pending'], 'reject' => ['pending'], 'revoke' => ['approved', 'pending']];
        if (!isset($allowed[$decision]) || !in_array($account->status, $allowed[$decision], true)) {
            return false;
        }
        if ($decision === 'approve' && DB::table('senior_family_accounts')
            ->where('senior_id', $account->senior_id)->where('status', 'approved')->where('id', '<>', $account->id)->exists()) {
            return false;
        }

        $status = ['approve' => 'approved', 'reject' => 'rejected', 'revoke' => 'revoked'][$decision];
        DB::table('senior_family_accounts')->where('id', $account->id)->update([
            'status' => $status,
            'review_note' => $note ? mb_substr(trim($note), 0, 255) : null,
            'reviewed_by' => $byId,
            'reviewed_by_name' => $byName,
            'reviewed_at' => now(),
            'updated_at' => now(),
        ]);
        if ($status === 'revoked') {
            self::endSessions((int) $account->senior_id, (int) $account->id);
        }

        $who = "{$account->full_name} ({$account->relation})";
        [$title, $message] = match ($status) {
            'approved' => ['Naaprubahan ang access ng kapamilya', "Puwede nang mag-sign in para sa iyo si {$who}. Maaari mo itong alisin anumang oras sa Account Settings."],
            'rejected' => ['Hindi inaprubahan ang access ng kapamilya', "Hindi inaprubahan ng barangay ang hiling ni {$who}." . ($note ? " Dahilan: {$note}" : '')],
            default => ['Inalis ang access ng kapamilya', "Hindi na makakapag-sign in para sa iyo si {$who}."],
        };
        Notification::notifySenior((int) $account->senior_id, 'family_access', $title, $message, route('senior.dashboard'), false);

        // The family member has no inbox until approved: a text when SMS is on.
        $phone = SmsService::normalize($account->phone);
        if ($phone && in_array($status, ['approved', 'rejected'], true) && SmsService::enabled()) {
            SmsService::send($phone, $status === 'approved'
                ? 'OSCA: Naaprubahan na ang iyong family access. Mag-sign in sa SeniorCare gamit ang iyong username.'
                : 'OSCA: Hindi inaprubahan ang iyong family access. Makipag-ugnayan sa inyong barangay.', 'family_access');
        }

        app(AuditLogService::class)->log('family_access_' . $status, 'senior', $account->senior_id, null,
            "Family access of {$who} {$status} by {$byName}." . ($note ? " Note: {$note}" : ''));

        return true;
    }

    /** Signs out the family member's devices (their device rows carry the family account id). */
    public static function endSessions(int $seniorId, int $accountId): void
    {
        if (!SeniorDeviceSessions::ready() || !Schema::hasColumn('senior_device_sessions', 'family_account_id')) {
            return;
        }
        DB::table('senior_device_sessions')
            ->where('senior_id', $seniorId)
            ->where('family_account_id', $accountId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now(), 'updated_at' => now()]);
    }

    /** For the middleware: the family account of this session is still approved for this senior. */
    public static function stillAllowed(int $seniorId): bool
    {
        $accountId = (int) session(self::SESSION_KEY, 0);

        return self::ready() && DB::table('senior_family_accounts')
            ->where('id', $accountId)
            ->where('senior_id', $seniorId)
            ->where('status', 'approved')
            ->exists();
    }

    public static function blocked(Request $request): bool
    {
        return $request->routeIs(...self::BLOCKED_ROUTES);
    }

    public static function pendingCountFor(int $barangayId): int
    {
        if (!self::ready() || $barangayId <= 0) {
            return 0;
        }

        return DB::table('senior_family_accounts as f')
            ->join('seniors as s', 's.id', '=', 'f.senior_id')
            ->where('s.barangay_id', $barangayId)
            ->where('f.status', 'pending')
            ->count();
    }
}
