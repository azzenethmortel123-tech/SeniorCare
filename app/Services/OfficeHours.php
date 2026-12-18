<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * OSCA office hours (Monday to Friday, 8:00 AM to 5:00 PM). Admin sign-ins and use of the system outside
 * them are recorded, and the System Admin sees them; late at night the System Admin is also notified.
 */
class OfficeHours
{
    public const OPEN_HOUR = 8;
    public const CLOSE_HOUR = 17;
    /** "Late at night": 10:00 PM to 5:00 AM. */
    public const NIGHT_FROM = 22;
    public const NIGHT_UNTIL = 5;

    /** Activity log entries that show an admin using the system. */
    public const ACCESS_ACTIONS = ['admin_signed_in', 'admin_after_hours_use', 'login_failed'];

    public static function isOutside(?Carbon $at = null): bool
    {
        $at ??= now();

        return $at->isWeekend() || $at->hour < self::OPEN_HOUR || $at->hour >= self::CLOSE_HOUR;
    }

    public static function isLateNight(?Carbon $at = null): bool
    {
        $at ??= now();

        return $at->hour >= self::NIGHT_FROM || $at->hour < self::NIGHT_UNTIL;
    }

    /** "Late night", "Weekend", "Before 8 AM" or "After 5 PM". */
    public static function label(Carbon $at): string
    {
        return match (true) {
            self::isLateNight($at) => 'Late night',
            $at->isWeekend() => 'Weekend',
            $at->hour < self::OPEN_HOUR => 'Before 8 AM',
            default => 'After 5 PM',
        };
    }

    /** Watching for after-hours use can be switched off (the automated tests run at any hour). */
    public static function tracking(): bool
    {
        return (bool) config('osca_features.after_hours_tracking', true);
    }

    /**
     * An admin page opened outside office hours: noted once per hour of each session, so a long
     * evening shows as a few lines and not one per click.
     */
    public static function recordUse(Request $request): void
    {
        if (!self::tracking() || !self::isOutside() || !$request->hasSession() || !session('role')) {
            return;
        }
        $key = now()->format('Y-m-d H');
        if ($request->session()->get('after_hours_noted') === $key) {
            return;
        }
        $request->session()->put('after_hours_noted', $key);
        self::write(session('role'), 'admin_after_hours_use', 'Used the system outside office hours (' . self::label(now()) . '), opened ' . '/' . ltrim($request->path(), '/') . '.');
    }

    /** A successful admin sign-in, with the time it happened. */
    public static function recordSignIn(object $admin, string $role, bool $barangayAccount): void
    {
        $outside = self::tracking() && self::isOutside();
        $name = $admin->full_name ?? $admin->brgy_staff_name ?? $admin->username;
        self::write($role, 'admin_signed_in', 'Signed in as ' . AdminRoles::label($role)
            . ($outside ? ' outside office hours (' . self::label(now()) . ')' : '') . '.', $barangayAccount ? null : (int) $admin->id, $name, (int) $admin->id);

        // Late at night the System Admin hears about it right away (not for their own sign-in).
        if ($outside && self::isLateNight() && $role !== 'system_admin') {
            rescue(fn () => Notification::notifyAdminsForRole(
                'system_admin',
                'after_hours_sign_in',
                'Late-night sign-in',
                "{$name} (" . AdminRoles::label($role) . ') signed in at ' . now()->format('g:i A') . '.',
                route('admin.system.activity', ['action' => 'after_hours'])
            ), null, false);
        }
    }

    private static function write(string $role, string $action, string $description, ?int $adminId = null, ?string $name = null, ?int $targetId = null): void
    {
        if (!Schema::hasTable('system_activity_logs')) {
            return;
        }
        $barangay = $role === 'barangay_admin';
        $adminId ??= $barangay ? null : (session('admin_id') ? (int) session('admin_id') : null);
        $name ??= session('full_name') ?: session('brgy_staff_name') ?: session('admin') ?: 'Admin';
        rescue(fn () => DB::table('system_activity_logs')->insert([
            'actor_admin_id' => $adminId,
            'actor_name' => $name,
            'action' => $action,
            'target_type' => $barangay ? 'barangay_admin' : 'admin',
            'target_id' => $targetId ?? (session('admin_id') ? (int) session('admin_id') : null),
            'target_name' => AdminRoles::label($role),
            'description' => $description,
            'created_at' => now(),
        ]), null, false);
    }

    /**
     * Sign-ins, failed sign-ins and admin actions outside office hours, newest first, within the dates.
     * Filtered here (not in SQL) so it works the same on MySQL and on the test database.
     */
    public static function entries(?string $from = null, ?string $to = null, bool $lateNightOnly = false): Collection
    {
        if (!Schema::hasTable('system_activity_logs')) {
            return collect();
        }
        $from = $from ?: now()->subDays(30)->toDateString();

        return \App\Models\SystemActivityLog::query()
            ->where(fn ($q) => $q->whereNotNull('actor_admin_id')->orWhereIn('action', self::ACCESS_ACTIONS))
            ->whereDate('created_at', '>=', $from)
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->limit(5000)
            ->get()
            ->filter(function ($log) use ($lateNightOnly) {
                $at = Carbon::parse($log->created_at);

                return self::isOutside($at) && (!$lateNightOnly || self::isLateNight($at));
            })
            ->values();
    }

    /** Counts for the System Admin dashboard: the last 7 days. */
    public static function summary(): array
    {
        $week = self::entries(now()->subDays(6)->toDateString());

        return [
            'total' => $week->count(),
            'sign_ins' => $week->where('action', 'admin_signed_in')->count(),
            'late_night' => $week->filter(fn ($log) => self::isLateNight(Carbon::parse($log->created_at)))->count(),
            'people' => $week->pluck('actor_name')->filter()->unique()->count(),
        ];
    }
}
