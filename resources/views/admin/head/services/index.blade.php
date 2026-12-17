<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services - SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --primary-green: var(--os-forest-2, #225026);
            --sidebar-green: var(--os-forest, #18371b);
            --hover-green: var(--os-forest-2, #295b2e);
            --light-bg: var(--os-ivory, #f4f6f9);
            --text-dark: var(--os-text, #0f172a);
            --text-muted: var(--os-text-2, #64748b);
            --card-border: var(--os-border-strong, #cbd5e1);
            --sidebar-width: 260px;
        }

        /* Direct, clean Arial / Helvetica font (Walang bilog na font) */
        body {
            background-color: var(--light-bg);
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text-dark);
            overflow-x: hidden;
            font-size: 0.9rem;
        }

        /* Shared Sidebar Styling */
        .sidebar-panel {
            background-color: var(--sidebar-green);
            height: 100vh;
            width: var(--sidebar-width);
            position: fixed;
            top: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            z-index: 1040;
            box-shadow: 2px 0 8px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .sidebar-logo-area {
            padding: 18px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-brand-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: 0.5px;
            margin: 0;
        }

        .sidebar-nav {
            padding: 12px 10px;
        }

        .sidebar-nav .nav-link {
            color: rgba(255,255,255,0.8);
            font-weight: 600;
            padding: 10px 14px;
            border-radius: 4px;
            margin-bottom: 4px;
            font-size: 0.88rem;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: background 0.15s ease;
        }

        .sidebar-nav .nav-link:hover {
            color: #fff;
            background-color: var(--hover-green);
        }

        .sidebar-nav .nav-link.active {
            background-color: #ffffff;
            color: var(--sidebar-green) !important;
            font-weight: 700;
            border-radius: 4px;
        }

        .sidebar-footer {
            padding: 14px 16px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .btn-logout {
            color: var(--os-danger-soft, #fca5a5);
            background: rgba(239,68,68,0.1);
            border: 1px solid rgba(239,68,68,0.3);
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
            background: var(--os-danger, #ef4444);
            color: #fff;
        }

        #headBellWrap #adminBellBtn {
            color: var(--text-dark) !important;
            font-size: 1.2rem !important;
        }

        /* Workspace & Header Layout */
        .main-workspace {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }

        .workspace-banner {
            background: #fff;
            padding: 14px 28px;
            border-bottom: 1px solid var(--card-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .dashboard-container { padding: 20px 28px; }

        /* Filter Section Styling */
        .filter-container {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: 16px;
            margin-bottom: 16px;
        }

        .filter-label {
            font-weight: 700;
            font-size: .78rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            margin-bottom: 4px;
        }

        .stat-banner-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }

        .outcome-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .outcome-tab {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 12px;
            border: 1px solid var(--osca-border, var(--os-beige, #dbe5dc));
            border-radius: 999px;
            background: #fff;
            color: var(--os-text-soft, #334155);
            font-size: .8rem;
            font-weight: 700;
            text-decoration: none;
        }

        .outcome-tab:hover {
            border-color: rgba(30, 77, 35, .4);
            background: var(--osca-green-soft, var(--os-forest-soft, #eaf5ec));
            color: var(--osca-green-dark, var(--os-forest-hover, #123015));
        }

        .outcome-tab .outcome-count {
            padding: 1px 7px;
            border-radius: 999px;
            background: #f1f5f2;
            font-size: .78rem;
        }

        .outcome-tab.active {
            border-color: var(--osca-green, var(--os-forest-2, #1e4d23));
            background: var(--osca-green, var(--os-forest-2, #1e4d23));
            color: #fff;
        }

        .outcome-tab.active .outcome-count {
            background: rgba(255, 255, 255, .2);
        }

        .outcome-tab--pending:not(.active) .outcome-count { color: var(--os-warning, #b45309); background: var(--os-warning-soft, #fef3c7); }
        .outcome-tab--completed:not(.active) .outcome-count { color: var(--os-success, #2f7d3a); background: var(--os-success-soft, #e7f4e9); }
        .outcome-tab--rejected:not(.active) .outcome-count { color: var(--os-danger, #b42318); background: var(--os-danger-soft, #fdecea); }

        .stat-banner-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 86px;
            padding: 14px 16px;
            border: 1px solid var(--card-border);
            border-left: 4px solid var(--primary-green);
            border-radius: 4px;
            background: #fff;
        }

        a.stat-banner-card.is-link { color: inherit; text-decoration: none; transition: box-shadow .15s ease, transform .15s ease; }
        a.stat-banner-card.is-link:hover { box-shadow: 0 6px 16px rgba(15, 23, 42, .1); transform: translateY(-1px); }
        .stat-banner-card.info { border-left-color: var(--os-info, #2563eb); }
        .stat-banner-card.warning { border-left-color: var(--os-warning, #f59e0b); }
        .stat-banner-card.success { border-left-color: var(--os-success, #16a34a); }

        .stat-banner-value {
            margin: 0;
            color: var(--text-dark);
            font-size: 1.35rem;
            font-weight: 700;
            line-height: 1.1;
        }

        .stat-banner-label {
            margin: 4px 0 0;
            color: var(--text-muted);
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .stat-banner-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border-radius: 8px;
            background: var(--os-forest-soft, #edf7ee);
            color: var(--primary-green);
            font-size: 1.2rem;
        }

        .stat-banner-card.info .stat-banner-icon { background: var(--os-info-soft, #eff6ff); color: var(--os-info, #1d4ed8); }
        .stat-banner-card.warning .stat-banner-icon { background: var(--os-warning-soft, #fff7ed); color: var(--os-warning, #b45309); }
        .stat-banner-card.success .stat-banner-icon { background: var(--os-forest-soft, #ecfdf5); color: var(--os-success, #15803d); }

        .svc-cat-bar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; }
        .svc-cat-bar .outcome-tab { cursor: pointer; }
        .svc-search { max-width: 280px; }
        .svc-count { display: inline-block; min-width: 34px; padding: 2px 8px; border-radius: 999px; font-weight: 700; font-size: .8rem; background: var(--os-ivory, #f1f5f9); color: var(--os-text-soft, #475569); }
        .svc-count.is-warning { background: var(--os-warning-soft, #fef3c7); color: var(--os-warning-ink, #92400e); }
        .svc-count.is-success { background: var(--os-success-soft, #e7f4e9); color: var(--os-forest-2, #1f6b2a); }
        .svc-count.is-danger { background: var(--os-danger-soft, #fdecea); color: var(--os-danger, #b42318); }
        .svc-stage { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: .76rem; font-weight: 700; border: 1px solid transparent; }
        .svc-stage.is-processing { background: #fff7e0; color: #8a5a00; border-color: #f2d58a; }
        .svc-stage.is-claimed { background: var(--os-success-soft, #e7f4e9); color: var(--os-forest-2, #1f6b2a); border-color: #b7d8c0; }
        .svc-stage.is-rejected { background: var(--os-danger-soft, #fdecea); color: var(--os-danger, #b42318); border-color: #f1c1bb; }
        @media (max-width: 767.98px) {
            .svc-search { max-width: none; width: 100%; }
            /* Phones: the three counts side by side, small. */
            .services-banner-grid { display: grid !important; grid-template-columns: repeat(3, minmax(0, 1fr)) !important; gap: 8px !important; }
            .services-banner-grid .stat-banner-card { padding: 10px !important; min-height: 0 !important; }
            html body #svcStats.services-banner-grid.stat-banner-grid .stat-banner-card .stat-banner-icon { display: none !important; }
            .services-banner-grid .stat-banner-value { font-size: 1.3rem !important; margin: 0 !important; }
            .services-banner-grid .stat-banner-label { font-size: .78rem !important; }
        }
        .application-modal .modal-dialog { max-width: 680px; }
        .svc-reqs { margin: 0; padding-left: 16px; font-size: .84rem; }
        .svc-kind { display: inline-block; margin-left: 4px; padding: 0 6px; border-radius: 3px; background: var(--os-forest-soft, #e3f1e5); color: var(--os-forest-2, #1f6b2a); font-size: .78rem; font-weight: 700; }
        .svc-req-rows { display: grid; gap: 6px; }
        .svc-req-row { display: grid; grid-template-columns: minmax(0, 1fr) 190px auto auto; gap: 6px; align-items: center; }
        .svc-req-check { display: inline-flex; gap: 4px; align-items: center; font-size: .8rem; white-space: nowrap; }
        @media (max-width: 767px) {
            .svc-req-row { grid-template-columns: 1fr auto; padding: 8px; border: 1px solid var(--os-beige, #e2e8f0); border-radius: 4px; }
            .svc-req-row input[type="text"], .svc-req-row select { grid-column: 1 / -1; }
            .svc-table thead { display: none; }
            .svc-table, .svc-table tbody, .svc-table tr, .svc-table td { display: block; width: 100%; }
            .svc-table tr { margin-bottom: 10px; padding: 8px 10px; border: 1px solid var(--os-border-strong, #cbd5e1); border-radius: 4px; }
            .svc-table td { padding: 3px 0 !important; border: 0 !important; text-align: left !important; }
        }
        /* Same look as the other view pop-ups: soft ivory sheet, label above value, rounded status pill. */
        .application-modal .modal-body { padding: 16px; background: #fff; }
        .application-sheet-heading { padding: 14px 16px; border-radius: 14px; border-left: 5px solid var(--os-amber, #D49A3A); background: var(--os-ivory, #F7F3E9); margin-bottom: 12px; }
        .application-sheet-kicker { color: var(--os-warning-ink, #8A5A12); font-size: .78rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; }
        .application-sheet-name { margin: 2px 0 0; color: var(--os-forest, #123B2A); font-size: 1.25rem; font-weight: 800; }
        .application-sheet-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .application-field { padding: 10px 14px; border: 1px solid var(--os-beige, #EAE6DC); border-radius: 12px; background: var(--os-ivory-2, #FBF9F4); }
        .application-field-label { display: block; color: var(--os-text-2, #68756C); font-size: .78rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }
        .application-field-value { display: block; margin-top: 3px; color: var(--os-text, #26372D); font-size: .95rem; font-weight: 700; }
        .application-status { display: inline-block; padding: 4px 12px; border: 1px solid var(--os-border-strong, #D6CFBE); border-radius: 999px; background: #fff; color: var(--os-text-soft, #3A4A40); font-size: .78rem; font-weight: 800; }
        .application-status.is-success { border-color: rgba(40, 122, 73, .3); background: var(--os-success-soft, #E8F3EC); color: var(--os-success-ink, #1D5C37); }
        .application-status.is-warning { border-color: rgba(183, 121, 31, .3); background: var(--os-warning-soft, #FBF1DE); color: var(--os-warning-ink, #8A5A12); }
        .application-status.is-danger { border-color: rgba(184, 58, 58, .3); background: var(--os-danger-soft, #FBEAEA); color: var(--os-danger-ink, #8C2929); }
        .application-note { margin-top: 12px; padding: 12px 14px; border-radius: 12px; border: 1px dashed var(--os-border-strong, #D6CFBE); background: #fff; color: var(--os-text-soft, #3A4A40); font-size: .9rem; }
        @media (max-width: 560px) { .application-sheet-grid { grid-template-columns: 1fr; } }

        /* Table Card & Structure */
        .table-card, .content-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: 16px;
        }

        .custom-table {
            font-size: 0.85rem;
            border-collapse: collapse;
            width: 100%;
        }

        .custom-table th {
            background-color: var(--os-ivory-2, #f8fafc);
            color: var(--os-text-soft, #334155);
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            padding: 10px;
            border: 1px solid var(--os-beige, #e2e8f0);
            white-space: nowrap;
        }

        .custom-table td {
            padding: 8px 10px;
            vertical-align: middle;
            border: 1px solid var(--os-beige, #e2e8f0);
            color: var(--os-text, #1e293b);
        }

        .custom-table tbody tr:nth-child(even) { background-color: var(--os-ivory-2, #fafafa); }
        .custom-table tbody tr:hover { background-color: var(--os-ivory, #f1f5f9); }

        .badge-id {
            background-color: var(--os-beige, #e2e8f0);
            color: var(--primary-green);
            font-family: monospace;
            font-weight: 700;
            font-size: 0.8rem;
            padding: 2px 6px;
            border-radius: 3px;
            display: inline-block;
        }

        .action-btn {
            font-size: 0.78rem;
            padding: 4px 8px;
            font-weight: 600;
            border-radius: 3px;
        }

        .summary-badge {
            display: inline-block;
            padding: 3px 8px;
            border: 1px solid var(--os-border-strong, #cbd5e1);
            background: var(--os-ivory-2, #f8fafc);
            color: var(--os-text-soft, #334155);
            border-radius: 3px;
            font-weight: 600;
            font-size: 0.78rem;
        }

        .metric-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 100%;
        }

        .metric-label {
            font-size: .78rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .metric-card h2 {
            font-size: 1.6rem;
            font-weight: 700;
            margin: 0;
            color: var(--text-dark);
            line-height: 1;
        }

        .metric-icon {
            width: 42px; height: 42px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            background: var(--os-ivory, #f1f5f9);
            color: var(--os-text-soft, #334155);
            flex-shrink: 0;
        }

        /* Buttons consistent with dashboard */
        .btn-primary, .btn-success {
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .btn-outline-secondary, .btn-outline-primary {
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .form-control, .form-select {
            border-radius: 4px;
            font-size: 0.875rem;
            border-color: var(--os-border-strong, #cbd5e1);
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 0.2rem rgba(34, 80, 38, 0.15);
        }

        .nav-tabs {
            border-bottom: 2px solid var(--card-border);
        }
        .nav-tabs .nav-link {
            border: none;
            border-radius: 0;
            color: var(--text-muted);
            font-weight: 600;
            font-size: 0.9rem;
            padding: 10px 16px;
        }
        .nav-tabs .nav-link.active {
            color: var(--primary-green) !important;
            border-bottom: 3px solid var(--primary-green);
            background: transparent;
            font-weight: 700;
        }

        .alert {
            border-radius: 4px;
            font-size: 0.875rem;
        }

        .badge {
            border-radius: 3px;
            font-weight: 600;
        }

        @media (max-width: 991px) {
            .sidebar-panel { margin-left: calc(-1 * var(--sidebar-width)); }
            .sidebar-panel.show { margin-left: 0; }
            .main-workspace { margin-left: 0; }
            .dashboard-container { padding: 15px; }
            .workspace-banner { padding: 12px 15px; }
            .stat-banner-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 520px) {
            .stat-banner-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="container-fluid p-0">
    @include('admin.head.partials.sidebar')

    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle" type="button">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div>
                    @if($mode === 'applicants')
                        <h4 class="fw-bold mb-0" style="font-size: 1.35rem;">{{ $service['title'] ?? 'All Applications' }}</h4>
                        <small class="text-secondary fw-semibold">Service Applications{{ !empty($service['classification']) ? ' · ' . $service['classification'] : '' }}</small>
                    @else
                        <h4 class="fw-bold mb-0" style="font-size: 1.35rem;">Service Applications</h4>
                        <small class="text-secondary fw-semibold">Every service and incentive, by category. View a service to see who applied.</small>
                    @endif
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                @if($mode === 'applicants')
                    <a href="{{ route('admin.head.services') }}#service-applications" class="btn btn-sm btn-outline-success fw-bold"><i class="bi bi-arrow-left me-1"></i> Services</a>
                @endif
                <div id="headBellWrap">
                    @include('partials.admin_notification_bell')
                </div>
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 0.9rem;">Head Administrator</span>
                    <small class="text-success fw-semibold">
                        <i class="bi bi-circle-fill me-1" style="font-size: .78rem;"></i> Online
                    </small>
                </div>
                <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm"
                     style="width: 44px; height: 44px;">
                    <i class="bi bi-person-fill fs-4"></i>
                </div>
            </div>
        </header>

        <div class="dashboard-container">

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-3">
                    <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @php
                $stageTabs = ['' => ['All', $totals['total'] ?? 0], 'processing' => ['Processing', $totals['processing'] ?? 0], 'claimed' => ['Claimed', $totals['claimed'] ?? 0], 'rejected' => ['Rejected', $totals['rejected'] ?? 0]];
            @endphp
            <div class="stat-banner-grid services-banner-grid" id="svcStats">
                <a href="{{ route('admin.head.services.applicants', ['service' => $serviceKey ?? 'all', 'stage' => 'processing']) }}" title="Show processing applications" class="stat-banner-card warning is-link {{ ($stage ?? null) === 'processing' ? 'is-current' : '' }}">
                    <div>
                        <p class="stat-banner-value">{{ number_format($totals['processing'] ?? 0) }}</p>
                        <p class="stat-banner-label">Processing</p>
                    </div>
                    <div class="stat-banner-icon"><i class="bi bi-hourglass-split"></i></div>
                </a>
                <a href="{{ route('admin.head.services.applicants', ['service' => $serviceKey ?? 'all', 'stage' => 'claimed']) }}" title="Show claimed applications" class="stat-banner-card success is-link {{ ($stage ?? null) === 'claimed' ? 'is-current' : '' }}">
                    <div>
                        <p class="stat-banner-value">{{ number_format($totals['claimed'] ?? 0) }}</p>
                        <p class="stat-banner-label">Claimed</p>
                    </div>
                    <div class="stat-banner-icon"><i class="bi bi-check-circle-fill"></i></div>
                </a>
                <a href="{{ route('admin.head.services.applicants', ['service' => $serviceKey ?? 'all', 'stage' => 'rejected']) }}" title="Show rejected applications" class="stat-banner-card is-link {{ ($stage ?? null) === 'rejected' ? 'is-current' : '' }}">
                    <div>
                        <p class="stat-banner-value">{{ number_format($totals['rejected'] ?? 0) }}</p>
                        <p class="stat-banner-label">Rejected</p>
                    </div>
                    <div class="stat-banner-icon"><i class="bi bi-x-circle-fill"></i></div>
                </a>
            </div>

            @if($mode === 'list')
                @include('admin.head.services.setup', ['part' => 'card'])

                @include('partials.service_board.track', ['trackCard' => 'table-card mb-3', 'trackLabel' => 'filter-label'])

                {{-- Every service (age incentives included), by category. "View" opens who applied. --}}
                <div class="table-card" id="service-applications">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h6 class="fw-bold m-0"><i class="bi bi-file-earmark-text text-success me-2"></i> Service Applications</h6>
                        <a href="{{ route('admin.head.services.applicants', 'all') }}" class="btn btn-sm btn-outline-success">
                            <i class="bi bi-list-ul me-1"></i> All applications
                        </a>
                    </div>
                    <div class="svc-cat-bar mb-3">
                        <div class="outcome-tabs m-0" role="tablist" aria-label="Category">
                            <button type="button" class="outcome-tab active" data-svc-cat="">All</button>
                            @foreach($categories as $category)
                                <button type="button" class="outcome-tab" data-svc-cat="{{ $category }}">{{ $category }}</button>
                            @endforeach
                        </div>
                        <div class="input-group svc-search">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                            <input type="search" class="form-control bg-light border-start-0 ps-0" placeholder="Search service..." data-svc-search aria-label="Search service">
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table custom-table align-middle mb-0" id="serviceList">
                            <thead>
                                <tr>
                                    <th>Service</th>
                                    <th>Category</th>
                                    <th>Office / Agency</th>
                                    <th class="text-center">Processing</th>
                                    <th class="text-center">Claimed</th>
                                    <th class="text-center">Rejected</th>
                                    <th class="text-end">Applicants</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($rows as $row)
                                    <tr data-svc-row data-category="{{ $row['category'] }}" data-title="{{ mb_strtolower($row['title']) }}">
                                        <td class="fw-semibold">
                                            {{ $row['title'] }}
                                            @unless($row['active'])<span class="badge text-bg-light border ms-1">Closed</span>@endunless
                                            @if($row['subclass'])<small class="d-block text-muted fw-normal">{{ $row['subclass'] }}</small>@endif
                                        </td>
                                        <td><span class="badge text-bg-light border fw-semibold">{{ $row['category'] }}</span></td>
                                        <td>{{ $row['office'] }}</td>
                                        <td class="text-center"><span class="svc-count is-warning">{{ number_format($row['counts']['processing']) }}</span></td>
                                        <td class="text-center"><span class="svc-count is-success">{{ number_format($row['counts']['claimed']) }}</span></td>
                                        <td class="text-center"><span class="svc-count is-danger">{{ number_format($row['counts']['rejected']) }}</span></td>
                                        <td class="text-end">
                                            <a href="{{ $row['url'] }}" class="btn btn-sm btn-outline-primary action-btn"><i class="bi bi-eye"></i> View ({{ number_format($row['counts']['total']) }})</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted py-5">No services yet. Add one under Services Offered by OSCA.</td></tr>
                                @endforelse
                                <tr data-svc-empty hidden><td colspan="7" class="text-center text-muted py-4">No service matches.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                {{-- Applicants of one service: the filters are here. --}}
                <div class="filter-container">
                    <form method="GET" action="{{ route('admin.head.services.applicants', $serviceKey) }}" data-live-filter>
                        @if($stage)<input type="hidden" name="stage" value="{{ $stage }}">@endif
                        <div class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="filter-label" for="filterSearch">Search Senior</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                    <input type="text" name="search" id="filterSearch" value="{{ request('search') }}" class="form-control bg-light border-start-0 ps-0" placeholder="Search name..." autocomplete="off">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="filter-label" for="filterBarangay">Barangay</label>
                                <select name="barangay" id="filterBarangay" class="form-select bg-light auto-filter">
                                    <option value="">All Barangays</option>
                                    @foreach($barangays as $barangay)
                                        <option value="{{ $barangay->id }}" @selected((string) request('barangay') === (string) $barangay->id)>{{ $barangay->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                @include('partials.application_sort')
                            </div>
                            <div class="col-md-2">
                                @if(request()->hasAny(['search', 'barangay', 'stage', 'sort']))
                                    <a href="{{ route('admin.head.services.applicants', $serviceKey) }}" class="btn btn-outline-secondary w-100 fw-semibold"><i class="bi bi-arrow-clockwise"></i><span class="ms-1">Clear</span></a>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>

                <div class="table-card" id="service-applications">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h6 class="fw-bold m-0"><i class="bi bi-people text-success me-2"></i> Applicants</h6>
                        <a href="{{ route('admin.reports.services', array_filter(['search' => request('search'), 'service_name' => $service['title'] ?? null])) }}" class="btn btn-sm btn-outline-success">
                            <i class="bi bi-file-earmark-bar-graph me-1"></i> View in Reports
                        </a>
                    </div>
                    <div class="outcome-tabs mb-3" role="tablist" aria-label="Stage">
                        @foreach($stageTabs as $stageKey => [$stageLabel, $stageCount])
                            <a href="{{ route('admin.head.services.applicants', array_filter(['service' => $serviceKey, 'stage' => $stageKey, 'search' => request('search'), 'barangay' => request('barangay'), 'sort' => request('sort')])) }}"
                               class="outcome-tab outcome-tab--{{ ['processing' => 'pending', 'claimed' => 'completed', 'rejected' => 'rejected'][$stageKey] ?? 'all' }} {{ (string) $stage === $stageKey ? 'active' : '' }}"
                               role="tab" aria-selected="{{ (string) $stage === $stageKey ? 'true' : 'false' }}">
                                {{ $stageLabel }} <span class="outcome-count">{{ number_format($stageCount) }}</span>
                            </a>
                        @endforeach
                    </div>
                    <div data-live-results>
                        <div class="table-responsive">
                            <table class="table custom-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Tracking No.</th>
                                        <th>Senior Citizen</th>
                                        @if($serviceKey === 'all')<th>Service</th>@endif
                                        <th>Barangay</th>
                                        <th>Stage</th>
                                        <th>Date Applied</th>
                                        <th>Requirements</th>
                                        <th class="text-end">View</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($applications as $app)
                                        <tr>
                                            <td class="fw-bold"><a class="text-success font-monospace" href="{{ route('admin.applications.track.show', $app->id) }}" title="Track this application">{{ \App\Services\ApplicationTracking::number($app) }}</a></td>
                                            <td class="fw-semibold">{{ $app->last_name }}, {{ $app->first_name }}@include('partials.application_priority')</td>
                                            @if($serviceKey === 'all')
                                                <td>{{ $app->service_name }}@if($app->section_name)<small class="d-block text-muted">{{ $app->section_name }}</small>@endif</td>
                                            @endif
                                            <td>{{ $app->barangay ?? 'N/A' }}</td>
                                            <td>
                                                <span class="svc-stage is-{{ $app->stage }}">{{ \App\Http\Controllers\HeadServiceApplicationsController::STAGES[$app->stage] }}</span>
                                                @if($app->stage === 'processing' && $app->step_status && $app->step_status !== 'Pending')
                                                    <small class="d-block text-muted">{{ $app->step_status }}</small>
                                                @endif
                                                <div>@include('partials.due_badge', ['application' => $app])</div>
                                                @include('partials.application_routing')
                                            </td>
                                            <td>{{ \Carbon\Carbon::parse($app->created_at)->format('M d, Y') }}</td>
                                            <td>
                                                @if($app->requirement_file_path)
                                                    <span class="badge text-bg-light border"><i class="bi bi-paperclip me-1"></i>Submitted</span>
                                                    @include('partials.document_flag_badge', ['app' => $app])
                                                    <a href="{{ route('admin.applications.documents', $app->id) }}" class="btn btn-sm btn-outline-success mt-1"><i class="bi bi-printer me-1"></i>Print</a>
                                                @else
                                                    <span class="text-muted small">—</span>
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-sm btn-outline-primary action-btn"
                                                    data-bs-toggle="modal" data-bs-target="#applicationDetailsModal"
                                                    data-id="{{ \App\Services\ApplicationTracking::number($app) }}"
                                                    data-name="{{ $app->last_name }}, {{ $app->first_name }}"
                                                    data-service="{{ $app->service_name }}"
                                                    data-barangay="{{ $app->barangay ?? 'N/A' }}"
                                                    data-status="{{ \App\Http\Controllers\HeadServiceApplicationsController::STAGES[$app->stage] }}{{ $app->stage === 'processing' && $app->step_status && $app->step_status !== 'Pending' ? ' (' . $app->step_status . ')' : '' }}"
                                                    data-tone="{{ $app->stage }}"
                                                    data-date="{{ $app->created_at }}"
                                                    data-reason="{{ $app->reject_reason ?? 'N/A' }}"
                                                    data-contact="{{ $app->contact_number ?? 'N/A' }}">
                                                    <i class="bi bi-eye"></i> View
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center text-muted py-5">
                                                <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary" style="opacity:0.5;"></i>
                                                No applicants found.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <p class="text-muted small px-2 pt-2 mb-0">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            The Federation President reviews requirements, accepts or rejects applications, and records the progress.
                        </p>
                        @if($applications->hasPages())
                            <div class="mt-4 d-flex justify-content-end">{{ $applications->links() }}</div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </main>
</div>

@if($mode === 'applicants')
<div class="modal fade application-modal" id="applicationDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-file-earmark-text me-2"></i> Application Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="application-sheet-heading">
                    <span class="application-sheet-kicker">Service Application</span>
                    <h2 class="application-sheet-name" id="modal-name">—</h2>
                </div>
                <div class="application-sheet-grid">
                    <div class="application-field"><span class="application-field-label">Tracking No.</span><span class="application-field-value" id="modal-id">—</span></div>
                    <div class="application-field"><span class="application-field-label">Request Type</span><span class="application-field-value" id="modal-service">—</span></div>
                    <div class="application-field"><span class="application-field-label">Barangay</span><span class="application-field-value" id="modal-barangay">—</span></div>
                    <div class="application-field"><span class="application-field-label">Date Applied</span><span class="application-field-value" id="modal-date">—</span></div>
                    <div class="application-field"><span class="application-field-label">Contact</span><span class="application-field-value" id="modal-contact">—</span></div>
                    <div class="application-field"><span class="application-field-label">Status</span><span class="application-field-value"><span class="application-status" id="modal-status">—</span></span></div>
                </div>
                <div class="application-note"><strong>Reason / Remarks:</strong><br><span id="modal-reason">—</span></div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@endif

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
    }

    // Auto-filter
    document.querySelectorAll('.auto-filter').forEach(function (el) {
        el.addEventListener('change', function () {
            /* handled by osca-live-filter.js */
        });
    });

    let searchTimer = null;
    function debounceSubmit() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
            /* handled by osca-live-filter.js */
        }, 500);
    }
    const searchInput = document.getElementById('filterSearch');
    const barangayInput = document.getElementById('filterBarangay');
    if (searchInput) searchInput.addEventListener('input', debounceSubmit);
    if (barangayInput) barangayInput.addEventListener('input', debounceSubmit);

    // Service list: category tabs and search, without reloading.
    (() => {
        const rows = [...document.querySelectorAll('[data-svc-row]')];
        if (!rows.length) return;
        let category = '';
        const search = document.querySelector('[data-svc-search]');
        const apply = () => {
            const term = (search.value || '').trim().toLowerCase();
            let shown = 0;
            rows.forEach((row) => {
                const show = (!category || row.dataset.category === category) && (!term || row.dataset.title.includes(term));
                row.hidden = !show;
                if (show) shown++;
            });
            document.querySelector('[data-svc-empty]').hidden = shown > 0;
        };
        document.querySelectorAll('[data-svc-cat]').forEach((tab) => tab.addEventListener('click', () => {
            category = tab.dataset.svcCat;
            document.querySelectorAll('[data-svc-cat]').forEach((t) => t.classList.toggle('active', t === tab));
            apply();
        }));
        search.addEventListener('input', apply);
    })();

    const detailsModal = document.getElementById('applicationDetailsModal');
    if (detailsModal) detailsModal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        const rawDate = btn.getAttribute('data-date');
        const status = btn.getAttribute('data-status') || '—';
        const statusEl = document.getElementById('modal-status');
        document.getElementById('modal-id').textContent = btn.getAttribute('data-id');
        document.getElementById('modal-name').textContent = btn.getAttribute('data-name');
        document.getElementById('modal-service').textContent = btn.getAttribute('data-service');
        document.getElementById('modal-barangay').textContent = btn.getAttribute('data-barangay');
        statusEl.textContent = status;
        const tone = btn.getAttribute('data-tone');
        statusEl.className = 'application-status ' + ({ claimed: 'is-success', processing: 'is-warning', rejected: 'is-danger' }[tone] || '');
        document.getElementById('modal-date').textContent = rawDate
            ? new Date(rawDate.replace(' ', 'T')).toLocaleString('en-US', { month: 'short', day: '2-digit', year: 'numeric', hour: 'numeric', minute: '2-digit' })
            : '—';
        document.getElementById('modal-reason').textContent = btn.getAttribute('data-reason');
        document.getElementById('modal-contact').textContent = btn.getAttribute('data-contact');
    });
</script>
@if($mode === 'list')
@include('admin.head.services.setup', ['part' => 'modals'])
@endif
</body>
</html>
