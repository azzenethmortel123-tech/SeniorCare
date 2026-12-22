<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Barangay Portal') - OSCA SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/mobile-responsive.css') }}?v=20261216c">
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard-summary-cards.css') }}?v=20261216c">
    <style>
        @include('admin.encoder.partials.sidebar-styles')
    </style>
    <style>
        :root {
            --brgy-primary: #1d4d2a;
            --brgy-primary-strong: #2b6536;
            --brgy-primary-soft: var(--os-forest-soft, #edf7ee);
            --brgy-accent: #d9b84f;
            --brgy-soft-bg: #f5f8f4;
            --brgy-panel: #ffffff;
            --brgy-border: #dfe9e0;
            --brgy-text: var(--os-text, #1f2937);
            --brgy-muted: var(--os-text-2, #64748b);
            --brgy-width: 260px;
        }

        body {
            background: linear-gradient(180deg, #f6f9f5 0%, #eef4ee 100%);
            font-family: Arial, Helvetica, sans-serif;
            color: var(--brgy-text);
            margin: 0;
            overflow-x: hidden;
            font-size: 0.9rem;
        }

        .main-workspace {
            margin-left: var(--brgy-width);
            min-height: 100vh;
        }

        .workspace-banner {
            background: linear-gradient(135deg, #fdfefd 0%, #f2f8f1 100%);
            padding: 16px 28px;
            border-bottom: 1px solid var(--brgy-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1020;
            box-shadow: 0 6px 14px rgba(13, 38, 19, 0.04);
        }

        .page-wrap {
            padding: 22px 28px 28px;
            max-width: none;
        }

        .table-responsive { max-width: 100%; -webkit-overflow-scrolling: touch; scrollbar-width: thin; }

        .content-card,
        .stat-card,
        .filter-bar,
        .info-banner,
        .welcome-card,
        .metric-card {
            background: var(--brgy-panel);
            border: 1px solid var(--brgy-border);
            border-radius: 14px;
            box-shadow: 0 8px 18px rgba(15, 23, 42, 0.03);
        }

        .stat-card,
        .metric-card,
        .filter-container {
            padding: 16px;
        }

        .custom-table {
            font-size: 0.85rem;
            border-collapse: collapse;
            width: 100%;
        }

        .custom-table th {
            background: linear-gradient(180deg, var(--os-ivory-2, #f8faf9) 0%, var(--os-forest-soft, #f0f7f1) 100%);
            color: var(--os-text-soft, #334155);
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            padding: 10px 12px;
            border: 1px solid #e4efe6;
            white-space: nowrap;
        }

        .custom-table td {
            padding: 9px 12px;
            vertical-align: middle;
            border: 1px solid #e4efe6;
            color: var(--os-text, #1e293b);
        }

        .custom-table tbody tr:nth-child(even) { background-color: var(--os-ivory-2, #fafdfb); }
        .custom-table tbody tr:hover { background-color: var(--os-forest-soft, #f3faf4); }

        .metric-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 100%;
            border-left: 4px solid var(--brgy-primary);
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }

        .metric-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 22px rgba(28, 74, 46, 0.08);
        }

        .metric-label {
            font-size: .78rem;
            font-weight: 700;
            color: var(--brgy-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .metric-card h2, .metric-value {
            font-size: 1.55rem;
            font-weight: 800;
            margin: 0;
            color: var(--brgy-text);
            line-height: 1;
        }

        .metric-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            background: var(--brgy-primary-soft);
            color: var(--brgy-primary-strong);
            flex-shrink: 0;
        }

        .metric-success { border-left-color: var(--os-success, #16a34a); }
        .metric-warning { border-left-color: var(--os-warning, #f59e0b); }
        .metric-info { border-left-color: #3b82f6; }
        .metric-danger { border-left-color: var(--os-danger, #dc2626); }
        .metric-neutral { border-left-color: var(--os-text-2, #64748b); }

        .info-banner {
            border-left: 4px solid var(--brgy-accent);
            padding: 16px 20px;
            margin-top: 24px;
            background: linear-gradient(135deg, #fffef8 0%, #fff 100%);
        }

        .page-wrap .btn {
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            padding: 0.55rem 1rem;
        }

        .page-wrap .form-control,
        .page-wrap .form-select {
            border-radius: 10px;
            border-color: #cbd9ce;
            font-size: 0.875rem;
            padding: 0.62rem 0.8rem;
        }

        .page-wrap .form-control:focus,
        .page-wrap .form-select:focus {
            border-color: var(--brgy-primary);
            box-shadow: 0 0 0 0.2rem rgba(29, 77, 42, 0.15);
        }

        .workspace-banner h5 { color: var(--brgy-text); font-size: 1.15rem; }
        #brgyBellWrap #adminBellBtn { color: var(--brgy-text) !important; font-size: 1.2rem !important; }

        @media (max-width: 991.98px) {
            .sidebar-toggle-btn { display: flex !important; }
            .main-workspace { margin-left: 0; }
            .workspace-banner { padding: 14px 16px 14px 68px; }
            /* The ☰ button floats at the top left, so the title starts after it (beats the shared 14px padding). */
            html body.osca-admin-nav header.workspace-banner { padding-left: 68px !important; }
            .page-wrap { padding: 18px 14px 30px; }
        }

        @media (max-width: 767.98px) {
            .page-wrap { padding: 18px 12px; }
            .custom-table { min-width: 640px; }
            .welcome-card { padding: 20px; }
        }

        body.chat-embed { background: var(--os-ivory-2, #f8fafc); }
        body.chat-embed .enc-sidebar,
        body.chat-embed .sidebar-backdrop,
        body.chat-embed .sidebar-toggle-btn,
        body.chat-embed .workspace-banner,
        body.chat-embed .admin-floating-chat { display: none !important; }
        body.chat-embed .main-workspace { margin-left: 0; min-height: 100vh; }
        body.chat-embed .page-wrap { padding: 12px; }
        /* Phones: the title and the bell stay on the first row; the page buttons go on a row under them. */
        @media (max-width: 575.98px) {
            html body :is(header.workspace-banner, header.fed-topbar):has(.osca-page-actions) { flex-wrap: wrap !important; row-gap: 8px; }
            html body :is(header.workspace-banner, header.fed-topbar):has(.osca-page-actions) > :first-child { flex: 1 1 0 !important; }
            html body :is(header.workspace-banner, header.fed-topbar):has(.osca-page-actions) > :last-child { display: contents !important; }
            html body :is(header.workspace-banner, header.fed-topbar) .osca-page-actions { order: 2; flex: 1 1 100%; }
        }
    </style>
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/osca-theme.css') }}?v=20261218f">
</head>
<body class="{{ request('embed') ? 'chat-embed' : '' }}">
<button class="sidebar-toggle-btn d-lg-none" id="sidebarToggle" type="button" aria-label="Toggle menu" aria-controls="sidebarPanel" aria-expanded="false" style="position: fixed; top: 12px; left: 14px; z-index: 1501; width: 42px; height: 42px; border: 1px solid var(--os-border-strong, #cbd5e1); border-radius: 8px; background: #fff; color: var(--enc-primary); box-shadow: 0 4px 12px rgba(15,23,42,.12); display: none; align-items: center; justify-content: center;">
    <i class="bi bi-list" id="sidebarToggleIcon"></i>
</button>
<div class="sidebar-backdrop d-lg-none" id="sidebarBackdrop" style="position: fixed; inset: 0; z-index: 1390; background: rgba(15,23,42,.42); opacity: 0; visibility: hidden; transition: .2s;"></div>
@include('barangay.partials.sidebar')

<main class="main-workspace">
    <header class="workspace-banner">
        <div class="d-flex align-items-center gap-2">
            <div>
                <h5 class="fw-bold mb-0">@yield('page_title', 'Dashboard')</h5>
                <small class="text-secondary">@yield('page_subtitle', strtoupper($barangayName ?? session('barangay_name') ?? 'PORTAL'))</small>
            </div>
        </div>
        <div class="d-flex align-items-center gap-3">
            @hasSection('page_actions')
                <div class="osca-page-actions d-flex align-items-center gap-2 flex-wrap">@yield('page_actions')</div>
            @endif
            <div id="brgyBellWrap">
                @include('partials.admin_notification_bell')
            </div>
            <div class="text-end d-none d-sm-block">
                <span class="d-block fw-bold text-dark" style="font-size: .85rem;">{{ session('brgy_staff_name') ?: session('admin', 'Barangay Administrator') }}</span>
                <small class="text-secondary"><i class="bi bi-circle-fill text-success me-1" style="font-size: .78rem;"></i> Online</small>
            </div>
            <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px;">
                <i class="bi bi-person-fill fs-4"></i>
            </div>
        </div>
    </header>
    <div class="page-wrap">
        @include('components.flash-messages')
        @yield('content')
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebar = document.getElementById('sidebarPanel');
    const toggle = document.getElementById('sidebarToggle');
    const backdrop = document.getElementById('sidebarBackdrop');
    const icon = document.getElementById('sidebarToggleIcon');
    const closeSidebar = () => {
        sidebar?.classList.remove('show');
        backdrop?.classList.remove('show');
        toggle?.setAttribute('aria-expanded', 'false');
        icon?.classList.replace('bi-x-lg', 'bi-list');
        document.body.style.overflow = '';
    };
    const openSidebar = () => {
        sidebar?.classList.add('show');
        backdrop?.classList.add('show');
        toggle?.setAttribute('aria-expanded', 'true');
        icon?.classList.replace('bi-list', 'bi-x-lg');
        document.body.style.overflow = 'hidden';
    };
    toggle?.addEventListener('click', () => sidebar?.classList.contains('show') ? closeSidebar() : openSidebar());
    backdrop?.addEventListener('click', closeSidebar);
    document.addEventListener('keydown', event => { if (event.key === 'Escape') closeSidebar(); });
    window.addEventListener('resize', () => { if (window.innerWidth >= 992) closeSidebar(); });
    sidebar?.querySelectorAll('.enc-link').forEach(link => link.addEventListener('click', closeSidebar));
</script>
@unless(request('embed'))
    @include('partials.admin_floating_chat')
@endunless
@stack('scripts')
</body>
</html>
