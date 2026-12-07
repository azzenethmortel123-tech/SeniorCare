<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Short lock of a login form after wrong credentials: the fields and the button cannot be used for some
 * seconds or minutes (System Admin > Settings > Security). Counted per form and per device (IP and browser), so it
 * also stops guessing usernames that do not exist. The account lockout (AuthLockoutService) still applies.
 */
class LoginFormLock
{
    public const DEFAULT_TRIES = 1;
    public const DEFAULT_SECONDS = 300;
    public const MAX_SECONDS = 3600;

    /** Wrong tries in a row before the form locks. */
    public static function tries(): int
    {
        return max(1, min(10, (int) SystemSettingsService::get('security_form_lock_attempts', (string) self::DEFAULT_TRIES)));
    }

    /** Seconds the form stays locked (up to an hour); 0 turns the form lock off. */
    public static function seconds(): int
    {
        return max(0, min(self::MAX_SECONDS, (int) SystemSettingsService::get('security_form_lock_seconds', (string) self::DEFAULT_SECONDS)));
    }

    /** The lock time for people: "30 seconds", "5 minutes", "1 minute 30 seconds". */
    public static function describe(int $seconds): string
    {
        $parts = [];
        if (intdiv($seconds, 60)) {
            $parts[] = intdiv($seconds, 60) . ' ' . str('minute')->plural(intdiv($seconds, 60));
        }
        if ($seconds % 60 || !$parts) {
            $parts[] = ($seconds % 60) . ' ' . str('second')->plural($seconds % 60);
        }

        return implode(' ', $parts);
    }

    /** Seconds until the form can be used again (0 when it is open). */
    public static function secondsLeft(string $form, Request $request): int
    {
        $until = (int) Cache::get(self::key($form, $request, 'until'), 0);

        return max(0, $until - now()->getTimestamp());
    }

    /** Counts a wrong login; returns the seconds the form is now locked (0 when it is not). */
    public static function failed(string $form, Request $request): int
    {
        $seconds = self::seconds();
        if ($seconds === 0) {
            return 0;
        }

        $countKey = self::key($form, $request, 'count');
        $count = (int) Cache::get($countKey, 0) + 1;
        if ($count < self::tries()) {
            Cache::put($countKey, $count, now()->addMinutes(30));

            return 0;
        }

        Cache::forget($countKey);
        Cache::put(self::key($form, $request, 'until'), now()->getTimestamp() + $seconds, now()->addSeconds($seconds));

        return $seconds;
    }

    public static function clear(string $form, Request $request): void
    {
        Cache::forget(self::key($form, $request, 'count'));
        Cache::forget(self::key($form, $request, 'until'));
    }

    private static function key(string $form, Request $request, string $part): string
    {
        return 'login-form-lock:' . $form . ':' . sha1($request->ip() . '|' . $request->userAgent()) . ':' . $part;
    }
}
