<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $currentRole = session('role');

        if (!$currentRole) {
            return redirect()->route('admin.login')
                ->withErrors(['login' => 'Please sign in first.']);
        }

        $adminId = session('admin_id');
        $accountIsActive = false;
        $barangayId = null;

        if (session('account_source') === 'barangay_admin' || $currentRole === 'barangay_admin') {
            $account = $adminId ? DB::table('barangay_admin_accounts')
                ->where('id', $adminId)
                ->where('role', $currentRole)
                ->where('status', 'Active')
                ->whereNull('archived_at')
                ->first(['barangay_id']) : null;
            $accountIsActive = $account !== null;
            $barangayId = $account->barangay_id ?? null;
        } else {
            $accountIsActive = $adminId && DB::table('admins')
                ->where('id', $adminId)
                ->where('role', $currentRole)
                ->where(function ($query) {
                    $query->whereNull('active')->orWhere('active', 1);
                })
                ->exists();
        }

        if ($accountIsActive && $currentRole === 'barangay_admin') {
            if (!$barangayId) {
                abort(403, 'This account is not assigned to a Barangay.');
            }

            $request->session()->put('barangay_id', (int) $barangayId);
        }

        if (!$accountIsActive) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')
                ->withErrors(['login' => 'Your session expired or the account was deactivated. Please sign in again.']);
        }

        $roleMatches = \in_array($currentRole, $roles, true);

        if (!empty($roles) && !$roleMatches) {
            abort(403, 'You do not have access to this page.');
        }

        // Signed-in pages are not kept by the browser: Back after signing out cannot show them.
        return NoStore::apply($next($request));
    }
}
