<?php

namespace App\Http\Controllers;

use App\Services\AuthLockoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Models\Senior;
use App\Models\Notification;
use App\Mail\SeniorTemporaryPasswordMail;

class SeniorLoginController extends Controller
{
    public function showLoginForm()
    {
        return view('senior.login');
    }

    public function showForgotPasswordForm()
    {
        return view('senior.forgot_password');
    }

    public function sendForgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $senior = Senior::where('email', $request->email)
            ->where('account_claim_status', 'active')
            ->first();

        if ($senior) {
            $temporaryPassword = Str::random(12);
            $previousPassword = $senior->password;
            $senior->password = Hash::make($temporaryPassword);
            $senior->save();

            \App\Services\SmsService::toSenior($senior, 'temporary_password', ['password' => $temporaryPassword]);
            try {
                Mail::to($senior->email)->send(new SeniorTemporaryPasswordMail($senior, $temporaryPassword));
            } catch (\Throwable $exception) {
                $senior->password = $previousPassword;
                $senior->save();

                report($exception);
                return back()->withErrors([
                    'email' => 'Hindi naipadala ang email. Pakisubukan muli o makipag-ugnayan sa OSCA office.',
                ])->withInput();
            }
        }

        return redirect()->route('senior.login.form')->with(
            'status',
            'Kung may account na gumagamit ng email na iyon, ipinadala na roon ang temporary password.'
        );
    }

    public function requestUnlock(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:255',
            'reason' => 'nullable|string|max:500',
        ]);

        $senior = Senior::where('username', $request->username)
            ->where('account_claim_status', 'active')
            ->first();
        if (!$senior) {
            return back()->withErrors(['unlock' => 'Hindi nahanap ang senior account.'])->withInput();
        }

        $lockout = app(AuthLockoutService::class);
        if (!$lockout->isLocked('seniors', $senior->id)) {
            return back()->withErrors(['unlock' => 'Ang account na ito ay hindi kasalukuyang naka-lock.'])->withInput();
        }

        $pending = DB::table('senior_unlock_requests')
            ->where('senior_id', $senior->id)
            ->where('status', 'Pending')
            ->exists();

        if ($pending) {
            return back()->with('status', 'May pending unlock request na ang account na ito. Hintayin ang review ng System Admin.');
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

        return back()->with('status', 'Naipadala na ang unlock request. Susuriin ito ng System Admin.');
    }

    public function login(Request $request)
{
    $request->validate([
        'username' => 'required|string',
        'password' => 'required|string',
    ]);

    $account = Senior::where('username', $request->username)->first();

    if (!$account) {
        return back()->withErrors(['login' => 'Maling username o password.']);
    }

    $lockout = app(AuthLockoutService::class);
    if ($lockout->isLocked('seniors', $account->id)) {
        return back()->withErrors(['login' => 'Ang account na ito ay naka-lock hanggang matapos ang ' . $lockout->lockoutDurationHours() . ' oras.']);
    }

    if (Hash::check($request->password, $account->password)) {
        return $this->completeLogin($request, $account, $lockout);
    }

    $attempts = $lockout->recordFailure('seniors', $account->id);
    $maxAttempts = $lockout->maxAttempts();
    $lockoutHours = $lockout->lockoutDurationHours();
    $remaining = max(0, $maxAttempts - $attempts);

    $message = $attempts >= $maxAttempts
        ? "Na-lock ang account matapos ang {$maxAttempts} maling attempts. Maaaring i-unlock ito ng System Admin matapos ang {$lockoutHours} oras."
        : "Maling username o password. Attempt {$attempts} of {$maxAttempts}. Natitirang attempts: {$remaining}.";

    return back()->withErrors(['login' => $message]);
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

        $middle = !empty($account->middle_name) ? $account->middle_name . ' ' : '';
        $full_name = $account->first_name . ' ' . $middle . $account->last_name;

        $request->session()->regenerate();

        session([
            'senior_id' => $account->id,
            'senior_name' => $full_name,
            'senior_limited_access' => $account->status !== 'Approved',
        ]);

        if ($account->status !== 'Approved') {
            return redirect()->route('senior.health_profile')
                ->with('status', 'Your account is awaiting interview or approval. You can complete and update your Health Profile here.');
        }

        return redirect()->route('senior.dashboard')
            ->with('welcome', 'Welcome to SeniorCare E-Services System');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('senior.login.form')->with('status', 'Nakalogout ka na.');
    }
}
