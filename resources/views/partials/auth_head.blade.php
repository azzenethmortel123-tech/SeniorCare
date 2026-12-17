{{-- Shared <head> parts of the auth pages: icon, fonts and the auth stylesheet. --}}
<link rel="icon" type="image/png" href="{{ osca_logo() }}">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/css/osca-auth.css') }}?v=20261216c">
{{-- The same photo as the home page (the one the System Admin uploaded). --}}
<style>body { background-image: linear-gradient(rgba(18, 39, 27, .55), rgba(18, 39, 27, .55)), url('{{ \App\Services\SystemSettingsService::landingHeroUrl() }}'); }</style>
{{-- Inside the login pop-up of the public pages: the card only, no page background. Register opens as its own page. --}}
<script>
    (function () {
        if (window.top === window.self) return;
        var parentHasPopup = false;
        try { parentHasPopup = !!window.top.document.getElementById('oscaLoginModal'); } catch (e) {}
        if (!parentHasPopup) return;
        if (/\/register/.test(location.pathname)) { window.top.location.href = location.href; return; }
        document.documentElement.classList.add('in-modal');
    })();
</script>
<style>
    html.in-modal, html.in-modal body { background: transparent !important; }
    html.in-modal body { display: block; min-height: 0; padding: 0; }
    html.in-modal .lc-card { width: 100%; border: 0; border-radius: 0; box-shadow: none; }
    html.in-modal .lc-brand { pointer-events: none; }
    html.in-modal .lc-home.is-site-home, html.in-modal .sc-help-fab, html.in-modal .sc-guide { display: none !important; }
    @media (max-width: 560px) { html.in-modal .lc-card { padding: 24px 20px; } }
</style>
