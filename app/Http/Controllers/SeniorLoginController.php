<?php

namespace App\Http\Controllers;

use App\Services\AuthLockoutService;
use App\Services\LoginFormLock;
use App\Services\Otp;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\Senior;
use App\Models\Notification;

class SeniorLoginController extends Controller
{
    public function showLoginForm()
    {
        return view('senior.login', ['formLockSeconds' => LoginFormLock::secondsLeft('senior', request())]);
    }

    public function showForgotPasswordForm()
    {
        return view('senior.forgot_password');
    }

    /**
     * Forgot password: a 6-digit code goes to the email or the mobile number of the account, and the senior
     * makes a new password with it. The answer is the same whether or not an account was found.
     */
    public function sendForgotPassword(Request $request)
    {
        $request->validate(['contact' => 'required|string|max:255'], [
            'contact.required' => 'Ilagay ang iyong email o cellphone number.',
        ]);
        $contact = trim((string) $request->input('contact'));
        $channel = filter_var($contact, FILTER_VALIDATE_EMAIL) ? 'email' : 'sms';
        $back = fn (string $message) => back()->withErrors(['contact' => $message])->withInput();

        if ($channel === 'sms' && !SmsService::normalize($contact)) {
            return $back('Ilagay ang tamang email o cellphone number (hal. 0917 123 4567).');
        }
        if ($channel === 'sms' && !Otp::smsAvailable()) {
            return $back('Hindi available ang SMS sa ngayon. Gamitin ang iyong email, o makipag-ugnayan sa OSCA office.');
        }
        if ($channel === 'email' && !Otp::emailAvailable()) {
            return $back('Hindi available ang email sa ngayon. Makipag-ugnayan sa OSCA office.');
        }

        $seniors = $this->seniorsByContact($channel, $contact);
        if ($seniors->count() > 1) {
            return $back('Higit sa isang account ang gumagamit ng numerong ito. Gamitin ang iyong email, o makipag-ugnayan sa OSCA office.');
        }
        $senior = $seniors->first();
        // The code goes to the email or number saved on the account.
        $destination = $channel === 'email' ? mb_strtolower($senior?->email ?: $contact) : $contact;
        if ($senior) {
            $result = Otp::send('password_reset', 'senior:' . $senior->id, $channel, $destination, (string) $senior->first_name);
            if (!$result['ok'] && $result['wait'] === 0) {
                return $back($result['message']);
            }
        }

        session(['password_reset' => [
            'senior_id' => $senior?->id,
            'channel' => $channel,
            'destination' => $destination,
            'at' => now()->getTimestamp(),
        ]]);

        return redirect()->route('senior.password.verify')->with('status',
            'Kung may account na gumagamit ng ' . ($channel === 'email' ? 'email' : 'numerong') . ' iyon, naipadala na roon ang 6-digit na code.');
    }

    public function showResetWithCode()
    {
        $pending = $this->passwordReset();
        if (!$pending) {
            return redirect()->route('senior.password.request')->withErrors(['contact' => 'Natapos na ang oras. Ilagay ulit ang iyong email o cellphone number.']);
        }

        return view('auth.otp_verify', [
            'lang' => 'fil',
            'kicker' => 'SENIOR CITIZEN PORTAL',
            'title' => 'Gumawa ng bagong password',
            'intro' => 'Ilagay ang 6-digit na code na ipinadala sa ' . Otp::mask($pending['channel'], $pending['destination']) . ', at ang iyong bagong password.',
            'action' => route('senior.password.reset'),
            'resend' => route('senior.password.resend'),
            'codes' => [['name' => 'code', 'label' => 'Code']],
            'wait' => $this->secondsBeforeResend('password_reset', $pending['senior_id'] ? 'senior:' . $pending['senior_id'] : null),
            'remember' => false,
            'extra' => 'auth.partials.new_password',
            'backUrl' => route('senior.password.request', [], false),
            'backLabel' => 'Bumalik',
        ]);
    }

    public function resetWithCode(Request $request)
    {
        $pending = $this->passwordReset();
        if (!$pending) {
            return redirect()->route('senior.password.request')->withErrors(['contact' => 'Natapos na ang oras. Ilagay ulit ang iyong email o cellphone number.']);
        }
        $request->validate([
            'code' => 'required|string',
            'password' => \App\Services\SeniorPassword::rules(),
        ], \App\Services\SeniorPassword::messages() + ['code.required' => 'Ilagay ang 6-digit na code.']);

        // No account was found: the same answer as a wrong code.
        $result = $pending['senior_id']
            ? Otp::verify('password_reset', 'senior:' . $pending['senior_id'], $request->input('code'), $pending['channel'])
            : ['ok' => false, 'message' => 'Mali ang code.', 'locked' => false];
        if (!$result['ok']) {
            if ($result['locked']) {
                session()->forget('password_reset');

                return redirect()->route('senior.password.request')->withErrors(['contact' => $result['message']]);
            }

            return back()->withErrors(['code' => $result['message']]);
        }

        $senior = Senior::find($pending['senior_id']);
        $senior->password = Hash::make($request->input('password'));
        $senior->save();
        // The code proves the account is theirs: a lock from wrong passwords is lifted.
        app(AuthLockoutService::class)->resetAttempts('seniors', $senior->id);
        LoginFormLock::clear('senior', $request);
        session()->forget('password_reset');

        return redirect()->route('senior.login.form')
            ->with('status', 'Napalitan na ang iyong password. Mag-sign in gamit ang bagong password.');
    }

    public function resendResetCode(Request $request)
    {
        $pending = $this->passwordReset();
        if (!$pending) {
            return redirect()->route('senior.password.request')->withErrors(['contact' => 'Natapos na ang oras. Ilagay ulit ang iyong email o cellphone number.']);
        }
        if ($pending['senior_id']) {
            $senior = Senior::find($pending['senior_id']);
            $result = Otp::send('password_reset', 'senior:' . $pending['senior_id'], $pending['channel'], $pending['destination'], (string) ($senior->first_name ?? ''));
            if (!$result['ok']) {
                return back()->withErrors(['code' => $result['message']]);
            }
        }
        session(['password_reset.at' => now()->getTimestamp()]);

        return back()->with('status', 'Nagpadala ng bagong code.');
    }

    /** Active accounts with this email, or with this mobile number written in any form. */
    private function seniorsByContact(string $channel, string $contact)
    {
        $active = Senior::query()->where('account_claim_status', 'active')->whereNotNull('password');
        if ($channel === 'email') {
            return $active->whereRaw('LOWER(email) = ?', [mb_strtolower($contact)])->limit(2)->get();
        }
        $number = SmsService::normalize($contact);

        return $active->where('phone', 'like', '%' . substr($number, -4))->get()
            ->filter(fn ($senior) => SmsService::normalize($senior->phone) === $number)
            ->values();
    }

    private function passwordReset(): ?array
    {
        $pending = session('password_reset');
        if (!is_array($pending) || now()->getTimestamp() - (int) ($pending['at'] ?? 0) > Otp::TTL_MINUTES * 60) {
            session()->forget('password_reset');

            return null;
        }

        return $pending;
    }

    public static function secondsBeforeResend(string $purpose, ?string $subject): int
    {
        if (!$subject || !Otp::ready()) {
            return Otp::RESEND_SECONDS;
        }
        $sentAt = DB::table('otp_codes')->where('purpose', $purpose)->where('subject', $subject)->max('created_at');

        return $sentAt ? max(0, Otp::RESEND_SECONDS - (int) now()->diffInSeconds($sentAt, true)) : 0;
    }

    public function requestUnlock(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:255',
            'reason' => 'nullable|string|max:500',
        ]);

        // One answer whatever the username is, so nobody can test which usernames have an account.
        $sent = 'Kung naka-lock ang account na ito, naipadala na ang unlock request. Susuriin ito ng System Admin.';

        $senior = self::findAccount((string) $request->username);
        $senior = $senior && $senior->account_claim_status === 'active' ? $senior : null;
        $lockout = app(AuthLockoutService::class);
        if (!$senior || !$lockout->isLocked('seniors', $senior->id)) {
            return back()->with('status', $sent);
        }

        $pending = DB::table('senior_unlock_requests')
            ->where('senior_id', $senior->id)
            ->where('status', 'Pending')
            ->exists();

        if ($pending) {
            return back()->with('status', $sent);
        }

        $requestId = DB::table('senior_unlock_requests')->insertGetId([
            'senior_id' => $senior->id,
            'status' => 'Pending',
            'reason' => $request->input('reason'),
            'requested_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Notification::notifyAdminsForRole(
            'system_admin',
            'senior_unlock_request',
            'Unlock request mula sa senior',
            "{$senior->last_name}, {$senior->first_name} ay humihingi ng account unlock.",
            route('admin.system.unlock_requests')
        );

        return back()->with('status', $sent);
    }

    public function login(Request $request)
{
    $request->validate([
        'username' => 'required|string',
        'password' => 'required|string',
    ]);

    // Wrong credentials lock the form itself for a few minutes (Settings > Security).
    if (LoginFormLock::secondsLeft('senior', $request) > 0) {
        return back()->withErrors(['login' => 'Maraming maling subok. Hintayin munang bumukas muli ang login form.']);
    }

    $account = self::findAccount((string) $request->username);

    if (!$account) {
        LoginFormLock::failed('senior', $request);
        return back()->withErrors(['login' => 'Maling username/OSCA ID o password.']);
    }

    $lockout = app(AuthLockoutService::class);
    if ($lockout->isLocked('seniors', $account->id)) {
        return back()->withErrors(['login' => 'Ang account na ito ay naka-lock hanggang matapos ang ' . $lockout->lockoutDurationHours() . ' oras.']);
    }

    if (Hash::check($request->password, $account->password)) {
        return $this->completeLogin($request, $account, $lockout);
    }

    $attempts = $lockout->recordFailure('seniors', $account->id);
    LoginFormLock::failed('senior', $request);
    $maxAttempts = $lockout->maxAttempts();
    $lockoutHours = $lockout->lockoutDurationHours();
    $remaining = max(0, $maxAttempts - $attempts);

    $message = $attempts >= $maxAttempts
        ? "Na-lock ang account matapos ang {$maxAttempts} maling attempts. Maaaring i-unlock ito ng System Admin matapos ang {$lockoutHours} oras."
        : "Maling username/OSCA ID o password. Attempt {$attempts} of {$maxAttempts}. Natitirang attempts: {$remaining}.";

    return back()->withErrors(['login' => $message]);
}


    /**
     * The account for what the senior typed: their username, or their OSCA ID number.
     * The username wins when both could match. An OSCA ID is matched without dashes, spaces,
     * dots or slashes and in any letter case (OSCA IDs are unique in that form).
     */
    public static function findAccount(string $typed): ?Senior
    {
        $typed = trim($typed);
        if ($typed === '') {
            return null;
        }
        $account = Senior::where('username', $typed)->first();
        if ($account) {
            return $account;
        }
        $normalized = strtoupper(preg_replace('/[^a-z0-9]/i', '', $typed));
        if ($normalized === '' || !\Illuminate\Support\Facades\Schema::hasColumn('seniors', 'osca_id_no')) {
            return null;
        }
        $column = "UPPER(REPLACE(REPLACE(REPLACE(REPLACE(osca_id_no, '-', ''), ' ', ''), '.', ''), '/', ''))";
        $matches = Senior::whereNotNull('osca_id_no')->whereRaw("{$column} = ?", [$normalized])
            ->whereNotNull('password')->limit(2)->get();

        // Two records with the same ID (should not happen) are never guessed between.
        return $matches->count() === 1 ? $matches->first() : null;
    }

    private function completeLogin(Request $request, Senior $account, AuthLockoutService $lockout)
    {
        // An archived record (deceased, transferred) keeps its documents but cannot sign in.
        if (!$account->active) {
            return back()->withInput($request->only('username'))->withErrors([
                'archived' => 'You are no longer eligible to use SeniorCare.',
            ]);
        }
        if (!$account->active
            || $account->account_claim_status !== 'active'
            || !in_array($account->status, ['Pending', 'Interview', 'Approved'], true)) {
            return redirect()->route('senior.not_verified')->with([
                'senior_status'   => $account->status,
                'reject_reason'   => $account->reject_reason,
                'reject_stage'    => $account->reject_stage,
                'resubmission_allowed' => (bool) $account->resubmission_allowed,
                'interview_at'    => $account->interview_at,
            ]);
        }

        $lockout->resetAttempts('seniors', $account->id);
        LoginFormLock::clear('senior', $request);

        $middle = !empty($account->middle_name) ? $account->middle_name . ' ' : '';
        $full_name = $account->first_name . ' ' . $middle . $account->last_name;

        $request->session()->regenerate();

        session()->forget([\App\Services\SeniorFamilyAccess::SESSION_KEY, 'family_name', 'family_label']);
        session([
            'senior_id' => $account->id,
            'senior_name' => $full_name,
            'senior_limited_access' => $account->status !== 'Approved',
        ]);
        \App\Services\SeniorDeviceSessions::register($request, (int) $account->id);

        if ($account->status !== 'Approved') {
            return redirect()->route('senior.health_profile')
                ->with('status', 'Your account is awaiting interview or approval. You can complete and update your Health Profile here.');
        }

        return redirect()->route('senior.dashboard')
            ->with('welcome', 'Welcome to SeniorCare E-Services System');
    }

    public function logout(Request $request)
    {
        $family = \App\Services\SeniorFamilyAccess::isFamilySession();
        \App\Services\SeniorDeviceSessions::signOutCurrent($request);
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route($family ? 'family.login.form' : 'senior.login.form')->with('status', 'Nakalogout ka na.');
    }
}
