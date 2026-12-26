<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Federation President') | OSCA SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard-summary-cards.css') }}?v=20261216c">
    <style>
        :root { --fed-width: 260px; --fed-bg: #245e69; --fed-hover: #317481; --fed-text: #e5f2f2; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f3f6f7; color: #172b30; font-family: Arial, Helvetica, sans-serif; font-size: .9rem; }
        .fed-sidebar { position: fixed; inset: 0 auto 0 0; z-index: 1040; display: flex; flex-direction: column; width: var(--fed-width); height: 100vh; height: 100dvh; overflow: hidden; background: var(--fed-bg); color: var(--fed-text); }
        .fed-brand { display: flex; align-items: center; gap: 11px; padding: 18px 16px; border-bottom: 1px solid var(--fed-hover); }
        .fed-brand img { width: 42px; height: 42px; object-fit: contain; border-radius: 50%; }
        .fed-brand-name { margin: 0; color: #fff; font-size: 1rem; font-weight: 800; letter-spacing: .03em; }
        .fed-brand-role { color: #c6e0e2; font-size: .78rem; font-weight: 700; letter-spacing: .06em; }
        .fed-nav { flex: 1 1 auto; min-height: 0; overflow-y: auto; padding: 12px 10px; }
        .fed-link, .fed-nav-group > summary { display: flex; align-items: center; gap: 10px; width: 100%; min-height: 40px; margin-bottom: 4px; padding: 9px 12px; border: 0; border-radius: 5px; background: transparent; color: var(--fed-text); font-size: .87rem; font-weight: 650; text-align: left; text-decoration: none; cursor: pointer; list-style: none; }
        .fed-nav-group > summary::-webkit-details-marker { display: none; }
        .fed-nav-group > summary::marker { content: ""; }
        .fed-link:hover, .fed-nav-group > summary:hover, .fed-nav-group[open] > summary { background: var(--fed-hover); color: #fff; }
        .fed-link.active { background: #3b8995; color: #fff; }
        .fed-link i, .fed-nav-group > summary > i:first-child { width: 18px; text-align: center; }
        .fed-chevron { margin-left: auto; font-size: .75rem; transition: transform .15s ease; }
        .fed-nav-group[open] .fed-chevron { transform: rotate(180deg); }
        .fed-subnav { margin: 1px 0 8px 20px; padding-left: 8px; border-left: 1px solid #317481; }
        .fed-subnav .fed-link { min-height: 36px; padding: 7px 9px; font-size: .81rem; }
        .fed-footer { padding: 14px 16px; border-top: 1px solid var(--fed-hover); }
        .fed-logout { width: 100%; padding: 8px 12px; border: 1px solid var(--os-danger, #b71c1c); border-radius: 5px; background: var(--os-danger, #c62828); color: #fff; font-weight: 700; }
        .fed-logout:hover { background: #a91f1f; color: #fff; }
        .fed-main { min-height: 100vh; margin-left: var(--fed-width); }
        .fed-topbar { position: sticky; top: 0; z-index: 1020; display: flex; justify-content: space-between; align-items: center; min-height: 68px; padding: 12px 26px; border-bottom: 1px solid #d6e0e2; background: #fff; }
        .fed-topbar h1 { margin: 0; font-size: 1.08rem; font-weight: 800; }
        .fed-content { max-width: 1440px; padding: 24px 26px; }
        .fed-backdrop { display: none; }
        @media(max-width: 991.98px) {
            .fed-sidebar { transform: translateX(-100%); transition: transform .2s ease; }
            .fed-sidebar.show { transform: translateX(0); }
            .fed-backdrop.show { position: fixed; inset: 0; z-index: 1030; display: block; border: 0; background: rgba(15,23,42,.45); }
            .fed-main { margin-left: 0; }
            .fed-topbar { padding: 12px 15px; }
            .fed-content { padding: 16px 15px; }
        }
        /* Phones: the title and the bell stay on the first row; the page buttons go on a row under them. */
        @media (max-width: 575.98px) {
            html body :is(header.workspace-banner, header.fed-topbar):has(.osca-page-actions) { flex-wrap: wrap !important; row-gap: 8px; }
            html body :is(header.workspace-banner, header.fed-topbar):has(.osca-page-actions) > :first-child { flex: 1 1 0 !important; }
            html body :is(header.workspace-banner, header.fed-topbar):has(.osca-page-actions) > :last-child { display: contents !important; }
            html body :is(header.workspace-banner, header.fed-topbar) .osca-page-actions { order: 2; flex: 1 1 100%; }
        }
    </style>
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/osca-theme.css') }}?v=20261226a">
</head>
<body>
    @include('admin.federation.partials.sidebar')
    <button type="button" class="fed-backdrop" id="fedBackdrop" aria-label="Close navigation"></button>
    <main class="fed-main">
        <header class="fed-topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-light border d-lg-none" id="fedSidebarToggle" aria-label="Open navigation" aria-expanded="false">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h1>@yield('page_title', 'Federation President Portal')</h1>
                    <small class="text-muted">@yield('page_subtitle', 'Barangay coordination · Federation President')</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap justify-content-end">
                @hasSection('page_actions')
                    <div class="osca-page-actions d-flex align-items-center gap-2 flex-wrap">@yield('page_actions')</div>
                @endif
                @include('partials.admin_notification_bell')
            </div>
        </header>
        <div class="fed-content">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @yield('content')
        </div>
    </main>
    <script>
        (() => {
            const sidebar = document.getElementById('fedSidebar');
            const toggle = document.getElementById('fedSidebarToggle');
            const backdrop = document.getElementById('fedBackdrop');
            if (!sidebar || !toggle || !backdrop) return;
            const closeSidebar = () => {
                sidebar.classList.remove('show');
                backdrop.classList.remove('show');
                toggle.setAttribute('aria-expanded', 'false');
            };
            toggle.addEventListener('click', () => {
                const open = sidebar.classList.toggle('show');
                backdrop.classList.toggle('show', open);
                toggle.setAttribute('aria-expanded', String(open));
            });
            backdrop.addEventListener('click', closeSidebar);
            sidebar.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeSidebar));
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') closeSidebar();
            });
        })();
    </script>
    @include('partials.admin_floating_chat')
    @stack('scripts')
</body>
</html>
