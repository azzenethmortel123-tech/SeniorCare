<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'MSWDO Portal') | OSCA SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { margin: 0; background: #f4f6f9; color: #0f172a; font-family: Arial, Helvetica, sans-serif; }
        .mswdo-sidebar { position: fixed; inset: 0 auto 0 0; z-index: 1040; display: flex; flex-direction: column; width: 250px; padding: 22px 16px 16px; background: #b8d7bf; color: #244b30; box-shadow: 2px 0 12px rgba(15, 45, 25, .1); }
        .mswdo-brand { flex: 0 0 auto; }
        .mswdo-brand small { color: #45694d !important; }
        .mswdo-nav { flex: 1 1 auto; min-height: 0; margin: 0 -4px; padding: 4px; overflow-y: auto; }
        .mswdo-nav-group { margin-bottom: 5px; }
        .mswdo-nav-group > summary { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 6px; color: #31583a; cursor: pointer; font-size: .72rem; font-weight: 800; letter-spacing: .06em; list-style: none; text-transform: uppercase; }
        .mswdo-nav-group > summary::-webkit-details-marker { display: none; }
        .mswdo-nav-group > summary::marker { content: ""; }
        .mswdo-nav-group > summary:hover, .mswdo-nav-group[open] > summary { background: #83b98e; color: #183d24; }
        .mswdo-nav-chevron { margin-left: auto; font-size: .72rem; transition: transform .15s ease; }
        .mswdo-nav-group[open] .mswdo-nav-chevron { transform: rotate(180deg); }
        .mswdo-nav-links { display: flex; flex-direction: column; gap: 3px; margin: 2px 0 8px 20px; padding-left: 8px; border-left: 1px solid rgba(36,75,48,.25); }
        .mswdo-sidebar .mswdo-nav-links a { display: flex; align-items: center; gap: 9px; min-height: 38px; padding: 8px 10px; border-radius: 5px; color: #31583a; font-size: .85rem; font-weight: 650; text-decoration: none; }
        .mswdo-sidebar .mswdo-nav-links a.active, .mswdo-sidebar .mswdo-nav-links a:hover { background: #315f3b; color: #fff; }
        .mswdo-sidebar .mswdo-nav-links a i { width: 17px; text-align: center; }
        .mswdo-logout { flex: 0 0 auto; border-color: #b71c1c; background: #c62828; color: #fff; }
        .mswdo-logout:hover { border-color: #a91f1f; background: #a91f1f; color: #fff; }
        .mswdo-main { margin-left: 250px; min-height: 100vh; }
        .mswdo-topbar { display: flex; justify-content: space-between; align-items: center; padding: 16px 28px; background: #fff; border-bottom: 1px solid #cbd5e1; }
        .mswdo-content { padding: 24px 28px; }
        .mswdo-sidebar-backdrop { display: none; }
        @media (max-width: 991.98px) {
            .mswdo-sidebar { transform: translateX(-100%); transition: transform .2s ease; }
            .mswdo-sidebar.show { transform: translateX(0); }
            .mswdo-sidebar-backdrop.show { position: fixed; inset: 0; z-index: 1030; display: block; background: rgba(15,23,42,.45); }
            .mswdo-main { margin-left: 0; }
            .mswdo-content { padding: 16px; }
            .mswdo-topbar { padding: 14px 16px; }
        }
    </style>
    @yield('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/osca-theme.css') }}?v=20261205">
</head>
<body>
    <aside class="mswdo-sidebar" id="mswdoSidebar">
        <div class="d-flex align-items-center gap-2 mb-4">
            <img src="{{ osca_logo() }}" alt="OSCA SeniorCare logo" width="40" height="40">
            <div class="mswdo-brand">
                <div class="fw-bold">SENIORCARE</div>
                <small class="text-white-50">MSWDO PRESIDENT</small>
            </div>
        </div>
        <nav class="mswdo-nav" aria-label="MSWDO navigation">
            @php
                $mswdoReportsActive = request()->routeIs('admin.mswdo.reports*');
                $mswdoCatalogActive = request()->routeIs('admin.mswdo.programs*');
                $mswdoProgramsActive = request()->routeIs('admin.mswdo.programs*', 'admin.mswdo.outcomes*', 'admin.mswdo.payouts*');
                $mswdoUpdatesActive = request()->routeIs('admin.mswdo.updates*', 'admin.mswdo.announcements*');
            @endphp
            @php $mswdoRecordsActive = request()->routeIs('admin.mswdo.seniors*', 'admin.mswdo.masterlists*'); @endphp
            <details class="mswdo-nav-group" {{ $mswdoRecordsActive ? 'open' : '' }}>
                <summary><i class="bi bi-people-fill"></i> Senior Records <i class="bi bi-chevron-down mswdo-nav-chevron"></i></summary>
                <div class="mswdo-nav-links">
                    <a class="{{ request()->routeIs('admin.mswdo.seniors*') ? 'active' : '' }}" href="{{ route('admin.mswdo.seniors') }}">
                        <i class="bi bi-person-lines-fill"></i> Senior Records
                    </a>
                    <a class="{{ request()->routeIs('admin.mswdo.masterlists*') ? 'active' : '' }}" href="{{ route('admin.mswdo.masterlists') }}">
                        <i class="bi bi-list-check"></i> Masterlists
                    </a>
                </div>
            </details>
            <details class="mswdo-nav-group" {{ $mswdoReportsActive ? 'open' : '' }}>
                <summary><i class="bi bi-clipboard-data"></i> Reports <i class="bi bi-chevron-down mswdo-nav-chevron"></i></summary>
                <div class="mswdo-nav-links">
                    <a class="{{ $mswdoReportsActive ? 'active' : '' }}" href="{{ route('admin.mswdo.reports') }}">
                        <i class="bi bi-inbox-fill"></i> Senior List Reports
                    </a>
                </div>
            </details>
            <details class="mswdo-nav-group" {{ $mswdoProgramsActive ? 'open' : '' }}>
                <summary><i class="bi bi-grid-fill"></i> Programs &amp; Services <i class="bi bi-chevron-down mswdo-nav-chevron"></i></summary>
                <div class="mswdo-nav-links">
                    <a class="{{ $mswdoCatalogActive ? 'active' : '' }}" href="{{ route('admin.mswdo.programs') }}">
                        <i class="bi bi-eye-fill"></i> Program Catalog
                    </a>
                    <a class="{{ request()->routeIs('admin.mswdo.outcomes*') ? 'active' : '' }}" href="{{ route('admin.mswdo.outcomes') }}">
                        <i class="bi bi-bar-chart-line-fill"></i> Program Outcomes
                    </a>
                    <a href="{{ route('admin.forms.library') }}">
                        <i class="bi bi-printer-fill"></i> Forms Library
                    </a>
                    @if(\Illuminate\Support\Facades\Route::has('admin.mswdo.payouts'))
                    <a class="{{ request()->routeIs('admin.mswdo.payouts*') ? 'active' : '' }}" href="{{ route('admin.mswdo.payouts') }}">
                        <i class="bi bi-calendar-check-fill"></i> Pension Payout Schedule
                    </a>
                    @endif
                </div>
            </details>
            <details class="mswdo-nav-group" {{ $mswdoUpdatesActive ? 'open' : '' }}>
                <summary><i class="bi bi-megaphone-fill"></i> Events &amp; Updates <i class="bi bi-chevron-down mswdo-nav-chevron"></i></summary>
                <div class="mswdo-nav-links">
                    <a class="{{ request()->routeIs('admin.mswdo.updates*') ? 'active' : '' }}" href="{{ route('admin.mswdo.updates') }}">
                        <i class="bi bi-calendar-event-fill"></i> Events &amp; Announcements
                    </a>
                    <a class="{{ request()->routeIs('admin.mswdo.announcements*') ? 'active' : '' }}" href="{{ route('admin.mswdo.announcements') }}">
                        <i class="bi bi-megaphone-fill"></i> Announcements
                    </a>
                </div>
            </details>
        </nav>
        <form action="{{ route('admin.logout') }}" method="POST" class="mt-3">
            @csrf
            <button class="btn btn-outline-secondary btn-sm w-100 mswdo-logout" type="submit"><i class="bi bi-box-arrow-right me-1"></i> Sign Out</button>
        </form>
    </aside>
    <main class="mswdo-main">
        <header class="mswdo-topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-light border d-lg-none" id="mswdoSidebarToggle" aria-label="Open navigation" aria-expanded="false">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h1 class="h5 fw-bold mb-0">@yield('page_title', $__env->yieldContent('title', 'MSWDO Portal'))</h1>
                    <small class="text-muted">MSWDO President Portal</small>
                </div>
            </div>
            @include('partials.admin_notification_bell')
        </header>
        <div class="mswdo-content">
            @yield('content')
        </div>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@include('partials.admin_mobile_nav')
@include('partials.confirm-modal')
</body>
</html>
