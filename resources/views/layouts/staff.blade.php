<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Staff Portal') - OSCA SeniorCare</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/mobile-responsive.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard-summary-cards.css') }}">

    <style>
        :root {
            --primary-green: #2f6b38;
            --sidebar-green: #d9f0f2;
            --hover-green: #087f8c;
            --sidebar-text: #244b30;
            --sidebar-muted: #617363;
            --light-bg: #f5f7f8;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --card-border: #cbd5e1;
            --sidebar-width: 260px;
        }

        body {
            background-color: var(--light-bg);
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text-dark);
            overflow-x: hidden;
            margin: 0;
            font-size: 0.9rem;
        }

        .main-workspace,
        .dashboard-container,
        .content-card,
        .filter-bar {
            min-width: 0;
            max-width: 100%;
        }

        .table-responsive {
            max-width: 100%;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: thin;
        }

        .sidebar-panel {
            background: var(--sidebar-green);
            height: 100vh;
            height: 100dvh;
            width: var(--sidebar-width);
            position: fixed;
            top: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            z-index: 1040;
            box-shadow: none;
            overflow: hidden;
            border-right: 1px solid #b9dfe2;
        }

        .sidebar-logo-area {
            padding: 18px 20px;
            border-bottom: 1px solid #b9dfe2;
            flex-shrink: 0;
        }

        .sidebar-brand-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--sidebar-text);
            letter-spacing: 0.5px;
            margin: 0;
        }
        .sidebar-logo-area .text-white-50 { color: var(--sidebar-muted) !important; }

        .sidebar-nav {
            padding: 12px 10px;
            overflow-y: auto;
            overflow-x: hidden;
            flex: 1 1 auto;
            min-height: 0;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
        }

        .sidebar-nav::-webkit-scrollbar { width: 4px; }
        .sidebar-nav::-webkit-scrollbar-track { background: transparent; }
        .sidebar-nav::-webkit-scrollbar-thumb {
            background: #8fc5ca;
            border-radius: 8px;
        }

        .nav-section-title {
            color: var(--sidebar-muted);
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            padding: 14px 12px 5px;
        }

        .nav-link {
            color: var(--sidebar-text);
            font-weight: 600;
            padding: 10px 14px;
            border-radius: 4px;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.88rem;
            transition: background 0.15s ease;
            text-decoration: none;
            width: 100%;
            text-align: left;
        }

        #sidebarPanel .sidebar-nav > .nav-link:hover {
            color: #fff !important;
            background-color: var(--hover-green) !important;
        }

        #sidebarPanel .sidebar-nav > .nav-link.active {
            background-color: var(--hover-green) !important;
            color: #fff !important;
            font-weight: 700;
            border-radius: 4px;
        }
        .nav-link.is-disabled {
            color: var(--sidebar-muted);
            cursor: not-allowed;
            opacity: .72;
        }
        .nav-link.is-disabled:hover {
            color: var(--sidebar-muted);
            background: transparent;
        }

        .sidebar-footer {
            padding: 14px 16px;
            border-top: 1px solid #b9dfe2;
        }

        .btn-logout {
            color: #fff;
            background: #c62828;
            border: 1px solid #b71c1c;
            padding: 8px 12px;
            border-radius: 4px;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-weight: 600;
            font-size: 0.85rem;
            text-decoration: none;
        }

        .btn-logout:hover {
            background: #a91f1f;
            color: #fff;
        }

        .sidebar-nav-group { margin: 0 0 4px; }
        .sidebar-nav-group > summary {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 40px;
            padding: 9px 14px;
            border-radius: 4px;
            color: var(--sidebar-text);
            cursor: pointer;
            font-size: .88rem;
            font-weight: 700;
            list-style: none;
        }
        .sidebar-nav-group > summary::-webkit-details-marker { display: none; }
        .sidebar-nav-group > summary::marker { content: ""; }
        .sidebar-nav-group > summary:hover,
        .sidebar-nav-group[open] > summary { background: var(--hover-green); }
        .sidebar-nav-group > summary > i:first-child { width: 18px; text-align: center; }
        .sidebar-nav-group .nav-group-chevron { margin-left: auto; font-size: .75rem; transition: transform .15s ease; }
        .sidebar-nav-group[open] .nav-group-chevron { transform: rotate(180deg); }
        .sidebar-nav-group-links {
            display: flex;
            flex-direction: column;
            gap: 2px;
            margin: 2px 0 7px 22px;
            padding-left: 8px;
            border-left: 1px solid rgba(36, 75, 48, .25);
        }
        .sidebar-nav-group-links .nav-link { min-height: 36px; margin: 0; padding: 7px 10px; font-size: .82rem; }
        .sidebar-nav-group-links .nav-link:hover { color: var(--sidebar-text); }

        .main-workspace {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }

        .staff-sidebar-backdrop {
            display: none;
        }

        .workspace-banner {
            background: #fff;
            padding: 16px 28px;
            border-bottom: 1px solid #dce5df;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .dashboard-container {
            padding: 24px 28px 28px;
        }

        .page-header {
            margin-bottom: 18px;
        }

        .page-header h5 {
            font-weight: 800;
            font-size: 1.2rem;
            margin-bottom: 4px;
            color: var(--text-dark);
        }

        .page-header p {
            color: var(--text-muted);
            font-size: 0.875rem;
            margin-bottom: 0;
        }

        .stat-card,
        .content-card,
        .filter-bar {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            box-shadow: none;
        }

        .stat-card {
            padding: 16px;
            height: 100%;
        }

        .metric-label {
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .stat-card h2 {
            font-size: 1.6rem;
            font-weight: 700;
            margin: 0;
            color: var(--text-dark);
            line-height: 1;
        }

        .content-card {
            overflow: hidden;
        }

        .stat-icon {
            width: 42px;
            height: 42px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            background: #f1f5f9;
            color: #334155;
            flex-shrink: 0;
        }

        .bg-icon-green { background: #dcfce7; color: #166534; }
        .bg-icon-amber { background: #fef3c7; color: #b45309; }
        .bg-icon-blue { background: #dbeafe; color: #1d4ed8; }
        .bg-icon-red { background: #fee2e2; color: #b91c1c; }

        .custom-table {
            font-size: 0.85rem;
            border-collapse: collapse;
            width: 100%;
            margin-bottom: 0;
        }

        .custom-table thead th {
            background-color: #f8fafc;
            color: #334155;
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            padding: 8px 10px;
            border: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        .custom-table tbody td {
            padding: 6px 10px;
            vertical-align: middle;
            border: 1px solid #e2e8f0;
            color: #1e293b;
        }

        .custom-table tbody tr:nth-child(even) { background-color: #fafafa; }
        .custom-table tbody tr:hover { background-color: #f1f5f9; }

        .btn-primary,
        .btn-success,
        .btn-teal {
            background-color: var(--primary-green) !important;
            border-color: var(--primary-green) !important;
            color: #fff !important;
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .btn-primary:hover,
        .btn-success:hover,
        .btn-teal:hover {
            background-color: var(--hover-green) !important;
            border-color: var(--hover-green) !important;
        }

        .btn-outline-secondary,
        .btn-outline-primary,
        .btn-outline-teal {
            color: var(--primary-green);
            border: 1px solid var(--primary-green);
            background: transparent;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .btn-outline-secondary:hover,
        .btn-outline-primary:hover,
        .btn-outline-teal:hover {
            background-color: var(--primary-green);
            border-color: var(--primary-green);
            color: #fff;
        }

        .badge {
            font-weight: 500;
            font-size: 0.75rem;
            padding: 0.35em 0.65em;
        }

        .badge-soft-green {
            background: #dcfce7;
            color: #166534;
            border: 1px solid rgba(22, 101, 52, 0.12);
        }

        .conversation-item {
            transition: background 0.15s ease;
        }

        .conversation-item:hover {
            background: #f8fafc;
        }

        .chat-bubble--mine {
            background: var(--primary-green);
            color: #fff;
            border-bottom-right-radius: 4px;
        }

        .chat-bubble--other {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-bottom-left-radius: 4px;
        }

        @media (max-width: 991.98px) {
            .main-workspace { margin-left: 0; }
            .dashboard-container { padding: 15px; }
            .workspace-banner { padding: 12px 15px; }

            .staff-sidebar-backdrop {
                display: block;
                position: fixed;
                inset: 0;
                z-index: 1035;
                border: 0;
                background: rgba(15, 23, 42, .48);
                opacity: 0;
                visibility: hidden;
                transition: opacity .2s ease, visibility .2s ease;
            }

            .staff-sidebar-backdrop.is-visible {
                opacity: 1;
                visibility: visible;
            }

            .custom-table {
                min-width: 640px;
            }

            .content-card:has(> .custom-table) {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
        }

        @media print {
            .sidebar-panel,
            .workspace-banner,
            .d-print-none {
                display: none !important;
            }
            .main-workspace { margin-left: 0 !important; }
            .dashboard-container { padding: 0 !important; }
            body { background: #fff !important; }
        }
    </style>
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/osca-theme.css') }}?v=20261205">
</head>
<body>

<div class="container-fluid p-0">
    <aside class="sidebar-panel" id="sidebarPanel" aria-label="Staff navigation">
        <div class="sidebar-logo-area d-flex align-items-center gap-2">
            <i class="bi bi-person-badge fs-3" style="color: var(--primary-green);"></i>
            <div>
                <h5 class="sidebar-brand-title">SENIORCARE</h5>
                <span class="text-white-50 d-block" style="font-size: 0.68rem; font-weight: 600; letter-spacing: 0.5px;">STAFF PORTAL</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="{{ route('staff.dashboard') }}"
               class="nav-link {{ request()->routeIs('staff.dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2-fill"></i> Dashboard
            </a>
            <a href="{{ route('staff.seniors') }}" class="nav-link {{ request()->routeIs('staff.seniors*') ? 'active' : '' }}">
                <i class="bi bi-people-fill"></i> Senior Records
            </a>
            <a href="{{ route('staff.applications') }}" class="nav-link {{ request()->routeIs('staff.applications*') ? 'active' : '' }}">
                <i class="bi bi-clipboard-data"></i> Applications Monitoring
            </a>
            <a href="{{ route('staff.allowances') }}" class="nav-link {{ request()->routeIs('staff.allowances*') ? 'active' : '' }}">
                <i class="bi bi-cash-coin"></i> Assistance Transaction Records
            </a>
            <a href="{{ route('staff.events') }}" class="nav-link {{ request()->routeIs('staff.events*') ? 'active' : '' }}">
                <i class="bi bi-calendar-heart"></i> Programs &amp; Incentives
            </a>
            <a href="{{ route('staff.announcements') }}" class="nav-link {{ request()->routeIs('staff.announcements*') ? 'active' : '' }}">
                <i class="bi bi-megaphone-fill"></i> Announcements
            </a>
            <a href="{{ route('staff.reports') }}" class="nav-link {{ request()->routeIs('staff.reports*') ? 'active' : '' }}">
                <i class="bi bi-bar-chart-fill"></i> Assigned Reports
            </a>
            <a href="{{ route('admin.forms.library') }}" class="nav-link">
                <i class="bi bi-printer-fill"></i> Forms Library
            </a>
        </nav>

        <div class="sidebar-footer">
            <form action="{{ route('staff.logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn-logout">
                    <i class="bi bi-box-arrow-right"></i> Sign Out
                </button>
            </form>
        </div>
    </aside>
    <button type="button" class="staff-sidebar-backdrop" id="sidebarBackdrop" aria-label="Close navigation menu"></button>

    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle" type="button"
                        aria-controls="sidebarPanel" aria-expanded="false" aria-label="Open navigation menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h5 class="fw-bold mb-0" style="font-size: 1.15rem;">@yield('page_title', 'Staff Portal')</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Office of the Senior Citizens Affairs | Staff Portal</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-semibold text-dark" style="font-size: 0.875rem;">{{ session('admin') ?? 'Staff' }}</span>
                    <small class="text-muted" style="font-size: 0.75rem;">
                        <i class="bi bi-circle-fill me-1" style="font-size:0.45rem;color:#14b8a6;"></i> Online
                    </small>
                </div>
                <div class="rounded-circle d-flex align-items-center justify-content-center text-white"
                     style="width:38px;height:38px;background:var(--primary-green);">
                    <i class="bi bi-person-fill"></i>
                </div>
            </div>
        </header>

        <div class="dashboard-container">
            @include('components.flash-messages')

            @yield('content')
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');

    function setStaffSidebarOpen(isOpen) {
        sidebarPanel.classList.toggle('show', isOpen);
        sidebarBackdrop.classList.toggle('is-visible', isOpen);
        sidebarToggle.setAttribute('aria-expanded', String(isOpen));
        sidebarToggle.setAttribute('aria-label', isOpen ? 'Close navigation menu' : 'Open navigation menu');
    }

    if (sidebarToggle && sidebarPanel && sidebarBackdrop) {
        sidebarToggle.addEventListener('click', () => {
            setStaffSidebarOpen(!sidebarPanel.classList.contains('show'));
        });
        sidebarBackdrop.addEventListener('click', () => setStaffSidebarOpen(false));
        sidebarPanel.querySelectorAll('.sidebar-nav a.nav-link').forEach((link) => {
            link.addEventListener('click', () => setStaffSidebarOpen(false));
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && sidebarPanel.classList.contains('show')) {
                setStaffSidebarOpen(false);
                sidebarToggle.focus();
            }
        });
    }
</script>
@stack('scripts')
@include('partials.admin_mobile_nav')
@include('partials.confirm-modal')
</body>
</html>
