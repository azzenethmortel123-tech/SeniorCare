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
            --primary-green: #225026;
            --sidebar-green: #18371b;
            --hover-green: #295b2e;
            --light-bg: #f4f6f9;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --card-border: #cbd5e1;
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
            color: #fca5a5;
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
            background: #ef4444;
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
            font-size: 0.72rem;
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
            border: 1px solid var(--osca-border, #dbe5dc);
            border-radius: 999px;
            background: #fff;
            color: #334155;
            font-size: .8rem;
            font-weight: 700;
            text-decoration: none;
        }

        .outcome-tab:hover {
            border-color: rgba(30, 77, 35, .4);
            background: var(--osca-green-soft, #eaf5ec);
            color: var(--osca-green-dark, #123015);
        }

        .outcome-tab .outcome-count {
            padding: 1px 7px;
            border-radius: 999px;
            background: #f1f5f2;
            font-size: .72rem;
        }

        .outcome-tab.active {
            border-color: var(--osca-green, #1e4d23);
            background: var(--osca-green, #1e4d23);
            color: #fff;
        }

        .outcome-tab.active .outcome-count {
            background: rgba(255, 255, 255, .2);
        }

        .outcome-tab--pending:not(.active) .outcome-count { color: #b45309; background: #fef3c7; }
        .outcome-tab--completed:not(.active) .outcome-count { color: #2f7d3a; background: #e7f4e9; }
        .outcome-tab--rejected:not(.active) .outcome-count { color: #b42318; background: #fdecea; }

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

        .stat-banner-card.info { border-left-color: #2563eb; }
        .stat-banner-card.warning { border-left-color: #f59e0b; }
        .stat-banner-card.success { border-left-color: #16a34a; }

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
            font-size: 0.72rem;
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
            background: #edf7ee;
            color: var(--primary-green);
            font-size: 1.2rem;
        }

        .stat-banner-card.info .stat-banner-icon { background: #eff6ff; color: #1d4ed8; }
        .stat-banner-card.warning .stat-banner-icon { background: #fff7ed; color: #b45309; }
        .stat-banner-card.success .stat-banner-icon { background: #ecfdf5; color: #15803d; }

        .application-modal .modal-dialog { max-width: 680px; }
        .svc-reqs { margin: 0; padding-left: 16px; font-size: .84rem; }
        .svc-kind { display: inline-block; margin-left: 4px; padding: 0 6px; border-radius: 3px; background: #e3f1e5; color: #1f6b2a; font-size: .7rem; font-weight: 700; }
        .svc-req-rows { display: grid; gap: 6px; }
        .svc-req-row { display: grid; grid-template-columns: minmax(0, 1fr) 190px auto auto; gap: 6px; align-items: center; }
        .svc-req-check { display: inline-flex; gap: 4px; align-items: center; font-size: .8rem; white-space: nowrap; }
        @media (max-width: 767px) {
            .svc-req-row { grid-template-columns: 1fr auto; padding: 8px; border: 1px solid #e2e8f0; border-radius: 4px; }
            .svc-req-row input[type="text"], .svc-req-row select { grid-column: 1 / -1; }
            .svc-table thead { display: none; }
            .svc-table, .svc-table tbody, .svc-table tr, .svc-table td { display: block; width: 100%; }
            .svc-table tr { margin-bottom: 10px; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 4px; }
            .svc-table td { padding: 3px 0 !important; border: 0 !important; text-align: left !important; }
        }
        .application-modal .modal-content { overflow: hidden; border: 1px solid #cbd5e1; border-radius: 3px; }
        .application-modal .modal-header { padding: 11px 16px; border-bottom: 1px solid #cbd5e1; background: #f4f7f4; }
        .application-modal .modal-title { color: var(--primary-green); font-size: 1rem; }
        .application-modal .modal-body { padding: 0; background: #fff; }
        .application-sheet-heading { padding: 13px 16px; border-left: 5px solid var(--primary-green); background: #edf4ed; }
        .application-sheet-kicker { color: var(--text-muted); font-size: .68rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
        .application-sheet-name { margin: 2px 0 0; color: var(--text-dark); font-size: 1.05rem; font-weight: 800; }
        .application-sheet-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); border-bottom: 1px solid #e2e8f0; }
        .application-field { padding: 9px 14px; border-right: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; }
        .application-field:nth-child(even) { border-right: 0; }
        .application-field-label { display: block; color: var(--text-muted); font-size: .67rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }
        .application-field-value { display: block; margin-top: 3px; color: var(--text-dark); font-size: .86rem; font-weight: 700; }
        .application-status { display: inline-block; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 2px; background: #f8fafc; color: #334155; font-size: .74rem; }
        .application-status.is-success { border-color: #b7d8c0; background: #eff8f1; color: #246438; }
        .application-status.is-warning { border-color: #e6d39a; background: #fff9e8; color: #80620d; }
        .application-status.is-danger { border-color: #e6bcbc; background: #fff2f2; color: #8c2929; }
        .application-note { margin: 14px 16px 16px; padding: 11px 12px; border: 1px solid #dbe5dd; background: #fafcf9; color: #475569; font-size: .82rem; }
        .application-modal .modal-footer { padding: 8px 14px; border-top: 1px solid #cbd5e1; background: #f8fafc !important; }
        @media (max-width: 560px) { .application-sheet-grid { grid-template-columns: 1fr; } .application-field { border-right: 0; } }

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
            background-color: #f8fafc;
            color: #334155;
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            padding: 10px;
            border: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        .custom-table td {
            padding: 8px 10px;
            vertical-align: middle;
            border: 1px solid #e2e8f0;
            color: #1e293b;
        }

        .custom-table tbody tr:nth-child(even) { background-color: #fafafa; }
        .custom-table tbody tr:hover { background-color: #f1f5f9; }

        .badge-id {
            background-color: #e2e8f0;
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
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #334155;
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
            font-size: 0.72rem;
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
            background: #f1f5f9;
            color: #334155;
            flex-shrink: 0;
        }

        /* Buttons consistent with dashboard */
        .btn-primary, .btn-success {
            background-color: var(--primary-green) !important;
            border-color: var(--primary-green) !important;
            color: #fff !important;
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .btn-primary:hover, .btn-success:hover {
            background-color: var(--hover-green) !important;
            border-color: var(--hover-green) !important;
        }
        .btn-outline-secondary, .btn-outline-primary {
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .form-control, .form-select {
            border-radius: 4px;
            font-size: 0.875rem;
            border-color: #cbd5e1;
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
                    <h4 class="fw-bold mb-0" style="font-size: 1.35rem;">Services Management</h4>
                    <small class="text-secondary fw-semibold">Office of Senior Citizens Affairs | Bansud, Oriental Mindoro</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div id="headBellWrap">
                    @include('partials.admin_notification_bell')
                </div>
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 0.9rem;">Head Administrator</span>
                    <small class="text-success fw-semibold">
                        <i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i> Online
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

            <div class="stat-banner-grid services-banner-grid">
                <div class="stat-banner-card">
                    <div>
                        <p class="stat-banner-value">{{ number_format($serviceSummary['total'] ?? 0) }}</p>
                        <p class="stat-banner-label">Total Services</p>
                    </div>
                    <div class="stat-banner-icon"><i class="bi bi-grid-fill"></i></div>
                </div>

                <a href="{{ route('admin.head.services', array_merge(request()->except(['page', 'outcome']), ['outcome' => 'pending'])) }}#service-applications" class="stat-banner-card warning text-decoration-none text-dark">
                    <div>
                        <p class="stat-banner-value">{{ number_format($serviceSummary['pending'] ?? 0) }}</p>
                        <p class="stat-banner-label">Pending Applications</p>
                    </div>
                    <div class="stat-banner-icon"><i class="bi bi-hourglass-split"></i></div>
                </a>

                <a href="{{ route('admin.head.services', array_merge(request()->except(['page', 'outcome']), ['outcome' => 'completed'])) }}#service-applications" class="stat-banner-card success text-decoration-none text-dark">
                    <div>
                        <p class="stat-banner-value">{{ number_format($serviceSummary['completed'] ?? 0) }}</p>
                        <p class="stat-banner-label">Completed Applications</p>
                    </div>
                    <div class="stat-banner-icon"><i class="bi bi-check-circle-fill"></i></div>
                </a>
            </div>

            <div class="alert alert-info">
                Application status is read-only here for OSCA oversight. The Federation President accepts, rejects, and updates the processing status.
            </div>

            @include('admin.head.services.setup', ['part' => 'card'])

            {{-- Auto-filter applications --}}
            <div class="filter-container">
                <form method="GET" action="{{ route('admin.head.services') }}" id="filterForm" data-live-filter>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="filter-label">Search Senior</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                <input type="text" name="search" id="filterSearch" value="{{ request('search') }}"
                                       class="form-control bg-light border-start-0 ps-0" placeholder="Search name..." autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="filter-label">Section</label>
                            <select name="section" class="form-select bg-light auto-filter">
                                <option value="">All Sections</option>
                                @foreach(($sections ?? []) as $section)
                                    <option value="{{ $section['id'] }}" @selected((int) request('section') === $section['id'])>{{ $section['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="filter-label">Request Type</label>
                            <select name="service_name" class="form-select bg-light auto-filter">
                                <option value="">All Services</option>
                                @foreach(($services ?? []) as $s)
                                    <option value="{{ $s->title }}" {{ request('service_name') == $s->title ? 'selected' : '' }}>
                                        {{ $s->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="filter-label">Barangay</label>
                            <input type="text" name="barangay" id="filterBarangay" value="{{ request('barangay') }}"
                                   class="form-control bg-light" placeholder="e.g. Poblacion" autocomplete="off">
                        </div>
                        <div class="col-md-3">
                            <label class="filter-label">Status</label>
                            <select name="outcome" class="form-select bg-light auto-filter">
                                <option value="">All</option>
                                <option value="pending" @selected(request('outcome') === 'pending')>Pending</option>
                                <option value="completed" @selected(request('outcome') === 'completed')>Completed</option>
                                <option value="rejected" @selected(request('outcome') === 'rejected')>Rejected</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="filter-label">Stage</label>
                            <select name="status" class="form-select bg-light auto-filter">
                                <option value="">All Stages</option>
                                <option value="Pending" {{ request('status') == 'Pending' ? 'selected' : '' }}>Pending</option>
                                <option value="Received" {{ request('status') == 'Received' ? 'selected' : '' }}>Received</option>
                                <option value="Forwarded" {{ request('status') == 'Forwarded' ? 'selected' : '' }}>Forwarded</option>
                                <option value="At Mayor's Office" {{ request('status') == "At Mayor's Office" ? 'selected' : '' }}>At Mayor's Office</option>
                                <option value="Ready for Pickup" {{ request('status') == 'Ready for Pickup' ? 'selected' : '' }}>Ready for Pickup</option>
                                <option value="Claimed" {{ request('status') == 'Claimed' ? 'selected' : '' }}>Claimed</option>
                                <option value="Rejected" {{ request('status') == 'Rejected' ? 'selected' : '' }}>Rejected</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            @if(collect(['search','section','service_name','barangay','status','outcome'])->contains(fn ($key) => request()->filled($key)))
                                <a href="{{ route('admin.head.services') }}" class="btn btn-outline-secondary w-100 fw-semibold" title="Clear filters">
                                    <i class="bi bi-arrow-clockwise"></i><span class="ms-1">Clear</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>

            {{-- Applications table --}}
            <div class="table-card" id="service-applications">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h6 class="fw-bold m-0">
                        <i class="bi bi-file-earmark-text text-success me-2"></i> Service Applications
                    </h6>
                    <a href="{{ route('admin.reports.services', request()->only(['search', 'service_name', 'barangay', 'status', 'outcome'])) }}" class="btn btn-sm btn-outline-success">
                        <i class="bi bi-file-earmark-bar-graph me-1"></i> View in Reports
                    </a>
                </div>
                @php
                    $outcomeTabs = [
                        '' => ['All', $serviceSummary['applications'] ?? 0],
                        'pending' => ['Pending', $serviceSummary['pending'] ?? 0],
                        'completed' => ['Completed', $serviceSummary['completed'] ?? 0],
                        'rejected' => ['Rejected', $serviceSummary['rejected'] ?? 0],
                    ];
                @endphp
                @if(!empty($selectedSection['incentives']))
                    <div class="alert alert-success d-flex flex-wrap align-items-center justify-content-between gap-2 py-2">
                        <span><i class="bi bi-gift-fill me-1"></i> {{ $selectedSection['name'] }} are verified, endorsed and scheduled for payout by the OSCA Head.</span>
                        <a href="{{ route('admin.reports.incentives') }}" class="btn btn-sm btn-success"><i class="bi bi-check2-square me-1"></i> Open {{ $selectedSection['name'] }}</a>
                    </div>
                @endif
                <div class="outcome-tabs mb-3" role="tablist" aria-label="Filter applications by status">
                    @foreach($outcomeTabs as $outcomeKey => [$outcomeLabel, $outcomeCount])
                        <a href="{{ route('admin.head.services', array_filter(array_merge(request()->except(['page', 'outcome']), ['outcome' => $outcomeKey]), fn ($value) => $value !== '' && $value !== null)) }}#service-applications"
                           class="outcome-tab outcome-tab--{{ $outcomeKey ?: 'all' }} {{ (string) request('outcome', '') === $outcomeKey ? 'active' : '' }}"
                           role="tab" aria-selected="{{ (string) request('outcome', '') === $outcomeKey ? 'true' : 'false' }}">
                            {{ $outcomeLabel }} <span class="outcome-count">{{ number_format($outcomeCount) }}</span>
                        </a>
                    @endforeach
                </div>
                                <div data-live-results>
                                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Senior Citizen</th>
                                <th>Section</th>
                                <th>Request Type</th>
                                <th>Barangay</th>
                                <th>Status</th>
                                <th>Date Applied</th>
                                <th>Requirements</th>
                                <th class="text-end">View</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($applications ?? []) as $app)
                                <tr>
                                    <td class="fw-bold text-secondary">#{{ $app->id }}</td>
                                    <td class="fw-semibold">{{ $app->last_name }}, {{ $app->first_name }}</td>
                                    <td><span class="badge text-bg-light border fw-semibold">{{ $app->section_name ?? 'Other' }}</span></td>
                                    <td>{{ $app->service_name }}</td>
                                    <td>{{ $app->barangay ?? 'N/A' }}</td>
                                    <td>
                                        @if($app->step_status == 'Pending')
                                            <span class="badge bg-warning-subtle text-warning-emphasis border status-badge">Pending</span>
                                        @elseif($app->step_status == 'Received')
                                            <span class="badge bg-info-subtle text-info-emphasis border status-badge">Received</span>
                                        @elseif($app->step_status == 'Forwarded')
                                            <span class="badge bg-primary-subtle text-primary-emphasis border status-badge">Forwarded</span>
                                        @elseif($app->step_status == "At Mayor's Office")
                                            <span class="badge bg-primary-subtle text-primary-emphasis border status-badge">At Mayor's Office</span>
                                        @elseif($app->step_status == 'Ready for Pickup')
                                            <span class="badge bg-success-subtle text-success-emphasis border status-badge">Ready for Pickup</span>
                                        @elseif($app->step_status == 'Rejected')
                                            <span class="badge bg-danger-subtle text-danger-emphasis border status-badge">Rejected</span>
                                        @else
                                            <span class="badge bg-secondary status-badge">{{ $app->step_status }}</span>
                                        @endif
                                        <div>@include('partials.due_badge', ['application' => $app])</div>
                                    </td>
                                    <td>{{ $app->created_at }}</td>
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
                                        <div class="d-flex justify-content-end gap-1 flex-wrap">
                                            <button type="button" class="btn btn-sm btn-outline-primary action-btn"
                                                data-bs-toggle="modal" data-bs-target="#applicationDetailsModal"
                                                data-id="{{ $app->id }}"
                                                data-name="{{ $app->last_name }}, {{ $app->first_name }}"
                                                data-service="{{ $app->service_name }}"
                                                data-barangay="{{ $app->barangay ?? 'N/A' }}"
                                                data-status="{{ $app->step_status }}"
                                                data-date="{{ $app->created_at }}"
                                                data-reason="{{ $app->reject_reason ?? 'N/A' }}"
                                                data-contact="{{ $app->contact_number ?? 'N/A' }}">
                                                <i class="bi bi-eye"></i> View
                                            </button>
                                            @if($app->incentive_program)
                                                {{-- Incentives are handled by the Head: verify, endorse, schedule the payout. --}}
                                                <a href="{{ route('admin.reports.incentives', ['program' => $app->incentive_program, 'search' => $app->last_name]) }}" class="btn btn-sm btn-success action-btn">
                                                    <i class="bi bi-check2-square"></i> Verify
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-5">
                                        <i class="bi bi-grid fs-1 d-block mb-2 text-secondary" style="opacity:0.5;"></i>
                                        No service applications found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <p class="text-muted small px-2 pt-2 mb-0">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    The Federation President reviews requirements, accepts or rejects applications, and records the processing status. Financial incentives are verified here by the OSCA Head (Verify button).
                </p>
                @if(isset($applications) && method_exists($applications, 'hasPages') && $applications->hasPages())
                    <div class="mt-4 d-flex justify-content-end">{{ $applications->links() }}</div>
                @endif
                                </div>
            </div>
        </div>
    </main>
</div>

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
                    <div class="application-field"><span class="application-field-label">Application ID</span><span class="application-field-value" id="modal-id">—</span></div>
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

    document.getElementById('applicationDetailsModal').addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        const rawDate = btn.getAttribute('data-date');
        const status = btn.getAttribute('data-status') || '—';
        const statusEl = document.getElementById('modal-status');
        document.getElementById('modal-id').textContent = '#' + btn.getAttribute('data-id');
        document.getElementById('modal-name').textContent = btn.getAttribute('data-name');
        document.getElementById('modal-service').textContent = btn.getAttribute('data-service');
        document.getElementById('modal-barangay').textContent = btn.getAttribute('data-barangay');
        statusEl.textContent = status;
        statusEl.className = 'application-status ' + (
            ['Claimed', 'Ready for Pickup'].includes(status) ? 'is-success' :
            ['Pending', 'Received', 'Forwarded', "At Mayor's Office"].includes(status) ? 'is-warning' :
            status === 'Rejected' ? 'is-danger' : ''
        );
        document.getElementById('modal-date').textContent = rawDate
            ? new Date(rawDate.replace(' ', 'T')).toLocaleString('en-US', { month: 'short', day: '2-digit', year: 'numeric', hour: 'numeric', minute: '2-digit' })
            : '—';
        document.getElementById('modal-reason').textContent = btn.getAttribute('data-reason');
        document.getElementById('modal-contact').textContent = btn.getAttribute('data-contact');
    });
</script>
@include('admin.head.services.setup', ['part' => 'modals'])
</body>
</html>
