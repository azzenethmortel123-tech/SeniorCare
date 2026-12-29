<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds the OSCA loading screen (spinning logo) to every HTML page, so it shows
 * while a form is being saved or the next page is loading, plus the shared motion styles
 * (soft page changes, cards rising in, button feedback).
 */
class InjectPageLoader
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->ajax() || $request->expectsJson()) {
            return $response;
        }
        if (! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }
        if (! method_exists($response, 'getContent') || $response->headers->has('Content-Disposition')) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content) || $content === '' || str_contains($content, 'osca-loader.js')) {
            return $response;
        }
        $at = strripos($content, '</body>');
        if ($at === false) {
            return $response;
        }

        // The printed slip for the senior is a sheet of paper only: no loader, chat, bell or avatar on it.
        if ($request->routeIs('admin.applications.slip')) {
            return $response;
        }

        // Inside the Reports viewer (?paper=1) the page shows only its printed look on a sheet of paper:
        // no loader, chat, bell or other extras.
        if ($request->boolean('paper')) {
            $file = 'assets/js/osca-paper-view.js';
            $paper = '<script src="'.e((string) parse_url(asset($file), PHP_URL_PATH)).'?v='.(@filemtime(public_path($file)) ?: 1).'" defer></script>';
            $response->setContent(substr($content, 0, $at).$paper.substr($content, $at));

            return $response;
        }

        // Admin pages speak English, senior and public pages Tagalog.
        $lang = $request->is('admin', 'admin/*', 'barangay', 'barangay/*') ? 'en' : 'tl';
        // Same-origin paths, so the page also works behind tunnels and other host names.
        $path = fn (string $file) => (string) parse_url(asset($file), PHP_URL_PATH);
        $script = '<script src="'.e($path('assets/js/osca-loader.js')).'?v=5" data-logo="'
            .e($path('assets/img/osca-logo.png').'?'.parse_url(osca_logo(), PHP_URL_QUERY)).'" data-lang="'.$lang.'" defer></script>';
        // Installable app (PWA): service worker, install button, and the Android APK when it is on the server.
        $apk = is_file(public_path('downloads/osca-seniorcare.apk')) ? $path('downloads/osca-seniorcare.apk').'?v='.filemtime(public_path('downloads/osca-seniorcare.apk')) : '';
        // Push notifications for whoever is signed in (senior or admin account).
        $pushOwner = session('senior_id') ? 'senior:'.session('senior_id')
            : (session('admin_id') && in_array(session('account_source'), ['admins', 'barangay_admin'], true) ? session('account_source').':'.session('admin_id').':'.session('role') : null);
        $push = '';
        if ($pushOwner && \App\Services\WebPush::ready() && ($pushKey = rescue(fn () => \App\Services\WebPush::publicKey(), null, false))) {
            $push = ' data-push-key="'.e($pushKey).'" data-push-owner="'.e($pushOwner).'"'
                .' data-push-subscribe="'.e((string) parse_url(route('push.subscribe'), PHP_URL_PATH)).'"'
                .' data-push-unsubscribe="'.e((string) parse_url(route('push.unsubscribe'), PHP_URL_PATH)).'"'
                .' data-push-token="'.e(csrf_token()).'"';
        }
        // Labels for unlabeled form fields and names for icon-only buttons.
        $script .= '<script src="'.e($path('assets/js/osca-a11y.js')).'?v=1" defer></script>';
        $script .= '<script src="'.e($path('assets/js/osca-pwa.js')).'?v=5" data-sw="'.e($path('sw.js')).'" data-scope="'
            .e(rtrim($path('/'), '/').'/').'" data-apk="'.e($apk).'" data-lang="'.($lang === 'tl' && session('portal_locale') === 'en' ? 'en' : $lang).'"'.$push.' defer></script>';
        // Signed-in admin pages lock after some minutes without activity; the PIN opens them again.
        $idle = session('admin_id') && in_array(session('account_source'), ['admins', 'barangay_admin'], true)
            && ! $request->is('admin/login*', 'admin/locked', 'admin/pin') ? \App\Services\AdminPin::idleMinutes() : 0;
        if ($idle > 0) {
            $script .= '<script src="'.e($path('assets/js/osca-admin-idle.js')).'?v=2" data-minutes="'.$idle.'"'
                .' data-activity="'.e((string) parse_url(route('admin.activity'), PHP_URL_PATH)).'"'
                .' data-unlock="'.e((string) parse_url(route('admin.unlock'), PHP_URL_PATH)).'"'
                .' data-logout="'.e((string) parse_url(route('admin.logout'), PHP_URL_PATH)).'"'
                .' data-login="'.e((string) parse_url(route('admin.login'), PHP_URL_PATH)).'"'
                .' data-token="'.e(csrf_token()).'" data-name="'.e((string) session('full_name', session('admin'))).'" defer></script>';
        }
        // Admin pages: search suggestions while typing.
        if ($request->is('admin', 'admin/*', 'barangay', 'barangay/*', 'head_admin', 'head_admin/*', 'encoder/*')
            && session()->has('role') && ! $request->is('admin/login')) {
            $script .= '<script src="'.e($path('assets/js/osca-search-suggest.js')).'?v=1" data-endpoint="'
                .e((string) parse_url(route('admin.search.seniors'), PHP_URL_PATH)).'" defer></script>';
            // Tables become tidy cards on phones (no sideways scrolling).
            $script .= '<script src="'.e($path('assets/js/osca-mobile-tables.js')).'?v='.(@filemtime(public_path('assets/js/osca-mobile-tables.js')) ?: 5).'" defer></script>';
            // Filter forms refresh only their results while typing (no page reload, no blinking).
            $script .= '<script src="'.e($path('assets/js/osca-live-filter.js')).'?v=1" defer></script>';
            // The small profile box under the avatar at the upper right.
            $profile = \App\Services\AdminProfileCard::current();
            if ($profile) {
                // An Encoder who is also the System Admin (or the reverse) gets a link to switch.
                $switchTo = null;
                if (session('account_source') === 'admins' && in_array(session('role'), ['encoder', 'system_admin'], true)) {
                    $row = \Illuminate\Support\Facades\DB::table('admins')->where('id', session('admin_id'))->first();
                    $roles = $row ? \App\Services\AdminRoles::rolesOf($row) : [];
                    if (count($roles) === 2 && in_array(session('role'), $roles, true)) {
                        $switchTo = [
                            'url' => (string) parse_url(route('admin.switch_role'), PHP_URL_PATH),
                            'label' => 'Switch to ' . \App\Services\AdminRoles::label(current(array_diff($roles, [session('role')]))),
                        ];
                    }
                }
                $script .= '<script src="'.e($path('assets/js/osca-admin-profile.js')).'?v=10" data-profile="'
                    .e(json_encode($profile + [
                        'upload' => (string) parse_url(route('admin.profile.photo.store'), PHP_URL_PATH),
                        'remove' => (string) parse_url(route('admin.profile.photo.destroy'), PHP_URL_PATH),
                        'birthday_url' => \Illuminate\Support\Facades\Schema::hasColumn(session('role') === 'barangay_admin' ? 'barangay_admin_accounts' : 'admins', 'birthdate')
                            ? (string) parse_url(route('admin.profile.birthdate'), PHP_URL_PATH) : null,
                        'pin' => \App\Services\AdminPin::enabled() ? (string) parse_url(route('admin.pin'), PHP_URL_PATH) : null,
                        'switch' => $switchTo,
                        'token' => csrf_token(),
                    ], JSON_UNESCAPED_UNICODE)).'" defer></script>';
            }
            // Every admin page has the notification bell: a page without one gets it, and the profile
            // script puts it next to the avatar at the upper right (it floats there when there is no avatar).
            // Not inside a side-panel preview (?preview=1) or the Messages pop-up (?embed=1): the page around it has its own bell.
            if (! str_contains($content, 'data-osca-bell') && ! $request->boolean('preview') && ! $request->boolean('embed') && ! $request->routeIs('admin.seniors.profile') && ! $request->boolean('frame') && ! $request->is('admin/notifications*') && view()->exists('partials.admin_notification_bell')) {
                $bell = rescue(fn () => view('partials.admin_notification_bell')->render(), '', false);
                if ($bell !== '') {
                    $script = '<div class="osca-bell-float" data-bell-float>'.$bell.'</div>'
                        // If nothing placed it (no avatar or no profile script), it floats at the upper right.
                        .'<script>setTimeout(function(){var b=document.querySelector("[data-bell-float]");if(b&&!b.dataset.bellPlaced)b.classList.add("is-floating");},1500);</script>'
                        .$script;
                }
            }
        }
        // The next page starts loading the moment a link is pressed (Chrome / Edge), so it opens sooner.
        // Downloads, exports, sign-out and "open notification" links are left alone.
        $script .= '<script type="speculationrules">'.json_encode(['prefetch' => [[
            'where' => ['and' => [
                ['href_matches' => '/*'],
                ['not' => ['href_matches' => ['/*logout*', '/*export*', '/*download*', '/*print*', '/*/open*', '/*files*', '/*.pdf', '/*.apk', '/push/*', '/*delete*', '/*switch*']]],
                ['not' => ['selector_matches' => '[download], [data-no-loader], [target="_blank"]']],
            ]],
            'eagerness' => 'conservative',
        ]]], JSON_UNESCAPED_SLASHES).'</script>';
        $content = substr($content, 0, $at).$script.substr($content, $at);

        // Connect early to the places the fonts and icons come from, so text and icons do not change look while loading.
        if (preg_match('/<head[^>]*>/i', $content, $match, PREG_OFFSET_CAPTURE) && !str_contains($content, 'rel="preconnect" href="https://fonts.gstatic.com"')) {
            $headEnd = $match[0][1] + strlen($match[0][0]);
            $content = substr($content, 0, $headEnd)
                .'<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>'
                .'<link rel="preconnect" href="https://fonts.googleapis.com">'
                .'<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
                .substr($content, $headEnd);
        }

        // Smooth page changes and button feedback (assets/css/osca-motion.css), in the head so it applies from the start.
        $head = stripos($content, '</head>');
        if ($head !== false && !str_contains($content, 'osca-motion.css')) {
            $content = substr($content, 0, $head).'<link rel="stylesheet" href="'.e($path('assets/css/osca-motion.css')).'?v=4">'
                // Accessibility floor: visible keyboard focus, finger-sized targets, readable small print.
                .'<link rel="stylesheet" href="'.e($path('assets/css/osca-a11y.css')).'?v=3">'.substr($content, $head);
        }
        // App manifest, phone bar colour and the iPhone home-screen icon.
        $head = stripos($content, '</head>');
        if ($head !== false && !str_contains($content, 'rel="manifest"')) {
            $content = substr($content, 0, $head)
                .'<link rel="manifest" href="'.e($path('manifest.webmanifest')).'">'
                .'<meta name="theme-color" content="#183324">'
                .'<meta name="mobile-web-app-capable" content="yes">'
                .'<meta name="apple-mobile-web-app-capable" content="yes">'
                .'<meta name="apple-mobile-web-app-title" content="OSCA SeniorCare">'
                .'<link rel="apple-touch-icon" href="'.e($path('assets/img/pwa/apple-touch-icon.png')).'">'
                .substr($content, $head);
        }
        $response->setContent($content);
        $response->headers->remove('Content-Length');

        return $response;
    }
}
