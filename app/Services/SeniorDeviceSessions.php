<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The phones and computers a senior is signed in on, shown in Account Settings so the senior
 * can sign out one of them (or all the others), like Facebook's "Where you're logged in".
 */
class SeniorDeviceSessions
{
    public const SESSION_KEY = 'senior_device_session_id';

    public static function ready(): bool
    {
        return Schema::hasTable('senior_device_sessions');
    }

    /** At sign-in: a new row for this device. */
    public static function register(Request $request, int $seniorId): ?int
    {
        if (!self::ready()) {
            return null;
        }

        $now = now();
        // A family member's device is named for them, so the senior can tell it apart.
        $familyId = (int) $request->session()->get(SeniorFamilyAccess::SESSION_KEY, 0);
        $name = self::deviceName($request->userAgent());
        if ($familyId > 0) {
            $name = mb_substr('Kapamilya: ' . $request->session()->get('family_name', '') . ' · ' . $name, 0, 120);
        }
        $id = DB::table('senior_device_sessions')->insertGetId([
            'senior_id' => $seniorId,
            'session_id' => $request->session()->getId(),
            'device_name' => $name,
            'last_activity' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ] + ($familyId > 0 && Schema::hasColumn('senior_device_sessions', 'family_account_id') ? ['family_account_id' => $familyId] : []));
        $request->session()->put(self::SESSION_KEY, $id);

        return $id;
    }

    /**
     * On every senior page: false when this device was signed out from another device.
     * Sessions from before this feature get a row now. Activity is saved at most once a minute.
     */
    public static function touch(Request $request, int $seniorId): bool
    {
        if (!self::ready()) {
            return true;
        }

        $deviceId = (int) $request->session()->get(self::SESSION_KEY, 0);
        $device = $deviceId > 0
            ? DB::table('senior_device_sessions')->where('id', $deviceId)->where('senior_id', $seniorId)->first()
            : null;
        if (!$device) {
            self::register($request, $seniorId);

            return true;
        }
        if ($device->revoked_at) {
            return false;
        }
        if (!$device->last_activity || Carbon::parse($device->last_activity)->lt(now()->subMinute())) {
            DB::table('senior_device_sessions')->where('id', $device->id)->update([
                'session_id' => $request->session()->getId(),
                'last_activity' => now(),
                'updated_at' => now(),
            ]);
        }

        return true;
    }

    /** Devices still signed in, the one in use first. */
    public static function forSenior(int $seniorId, int $currentId): array
    {
        if (!self::ready()) {
            return [];
        }

        $idleCutoff = now()->subMinutes(max(1, (int) config('session.lifetime', 120)));

        return DB::table('senior_device_sessions')
            ->where('senior_id', $seniorId)
            ->whereNull('revoked_at')
            ->where(fn ($query) => $query->where('last_activity', '>=', $idleCutoff)->orWhere('id', $currentId))
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn ($device) => (object) [
                'id' => (int) $device->id,
                'name' => $device->device_name,
                'current' => (int) $device->id === $currentId,
                'signed_in' => Carbon::parse($device->created_at),
                'last_activity' => Carbon::parse($device->last_activity ?? $device->created_at),
            ])
            ->sortByDesc('current')
            ->values()
            ->all();
    }

    /** Signs out one device of this senior; true when one was signed out. */
    public static function revoke(int $seniorId, int $deviceId): bool
    {
        return self::ready() && self::endSessions(
            DB::table('senior_device_sessions')->where('senior_id', $seniorId)->where('id', $deviceId)->whereNull('revoked_at')
        ) > 0;
    }

    /** Signs out every other device of this senior; returns how many. */
    public static function revokeOthers(int $seniorId, int $currentId): int
    {
        return self::ready() ? self::endSessions(
            DB::table('senior_device_sessions')->where('senior_id', $seniorId)->where('id', '!=', $currentId)->whereNull('revoked_at')
        ) : 0;
    }

    /** At sign-out: this device is no longer listed. */
    public static function signOutCurrent(Request $request): void
    {
        $deviceId = (int) $request->session()->get(self::SESSION_KEY, 0);
        if ($deviceId > 0 && self::ready()) {
            DB::table('senior_device_sessions')->where('id', $deviceId)->whereNull('revoked_at')
                ->update(['revoked_at' => now(), 'updated_at' => now()]);
        }
    }

    /** Marks the rows signed out and, with database sessions, ends those sessions right away. */
    private static function endSessions($query): int
    {
        $rows = (clone $query)->get(['id', 'session_id']);
        if ($rows->isEmpty()) {
            return 0;
        }

        DB::table('senior_device_sessions')->whereIn('id', $rows->pluck('id'))
            ->update(['revoked_at' => now(), 'updated_at' => now()]);

        $sessionTable = config('session.table', 'sessions');
        if (config('session.driver') === 'database' && Schema::hasTable($sessionTable)) {
            DB::table($sessionTable)
                ->whereIn('id', $rows->pluck('session_id')->filter()->reject(fn ($id) => session()->isStarted() && $id === session()->getId())->values())
                ->delete();
        }

        return $rows->count();
    }

    public static function deviceName(?string $userAgent): string
    {
        // The SeniorCare Android app opens the portal in a WebView ("; wv)").
        if (str_contains((string) $userAgent, '; wv)')) {
            return 'SeniorCare app on Android';
        }

        return AdminDeviceSessions::deviceName($userAgent);
    }
}
