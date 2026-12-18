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

        if (!$senior
            || $senior->account_claim_status !== 'active'
            || !in_array($senior->status, ['Pending', 'Interview', 'Approved'], true)) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('senior.login.form');
        }

        // Signed out from Account Settings on another device.
        if (!\App\Services\SeniorDeviceSessions::touch($request, (int) $seniorId)) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('senior.login.form')->with('status', 'Na-sign out ang device na ito mula sa ibang device. Mag-sign in ulit kung ikaw ito.');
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
