<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pensions & Allowances - SeniorCare</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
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
        .allowances-page .dashboard-container { padding-bottom: 100px; }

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

        .stat-mini-card {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 12px;
            min-height: 76px;
            padding: 12px 14px;
            border: 1px solid var(--card-border);
            border-left: 4px solid var(--primary-green);
            border-radius: 6px;
            background: #fff;
            box-shadow: 0 2px 7px rgba(15, 23, 42, .05);
            transition: transform .18s ease, box-shadow .18s ease;
            color: inherit;
            text-decoration: none;
        }

        .stat-mini-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 16px rgba(15, 23, 42, .1);
            color: inherit;
        }

        .stat-mini-card:focus-visible {
            outline: 3px solid rgba(37, 99, 235, .45);
            outline-offset: 2px;
        }

        .stat-mini-value {
            font-size: 1.45rem;
            font-weight: 800;
            line-height: 1;
        }

        .stat-mini-label {
            margin-top: 4px;
            color: var(--text-muted);
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            line-height: 1.25;
        }

        .stat-active { --stat-accent: #459b72; --stat-icon-bg: #edf7f1; }
        .stat-eligible { --stat-accent: #397fe0; --stat-icon-bg: var(--os-info-soft, #eff6ff); }
        .stat-claimed { --stat-accent: #159b91; --stat-icon-bg: #eaf8f7; }
        .stat-archived { --stat-accent: #718096; --stat-icon-bg: var(--os-ivory, #f1f5f9); }
        .stat-mini-card.stat-active,
        .stat-mini-card.stat-eligible,
        .stat-mini-card.stat-claimed,
        .stat-mini-card.stat-archived { border-left-color: var(--stat-accent); }
        .stat-mini-card.stat-active .stat-mini-value,
        .stat-mini-card.stat-eligible .stat-mini-value,
        .stat-mini-card.stat-claimed .stat-mini-value,
        .stat-mini-card.stat-archived .stat-mini-value {
            color: var(--stat-accent);
        }

        /* Table Card & Structure */
        .table-card, .content-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: 12px;
        }

        .custom-table {
            font-size: 0.8rem;
            border-collapse: collapse;
            width: 100%;
        }

        .custom-table th {
            background-color: var(--os-ivory-2, #f8fafc);
            color: var(--os-text-soft, #334155);
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: .025em;
            padding: 10px 12px;
            border: 1px solid var(--os-beige, #e2e8f0);
            white-space: nowrap;
        }

        .custom-table td {
            padding: 10px 12px;
            vertical-align: middle;
            border: 1px solid var(--os-beige, #e2e8f0);
            color: var(--os-text, #1e293b);
        }

        .custom-table tbody tr:nth-child(even) { background-color: var(--os-ivory-2, #fafafa); }
        .custom-table tbody tr:hover { background-color: var(--os-ivory, #f1f5f9); }
        .custom-table .empty-state-cell { height: 168px; }
        .empty-state-icon { color: var(--os-text-2, #64748b) !important; opacity: 1 !important; }

        .status-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 9px;
            border: 1px solid transparent;
            border-radius: 999px;
            font-size: .75rem;
            font-weight: 600;
            line-height: 1.2;
        }
        .status-pill--green { color: #166534; background: var(--os-success-soft, #dcfce7); border-color: #bbf7d0; }
        .status-pill--yellow { color: var(--os-warning-ink, #854d0e); background: var(--os-warning-soft, #fef9c3); border-color: #fde68a; }
        .status-pill--gray { color: var(--os-text-soft, #475569); background: var(--os-ivory, #f1f5f9); border-color: var(--os-border-strong, #cbd5e1); }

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
            font-size: .78rem;
            padding: 3px 7px;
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
            border-radius: 2px;
            font-weight: 600;
        }

        .allowances-page .filter-container { padding: 12px; margin-bottom: 12px; }
        .allowances-page .filter-label { display: block; min-height: 18px; }
        .allowances-page .filter-input,
        .allowances-page .filter-select {
            height: 44px;
            border: 1px solid var(--card-border) !important;
            border-radius: 4px !important;
        }
        .allowances-page .filter-input-group { height: 44px; }
        .allowances-page .filter-input-group .input-group-text {
            border: 1px solid var(--card-border);
            border-right: 0;
            border-radius: 4px 0 0 4px;
        }
        .allowances-page .filter-input-group .filter-input {
            border-left: 0 !important;
            border-radius: 0 4px 4px 0 !important;
        }
        .allowances-page .filter-actions .btn { min-height: 44px; }
        .allowances-page .table-card { overflow: hidden; }
        .allowances-page .table-responsive { overflow-x: auto; }
        .allowances-page .custom-table { min-width: 760px; }
        .allowances-page .workspace-banner-actions { gap: 20px !important; }

        .preview-modal .modal-dialog { max-width: 900px; }
        .preview-modal .modal-content { border: 0; border-radius: 4px; overflow: hidden; }
        .preview-frame { display: block; width: 100%; height: min(76vh, 720px); border: 0; }

        @media (max-width: 991px) {
            .sidebar-panel { margin-left: calc(-1 * var(--sidebar-width)); }
            .sidebar-panel.show { margin-left: 0; }
            .main-workspace { margin-left: 0; }
            .dashboard-container { padding: 15px; }
            .workspace-banner { padding: 12px 15px; }
        }

        @media (max-width: 767.98px) {
            .allowances-page .workspace-banner { align-items: flex-start; gap: 12px; }
            .allowances-page .workspace-banner-actions { gap: 12px !important; }
            .allowances-page .workspace-banner-actions > .text-end,
            .allowances-page .workspace-banner-actions > .rounded-circle { display: none !important; }
            .allowances-page .workspace-banner-actions .btn { white-space: nowrap; }
        }

        @media (max-width: 575.98px) {
            .allowances-page .stat-card-column { width: 100%; }
            .allowances-page .dashboard-container { padding: 14px 12px 100px; }
            .allowances-page .workspace-banner { flex-wrap: wrap; }
            .allowances-page .workspace-banner > div:first-child { min-width: 0; }
            .allowances-page .workspace-banner h4 { font-size: 1.1rem !important; }
            .allowances-page .workspace-banner-actions { margin-left: auto; }
            .allowances-page .workspace-banner-actions .btn { font-size: .75rem; padding: 7px 9px; }
        }
    </style>
</head>
<body class="allowances-page">

<div class="container-fluid p-0">
    <!-- Sidebar -->
    @include('admin.head.partials.sidebar')

    <!-- Main Workspace -->
    <main class="main-workspace">
        <!-- Top Banner -->
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div>
                    <h4 class="fw-bold mb-0" style="font-size: 1.35rem;">Pensions &amp; Allowances</h4>
                    <small class="text-secondary fw-semibold">Releases &amp; Claims: who is eligible and who has claimed, per Barangay</small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3 workspace-banner-actions">
                <div id="headBellWrap">
                    @include('partials.admin_notification_bell')
                </div>
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 0.9rem;">Head Administrator</span>
                    <small class="text-success fw-semibold"><i class="bi bi-circle-fill me-1" style="font-size: .78rem;"></i> Online</small>
                </div>
                <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px;">
                    <i class="bi bi-person-fill fs-4"></i>
                </div>
            </div>
        </header>

        <!-- Content -->
        <div class="dashboard-container">
            @include('admin.head.partials.pension_tabs', ['active' => 'releases'])

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-3">
                    <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <!-- Stat Summary Strip -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3 stat-card-column">
                    <a href="{{ route('admin.head.allowances') }}" class="stat-mini-card stat-active" aria-label="Filter active releases">
                        <div>
                            <div class="stat-mini-value">{{ $stats['total_releases'] }}</div>
                            <div class="stat-mini-label">Active Releases</div>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-3 stat-card-column">
                    <a href="{{ route('admin.head.allowances', ['claim_status' => 'eligible']) }}" class="stat-mini-card stat-eligible" aria-label="Filter releases with eligible beneficiaries">
                        <div>
                            <div class="stat-mini-value">{{ $stats['total_eligible'] }}</div>
                            <div class="stat-mini-label">Eligible Beneficiaries</div>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-3 stat-card-column">
                    <a href="{{ route('admin.head.allowances', ['claim_status' => 'claimed']) }}" class="stat-mini-card stat-claimed" aria-label="Filter releases with claimed beneficiaries">
                        <div>
                            <div class="stat-mini-value">{{ $stats['total_claimed'] }}</div>
                            <div class="stat-mini-label">Claimed</div>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-3 stat-card-column">
                    <a href="{{ route('admin.head.allowances', ['archived' => 1]) }}" class="stat-mini-card stat-archived" aria-label="View archived releases">
                        <div>
                            <div class="stat-mini-value">{{ $stats['archived'] }}</div>
                            <div class="stat-mini-label">Archived Releases</div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Filters (auto-filter, consistent with Events index) -->
            <div class="filter-container">
                <form method="GET" action="{{ route('admin.head.allowances') }}" id="filterForm" data-live-filter>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="filter-label">Search Release Title</label>
                            <div class="input-group filter-input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                <input type="text" name="search" id="filterSearch" value="{{ request('search') }}"
                                       class="form-control filter-input bg-light border-start-0 ps-0"
                                       placeholder="Release title..." autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="filter-label">Barangay Scope</label>
                            <select name="barangay" class="form-select filter-select bg-light auto-filter">
                                <option value="">All Barangays</option>
                                @foreach($barangays as $b)
                                    <option value="{{ $b->name }}" {{ request('barangay') == $b->name ? 'selected' : '' }}>{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-auto filter-actions">
                            @if(request()->hasAny(['search', 'barangay', 'claim_status']))
                                <a href="{{ route('admin.head.allowances') }}" class="btn btn-outline-secondary fw-semibold">
                                    <i class="bi bi-arrow-clockwise me-1"></i> Clear
                                </a>
                            @endif
                        </div>
                        <div class="col-md-auto ms-md-auto filter-actions">
                            <a href="{{ route('admin.head.allowances', array_merge(request()->except(['page', 'archived']), ['archived' => ($showArchived ?? false) ? 0 : 1])) }}" class="btn btn-outline-secondary fw-semibold">
                                <i class="bi bi-archive me-1"></i>{{ ($showArchived ?? false) ? 'Back to Active' : 'View Archived' }}
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Releases Table -->
            <div class="table-card">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <div>
                        <h6 class="fw-bold m-0">{{ ($showArchived ?? false) ? 'Archived Allowance Releases' : 'Active Allowance Releases' }}</h6>
                        <small class="text-muted">{{ ($showArchived ?? false) ? 'Completed releases' : 'Current releases' }}</small>
                    </div>
                    @unless($showArchived ?? false)
                        <a href="{{ route('admin.head.allowances.create') }}" class="btn btn-success fw-semibold">
                            Create Pension / Allowance
                        </a>
                    @endunless
                </div>
                <div data-live-results>
                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="text-start ps-4">Release Title</th>
                                <th class="text-start">Barangay Scope</th>
                                <th class="text-start">Date Released</th>
                                <th class="text-center">Eligible</th>
                                <th class="text-center">Claimed</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($releases as $r)
                                @php $c = $counts[$r->id] ?? null; @endphp
                                <tr>
                                    <td class="text-start ps-4">
                                        <div class="fw-bold text-success">{{ $r->title }}</div>
                                        <small class="text-muted">{{ \App\Services\IncentivePayouts::typeLabel($r->release_type ?? null, config('portal_content.allowance_categories.' . ($r->program_key ?? ''), 'Allowance')) }}</small>
                                        <small class="d-block text-muted">
                                            {{ config('portal_content.allowance_funding_levels.' . ($r->funding_level ?? ''), 'Not recorded') }}{{ $r->funding_agency ? ' — ' . $r->funding_agency : '' }}
                                        </small>
                                    </td>
                                    <td class="text-start">
                                        <span class="badge bg-light text-dark border">
                                            {{ $r->barangay_name ?? 'All Barangays' }}
                                        </span>
                                    </td>
                                    <td class="small text-start"><i class="bi bi-calendar3 text-muted me-1"></i>{{ \Carbon\Carbon::parse($r->date_released)->format('M d, Y') }}</td>
                                    <td class="text-center fw-bold">{{ $c->eligible_count ?? 0 }}</td>
                                    <td class="text-center">
                                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">
                                            {{ $c->claimed_count ?? 0 }} / {{ $c->eligible_count ?? 0 }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                                            <a href="{{ route('admin.head.allowances.view', $r->id) }}" class="btn btn-sm btn-outline-success action-btn">
                                                <i class="bi bi-eye"></i> View
                                            </a>
                                            @if(!($showArchived ?? false) && $r->approval_status === 'approved' && $r->date_released && $r->date_released <= today()->toDateString())
                                                <form method="POST" action="{{ route('admin.head.allowances.end', $r->id) }}" data-confirm="Close this payout? Whoever did not claim will be recorded as No Show. Then set their next date in Follow-up &amp; Review.">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-danger action-btn">Close release</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted empty-state-cell">
                                        <i class="bi bi-cash-stack fs-2 d-block mb-2 empty-state-icon" aria-hidden="true"></i>
                                        <div>No allowance release matches the filter.</div>
                                        <small class="d-block mt-1">No releases yet? Click 'Create Pension / Allowance' to start.</small>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($releases->hasPages())
                    <div class="mt-3 d-flex justify-content-end p-3">
                        {{ $releases->links() }}
                    </div>
                @endif
                </div>
            </div>

        </div>
    </main>
</div>

<div class="modal fade preview-modal" id="allowancePreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-header py-2">
                <div><h5 class="modal-title fw-bold" id="allowancePreviewTitle">Allowance Release</h5><small class="text-muted">Read-only details</small></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0"><iframe class="preview-frame" id="allowancePreviewFrame" title="Allowance release details"></iframe></div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Sidebar Toggle for Mobile
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');

    // Delegated, so it still works after the list is refreshed while searching.
    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href*="/admin/allowances/release/"]');
        if (!link) return;
        {
            event.preventDefault();
            document.getElementById('allowancePreviewFrame').src = link.href + '?embed=1';
            document.getElementById('allowancePreviewTitle').textContent = link.closest('tr')?.querySelector('td:first-child')?.textContent.trim() || 'Allowance Release';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('allowancePreviewModal')).show();
        }
    });

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => {
            sidebarPanel.classList.toggle('show');
        });
    }

    // Auto-filter (consistent with Events index)
    document.querySelectorAll('.auto-filter').forEach(function (el) {
        el.addEventListener('change', function () {
            /* handled by osca-live-filter.js */
        });
    });
    let searchTimer = null;
    const searchInput = document.getElementById('filterSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                /* handled by osca-live-filter.js */
            }, 500);
        });
    }
</script>
</body>
</html>
