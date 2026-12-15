<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monthly Report - SeniorCare</title>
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
    @include('admin.head.partials.sidebar')

    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border no-print" id="sidebarToggle"><i class="bi bi-list fs-4"></i></button>
                <div>
                    <h4 class="fw-bold mb-0" style="font-size: 1.35rem;">Monthly Report</h4>
                    <small class="text-secondary fw-semibold">Office of Senior Citizens Affairs | Bansud, Oriental Mindoro</small>
                </div>
            </div>
            <div class="d-flex gap-2 no-print">
                <button type="button" class="btn btn-outline-success fw-bold" data-cover-open><i class="bi bi-file-earmark-text me-1"></i> Preview / edit cover</button>
                <button onclick="window.print()" class="btn btn-outline-secondary fw-bold"><i class="bi bi-printer me-1"></i> Print</button>
                <a href="{{ route('admin.head.reports') }}" class="btn btn-outline-success fw-bold"><i class="bi bi-arrow-left me-1"></i> Back</a>
            </div>
        </header>

        <div class="dashboard-container">
            @include('reports.partials.document-header', ['title' => 'Monthly OSCA Report', 'period' => ($period ?? $month)])
            <div class="content-card no-print mb-4">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-muted small text-uppercase">Month</label>
                        <input type="month" name="month" value="{{ request('month', now()->format('Y-m')) }}" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-success w-100 fw-bold" style="background-color: var(--primary-green); border: none;">
                            <i class="bi bi-funnel-fill me-1"></i> Generate
                        </button>
                    </div>
                </form>
            </div>

            @php($details = $details ?? [])
            {{-- Part I: the numbers. Parts II to V: the records behind them. --}}
            <section class="table-card monthly-section">
                <h6 class="monthly-heading">I. Summary for {{ $period ?? $month }}</h6>
                <div class="table-responsive">
                    <table class="table custom-table" data-report-columns="off">
                        <thead><tr><th>Indicator</th><th class="text-end">Count</th></tr></thead>
                        <tbody>
                            <tr><td>New senior citizens registered</td><td class="text-end">{{ $summary['new_seniors'] ?? 0 }}</td></tr>
                            <tr><td>Events held</td><td class="text-end">{{ $summary['events'] ?? 0 }}</td></tr>
                            <tr><td>Seniors given allowances</td><td class="text-end">{{ $summary['allowances'] ?? 0 }}</td></tr>
                            <tr><td>Service requests received</td><td class="text-end">{{ $summary['services'] ?? 0 }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="table-card monthly-section">
                <h6 class="monthly-heading">II. New Senior Citizens Registered</h6>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead><tr><th>#</th><th>Name</th><th>Barangay</th><th>Sex</th><th>Birthdate</th><th>Status</th><th>Date registered</th></tr></thead>
                        <tbody>
                            @forelse($details['new_seniors'] ?? [] as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ trim($row->last_name . ', ' . $row->first_name . ' ' . $row->middle_name) }}</td>
                                    <td>{{ $row->barangay_name ?? '—' }}</td>
                                    <td>{{ $row->gender ?? '—' }}</td>
                                    <td>{{ $row->birthdate ? \Carbon\Carbon::parse($row->birthdate)->format('M d, Y') : '—' }}</td>
                                    <td>{{ $row->status ?? '—' }}</td>
                                    <td>{{ \Carbon\Carbon::parse($row->created_at)->format('M d, Y') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">No new registrations this month.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="table-card monthly-section">
                <h6 class="monthly-heading">III. Events Held</h6>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead><tr><th>#</th><th>Event</th><th>Date</th><th>Category</th><th>Audience</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse($details['events'] ?? [] as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $row->title }}</td>
                                    <td>{{ \Carbon\Carbon::parse($row->date)->format('M d, Y') }}</td>
                                    <td>{{ $row->category ?? '—' }}</td>
                                    <td>{{ $row->target_audience ?? '—' }}</td>
                                    <td>{{ ucfirst((string) ($row->approval_status ?? '—')) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">No events this month.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="table-card monthly-section">
                <h6 class="monthly-heading">IV. Allowance Releases</h6>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead><tr><th>#</th><th>Release</th><th>Date released</th><th>Type</th><th>Funding</th><th class="text-end">Beneficiaries</th><th class="text-end">Claimed</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                            @forelse($details['allowances'] ?? [] as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $row->title ?: ('Release #' . $row->allowance_release_id) }}</td>
                                    <td>{{ \Carbon\Carbon::parse($row->date_released)->format('M d, Y') }}</td>
                                    <td>{{ $row->release_type ? ucwords(str_replace('_', ' ', $row->release_type)) : '—' }}</td>
                                    <td>{{ $row->funding_agency ?: '—' }}</td>
                                    <td class="text-end">{{ number_format((int) $row->beneficiaries) }}</td>
                                    <td class="text-end">{{ number_format((int) $row->claimed) }}</td>
                                    <td class="text-end">{{ $row->amount !== null ? '₱' . number_format((float) $row->amount, 2) : '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-muted">No allowance releases this month.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="table-card monthly-section">
                <h6 class="monthly-heading">V. Service Requests</h6>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead><tr><th>#</th><th>Service</th><th>Senior</th><th>Barangay</th><th>Date filed</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse($details['services'] ?? [] as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $row->service_name }}</td>
                                    <td>{{ trim(($row->last_name ?? '') . ', ' . ($row->first_name ?? ''), ', ') ?: '—' }}</td>
                                    <td>{{ $row->barangay_name ?? '—' }}</td>
                                    <td>{{ \Carbon\Carbon::parse($row->created_at)->format('M d, Y') }}</td>
                                    <td>{{ $row->step_status ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">No service requests this month.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="print-document-footer">
                <div class="print-signature">Prepared by</div>
                <div class="print-signature">Noted by: OSCA Head</div>
            </div>
            <style>
                .monthly-section { margin-bottom: 18px; }
                .monthly-heading { margin: 0 0 10px; padding: 0 4px; color: #17381a; font-weight: 800; }
                @media print { .monthly-section { margin-bottom: 8mm; overflow: visible !important; break-inside: auto; } .monthly-heading { padding: 0; font-size: 11pt; } }
            </style>
        </div>
    </main>
</div>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
</script>
@include('reports.partials.report-kit')
<style>
    @media print {
        .monthly-section .table-responsive { display: block !important; overflow: visible !important; }
        html body .monthly-section table.custom-table { display: table !important; table-layout: auto !important; }
        html body .monthly-section table.custom-table thead { display: table-header-group !important; }
        html body .monthly-section table.custom-table tbody { display: table-row-group !important; }
        html body .monthly-section table.custom-table tr { display: table-row !important; }
        html body .monthly-section table.custom-table th,
        html body .monthly-section table.custom-table td { display: table-cell !important; position: static !important; }
        html body .monthly-section table.custom-table th::before,
        html body .monthly-section table.custom-table td::before,
        html body .monthly-section table.custom-table th::after,
        html body .monthly-section table.custom-table td::after { display: none !important; content: none !important; }
    }
</style>
</body>
</html>
