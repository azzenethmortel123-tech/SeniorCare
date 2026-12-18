<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;

class AdminDeviceSessions
{
    public const COOKIE_NAME = 'osca_system_admin_device';
    public const REMEMBER_DAYS = 30;

    public function ready(): bool
    {
        return Schema::hasTable('admin_device_sessions');
    }

    /** admins or barangay_admin_accounts, from the signed-in session. */
    public static function sessionTable(): ?string
    {
        return match (session('account_source')) {
            'admins' => 'admins',
            'barangay_admin' => 'barangay_admin_accounts',
            default => null,
        };
    }

    /** True once the account_table column is there (every admin account, not only the System Admin). */
    public function allAccounts(): bool
    {
        return $this->ready() && Schema::hasColumn('admin_device_sessions', 'account_table');
    }

    public function register(Request $request, int $adminId, bool $remember, string $table = 'admins'): SymfonyCookie
    {
        if (!$this->ready() || ($table !== 'admins' && !$this->allAccounts())) {
            return $this->forgetCookie();
        }

        $token = $remember ? Str::random(64) : null;
        $now = now();
        $recordId = DB::table('admin_device_sessions')->insertGetId(($this->allAccounts() ? ['account_table' => $table] : []) + [
            'admin_id' => $adminId,
            'session_id' => $request->session()->getId(),
            'device_name' => self::deviceName($request->userAgent()),
            'remember_token_hash' => $token ? hash('sha256', $token) : null,
            'remembered_until' => $remember ? $now->copy()->addDays(self::REMEMBER_DAYS) : null,
            'last_activity' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $request->session()->put('admin_device_session_id', $recordId);

        return $remember ? $this->rememberCookie($token, null, $request) : $this->forgetCookie();
    }

    /** Restore only a System Admin session from the high-entropy, HttpOnly device cookie. */
    public function restore(Request $request): ?SymfonyCookie
    {
        $token = $request->cookie(self::COOKIE_NAME);
        if (!\is_string($token) || $token === '') {
            return null;
        }
        if (!$this->ready()) {
            return $this->forgetCookie();
        }

        $device = $this->ofTable('admins')->where('remember_token_hash', hash('sha256', $token))
            ->whereNull('revoked_at')
            ->where('remembered_until', '>', now())
            ->first();
        if (!$device) {
            return $this->forgetCookie();
        }

        $adminQuery = DB::table('admins')->where('id', $device->admin_id);
        if (Schema::hasColumn('admins', 'active')) {
            $adminQuery->where(fn ($query) => $query->whereNull('active')->orWhere('active', 1));
        }
        $admin = $adminQuery->first();
        if (!$admin || !\in_array('system_admin', AdminRoles::rolesOf($admin), true)) {
            DB::table('admin_device_sessions')->where('id', $device->id)->update([
                'remember_token_hash' => null,
                'remembered_until' => null,
                'revoked_at' => now(),
                'updated_at' => now(),
            ]);

            return $this->forgetCookie();
        }

        $request->session()->regenerate();
        $replacementToken = Str::random(64);
        $now = now();
        $rotated = DB::table('admin_device_sessions')
            ->where('id', $device->id)
            ->where('remember_token_hash', hash('sha256', $token))
            ->whereNull('revoked_at')
            ->where('remembered_until', '>', $now)
            ->update([
                'session_id' => $request->session()->getId(),
                'device_name' => self::deviceName($request->userAgent()),
                'remember_token_hash' => hash('sha256', $replacementToken),
                'last_activity' => $now,
                'updated_at' => $now,
            ]);
        if ($rotated !== 1) {
            return $this->forgetCookie();
        }

        $request->session()->put([
            'admin' => $admin->username,
            'admin_id' => (int) $admin->id,
            'account_source' => 'admins',
            'role' => 'system_admin',
            'full_name' => $admin->full_name ?? $admin->username,
            'barangay_id' => null,
            'brgy_staff_name' => null,
            'admin_device_session_id' => (int) $device->id,
        ]);
        AdminPin::unlock();

        return $this->rememberCookie($replacementToken, Carbon::parse($device->remembered_until), $request);
    }

    /** Refresh activity and return the current device row, including a revoked row if present. */
    public function syncCurrent(Request $request): ?object
    {
        $table = self::sessionTable();
        if (!$this->ready() || !$table || !session('admin_id') || ($table !== 'admins' && !$this->allAccounts())) {
            return null;
        }

        $adminId = (int) session('admin_id');
        $deviceId = (int) session('admin_device_session_id', 0);
        $query = $this->ofTable($table)->where('admin_id', $adminId);
        $device = $deviceId > 0
            ? $query->where('id', $deviceId)->first()
            : $query->where('session_id', $request->session()->getId())->first();

        if (!$device) {
            // Before the account_table column, only the System Admin's devices were kept.
            if (!$this->allAccounts() && session('role') !== 'system_admin') {
                return null;
            }

            $cookie = $this->register($request, $adminId, false, $table);
            Cookie::queue($cookie);

            return $this->devices()->where('id', (int) session('admin_device_session_id'))->first();
        }
        if ($device->revoked_at) {
            return $device;
        }

        DB::table('admin_device_sessions')->where('id', $device->id)->update([
            'session_id' => $request->session()->getId(),
            'device_name' => self::deviceName($request->userAgent()),
            'last_activity' => now(),
            'updated_at' => now(),
        ]);
        $request->session()->put('admin_device_session_id', (int) $device->id);

        return $this->devices()->where('id', $device->id)->first();
    }

    public function forAdmin(int $adminId, int $currentDeviceId, string $table = 'admins'): array
    {
        if (!$this->ready()) {
            return [];
        }

        return $this->active($this->ofTable($table)->where('admin_id', $adminId))
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn ($device) => (object) [
                'id' => (int) $device->id,
                'name' => $device->device_name,
                'current' => (int) $device->id === $currentDeviceId,
                'remembered' => $device->remembered_until && Carbon::parse($device->remembered_until)->isFuture(),
                'remembered_until' => $device->remembered_until ? Carbon::parse($device->remembered_until) : null,
                'last_activity' => Carbon::parse($device->last_activity),
            ])
            ->all();
    }

    /**
     * Devices of every other admin account (OSCA office and Barangay), for the System Admin:
     * who, which role, which device and when last active.
     */
    public function othersFor(string $table, int $adminId): array
    {
        if (!$this->ready()) {
            return [];
        }
        $rows = $this->active($this->devices())->orderByDesc('last_activity')->limit(200)->get()
            ->reject(fn ($device) => ($device->account_table ?? 'admins') === $table && (int) $device->admin_id === $adminId);

        $admins = DB::table('admins')->whereIn('id', $rows->where('account_table', '!=', 'barangay_admin_accounts')->pluck('admin_id')->unique())->get()->keyBy('id');
        $barangayAccounts = collect();
        if (Schema::hasTable('barangay_admin_accounts')) {
            $withBarangay = Schema::hasTable('barangays');
            $barangayAccounts = DB::table('barangay_admin_accounts')
                ->when($withBarangay, fn ($query) => $query->leftJoin('barangays', 'barangays.id', '=', 'barangay_admin_accounts.barangay_id'))
                ->whereIn('barangay_admin_accounts.id', $rows->where('account_table', 'barangay_admin_accounts')->pluck('admin_id')->unique())
                ->get($withBarangay ? ['barangay_admin_accounts.*', 'barangays.name as barangay_name'] : ['barangay_admin_accounts.*'])->keyBy('id');
        }

        return $rows->map(function ($device) use ($admins, $barangayAccounts) {
            $barangay = ($device->account_table ?? 'admins') === 'barangay_admin_accounts';
            $account = $barangay ? $barangayAccounts->get($device->admin_id) : $admins->get($device->admin_id);

            return (object) [
                'id' => (int) $device->id,
                'name' => $device->device_name,
                'person' => $account ? ($barangay ? ($account->brgy_staff_name ?? $account->username) : ($account->full_name ?? $account->username)) : 'Removed account',
                'role' => $barangay ? 'Barangay Admin' . (!empty($account->barangay_name) ? ' · ' . $account->barangay_name : '') : ($account ? AdminRoles::label((string) $account->role) : ''),
                'remembered' => $device->remembered_until && Carbon::parse($device->remembered_until)->isFuture(),
                'last_activity' => Carbon::parse($device->last_activity),
            ];
        })->values()->all();
    }

    /** The System Admin signs out one device of another account. */
    public function revoke(int $deviceId): ?object
    {
        if (!$this->ready()) {
            return null;
        }
        $device = $this->devices()->where('id', $deviceId)->whereNull('revoked_at')->first();
        if ($device) {
            DB::table('admin_device_sessions')->where('id', $deviceId)->update([
                'remember_token_hash' => null,
                'remembered_until' => null,
                'revoked_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $device;
    }

    public function signOutOtherDevices(int $adminId, int $currentDeviceId, string $table = 'admins'): int
    {
        if (!$this->ready()) {
            return 0;
        }

        return $this->ofTable($table)->where('admin_id', $adminId)
            ->where('id', '!=', $currentDeviceId)
            ->whereNull('revoked_at')
            ->update([
                'remember_token_hash' => null,
                'remembered_until' => null,
                'revoked_at' => now(),
                'updated_at' => now(),
            ]);
    }

    public function signOutCurrent(Request $request): SymfonyCookie
    {
        $table = self::sessionTable();
        if ($this->ready() && $table && session('admin_id')) {
            $query = $this->ofTable($table)->where('admin_id', (int) session('admin_id'));
            $deviceId = (int) session('admin_device_session_id', 0);
            if ($deviceId > 0) {
                $query->where('id', $deviceId);
            } else {
                $query->where('session_id', $request->session()->getId());
            }
            $query->whereNull('revoked_at')->update([
                'remember_token_hash' => null,
                'remembered_until' => null,
                'revoked_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $this->forgetCookie();
    }

    public function forgetCookie(): SymfonyCookie
    {
        return Cookie::forget(self::COOKIE_NAME, '/', config('session.domain'));
    }

    private function rememberCookie(string $token, ?Carbon $expiresAt = null, ?Request $request = null): SymfonyCookie
    {
        $minutes = (int) max(1, now()->diffInMinutes($expiresAt ?? now()->addDays(self::REMEMBER_DAYS), false));

        return cookie(
            self::COOKIE_NAME,
            $token,
            $minutes,
            '/',
            config('session.domain'),
            (bool) config('session.secure') || (bool) ($request && $request->isSecure()),
            true,
            false,
            'lax'
        );
    }

    private function devices(): Builder
    {
        return DB::table('admin_device_sessions');
    }

    /** Rows of one account table (all rows are admins before the account_table column). */
    private function ofTable(string $table): Builder
    {
        if (!$this->allAccounts()) {
            return $table === 'admins' ? $this->devices() : $this->devices()->whereRaw('1 = 0');
        }

        return $this->devices()->where('account_table', $table);
    }

    /** Still signed in: not signed out, and used lately or remembered. */
    private function active(Builder $query): Builder
    {
        $idleCutoff = now()->subMinutes(max(1, (int) config('session.lifetime', 120)));

        return $query->whereNull('revoked_at')
            ->where(fn (Builder $inner) => $inner->where('last_activity', '>=', $idleCutoff)
                ->orWhere('remembered_until', '>', now()));
    }

    public static function deviceName(?string $userAgent): string
    {
        $userAgent = (string) $userAgent;
        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Chrome/') && !str_contains($userAgent, 'Chromium/') => 'Chrome',
            str_contains($userAgent, 'Safari/') && !str_contains($userAgent, 'Chrome/') => 'Safari',
            str_contains($userAgent, 'MSIE '), str_contains($userAgent, 'Trident/') => 'Internet Explorer',
            default => 'Browser',
        };
        $platform = match (true) {
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone'), str_contains($userAgent, 'iPad'), str_contains($userAgent, 'iPod') => 'iOS',
            str_contains($userAgent, 'Mac OS') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'Unknown device',
        };

        return $browser . ' on ' . $platform;
    }
}
