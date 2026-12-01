<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Services\SystemSettingsService;

class AuthLockoutService
{
    public const MAX_ATTEMPTS = 3;
    public const LOCKOUT_DURATION_HOURS = 24;

    /** Account tables mapped to the type used in the System Admin activity log. */
    private const LOG_TARGET_TYPES = [
        'admins' => 'admin',
        'barangay_admin_accounts' => 'barangay_admin',
        'seniors' => 'senior',
    ];

    public function recordFailure(string $accountTable, int $accountId): int
    {
        [$attempts, $lockedNow, $row] = DB::transaction(function () use ($accountTable, $accountId): array {
            $row = DB::table($accountTable)
                ->where('id', $accountId)
                ->lockForUpdate()
                ->first();

            if (!$row) {
                return [0, false, null];
            }

            $now = now();
            $lockedUntil = $row->login_locked_until
                ? \Illuminate\Support\Carbon::parse($row->login_locked_until)
                : null;

            if ($lockedUntil && $now->lt($lockedUntil)) {
                return [(int) $row->failed_login_attempts, false, null];
            }

            $attempts = min(
                $this->maxAttempts(),
                ($lockedUntil ? 0 : (int) $row->failed_login_attempts) + 1
            );
            $newLockUntil = $attempts >= $this->maxAttempts()
                ? $now->copy()->addHours($this->lockoutDurationHours())
                : null;

            $updates = [
                'failed_login_attempts' => $attempts,
                'login_locked_until' => $newLockUntil,
            ];

            if (Schema::hasColumn($accountTable, 'updated_at')) {
                $updates['updated_at'] = $now;
            }

            DB::table($accountTable)->where('id', $accountId)->update($updates);

            return [$attempts, $newLockUntil !== null, $row];
        }, 3);

        if ($row) {
            $this->logSecurityEvent($accountTable, $row, 'login_failed', "Maling password. Attempt {$attempts} of {$this->maxAttempts()}.");
            if ($lockedNow) {
                $this->logSecurityEvent($accountTable, $row, 'account_locked', "Na-lock ang account nang {$this->lockoutDurationHours()} oras matapos ang {$attempts} maling attempts.");
            }
        }

        return $attempts;
    }

    /**
     * Writes failed logins and lockouts to the System Admin activity log.
     * Logging must never block a login, so failures here are only reported.
     */
    private function logSecurityEvent(string $accountTable, object $row, string $action, string $description): void
    {
        try {
            if (!Schema::hasTable('system_activity_logs')) {
                return;
            }

            $name = match ($accountTable) {
                'admins' => $row->full_name ?? $row->username ?? null,
                'barangay_admin_accounts' => $row->brgy_staff_name ?? $row->username ?? null,
                'seniors' => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')) ?: ($row->username ?? null),
                default => null,
            };
            $ip = request()?->ip();

            DB::table('system_activity_logs')->insert([
                'actor_admin_id' => null,
                'actor_name' => 'Login system',
                'action' => $action,
                'target_type' => self::LOG_TARGET_TYPES[$accountTable] ?? $accountTable,
                'target_id' => $row->id,
                'target_name' => $name,
                'description' => $description . ($ip ? " IP: {$ip}" : ''),
                'created_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    public function resetAttempts(string $accountTable, int $accountId): void
    {
        $updates = [
            'failed_login_attempts' => 0,
            'login_locked_until' => null,
        ];

        if (Schema::hasColumn($accountTable, 'updated_at')) {
            $updates['updated_at'] = now();
        }

        DB::table($accountTable)->where('id', $accountId)->update($updates);
    }

    public function isLocked(string $accountTable, int $accountId): bool
    {
        $row = DB::table($accountTable)->where('id', $accountId)->first();

        if (!$row) {
            return false;
        }

        $lockUntil = $row->login_locked_until ?? null;

        if (!$lockUntil) {
            return false;
        }

        if (now()->greaterThanOrEqualTo($lockUntil)) {
            $this->resetAttempts($accountTable, $accountId);
            return false;
        }

        return true;
    }

    public function canAttempt(string $accountTable, int $accountId): bool
    {
        return !$this->isLocked($accountTable, $accountId);
    }

    public function maxAttempts(): int
    {
        return max(2, min(10, (int) SystemSettingsService::get('security_lockout_attempts', (string) self::MAX_ATTEMPTS)));
    }

    public function lockoutDurationHours(): int
    {
        return max(1, min(168, (int) SystemSettingsService::get('security_lockout_hours', (string) self::LOCKOUT_DURATION_HOURS)));
    }
}
