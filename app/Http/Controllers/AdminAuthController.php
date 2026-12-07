<?php

namespace App\Http\Controllers;

use App\Services\AdminRoles;
use App\Services\AuthLockoutService;
use App\Services\LoginFormLock;
use App\Services\Otp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Admin sign-in with only the username and password. The role comes from the account the System Admin
 * made, and the person goes straight to that role's page.
 */
class AdminAuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.login', ['formLockSeconds' => LoginFormLock::secondsLeft('admin', request())]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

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

        $match = $accounts->first(fn ($account) => Hash::check($password, $account['row']->password));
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

        // System Admin and OSCA Head confirm the sign-in with a code sent to their email,
        // unless this device was remembered (Settings > Security).
        if ($this->needsCode($request, $match)) {
            $email = trim((string) ($match['row']->email ?? ''));
            if (filter_var($email, FILTER_VALIDATE_EMAIL) && Otp::emailAvailable()) {
                $result = Otp::send('admin_login', $this->subject($match), 'email', $email, (string) ($match['row']->full_name ?? ''));
                if ($result['ok'] || $result['wait'] > 0) {
                    $request->session()->regenerate();
                    session(['admin_otp' => ['table' => $match['table'], 'id' => $match['row']->id, 'email' => $email, 'at' => now()->getTimestamp()]]);

                    return redirect()->route('admin.login.verify')
                        ->with($result['ok'] ? 'status' : 'otp_notice', $result['message']);
                }
            }
            // No email on the account or email is not set up: the sign-in goes on, and it is logged.
            $this->logSkippedCode($match, filter_var($email, FILTER_VALIDATE_EMAIL) ? 'Email could not be sent.' : 'No email on the account.');
        }

        return $this->signIn($request, $match);
    }

    /** The page for the sign-in code. */
    public function showVerify(Request $request)
    {
        $pending = $this->pending();
        if (!$pending) {
            return redirect()->route('admin.login')->withErrors(['login' => 'The sign-in code expired. Sign in again.']);
        }
        $sentAt = DB::table('otp_codes')->where('purpose', 'admin_login')->where('subject', $pending['table'] . ':' . $pending['id'])->max('created_at');
        $wait = $sentAt ? max(0, Otp::RESEND_SECONDS - (int) now()->diffInSeconds($sentAt, true)) : 0;
        if (session('otp_notice')) {
            session()->flash('status', session('otp_notice'));
        }

        return view('auth.otp_verify', [
            'lang' => 'en',
            'kicker' => 'ADMIN PORTAL',
            'title' => 'Enter the sign-in code',
            'intro' => 'For the safety of the system, we sent a 6-digit code to ' . Otp::mask('email', $pending['email']) . '. Type it here to finish signing in.',
            'action' => route('admin.login.verify.submit'),
            'resend' => route('admin.login.resend'),
            'codes' => [['name' => 'code', 'label' => 'Sign-in code']],
            'wait' => $wait,
            'remember' => true,
            'extra' => null,
            'backUrl' => route('admin.login', [], false),
            'backLabel' => 'Back to login',
        ]);
    }

    public function verifyCode(Request $request)
    {
        $pending = $this->pending();
        if (!$pending) {
            return redirect()->route('admin.login')->withErrors(['login' => 'The sign-in code expired. Sign in again.']);
        }
        $request->validate(['code' => 'required|string'], ['code.required' => 'Type the 6-digit code.']);

        $result = Otp::verify('admin_login', $pending['table'] . ':' . $pending['id'], $request->input('code'), 'email');
        if (!$result['ok']) {
            if ($result['locked']) {
                session()->forget('admin_otp');

                return redirect()->route('admin.login')->withErrors(['login' => 'Too many wrong codes. Sign in again to get a new code.']);
            }

            return back()->withErrors(['code' => $this->englishOtpMessage($result['message'])]);
        }

        $match = $this->account($pending['table'], (int) $pending['id']);
        session()->forget('admin_otp');
        if (!$match) {
            return redirect()->route('admin.login')->withErrors(['login' => 'The account is no longer active.']);
        }

        $response = $this->signIn($request, $match);
        if ($request->boolean('remember_device')) {
            $response->withCookie($this->rememberCookie($request, $match));
        }

        return $response;
    }

    public function resendCode(Request $request)
    {
        $pending = $this->pending();
        if (!$pending) {
            return redirect()->route('admin.login')->withErrors(['login' => 'The sign-in code expired. Sign in again.']);
        }
        $match = $this->account($pending['table'], (int) $pending['id']);
        $result = Otp::send('admin_login', $pending['table'] . ':' . $pending['id'], 'email', $pending['email'], (string) ($match['row']->full_name ?? ''));
        // A new code gives ten more minutes on this page.
        session(['admin_otp.at' => now()->getTimestamp()]);

        return $result['ok']
            ? back()->with('status', 'A new code was sent to ' . Otp::mask('email', $pending['email']) . '.')
            : back()->withErrors(['code' => $this->englishOtpMessage($result['message'])]);
    }

    private const DEVICE_COOKIE = 'osca_admin_device';
    private const DEVICE_DAYS = 30;

    private function subject(array $match): string
    {
        return $match['table'] . ':' . $match['row']->id;
    }

    private function needsCode(Request $request, array $match): bool
    {
        return in_array($match['role'], Otp::ADMIN_ROLES, true)
            && Otp::enabled('admin_login')
            && !$this->rememberedDevice($request, $match);
    }

    /** Remembered for 30 days on this browser; a new password ends it. */
    private function rememberedDevice(Request $request, array $match): bool
    {
        $devices = json_decode((string) $request->cookie(self::DEVICE_COOKIE), true);
        $entry = is_array($devices) ? ($devices[$this->subject($match)] ?? null) : null;

        return is_array($entry)
            && (int) ($entry['until'] ?? 0) > now()->getTimestamp()
            && hash_equals($this->deviceSignature($match), (string) ($entry['sig'] ?? ''));
    }

    private function rememberCookie(Request $request, array $match)
    {
        $devices = json_decode((string) $request->cookie(self::DEVICE_COOKIE), true);
        $devices = is_array($devices) ? array_filter($devices, fn ($entry) => (int) ($entry['until'] ?? 0) > now()->getTimestamp()) : [];
        $devices[$this->subject($match)] = ['until' => now()->addDays(self::DEVICE_DAYS)->getTimestamp(), 'sig' => $this->deviceSignature($match)];

        return cookie(self::DEVICE_COOKIE, json_encode($devices), self::DEVICE_DAYS * 24 * 60, null, null, $request->isSecure(), true, false, 'lax');
    }

    private function deviceSignature(array $match): string
    {
        return hash_hmac('sha256', $this->subject($match) . '|' . $match['row']->password, (string) config('app.key'));
    }

    /** The account waiting for its code, for ten minutes after the code was sent. */
    private function pending(): ?array
    {
        $pending = session('admin_otp');
        if (!is_array($pending) || now()->getTimestamp() - (int) ($pending['at'] ?? 0) > Otp::TTL_MINUTES * 60) {
            session()->forget('admin_otp');

            return null;
        }

        return $pending;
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

    private function englishOtpMessage(string $message): string
    {
        return match (true) {
            str_starts_with($message, 'Mali ang code') => 'Wrong code. ' . (int) filter_var($message, FILTER_SANITIZE_NUMBER_INT) . ' tries left.',
            str_starts_with($message, 'Expired') => 'The code expired. Send a new code.',
            str_starts_with($message, 'Sobra') => 'Too many wrong codes. Send a new code.',
            str_starts_with($message, 'Maghintay') => 'Wait ' . (int) filter_var($message, FILTER_SANITIZE_NUMBER_INT) . ' seconds before asking for a new code.',
            str_starts_with($message, 'Naabot') => 'Too many codes this hour. Try again later.',
            str_starts_with($message, 'Humingi') => 'Send a new code first.',
            default => 'The code could not be sent. Try again, or contact the System Admin.',
        };
    }

    private function logSkippedCode(array $match, string $why): void
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('system_activity_logs')) {
                DB::table('system_activity_logs')->insert([
                    'actor_admin_id' => null,
                    'actor_name' => 'Login system',
                    'action' => 'otp_skipped',
                    'target_type' => 'admin',
                    'target_id' => $match['row']->id,
                    'target_name' => $match['row']->full_name ?? $match['row']->username,
                    'description' => 'Signed in without a code: ' . $why . ' Add an email to the account and set up SMTP.',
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
                'role' => $admin->role,
                'full_name' => $admin->full_name ?? $admin->username,
                'barangay_id' => null,
                'brgy_staff_name' => null,
            ]);
        }

        return redirect()->route(AdminRoles::home($match['role']));
    }

    public function logout(Request $request)
    {
        $request->session()->flush();
        return redirect()->route('admin.login')->with('status', 'You have been signed out.');
    }
}
