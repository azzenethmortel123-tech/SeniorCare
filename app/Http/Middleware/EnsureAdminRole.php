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
        $deviceSessions = app(\App\Services\AdminDeviceSessions::class);
        $hasSession = $request->hasSession();
        $restoreCookie = $hasSession && !$request->session()->has('admin_id')
            ? $deviceSessions->restore($request)
            : null;
        $withRestoreCookie = function (Response $response) use ($restoreCookie): Response {
            if ($restoreCookie) {
                $response->headers->setCookie($restoreCookie);
            }

            return $response;
        };
        $currentRole = session('role');

        if (!$currentRole) {
            return $withRestoreCookie(redirect()->route('admin.login')
                ->withErrors(['login' => 'Please sign in first.']));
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
            $activeAdmin = fn () => DB::table('admins')
                ->where('id', $adminId)
                ->where(function ($query) {
                    $query->whereNull('active')->orWhere('active', 1);
                });
            $accountIsActive = $adminId && (
                $activeAdmin()->where('role', $currentRole)->exists()
                // Or signed in as the second role the account may switch to (Encoder <-> System Admin).
                || (\Illuminate\Support\Facades\Schema::hasColumn('admins', 'switch_role')
                    && $activeAdmin()->where('switch_role', $currentRole)->exists())
            );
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

            return $withRestoreCookie(redirect()->route('admin.login')
                ->withErrors(['login' => 'Your session expired or the account was deactivated. Please sign in again.']));
        }

        $device = $hasSession ? $deviceSessions->syncCurrent($request) : null;
        if ($device && $device->revoked_at) {
            $deviceCookie = $deviceSessions->signOutCurrent($request);
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $withRestoreCookie(redirect()->route('admin.login')
                ->withErrors(['login' => 'This device was signed out from another session. Please sign in again.'])
                ->withCookie($deviceCookie));
        }

        $roleMatches = \in_array($currentRole, $roles, true);

        if (!empty($roles) && !$roleMatches) {
            abort(403, 'You do not have access to this page.');
        }

        // Idle lock: after some minutes without activity (Settings > Security), the PIN opens the pages again.
        $background = $request->ajax() || $request->expectsJson();
        if (\App\Services\AdminPin::isLocked()) {
            if ($background) {
                return response()->json(['locked' => true, 'message' => 'The screen is locked. Type your PIN.'], 423);
            }
            // A page inside a frame (Messages, previews) shows a short note, not a second lock screen; the main page
            // locks too and loads the frame again after the PIN.
            if ($request->headers->get('Sec-Fetch-Dest') === 'iframe' || $request->query('embed')) {
                return response('<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>'
                    .'<body style="margin:0;display:grid;place-items:center;min-height:100vh;font:600 .95rem/1.4 system-ui,sans-serif;color:#225026;background:#fffdf7">'
                    .'<p data-osca-locked style="margin:16px;text-align:center">The screen is locked. Type your PIN on the main page.</p>'
                    ."<script>try{localStorage.setItem('osca_admin_locked','1')}catch(e){}</script></body></html>", 423)
                    ->header('Content-Type', 'text/html; charset=UTF-8');
            }
            if ($request->isMethod('GET')) {
                $request->session()->put('admin_locked_from', $request->fullUrl());
            }

            return redirect()->route('admin.locked');
        }
        // Opening a page or sending a form is activity; background requests are not (the page itself reports typing and clicks).
        if (!$background) {
            \App\Services\AdminPin::touch();
            // Use of the system outside office hours is noted (once an hour) for the System Admin.
            \App\Services\OfficeHours::recordUse($request);
        }

        // An action the System Admin turned off for this role (Settings > Permissions).
        if ($denied = \App\Services\RolePermissions::deny($request)) {
            return $withRestoreCookie(NoStore::apply($denied));
        }

        // Signed-in pages are not kept by the browser: Back after signing out cannot show them.
        return $withRestoreCookie(NoStore::apply($next($request)));
    }
}
