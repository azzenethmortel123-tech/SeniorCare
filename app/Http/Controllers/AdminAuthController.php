<?php

namespace App\Http\Controllers;

use App\Services\AdminRoles;
use App\Services\AuthLockoutService;
use App\Services\LoginFormLock;
use App\Services\AdminPin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Admin sign-in with the username and password. The role comes from the account the System Admin made,
 * and the person goes straight to that role's page. The System Admin and the OSCA Head also type their
 * PIN (AdminPin), which they set on the first sign-in.
 */
class AdminAuthController extends Controller
{
    public function showLogin()
    {
        $barangays = \Illuminate\Support\Facades\Schema::hasTable('barangays')
            ? DB::table('barangays')->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('admin.login', [
            'formLockSeconds' => LoginFormLock::secondsLeft('admin', request()),
            'barangays' => $barangays,
        ]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'role' => ['required', \Illuminate\Validation\Rule::in(AdminRoles::all())],
            'barangay_id' => 'required_if:role,barangay_admin|nullable|integer',
            'username' => 'required|string',
            'password' => 'required|string',
            'remember_device' => ['sometimes', 'boolean'],
        ], [
            'role.required' => 'Choose your role.',
            'role.in' => 'Choose your role.',
            'barangay_id.required_if' => 'Choose your barangay.',
        ]);
        $role = (string) $request->input('role');
        $barangayId = (int) $request->input('barangay_id');

        $username = trim($request->input('username'));
        $password = $request->input('password');
        $lockout = app(AuthLockoutService::class);
        $back = fn (string $message) => back()->withErrors(['login' => $message])->withInput($request->except('password'));
        // Wrong credentials lock the form itself for a few minutes (Settings > Security).
        if (LoginFormLock::secondsLeft('admin', $request) > 0) {
            return $back('Too many wrong tries. Wait until the login form opens again.');
        }
        $wrong = function (string $message) use ($back, $request) {
            LoginFormLock::failed('admin', $request);

            return $back($message);
        };

        // Every active account with this username: office accounts first, then Barangay Admins.
        $accounts = DB::table('admins')
            ->where('username', $username)
            ->whereIn('role', AdminRoles::officeRoles())
            ->where(fn ($q) => $q->whereNull('active')->orWhere('active', 1))
            ->get()
            ->map(fn ($row) => ['table' => 'admins', 'row' => $row, 'role' => $row->role])
            ->concat(DB::table('barangay_admin_accounts')
                ->where('username', $username)
                ->where('role', 'barangay_admin')
                ->where('status', 'Active')
                ->whereNull('archived_at')
                ->get()
                ->map(fn ($row) => ['table' => 'barangay_admin_accounts', 'row' => $row, 'role' => 'barangay_admin']));

        if ($accounts->isEmpty()) {
            return $wrong('Incorrect username or password, or the account is inactive.');
        }

        // The chosen role (and barangay) must belong to the account; a wrong choice reads like a wrong password.
        $fits = fn (array $account) => $account['table'] === 'barangay_admin_accounts'
            ? $role === 'barangay_admin' && (int) $account['row']->barangay_id === $barangayId
            : in_array($role, AdminRoles::rolesOf($account['row']), true);
        $match = $accounts->first(fn ($account) => $fits($account) && Hash::check($password, $account['row']->password));
        if ($match) {
            $match['role'] = $role;
        }
        if (!$match) {
            $account = $accounts->first();
            if ($lockout->isLocked($account['table'], $account['row']->id)) {
                return $back('This account is locked for ' . $lockout->lockoutDurationHours() . ' hour(s).');
            }
            $attempts = $lockout->recordFailure($account['table'], $account['row']->id);
            $maxAttempts = $lockout->maxAttempts();
            $remaining = max(0, $maxAttempts - $attempts);

            return $wrong($attempts >= $maxAttempts
                ? "The account was locked after {$maxAttempts} failed attempts. The System Admin can unlock it, or it unlocks after {$lockout->lockoutDurationHours()} hour(s)."
                : "Incorrect credentials. Attempt {$attempts} of {$maxAttempts}. Attempts left: {$remaining}.");
        }

        if ($lockout->isLocked($match['table'], $match['row']->id)) {
            return $back('This account is locked for ' . $lockout->lockoutDurationHours() . ' hour(s).');
        }
        $lockout->resetAttempts($match['table'], $match['row']->id);
        LoginFormLock::clear('admin', $request);
        $rememberDevice = $match['table'] === 'admins'
            && $role === 'system_admin'
            && $request->boolean('remember_device');

        // The PIN is not asked at every sign-in: only to set it the first time, and on a new device
        // (a browser where this account has not typed it yet). After that it is asked only when
        // the screen locks after some minutes without activity.
        if (AdminPin::appliesTo($match['table'])
            && (!AdminPin::hasPin($match['row']) || !AdminPin::knownDevice($request, $match['table'], (int) $match['row']->id))) {
            $request->session()->regenerate();
            session(['admin_pin' => [
                'table' => $match['table'],
                'id' => $match['row']->id,
                'role' => $role,
                'remember_device' => $rememberDevice,
                'at' => now()->getTimestamp(),
                'tries' => 0,
                'new_device' => AdminPin::hasPin($match['row']),
            ]]);

            return redirect()->route('admin.login.pin');
        }

        $match['remember_device'] = $rememberDevice;

        return $this->signIn($request, $match);
    }

    private const PIN_MINUTES = 10;

    /** The PIN page: type the PIN, or set one on the first sign-in. */
    public function showPin()
    {
        $match = $this->pendingAccount();
        if (!$match) {
            return redirect()->route('admin.login')->withErrors(['login' => 'Sign in again.']);
        }

        return $this->pinView(AdminPin::hasPin($match['row']) ? 'enter' : 'setup', $match['row']);
    }

    public function submitPin(Request $request)
    {
        $match = $this->pendingAccount();
        if (!$match) {
            return redirect()->route('admin.login')->withErrors(['login' => 'Sign in again.']);
        }
        $admin = $match['row'];

        if (!AdminPin::hasPin($admin)) {
            $request->validate(AdminPin::rules(), AdminPin::messages());
            AdminPin::set($match['table'], (int) $admin->id, (string) $request->input('pin'));
            $this->log($admin, 'admin_pin_set', 'Set the sign-in PIN.');
            session()->forget('admin_pin');

            return $this->signIn($request, $match)->with('success', 'Your PIN is set. You will type it when the screen locks after you are idle.');
        }

        $request->validate(['pin' => 'required|string'], ['pin.required' => 'Type your PIN.']);
        if (AdminPin::check($admin, $request->input('pin'))) {
            session()->forget('admin_pin');

            return $this->signIn($request, $match);
        }

        $tries = (int) session('admin_pin.tries', 0) + 1;
        if ($tries >= AdminPin::MAX_TRIES) {
            session()->forget('admin_pin');
            LoginFormLock::failed('admin', $request);
            $this->log($admin, 'admin_pin_failed', AdminPin::MAX_TRIES . ' wrong PINs; sent back to sign in.');

            return redirect()->route('admin.login')->withErrors(['login' => 'Too many wrong PINs. Sign in again.']);
        }
        session(['admin_pin.tries' => $tries]);

        return back()->withErrors(['pin' => 'Wrong PIN. Tries left: ' . (AdminPin::MAX_TRIES - $tries) . '.']);
    }

    /** Changing the PIN while signed in: the current PIN, then the new one twice. */
    public function showChangePin()
    {
        $account = AdminPin::signedIn();
        abort_unless($account && AdminPin::enabled(), 404);
        if (AdminPin::isLocked()) {
            return redirect()->route('admin.locked');
        }

        return $this->pinView(AdminPin::hasPin($account['row']) ? 'change' : 'setup-signed-in', $account['row']);
    }

    public function changePin(Request $request)
    {
        $account = AdminPin::signedIn();
        abort_unless($account && AdminPin::enabled(), 404);
        if (AdminPin::isLocked()) {
            return redirect()->route('admin.locked');
        }
        $admin = $account['row'];
        $request->validate(AdminPin::rules() + (AdminPin::hasPin($admin) ? ['current_pin' => 'required|string'] : []),
            AdminPin::messages() + ['current_pin.required' => 'Type your current PIN.']);
        if (AdminPin::hasPin($admin) && !AdminPin::check($admin, $request->input('current_pin'))) {
            return back()->withErrors(['current_pin' => 'The current PIN is wrong.']);
        }
        AdminPin::set($account['table'], (int) $admin->id, (string) $request->input('pin'));
        $this->log($admin, 'admin_pin_changed', 'Changed the sign-in PIN.');

        return redirect()->route(AdminRoles::home((string) session('role')))->with('success', 'Your PIN was changed.');
    }

    /** The lock screen after the admin was idle: the PIN opens the pages again. */
    public function showLocked()
    {
        $account = AdminPin::signedIn();
        if (!$account) {
            return redirect()->route('admin.login');
        }
        if (!AdminPin::isLocked()) {
            return redirect()->to(session('admin_locked_from') ?: route(AdminRoles::home((string) session('role'))));
        }
        // An account without a PIN yet signs in again and sets one.
        if (!AdminPin::hasPin($account['row'])) {
            return $this->endLockedSession('Your session was locked. Sign in again and set your PIN.');
        }

        return $this->pinView('unlock', $account['row']);
    }

    public function unlock(Request $request)
    {
        $account = AdminPin::signedIn();
        if (!$account || !AdminPin::hasPin($account['row'])) {
            return $this->endLockedSession('Sign in again.', $request);
        }
        $request->validate(['pin' => 'required|string'], ['pin.required' => 'Type your PIN.']);

        if (AdminPin::check($account['row'], $request->input('pin'))) {
            $back = session('admin_locked_from') ?: route(AdminRoles::home((string) session('role')));
            AdminPin::unlock();
            session()->forget('admin_locked_from');

            return $request->expectsJson() ? response()->json(['ok' => true]) : redirect()->to($back);
        }

        $tries = (int) session('admin_unlock_tries', 0) + 1;
        if ($tries >= AdminPin::MAX_TRIES) {
            $this->log($account['row'], 'admin_pin_failed', AdminPin::MAX_TRIES . ' wrong PINs on the lock screen; signed out.');

            return $this->endLockedSession('Too many wrong PINs. Sign in again.', $request);
        }
        session(['admin_unlock_tries' => $tries]);
        $message = 'Wrong PIN. Tries left: ' . (AdminPin::MAX_TRIES - $tries) . '.';

        return $request->expectsJson()
            ? response()->json(['ok' => false, 'message' => $message], 422)
            : back()->withErrors(['pin' => $message]);
    }

    /** The page tells the server the admin is working (typing, clicking) without opening a new page. */
    public function activity(Request $request)
    {
        if (!AdminPin::signedIn()) {
            return response()->json(['signedOut' => true], 401);
        }
        // The page locked itself: the server locks too, so a reload or another page stays locked.
        if ($request->boolean('lock')) {
            AdminPin::lock();
        }
        if (AdminPin::isLocked()) {
            return response()->json(['locked' => true], 423);
        }
        AdminPin::touch();

        return response()->noContent();
    }

    /** The signed-in office account and the other role it may switch to now, if any. */
    private function switchTarget(): array
    {
        $account = session('account_source') === 'admins' && session('admin_id')
            ? DB::table('admins')->where('id', session('admin_id'))->first()
            : null;
        $roles = $account ? AdminRoles::rolesOf($account) : [];
        $target = count($roles) === 2 && in_array(session('role'), $roles, true)
            ? current(array_diff($roles, [session('role')]))
            : null;

        return [$account, $target ?: null];
    }

    /** Encoder <-> System Admin: the same account, after typing its password again. */
    public function showSwitchRole()
    {
        [$account, $target] = $this->switchTarget();
        if (!$target) {
            return redirect()->route(AdminRoles::home(session('role')))->with('error', 'This account has no other role to switch to.');
        }

        return view('auth.admin_switch_role', [
            'name' => $account->full_name ?: $account->username,
            'current' => AdminRoles::label(session('role')),
            'target' => AdminRoles::label($target),
            'backUrl' => route(AdminRoles::home(session('role'))),
        ]);
    }

    public function switchRole(Request $request)
    {
        [$account, $target] = $this->switchTarget();
        if (!$target) {
            return redirect()->route(AdminRoles::home(session('role')))->with('error', 'This account has no other role to switch to.');
        }
        $request->validate(['password' => 'required|string'], ['password.required' => 'Type your password.']);

        if (!Hash::check((string) $request->password, (string) $account->password)) {
            $tries = (int) session('admin_switch_tries', 0) + 1;
            if ($tries >= AdminPin::MAX_TRIES) {
                $this->log($account, 'role_switch_failed', 'Signed out after ' . $tries . ' wrong passwords while switching roles.');

                return $this->endLockedSession('Too many wrong passwords. Please sign in again.');
            }
            session(['admin_switch_tries' => $tries]);

            return back()->withErrors(['password' => 'Wrong password. ' . (AdminPin::MAX_TRIES - $tries) . ' tries left.']);
        }

        $from = session('role');
        $request->session()->regenerate();
        session(['role' => $target]);
        session()->forget('admin_switch_tries');
        AdminPin::touch();
        $this->log($account, 'role_switched', 'Switched from ' . AdminRoles::label($from) . ' to ' . AdminRoles::label($target) . '.');

        return redirect()->route(AdminRoles::home($target))->with('success', 'You are now working as ' . AdminRoles::label($target) . '.');
    }

    private function endLockedSession(string $message, ?Request $request = null)
    {
        $deviceCookie = app(\App\Services\AdminDeviceSessions::class)->signOutCurrent($request ?? request());
        session()->flush();
        session()->regenerate();
        if ($request && $request->expectsJson()) {
            return response()->json(['ok' => false, 'signedOut' => true, 'redirect' => route('admin.login'), 'message' => $message], 401)
                ->withCookie($deviceCookie);
        }

        return redirect()->route('admin.login')->withErrors(['login' => $message])->withCookie($deviceCookie);
    }

    private function pinView(string $mode, object $admin)
    {
        $signedIn = in_array($mode, ['change', 'setup-signed-in'], true);

        return view('auth.admin_pin', [
            'mode' => $mode,
            'name' => (string) ($admin->full_name ?? $admin->brgy_staff_name ?? $admin->username),
            'action' => match ($mode) {
                'unlock' => route('admin.unlock'),
                'change', 'setup-signed-in' => route('admin.pin.update'),
                default => route('admin.login.pin.submit'),
            },
            'backUrl' => $signedIn ? route(AdminRoles::home((string) session('role')), [], false) : null,
            'tries' => AdminPin::MAX_TRIES - (int) session($mode === 'unlock' ? 'admin_unlock_tries' : 'admin_pin.tries', 0),
        ]);
    }

    /** The account that passed the password and waits for its PIN, for ten minutes. */
    private function pendingAccount(): ?array
    {
        $pending = session('admin_pin');
        if (!is_array($pending) || now()->getTimestamp() - (int) ($pending['at'] ?? 0) > self::PIN_MINUTES * 60) {
            session()->forget('admin_pin');

            return null;
        }
        $match = $this->account((string) $pending['table'], (int) $pending['id']);
        if (!$match || !AdminPin::appliesTo($match['table'])) {
            session()->forget('admin_pin');

            return null;
        }
        // The role chosen at login, if the account still has it.
        $chosen = $pending['role'] ?? null;
        if ($chosen && $match['table'] === 'admins') {
            if (!in_array($chosen, AdminRoles::rolesOf($match['row']), true)) {
                session()->forget('admin_pin');

                return null;
            }
            $match['role'] = $chosen;
        }
        $match['remember_device'] = $match['table'] === 'admins'
            && $match['role'] === 'system_admin'
            && (bool) ($pending['remember_device'] ?? false);

        return $match;
    }

    private function account(string $table, int $id): ?array
    {
        if ($table === 'barangay_admin_accounts') {
            $row = DB::table('barangay_admin_accounts')->where('id', $id)->where('status', 'Active')->whereNull('archived_at')->first();

            return $row ? ['table' => $table, 'row' => $row, 'role' => 'barangay_admin'] : null;
        }
        $row = DB::table('admins')->where('id', $id)->whereIn('role', AdminRoles::officeRoles())
            ->where(fn ($q) => $q->whereNull('active')->orWhere('active', 1))->first();

        return $row ? ['table' => 'admins', 'row' => $row, 'role' => $row->role] : null;
    }

    private function log(object $admin, string $action, string $description): void
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('system_activity_logs')) {
                DB::table('system_activity_logs')->insert([
                    // A Barangay Admin is not in the admins table.
                    'actor_admin_id' => property_exists($admin, 'brgy_staff_name') ? null : $admin->id,
                    'actor_name' => $admin->full_name ?? $admin->brgy_staff_name ?? $admin->username,
                    'action' => $action,
                    'target_type' => 'admin',
                    'target_id' => $admin->id,
                    'target_name' => $admin->full_name ?? $admin->brgy_staff_name ?? $admin->username,
                    'description' => $description,
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    /** Starts the admin session and opens the page of the role. */
    private function signIn(Request $request, array $match)
    {
        $request->session()->regenerate();

        $admin = $match['row'];
        if ($match['table'] === 'barangay_admin_accounts') {
            session([
                'admin' => $admin->username,
                'admin_id' => $admin->id,
                'account_source' => 'barangay_admin',
                'role' => 'barangay_admin',
                'barangay_id' => $admin->barangay_id,
                'brgy_staff_name' => $admin->brgy_staff_name,
                'full_name' => $admin->brgy_staff_name,
            ]);
        } else {
            session([
                'admin' => $admin->username,
                'admin_id' => $admin->id,
                'account_source' => 'admins',
                'role' => $match['role'] ?? $admin->role,
                'full_name' => $admin->full_name ?? $admin->username,
                'barangay_id' => null,
                'brgy_staff_name' => null,
            ]);
        }

        // The idle lock counts from the sign-in.
        AdminPin::unlock();
        // Every sign-in is kept with its time; outside office hours the System Admin sees it.
        \App\Services\OfficeHours::recordSignIn($admin, (string) ($match['table'] === 'barangay_admin_accounts' ? 'barangay_admin' : ($match['role'] ?? $admin->role)), $match['table'] === 'barangay_admin_accounts');
        session(['after_hours_noted' => now()->format('Y-m-d H')]);

        // Every admin account's device is listed (Signed-in devices); only the System Admin can be remembered.
        $deviceSessions = app(\App\Services\AdminDeviceSessions::class);
        $systemAdmin = $match['table'] === 'admins' && ($match['role'] ?? null) === 'system_admin';
        $deviceCookie = $deviceSessions->register($request, (int) $admin->id, $systemAdmin && (bool) ($match['remember_device'] ?? false), $match['table']);
        if (!$systemAdmin && $match['table'] !== 'admins' && !$deviceSessions->allAccounts()) {
            $deviceCookie = $deviceSessions->forgetCookie();
        }

        $response = redirect()->route(AdminRoles::home($match['role']))->withCookie($deviceCookie);
        // After a PIN on this browser, the PIN is asked again only when idle.
        if (AdminPin::appliesTo($match['table'])) {
            $response->withCookie(AdminPin::rememberDevice($request, $match['table'], (int) $admin->id));
        }

        return $response;
    }

    public function logout(Request $request)
    {
        $deviceCookie = app(\App\Services\AdminDeviceSessions::class)->signOutCurrent($request);
        $request->session()->flush();

        return redirect()->route('admin.login')->with('status', 'You have been signed out.')->withCookie($deviceCookie);
    }
}
