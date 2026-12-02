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
    })->create();
