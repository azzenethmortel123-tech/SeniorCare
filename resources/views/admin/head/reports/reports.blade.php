<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Reports - SeniorCare</title>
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
</head>
<body>

<div class="container-fluid p-0">
    <!-- Sidebar -->
    @include('admin.head.partials.sidebar')

    <!-- Main Workspace -->
    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div>
                    <h4 class="fw-bold mb-0" style="font-size: 1.35rem;">System Reports & Analytics</h4>
                    <small class="text-secondary fw-semibold">Office of Senior Citizens Affairs | Bansud, Oriental Mindoro</small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 0.9rem;">Head Administrator</span>
                    <small class="text-secondary"><i class="bi bi-circle-fill text-success me-1" style="font-size: .78rem;"></i> Online</small>
                </div>
                <div class="bg-secondary text-white rounded-1 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="bi bi-person-fill fs-5"></i>
                </div>
            </div>
        </header>

        <div class="dashboard-container">

            <!-- Summary Metrics -->
            @include('reports.partials.document-header', ['title' => 'OSCA Reports Summary'])
            <div class="row g-3 mb-4">
                <div class="col-xl-3 col-md-6">
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Total Seniors</div>
                            <h4 class="metric-value">{{ $summary['total_seniors'] ?? 0 }}</h4>
                        </div>
                        <div class="metric-icon bg-success-subtle text-success">
                            <i class="bi bi-people-fill"></i>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Total Events</div>
                            <h4 class="metric-value">{{ $summary['total_events'] ?? 0 }}</h4>
                        </div>
                        <div class="metric-icon bg-primary-subtle text-primary">
                            <i class="bi bi-calendar-event-fill"></i>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Allowance Releases</div>
                            <h4 class="metric-value">{{ $summary['total_allowances'] ?? 0 }}</h4>
                        </div>
                        <div class="metric-icon bg-warning-subtle text-warning">
                            <i class="bi bi-cash-stack"></i>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Archived Events</div>
                            <h4 class="metric-value">{{ $summary['archived_events'] ?? 0 }}</h4>
                        </div>
                        <div class="metric-icon bg-secondary-subtle text-secondary">
                            <i class="bi bi-archive-fill"></i>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Archived Announcements</div>
                            <h4 class="metric-value">{{ $summary['archived_announcements'] ?? 0 }}</h4>
                        </div>
                        <div class="metric-icon bg-secondary-subtle text-secondary">
                            <i class="bi bi-megaphone-fill"></i>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Archived Allowances</div>
                            <h4 class="metric-value">{{ $summary['archived_allowance_releases'] ?? 0 }}</h4>
                        </div>
                        <div class="metric-icon bg-secondary-subtle text-secondary">
                            <i class="bi bi-cash-stack"></i>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Service Requests</div>
                            <h4 class="metric-value">{{ $summary['total_services'] ?? 0 }}</h4>
                            @php $serviceOutcomes = $summary['service_outcomes'] ?? []; @endphp
                            <div class="small fw-semibold mt-1">
                                <a href="{{ route('admin.reports.services', ['outcome' => 'pending']) }}" class="text-decoration-none d-inline-block py-1" style="color:#8F4A08;">Pending {{ $serviceOutcomes['pending'] ?? 0 }}</a>
                                <span class="text-muted">·</span>
                                <a href="{{ route('admin.reports.services', ['outcome' => 'completed']) }}" class="text-decoration-none d-inline-block py-1" style="color:#1F6B3D;">Completed {{ $serviceOutcomes['completed'] ?? 0 }}</a>
                                <span class="text-muted">·</span>
                                <a href="{{ route('admin.reports.services', ['outcome' => 'rejected']) }}" class="text-decoration-none d-inline-block py-1" style="color:#A61F14;">Rejected {{ $serviceOutcomes['rejected'] ?? 0 }}</a>
                            </div>
                        </div>
                        <div class="metric-icon bg-info-subtle text-info">
                            <i class="bi bi-grid-fill"></i>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Incentives Claimed</div>
                            <h4 class="metric-value">{{ $summary['total_incentives_claimed'] ?? 0 }}</h4>
                        </div>
                        <div class="metric-icon bg-warning-subtle text-warning">
                            <i class="bi bi-cake2-fill"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reports Grid -->
            <h5 class="fw-bold mb-3"><i class="bi bi-file-earmark-bar-graph text-success me-2"></i> Available Reports</h5>

            <div class="row g-4">
                <!-- 1. Senior Citizen Report -->
                <div class="col-lg-4 col-md-6">
                    <div class="report-card">
                        <div class="report-icon bg-success-subtle text-success">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <div class="report-title">Senior Citizen Report</div>
                        <div class="report-desc">
                            Complete masterlist of all registered senior citizens with personal details, OSCA ID, and status.
                        </div>
                        <a href="{{ route('admin.reports.seniors') }}" class="btn btn-success fw-bold w-100" style="background-color: var(--primary-green); border: none;">
                            <i class="bi bi-file-earmark-text me-1"></i> Generate Report
                        </a>
                    </div>
                </div>

                <!-- 2. Attendance Report per Event -->
                <div class="col-lg-4 col-md-6">
                    <div class="report-card">
                        <div class="report-icon bg-primary-subtle text-primary">
                            <i class="bi bi-clipboard-check-fill"></i>
                        </div>
                        <div class="report-title">Attendance Report per Event</div>
                        <div class="report-desc">
                            View attendance records of seniors for each event or activity conducted by OSCA.
                        </div>
                        <a href="{{ route('admin.reports.attendance') }}" class="btn btn-outline-primary fw-bold w-100">
                            <i class="bi bi-file-earmark-text me-1"></i> Generate Report
                        </a>
                    </div>
                </div>

                <!-- 3. Allowance Release Report -->
                <div class="col-lg-4 col-md-6">
                    <div class="report-card">
                        <div class="report-icon bg-warning-subtle text-warning">
                            <i class="bi bi-cash-coin"></i>
                        </div>
                        <div class="report-title">Allowance Release Report</div>
                        <div class="report-desc">
                            Detailed list of all allowance releases, including beneficiary and release date.
                        </div>
                        <a href="{{ route('admin.reports.allowances') }}" class="btn btn-outline-warning fw-bold w-100">
                            <i class="bi bi-file-earmark-text me-1"></i> Generate Report
                        </a>
                    </div>
                </div>

                <!-- 4. Claimed vs Unclaimed Report -->
                <div class="col-lg-4 col-md-6">
                    <div class="report-card">
                        <div class="report-icon bg-info-subtle text-info">
                            <i class="bi bi-pie-chart-fill"></i>
                        </div>
                        <div class="report-title">Claimed vs Unclaimed Report</div>
                        <div class="report-desc">
                            Comparative report of claimed and unclaimed allowances for monitoring and follow-up.
                        </div>
                        <a href="{{ route('admin.reports.claimed') }}" class="btn btn-outline-info fw-bold w-100">
                            <i class="bi bi-file-earmark-text me-1"></i> Generate Report
                        </a>
                    </div>
                </div>

                <!-- 5. Monthly Report -->
                <div class="col-lg-4 col-md-6">
                    <div class="report-card">
                        <div class="report-icon bg-secondary-subtle text-secondary">
                            <i class="bi bi-calendar-month"></i>
                        </div>
                        <div class="report-title">Monthly Report</div>
                        <div class="report-desc">
                            Consolidated monthly summary of seniors, events, allowances, and service requests.
                        </div>
                        <a href="{{ route('admin.reports.monthly') }}" class="btn btn-outline-secondary fw-bold w-100">
                            <i class="bi bi-file-earmark-text me-1"></i> Generate Report
                        </a>
                    </div>
                </div>

                <!-- 6. Barangay Report -->
                <div class="col-lg-4 col-md-6">
                    <div class="report-card">
                        <div class="report-icon bg-danger-subtle text-danger">
                            <i class="bi bi-geo-alt-fill"></i>
                        </div>
                        <div class="report-title">Barangay Report</div>
                        <div class="report-desc">
                            Breakdown of senior citizens and activities per barangay for local monitoring.
                        </div>
                        <a href="{{ route('admin.reports.barangay') }}" class="btn btn-outline-danger fw-bold w-100">
                            <i class="bi bi-file-earmark-text me-1"></i> Generate Report
                        </a>
                    </div>
                </div>

                <!-- 7. Senior Incentive Report -->
                <div class="col-lg-4 col-md-6">
                    <div class="report-card">
                        <div class="report-icon bg-warning-subtle text-warning">
                            <i class="bi bi-gift-fill"></i>
                        </div>
                        <div class="report-title">Senior Incentive Report</div>
                        <div class="report-desc">
                            Provincial, Municipal and ECAP incentives: who can apply, lists to submit, payouts and amounts received.
                        </div>
                        <a href="{{ route('admin.reports.incentives') }}" class="btn btn-outline-warning fw-bold w-100">
                            <i class="bi bi-file-earmark-text me-1"></i> Generate Report
                        </a>
                    </div>
                </div>

                <!-- 8. Service Request Report -->
                <div class="col-lg-4 col-md-6">
                    <div class="report-card">
                        <div class="report-icon bg-success-subtle text-success">
                            <i class="bi bi-grid-3x3-gap-fill"></i>
                        </div>
                        <div class="report-title">Service Request Report</div>
                        <div class="report-desc">
                            Summary of all service applications (Financial, Medical, ID Replacement, etc.) with status.
                        </div>
                        <a href="{{ route('admin.reports.services') }}" class="btn btn-outline-success fw-bold w-100">
                            <i class="bi bi-file-earmark-text me-1"></i> Generate Report
                        </a>
                    </div>
                </div>

                <!-- 9. Performance Report -->
                <div class="col-lg-4 col-md-6">
                    <div class="report-card">
                        <div class="report-icon bg-primary-subtle text-primary">
                            <i class="bi bi-speedometer2"></i>
                        </div>
                        <div class="report-title">Performance Report</div>
                        <div class="report-desc">
                            How fast registrations, services and IDs are processed, how many seniors are reached per barangay, and Social Pension claim rates.
                        </div>
                        <a href="{{ route('admin.reports.performance') }}" class="btn btn-outline-primary fw-bold w-100">
                            <i class="bi bi-file-earmark-text me-1"></i> Generate Report
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => {
            sidebarPanel.classList.toggle('show');
        });
    }
</script>
@include('reports.partials.report-kit')
</body>
</html>
