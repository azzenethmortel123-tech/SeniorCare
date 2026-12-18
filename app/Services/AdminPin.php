<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * PIN of every admin account (office accounts and Barangay Admins), like a PIN on a phone app:
 *  - set on the first sign-in (right after the password); not asked again at later sign-ins;
 *  - asked when the admin pages lock after some minutes without activity (idle lock);
 *  - changed from the profile box with the current PIN;
 *  - forgotten: the System Admin resets the account's password, which clears the PIN.
 * Turned on or off, and the idle minutes set, in System Settings > Security.
 */
final class AdminPin
{
    public const TABLES = ['admins', 'barangay_admin_accounts'];
    /** The old "sign-in code" switch now turns the PIN on or off. */
    public const SETTING = 'security_otp_admin_login';
    public const IDLE_SETTING = 'security_idle_lock_minutes';
    public const DEFAULT_IDLE_MINUTES = 5;
    public const MAX_TRIES = 5;

    public static function ready(?string $table = null): bool
    {
        foreach ($table ? [$table] : self::TABLES as $name) {
            if (!Schema::hasTable($name) || !Schema::hasColumn($name, 'login_pin')) {
                return false;
            }
        }

        return true;
    }

    public static function enabled(): bool
    {
        return self::ready() && SystemSettingsService::get(self::SETTING, '1') === '1';
    }

    /** Whether this account uses a PIN (every admin account while the PIN is on). */
    public static function appliesTo(string $table): bool
    {
        return in_array($table, self::TABLES, true) && self::enabled();
    }

    /** Minutes without activity before the admin pages lock; 0 = never. */
    public static function idleMinutes(): int
    {
        if (!self::enabled()) {
            return 0;
        }

        return max(0, min(120, (int) SystemSettingsService::get(self::IDLE_SETTING, (string) self::DEFAULT_IDLE_MINUTES)));
    }

    public static function hasPin(object $account): bool
    {
        return filled($account->login_pin ?? null);
    }

    public static function check(object $account, ?string $pin): bool
    {
        return self::hasPin($account) && Hash::check((string) $pin, (string) $account->login_pin);
    }

    public static function set(string $table, int $id, string $pin): void
    {
        DB::table($table)->where('id', $id)->update(['login_pin' => Hash::make($pin), 'pin_set_at' => now()]);
    }

    public static function clear(string $table, int $id): void
    {
        if (in_array($table, self::TABLES, true) && self::ready($table)) {
            DB::table($table)->where('id', $id)->update(['login_pin' => null, 'pin_set_at' => null]);
        }
    }

    /** The table and row of the admin signed in now, or null. */
    public static function signedIn(): ?array
    {
        $table = session('account_source') === 'barangay_admin' ? 'barangay_admin_accounts' : (session('account_source') === 'admins' ? 'admins' : null);
        if (!$table || !session('admin_id') || !self::ready($table)) {
            return null;
        }
        $row = DB::table($table)->where('id', (int) session('admin_id'))->first();

        return $row ? ['table' => $table, 'row' => $row] : null;
    }

    /** Rules for a new PIN: 4 to 6 digits, typed twice, not an easy one like 1111 or 1234. */
    public static function rules(): array
    {
        return [
            'pin' => ['required', 'regex:/^\d{4,6}$/', 'confirmed', function ($attribute, $value, $fail) {
                if (self::isEasy((string) $value)) {
                    $fail('This PIN is too easy to guess. Do not use the same digit or digits in order.');
                }
            }],
        ];
    }

    public static function messages(): array
    {
        return [
            'pin.required' => 'Type a PIN.',
            'pin.regex' => 'The PIN must be 4 to 6 digits.',
            'pin.confirmed' => 'The two PINs do not match.',
        ];
    }

    /** The same digit (1111) or digits in order (1234, 654321). */
    public static function isEasy(string $pin): bool
    {
        if (count(array_unique(str_split($pin))) === 1) {
            return true;
        }

        return str_contains('0123456789', $pin) || str_contains('9876543210', $pin);
    }

    // ── Idle lock ──────────────────────────────────────────────────────

    /** Cookie that remembers which accounts already typed their PIN on this browser. */
    public const KNOWN_COOKIE = 'osca_admin_known_device';
    public const KNOWN_DAYS = 365;

    public static function deviceMark(string $table, int $id): string
    {
        return substr(hash_hmac('sha256', $table . ':' . $id, (string) config('app.key')), 0, 20);
    }

    /** True when this account already typed its PIN on this browser (not a new device). */
    public static function knownDevice(\Illuminate\Http\Request $request, string $table, int $id): bool
    {
        $marks = explode('.', (string) $request->cookie(self::KNOWN_COOKIE, ''));

        return in_array(self::deviceMark($table, $id), $marks, true);
    }

    /** Remembers this account on this browser, so its PIN is asked again only when idle. */
    public static function rememberDevice(\Illuminate\Http\Request $request, string $table, int $id): \Symfony\Component\HttpFoundation\Cookie
    {
        $marks = array_values(array_filter(explode('.', (string) $request->cookie(self::KNOWN_COOKIE, ''))));
        $mark = self::deviceMark($table, $id);
        $marks = array_slice(array_values(array_unique(array_merge([$mark], $marks))), 0, 10);

        return cookie(self::KNOWN_COOKIE, implode('.', $marks), self::KNOWN_DAYS * 24 * 60, '/', config('session.domain'),
            (bool) config('session.secure') || $request->isSecure(), true, false, 'lax');
    }

    public const SESSION_ACTIVE = 'admin_last_active';
    public const SESSION_LOCKED = 'admin_locked';

    /** Marks the admin as active now. */
    public static function touch(): void
    {
        session([self::SESSION_ACTIVE => now()->getTimestamp()]);
    }

    /** The page reports activity at most once a minute, so the server waits that much longer than the page. */
    public const SERVER_GRACE_SECONDS = 60;

    public static function lock(): void
    {
        if (self::idleMinutes() > 0) {
            session([self::SESSION_LOCKED => true]);
        }
    }

    /** Locks the session once the idle time has passed; true when it is locked. */
    public static function isLocked(): bool
    {
        $minutes = self::idleMinutes();
        if ($minutes === 0) {
            return false;
        }
        if (session(self::SESSION_LOCKED)) {
            return true;
        }
        $last = (int) session(self::SESSION_ACTIVE, 0);
        if ($last > 0 && now()->getTimestamp() - $last >= $minutes * 60 + self::SERVER_GRACE_SECONDS) {
            session([self::SESSION_LOCKED => true]);

            return true;
        }

        return false;
    }

    public static function unlock(): void
    {
        session()->forget([self::SESSION_LOCKED, 'admin_unlock_tries']);
        self::touch();
    }
}
