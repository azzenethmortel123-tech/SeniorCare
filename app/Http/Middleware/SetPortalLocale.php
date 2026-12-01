<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Language of the senior portal. Seniors choose English or Tagalog in the sidebar (Tagalog by default);
 * admin pages are written in English and are not affected.
 */
class SetPortalLocale
{
    public const LOCALES = ['tl' => 'Tagalog', 'en' => 'English'];

    public function handle(Request $request, Closure $next): Response
    {
        // Admin pages (signed-in admin, or any /admin, /barangay, /staff… page) always stay English,
        // including dates such as "2 hours ago".
        $isAdmin = $request->is('admin', 'admin/*', 'barangay', 'barangay/*', 'staff', 'staff/*', 'head_admin', 'head_admin/*', 'encoder/*')
            || ($request->session()->has('role') && !$request->is('senior', 'senior/*'));
        $locale = $isAdmin ? 'en' : $request->session()->get('portal_locale', 'tl');
        app()->setLocale(array_key_exists($locale, self::LOCALES) ? $locale : 'tl');

        return $next($request);
    }
}
