<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public pages (landing, login, register): someone who is still signed in goes back to their own
 * dashboard, like Facebook. They see these pages again only after signing out.
 */
class RedirectIfSignedIn
{
    public const ADMIN_HOME = \App\Services\AdminRoles::HOME;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && !$request->expectsJson()) {
            $route = self::ADMIN_HOME[(string) session('role')] ?? (session('senior_id') ? 'senior.dashboard' : null);
            if ($route) {
                // The portal checks the account again: a deactivated or archived one is signed out there.
                return NoStore::apply(redirect()->route($route));
            }
        }

        // Not kept in the browser cache, so the Back button asks the server again and lands on the dashboard.
        return NoStore::apply($next($request));
    }
}
