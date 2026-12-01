<?php

namespace App\Http\Middleware;

use App\Services\SystemSettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * When maintenance mode is enabled, only System Admin routes remain available.
 */
class CheckMaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!SystemSettingsService::isMaintenanceMode()) {
            return $next($request);
        }

        if (session('role') === 'system_admin') {
            return $next($request);
        }

        if ($request->routeIs('admin.system.*') || $request->routeIs('admin.login') || $request->routeIs('senior.login*')) {
            return $next($request);
        }

        return response()->view('maintenance', [
            'message' => SystemSettingsService::maintenanceMessage(),
        ], 503);
    }
}
