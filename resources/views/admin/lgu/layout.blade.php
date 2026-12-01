<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'LGU Portal') | OSCA SeniorCare</title>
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
    <link rel="stylesheet" href="{{ asset('assets/css/osca-theme.css') }}">
</head>
<body>
    <aside class="mswdo-sidebar" id="mswdoSidebar">
        <div class="d-flex align-items-center gap-2 mb-4">
            <img src="{{ asset('assets/img/osca-logo.png') }}" alt="OSCA SeniorCare logo" width="40" height="40">
            <div class="mswdo-brand">
                <div class="fw-bold">SENIORCARE</div>
                <small class="text-white-50">LGU BANSUD</small>
            </div>
        </div>
        <nav class="mswdo-nav" aria-label="LGU navigation">
            {{-- Same sidebar classes as the MSWDO portal, so the shared theme applies. --}}
            <details class="mswdo-nav-group" {{ request()->routeIs('admin.lgu.masterlists*') ? 'open' : '' }}>
                <summary><i class="bi bi-list-check"></i> Senior Records <i class="bi bi-chevron-down mswdo-nav-chevron"></i></summary>
                <div class="mswdo-nav-links">
                    <a class="{{ request()->routeIs('admin.lgu.masterlists*') ? 'active' : '' }}" href="{{ route('admin.lgu.masterlists') }}">
                        <i class="bi bi-inbox-fill"></i> Senior Masterlists
                    </a>
                </div>
            </details>
            <details class="mswdo-nav-group" {{ request()->routeIs('admin.lgu.rosters*', 'admin.lgu.pension_reports*', 'admin.lgu.payouts*') ? 'open' : '' }}>
                <summary><i class="bi bi-cash-stack"></i> Social Pension <i class="bi bi-chevron-down mswdo-nav-chevron"></i></summary>
                <div class="mswdo-nav-links">
                    <a class="{{ request()->routeIs('admin.lgu.rosters*') ? 'active' : '' }}" href="{{ route('admin.lgu.rosters') }}">
                        <i class="bi bi-people-fill"></i> Pension Roster
                    </a>
                    <a class="{{ request()->routeIs('admin.lgu.payouts*') ? 'active' : '' }}" href="{{ route('admin.lgu.payouts') }}">
                        <i class="bi bi-calendar-check-fill"></i> Payout Schedule
                    </a>
                    <a class="{{ request()->routeIs('admin.lgu.pension_reports*') ? 'active' : '' }}" href="{{ route('admin.lgu.pension_reports') }}">
                        <i class="bi bi-file-earmark-bar-graph-fill"></i> Pension Reports
                    </a>
                </div>
            </details>
            @if(\Illuminate\Support\Facades\Route::has('admin.lgu.osca_reports'))
            <details class="mswdo-nav-group" {{ request()->routeIs('admin.lgu.osca_reports*') ? 'open' : '' }}>
                <summary><i class="bi bi-briefcase-fill"></i> Office Reports <i class="bi bi-chevron-down mswdo-nav-chevron"></i></summary>
                <div class="mswdo-nav-links">
                    <a class="{{ request()->routeIs('admin.lgu.osca_reports*') ? 'active' : '' }}" href="{{ route('admin.lgu.osca_reports') }}">
                        <i class="bi bi-inbox"></i> Reports from OSCA
                    </a>
                </div>
            </details>
            @endif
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
                    <h1 class="h5 fw-bold mb-0">@yield('page_title', 'LGU Portal')</h1>
                    <small class="text-muted">LGU Bansud Portal</small>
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
