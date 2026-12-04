<?php

namespace App\Http\Controllers;

use App\Services\AdminRoles;
use App\Services\AuthLockoutService;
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
        return view('admin.login');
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
            return $back('Incorrect username or password, or the account is inactive.');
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

            return $back($attempts >= $maxAttempts
                ? "The account was locked after {$maxAttempts} failed attempts. The System Admin can unlock it, or it unlocks after {$lockout->lockoutDurationHours()} hour(s)."
                : "Incorrect credentials. Attempt {$attempts} of {$maxAttempts}. Attempts left: {$remaining}.");
        }

        if ($lockout->isLocked($match['table'], $match['row']->id)) {
            return $back('This account is locked for ' . $lockout->lockoutDurationHours() . ' hour(s).');
        }
        $lockout->resetAttempts($match['table'], $match['row']->id);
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
