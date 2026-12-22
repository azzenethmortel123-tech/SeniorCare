<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin.role' => \App\Http\Middleware\EnsureAdminRole::class,
            'senior.auth' => \App\Http\Middleware\EnsureSeniorLoggedIn::class,
            // Landing, login and register: a signed-in user goes back to their dashboard.
            'portal.guest' => \App\Http\Middleware\RedirectIfSignedIn::class,
        ]);

        // Global: shows the maintenance page to everyone except a logged-in
        // System Admin whenever Settings & Maintenance has it switched on.
        $middleware->web(append: [
            \App\Http\Middleware\CheckMaintenanceMode::class,
            \App\Http\Middleware\SetPortalLocale::class,
            // Spinning OSCA logo while a form saves or the next page loads.
            \App\Http\Middleware\InjectPageLoader::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'claim_otp']);

        // A lock or PIN page left open until the session ended (or after signing out in another tab) sends an old
        // form token. Instead of the bare "419 Page Expired", the admin goes back to sign in or to the lock screen.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()
                || ! $request->is('admin/unlock', 'admin/login', 'admin/login/pin', 'admin/pin')) {
                return null;
            }
            if (! session('admin_id')) {
                return redirect()->route('admin.login')->withErrors(['login' => 'Your session ended. Sign in again.']);
            }

            return redirect()->route($request->is('admin/unlock') ? 'admin.locked' : ($request->is('admin/pin') ? 'admin.pin' : 'admin.login'))
                ->withErrors(['session' => 'The page was open too long. Please try again.']);
        });
    })->create();
