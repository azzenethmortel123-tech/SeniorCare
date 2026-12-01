<?php

namespace App\Http\Controllers;

use App\Services\AuthLockoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminAuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'role'     => 'required|string|in:head_admin,encoder,staff,barangay_admin,system_admin,mswdo_president,federation_president,lgu_admin,treasurer,support_agent',
            'barangay' => 'nullable|string'
        ]);

        $username = trim($request->input('username'));
        $password = $request->input('password');
        $role     = $request->input('role');
        $lockout = app(AuthLockoutService::class);

        // Office and president accounts are stored in admins; barangay-appointed accounts remain separate.
        if (\in_array($role, ['head_admin', 'encoder', 'staff', 'system_admin', 'mswdo_president', 'federation_president', 'lgu_admin', 'treasurer', 'support_agent'], true)) {
            $admin = DB::table('admins')
                ->where('username', $username)
                ->where('role', $role)
                ->where(function ($q) {
                    $q->whereNull('active')->orWhere('active', 1);
                })
                ->first();

            if ($admin) {
                if ($lockout->isLocked('admins', $admin->id)) {
                    return back()->withErrors(['login' => 'This account is locked for ' . $lockout->lockoutDurationHours() . ' hour(s).'])
                        ->withInput($request->except('password'));
                }

                if ($admin && Hash::check($password, $admin->password)) {
                    $lockout->resetAttempts('admins', $admin->id);

                    $request->session()->regenerate();

                    session([
                        'admin'     => $admin->username,
                        'admin_id'  => $admin->id,
                        'account_source' => 'admins',
                        'role'      => $role,
                        'full_name' => $admin->full_name ?? $admin->username,
                        'barangay_id' => null,
                        'brgy_staff_name' => null,
                    ]);

                    return match ($role) {
                        'head_admin' => redirect()->route('admin.head.dashboard'),
                        'federation_president' => redirect()->route('admin.federation.dashboard'),
                        'encoder' => redirect()->route('admin.encoder.dashboard'),
                        'staff' => redirect()->route('staff.dashboard'),
                        'system_admin' => redirect()->route('admin.system.dashboard'),
                        'mswdo_president' => redirect()->route('admin.mswdo.reports'),
                        'lgu_admin' => redirect()->route('admin.lgu.rosters'),
                        'treasurer' => redirect()->route('admin.treasurer.index'),
                        'support_agent' => redirect()->route('admin.support.index'),
                    };
                }

                $attempts = $lockout->recordFailure('admins', $admin->id);
                $maxAttempts = $lockout->maxAttempts();
                $lockoutHours = $lockout->lockoutDurationHours();
                $remaining = max(0, $maxAttempts - $attempts);

                $message = $attempts >= $maxAttempts
                    ? "Na-lock ang account matapos ang {$maxAttempts} maling attempts. Maaaring i-unlock ito ng System Admin matapos ang {$lockoutHours} oras."
                    : "Maling kredensyal. Attempt {$attempts} of {$maxAttempts}. Natitirang attempts: {$remaining}.";

                return back()->withErrors(['login' => $message])
                    ->withInput($request->except('password'));
            }
        }

        $admin = DB::table('barangay_admin_accounts')
            ->where('username', $username)
            ->where('role', $role)
            ->where('status', 'Active')
            ->whereNull('archived_at')
            ->first();

        if ($admin) {
            if ($lockout->isLocked('barangay_admin_accounts', $admin->id)) {
                return back()->withErrors(['login' => 'This account is locked for ' . $lockout->lockoutDurationHours() . ' hour(s).'])
                    ->withInput($request->except('password'));
            }

            if (Hash::check($password, $admin->password)) {
                $lockout->resetAttempts('barangay_admin_accounts', $admin->id);

                $request->session()->regenerate();

                session([
                    'admin'           => $admin->username,
                    'admin_id'        => $admin->id,
                    'account_source'  => 'barangay_admin',
                    'role'            => $admin->role,
                    'barangay_id'     => $admin->barangay_id,
                    'brgy_staff_name' => $admin->brgy_staff_name,
                    'full_name'       => $admin->brgy_staff_name,
                ]);

                return match ($admin->role) {
                    'head_admin' => redirect()->route('admin.head.dashboard'),
                    'encoder' => redirect()->route('admin.encoder.dashboard'),
                    'staff' => redirect()->route('staff.dashboard'),
                    'system_admin' => redirect()->route('admin.system.dashboard'),
                    'mswdo_president' => redirect()->route('admin.mswdo.reports'),
                    'federation_president' => redirect()->route('admin.federation.dashboard'),
                    default => redirect()->route('barangay.dashboard'),
                };
            }

            $attempts = $lockout->recordFailure('barangay_admin_accounts', $admin->id);
            $maxAttempts = $lockout->maxAttempts();
            $lockoutHours = $lockout->lockoutDurationHours();
            $remaining = max(0, $maxAttempts - $attempts);

            $message = $attempts >= $maxAttempts
                ? "Na-lock ang account matapos ang {$maxAttempts} maling login attempt. Maaaring i-unlock ito ng System Admin matapos ang {$lockoutHours} oras."
                : "Maling kredensyal. Attempt {$attempts} of {$maxAttempts}. Natitirang attempts: {$remaining}.";

            return back()->withErrors(['login' => $message])
                ->withInput($request->except('password'));
        }

        return back()->withErrors(['login' => 'Incorrect username or password, or the account is inactive.'])
            ->withInput($request->except('password'));
    }

    public function logout(Request $request)
    {
        $request->session()->flush();
        return redirect()->route('admin.login')->with('status', 'You have been signed out.');
    }
}
