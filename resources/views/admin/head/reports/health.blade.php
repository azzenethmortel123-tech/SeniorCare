<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quarterly Health Report - SeniorCare</title>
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
            font-size: .78rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            margin-bottom: 4px;
        }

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
        }

        /* ===== Report Cards (Main Reports Landing) ===== */
        .report-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: 20px;
            height: 100%;
            display: flex;
            flex-direction: column;
            transition: border-color 0.15s ease;
        }
        .report-card:hover {
            border-color: var(--primary-green);
        }
        .report-icon {
            width: 48px;
            height: 48px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            margin-bottom: 12px;
            background: #f1f5f9;
            color: #334155;
        }
        .report-title {
            font-weight: 700;
            font-size: 0.95rem;
            color: var(--text-dark);
            margin-bottom: 6px;
        }
        .report-desc {
            font-size: 0.82rem;
            color: var(--text-muted);
            flex-grow: 1;
            margin-bottom: 14px;
            line-height: 1.45;
        }

        /* ===== Formal Document / Print Styles ===== */
        .print-only { display: none; }
        .screen-only { display: block; }

        .print-letterhead {
            text-align: center;
            margin-bottom: 18px;
            border-bottom: 2px solid #000;
            padding-bottom: 12px;
        }
        .print-letterhead .republic {
            font-size: 11pt;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 2px 0;
            letter-spacing: 0.5px;
        }
        .print-letterhead .address {
            font-size: 10pt;
            margin: 0 0 1px 0;
        }
        .print-letterhead .office {
            font-size: 12pt;
            font-weight: 700;
            margin: 4px 0 2px 0;
            text-transform: uppercase;
        }

        .print-title {
            text-align: center;
            font-size: 13pt;
            font-weight: 700;
            text-transform: uppercase;
            margin: 16px 0 6px 0;
            letter-spacing: 0.3px;
        }
        .print-subtitle {
            text-align: center;
            font-size: 10pt;
            margin-bottom: 10px;
            color: #333;
        }
        .print-meta {
            display: flex;
            justify-content: space-between;
            font-size: 9pt;
            margin-bottom: 14px;
            border-top: 1px solid #999;
            border-bottom: 1px solid #999;
            padding: 6px 0;
        }

        .print-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }
        .print-table th {
            background: #e8e8e8 !important;
            color: #000 !important;
            border: 1px solid #000 !important;
            padding: 5px 6px !important;
            font-size: 8.5pt !important;
            text-transform: uppercase;
            font-weight: 700;
        }
        .print-table td {
            border: 1px solid #555 !important;
            padding: 4px 6px !important;
            color: #000 !important;
            font-size: 9pt !important;
        }
        .print-table tbody tr:nth-child(even) {
            background: #f5f5f5 !important;
        }

        .print-footer {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            page-break-inside: avoid;
        }
        .print-signature {
            width: 40%;
            text-align: center;
        }
        .print-signature .line {
            border-top: 1px solid #000;
            margin-top: 50px;
            padding-top: 6px;
            font-size: 10pt;
            font-weight: 600;
        }
        .print-signature .role {
            font-size: 9pt;
            color: #333;
            margin-top: 2px;
        }
        .print-generated-note {
            text-align: center;
            font-size: 8pt;
            color: #666;
            margin-top: 24px;
            font-style: italic;
        }

        /* Metric value override for reports */
        .metric-value {
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0;
            color: var(--text-dark);
            line-height: 1;
        }

        @media print {
            body {
                background: #fff !important;
                font-size: 10pt;
                color: #000;
            }
            .sidebar-panel,
            .workspace-banner,
            .screen-only,
            .filter-container,
            .btn,
            .no-print,
            #sidebarToggle {
                display: none !important;
            }
            .main-workspace {
                margin-left: 0 !important;
            }
            .dashboard-container {
                padding: 0 !important;
            }
            .print-only {
                display: block !important;
            }
            .content-card, .table-card {
                border: none !important;
                padding: 0 !important;
                box-shadow: none !important;
            }
            .custom-table, .print-table {
                font-size: 9pt !important;
            }
            .badge {
                border: 1px solid #333 !important;
                color: #000 !important;
                background: transparent !important;
            }
            a { text-decoration: none; color: #000; }
        }

    </style>
    <style>@include('admin.head.reports._formal-overrides')</style>
    <style>
        .health-card { margin-bottom: 18px; }
        .health-card-head { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; margin-bottom: 12px; }
        .health-card-head h2 { margin: 0; color: var(--primary-green); font-size: 1.02rem; font-weight: 700; }
        .health-card-head p { margin: 2px 0 0; color: var(--text-muted); font-size: .82rem; }
        .health-tag { display: inline-block; margin: 1px 3px 1px 0; padding: 2px 7px; border: 1px solid #cbd5e1; border-radius: 3px; background: #f8fafc; color: #334155; font-size: .76rem; font-weight: 600; }
        .health-tag.is-contagious { border-color: #e6b8b8; background: #fdf0f0; color: #a12626; }
        .health-tag.is-assess, .health-tag.is-untreated { border-color: #e7d48f; background: #fdf8e6; color: #7a5c00; }
        .health-level { display: inline-block; padding: 3px 8px; border-radius: 3px; font-size: .75rem; font-weight: 700; white-space: nowrap; }
        .health-level.is-urgent { background: #a12626; color: #fff; }
        .health-level.is-check { background: #fdf8e6; border: 1px solid #e7d48f; color: #7a5c00; }
        tr.health-priority td:first-child { box-shadow: inset 3px 0 0 #a12626; }
        .health-letter-cell .btn { display: inline-flex; gap: 5px; align-items: center; width: auto !important; min-width: 0; height: auto; padding: 4px 10px !important; }
        .health-empty { padding: 30px 12px; color: var(--text-muted); text-align: center; }
        /* Cards on a phone screen only; on paper the tables stay tables. */
        @media screen and (max-width: 767px) {
            .health-stack { min-width: 0 !important; }
            .health-stack thead { display: none; }
            .health-stack, .health-stack tbody, .health-stack tr, .health-stack td { display: block; width: 100%; }
            .health-stack tr { margin-bottom: 10px; padding: 10px 12px; border: 1px solid var(--card-border); border-radius: 4px; background: #fff; }
            .health-stack tr.health-priority { border-left: 4px solid #a12626; }
            .health-stack tr.health-priority td:first-child { box-shadow: none; }
            .health-stack td { display: flex; gap: 12px; justify-content: space-between; padding: 4px 0 !important; border: 0 !important; text-align: right; }
            .health-stack td::before { content: attr(data-label); flex: 0 0 38%; color: var(--text-muted); font-size: .76rem; font-weight: 700; text-align: left; text-transform: uppercase; }
            .health-stack td.health-letter-cell .btn { justify-content: center; width: 100% !important; }
            .health-stack td.health-letter-cell::before { display: none; }
        }
    </style>
</head>
<body>
<div class="container-fluid p-0">
    @include('admin.head.partials.sidebar')

    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border no-print" id="sidebarToggle"><i class="bi bi-list fs-4"></i></button>
                <div>
                    <h4 class="fw-bold mb-0" style="font-size: 1.35rem;">Health Monitoring</h4>
                    <small class="text-secondary fw-semibold">Office of Senior Citizens Affairs | Bansud, Oriental Mindoro</small>
                </div>
            </div>
            <div class="d-flex gap-2 no-print">
                <button onclick="window.print()" class="btn btn-sm btn-outline-secondary fw-bold"><i class="bi bi-printer me-1"></i> Print</button>
                <a href="{{ route('admin.head.reports') }}" class="btn btn-sm btn-outline-success fw-bold"><i class="bi bi-arrow-left me-1"></i> Back</a>
            </div>
        </header>

        <div class="dashboard-container">
            @include('partials.health_tabs', ['active' => 'checkups', 'checkupsUrl' => route('admin.reports.health'), 'referralsUrl' => route('admin.health_referrals.index')])
            @foreach(['success', 'warning'] as $tone)
                @if(session($tone))<div class="alert alert-{{ $tone }} no-print" role="status">{{ session($tone) }}</div>@endif
            @endforeach
            @include('reports.partials.document-header', ['title' => 'Health Monitoring Report'])

            <section class="osca-stat-grid no-print">
                <a href="{{ route('admin.reports.health') }}#flagged" class="osca-stat tone-gold">
                    <span class="osca-stat-icon"><i class="bi bi-capsule"></i></span>
                    <span>
                        <span class="osca-stat-value d-block">{{ $allFlags->count() }}</span>
                        <span class="osca-stat-label d-block">Illness not treated</span>
                    </span>
                </a>
                <a href="{{ route('admin.reports.health', ['level' => 'urgent']) }}#flagged" class="osca-stat tone-red">
                    <span class="osca-stat-icon"><i class="bi bi-exclamation-triangle-fill"></i></span>
                    <span>
                        <span class="osca-stat-value d-block">{{ $priorityCount }}</span>
                        <span class="osca-stat-label d-block">Priority check-up</span>
                        <span class="osca-stat-hint">Possibly contagious or not yet assessed</span>
                    </span>
                </a>
                <a href="{{ route('admin.reports.health', ['level' => 'check_up']) }}#flagged" class="osca-stat tone-green">
                    <span class="osca-stat-icon"><i class="bi bi-clipboard2-pulse"></i></span>
                    <span>
                        <span class="osca-stat-value d-block">{{ $allFlags->count() - $priorityCount }}</span>
                        <span class="osca-stat-label d-block">Check-up recommended</span>
                    </span>
                </a>
                <a href="#updates" class="osca-stat tone-green">
                    <span class="osca-stat-icon"><i class="bi bi-calendar-check"></i></span>
                    <span>
                        <span class="osca-stat-value d-block">{{ $submittedThisQuarter }} <small class="text-muted fs-6">/ {{ $totalSeniors }}</small></span>
                        <span class="osca-stat-label d-block">Health updates in Q{{ $currentQuarter }} {{ $currentYear }}</span>
                    </span>
                </a>
            </section>

            <section class="content-card health-card" id="flagged">
                <div class="health-card-head">
                    <div>
                        <h2><i class="bi bi-flag-fill me-1"></i> Seniors Needing a Check-up</h2>
                        <p>Priority cases come first, then the oldest. The system only recommends; a health professional decides.</p>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2 no-print">
                        <span class="badge bg-success">{{ $flagged->count() }} flagged</span>
                    </div>
                </div>
                @php $openReferrals = \App\Services\HealthReferrals::openForMany($flagged->pluck('senior_id')); @endphp

                <form method="GET" action="{{ route('admin.reports.health') }}#flagged" class="row g-2 align-items-end mb-3 no-print">
                    <input type="hidden" name="quarter" value="{{ request('quarter') }}">
                    <input type="hidden" name="year" value="{{ request('year') }}">
                    <div class="col-12 col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1" for="healthSearch">Search</label>
                        <input type="search" id="healthSearch" name="search" class="form-control form-control-sm" placeholder="Senior's name" value="{{ request('search') }}">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1" for="healthIllness">Illness</label>
                        <select id="healthIllness" name="illness" class="form-select form-select-sm">
                            <option value="">All illnesses</option>
                            @foreach($illnessOptions as $illness)
                                <option value="{{ $illness }}" @selected(request('illness') === $illness)>{{ $illness }}</option>
                            @endforeach
                            <option value="others" @selected(request('illness') === 'others')>Others (not on the list)</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1" for="healthLevel">Flag</label>
                        <select id="healthLevel" name="level" class="form-select form-select-sm">
                            <option value="">All flags</option>
                            <option value="urgent" @selected(request('level') === 'urgent')>Priority</option>
                            <option value="check_up" @selected(request('level') === 'check_up')>Check-up</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1" for="healthBarangay">Barangay</label>
                        <select id="healthBarangay" name="barangay_id" class="form-select form-select-sm">
                            <option value="">All</option>
                            @foreach($barangays as $barangay)
                                <option value="{{ $barangay->id }}" @selected((string) request('barangay_id') === (string) $barangay->id)>{{ $barangay->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <button type="submit" class="btn btn-sm btn-success w-100 fw-bold"><i class="bi bi-funnel-fill me-1"></i> Filter</button>
                    </div>
                </form>

                @if($flagged->isEmpty())
                    <div class="health-empty"><i class="bi bi-check-circle me-1"></i> No flagged seniors for these filters.</div>
                @else
                    <div class="table-responsive">
                        <table class="table custom-table align-middle mb-0 health-stack">
                            <thead>
                                <tr>
                                    <th>Senior</th>
                                    <th>Barangay</th>
                                    <th>Age</th>
                                    <th>Not treated</th>
                                    <th>Flag</th>
                                    <th class="no-print">Referral</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($flagged as $item)
                                    <tr class="{{ $item->level === 'urgent' ? 'health-priority' : '' }}">
                                        <td data-label="Senior" class="fw-semibold">{{ $item->name }}</td>
                                        <td data-label="Barangay">{{ $item->barangay_name }}</td>
                                        <td data-label="Age">{{ $item->age }}</td>
                                        <td data-label="Not treated">
                                            <span>
                                                @foreach($item->untreated as $illness)
                                                    @php
                                                        $tone = $item->contagious->contains($illness) ? 'is-contagious' : ($item->to_assess->contains($illness) ? 'is-assess' : 'is-untreated');
                                                        $note = ['is-contagious' => 'Possibly contagious', 'is-assess' => 'Needs assessment', 'is-untreated' => null][$tone];
                                                    @endphp
                                                    <span class="health-tag {{ $tone }}">{{ $illness }}@if($note) · {{ $note }}@endif</span>
                                                @endforeach
                                            </span>
                                        </td>
                                        <td data-label="Flag">
                                            <span class="health-level {{ $item->level === 'urgent' ? 'is-urgent' : 'is-check' }}">{{ $item->level === 'urgent' ? 'Priority' : 'Check-up' }}</span>
                                        </td>
                                        <td class="no-print health-letter-cell">
                                            @php $openReferral = $openReferrals->get($item->senior_id); @endphp
                                            @if($openReferral)
                                                <span class="d-inline-flex flex-wrap gap-1 align-items-center">
                                                    <a href="{{ route('admin.health_referrals.show', $openReferral->id) }}" class="btn btn-sm btn-outline-success text-nowrap" title="See what happened after the referral"><i class="bi bi-clock-history"></i> {{ \App\Services\HealthReferrals::label($openReferral->status) }}</a>
                                                    <a href="{{ route('admin.reports.health.letter', $item->senior_id) }}" class="btn btn-sm btn-outline-secondary text-nowrap" title="See the letter that was sent"><i class="bi bi-file-earmark-text"></i> Letter</a>
                                                </span>
                                            @elseif(\App\Services\HealthReferrals::ready())
                                                <form method="POST" action="{{ route('admin.reports.health.referral', $item->senior_id) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success text-nowrap" title="The senior gets the letter to print, and their barangay sees it"><i class="bi bi-send-check"></i> Send referral</button>
                                                </form>
                                            @else
                                                <a href="{{ route('admin.reports.health.letter', $item->senior_id) }}" class="btn btn-sm btn-outline-success text-nowrap"><i class="bi bi-file-earmark-text"></i> Letter</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="content-card health-card" id="updates">
                <div class="health-card-head">
                    <div>
                        <h2><i class="bi bi-clock-history me-1"></i> Quarterly Health Updates</h2>
                        <p>What seniors reported each quarter.</p>
                    </div>
                    <span class="badge bg-success">{{ $updates->count() }} records</span>
                </div>

                <form method="GET" action="{{ route('admin.reports.health') }}#updates" class="row g-2 align-items-end mb-3 no-print">
                    @foreach(['search', 'illness', 'level', 'barangay_id'] as $keep)
                        <input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">
                    @endforeach
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1" for="healthQuarter">Quarter</label>
                        <select id="healthQuarter" name="quarter" class="form-select form-select-sm">
                            <option value="">All</option>
                            @foreach([1, 2, 3, 4] as $q)
                                <option value="{{ $q }}" @selected((string) request('quarter') === (string) $q)>Q{{ $q }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1" for="healthYear">Year</label>
                        <input type="number" id="healthYear" name="year" class="form-control form-control-sm" placeholder="{{ $currentYear }}" value="{{ request('year') }}">
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn btn-sm btn-success w-100 fw-bold"><i class="bi bi-funnel-fill me-1"></i> Filter</button>
                    </div>
                </form>

                @if($updates->isEmpty())
                    <div class="health-empty">No health updates recorded yet.</div>
                @else
                    <div class="table-responsive">
                        <table class="table custom-table align-middle mb-0 health-stack">
                            <thead>
                                <tr>
                                    <th>Senior</th>
                                    <th>Barangay</th>
                                    <th>Quarter</th>
                                    <th>Weight</th>
                                    <th>Height</th>
                                    <th>Illnesses reported</th>
                                    <th>Notes</th>
                                    <th>Submitted</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($updates as $u)
                                    <tr>
                                        <td data-label="Senior" class="fw-semibold">{{ $u->last_name }}, {{ $u->first_name }}</td>
                                        <td data-label="Barangay">{{ $u->barangay_name ?? 'N/A' }}</td>
                                        <td data-label="Quarter">Q{{ $u->quarter }} {{ $u->year }}</td>
                                        <td data-label="Weight">{{ $u->weight_kg ? $u->weight_kg . ' kg' : '—' }}</td>
                                        <td data-label="Height">{{ $u->height_in ? $u->height_in . ' in' : '—' }}</td>
                                        <td data-label="Illnesses reported">
                                            <span>
                                                @forelse($illnessSnapshots->get($u->id, collect()) as $snapshot)
                                                    <span class="health-tag {{ $snapshot->treatment_status === 'Oo' ? '' : 'is-untreated' }}">{{ $snapshot->illness_name }} · {{ $snapshot->treatment_status === 'Oo' ? 'Treated' : 'Not treated' }}</span>
                                                @empty
                                                    —
                                                @endforelse
                                            </span>
                                        </td>
                                        <td data-label="Notes" class="small text-muted">{{ \Illuminate\Support\Str::limit($u->notes, 40) ?: '—' }}</td>
                                        <td data-label="Submitted" class="small text-muted">{{ \Carbon\Carbon::parse($u->submitted_at)->format('M d, Y') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </main>
</div>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
</script>
@include('reports.partials.report-kit')
</body>
</html>
