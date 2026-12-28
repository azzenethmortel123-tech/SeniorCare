<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureSeniorLoggedIn
{
    public function handle(Request $request, Closure $next): Response
    {
        $seniorId = session('senior_id');
        $senior = $seniorId ? DB::table('seniors')
            ->where('id', $seniorId)
            ->where('active', 1)
            ->first(['status', 'account_claim_status']) : null;

        // A family member signs in for an Approved senior, who may have no online account of their own.
        $family = \App\Services\SeniorFamilyAccess::isFamilySession();
        if ($family && (!$senior || $senior->status !== 'Approved' || !\App\Services\SeniorFamilyAccess::stillAllowed((int) $seniorId))) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('family.login.form')->with('status', 'Natapos ang iyong pag-sign in bilang kapamilya. Mag-sign in ulit kung may access ka pa.');
        }

        if (!$senior
            || (!$family && $senior->account_claim_status !== 'active')
            || !in_array($senior->status, ['Pending', 'Interview', 'Approved'], true)) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('senior.login.form');
        }

        // Signed out from Account Settings on another device.
        if (!\App\Services\SeniorDeviceSessions::touch($request, (int) $seniorId)) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route($family ? 'family.login.form' : 'senior.login.form')->with('status', 'Na-sign out ang device na ito mula sa ibang device. Mag-sign in ulit kung ikaw ito.');
        }

        // Account settings, contact details and saved representatives stay with the senior.
        if ($family && \App\Services\SeniorFamilyAccess::blocked($request)) {
            return redirect()->route('senior.dashboard')->with('warning', __('Only the senior can change this part of the account.'));
        }

        $limitedAccess = $senior->status !== 'Approved';
        session(['senior_limited_access' => $limitedAccess]);

        if ($limitedAccess && !$request->routeIs('senior.health_profile*')) {
            return redirect()->route('senior.health_profile');
        }

        // Signed-in pages are not kept by the browser: Back after signing out cannot show them.
        return NoStore::apply($next($request));
    }
}
