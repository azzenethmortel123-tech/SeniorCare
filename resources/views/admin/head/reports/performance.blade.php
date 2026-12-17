<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance Report - SeniorCare</title>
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
        .perf-filter { display: flex; flex-wrap: wrap; gap: 8px; align-items: end; }
        .perf-filter .form-select, .perf-filter .form-control { min-width: 150px; }
        .perf-filter [hidden] { display: none !important; }
        .perf-note { font-size: .82rem; color: #64748b; }
        .perf-num { font-variant-numeric: tabular-nums; }
        .perf-section { break-inside: avoid; }
        .perf-empty { color: #94a3b8; }
    </style>
</head>
<body>
@php
    $fmt = fn ($value) => $value === null ? '—' : number_format((float) $value, 1);
    $pct = fn ($part, $whole) => $whole ? number_format($part / $whole * 100, 1) . '%' : '—';
@endphp
<div class="container-fluid p-0">
    @include('admin.head.partials.sidebar')

    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border no-print" id="sidebarToggle"><i class="bi bi-list fs-4"></i></button>
                <div>
                    <h4 class="fw-bold mb-0" style="font-size: 1.35rem;">Performance Report</h4>
                    <small class="text-secondary fw-semibold">Office of Senior Citizens Affairs | Bansud, Oriental Mindoro</small>
                </div>
            </div>
            <div class="d-flex gap-2 no-print">
                <button onclick="window.print()" class="btn btn-outline-secondary fw-bold"><i class="bi bi-printer me-1"></i> Print</button>
                <a href="{{ route('admin.head.reports') }}" class="btn btn-outline-success fw-bold"><i class="bi bi-arrow-left me-1"></i> Back</a>
            </div>
        </header>

        <div class="dashboard-container">
            <form method="GET" action="{{ route('admin.reports.performance') }}" class="content-card perf-filter no-print mb-3">
                <div>
                    <label class="form-label small fw-semibold mb-1" for="perfPeriod">Period</label>
                    <select class="form-select form-select-sm" id="perfPeriod" name="period" onchange="document.getElementById('perfDates').hidden = this.value !== 'custom'">
                        @foreach($presets as $key => $label)
                            <option value="{{ $key }}" @selected($preset === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="perfDates" class="d-flex gap-2" @if($preset !== 'custom') hidden @endif>
                    <div>
                        <label class="form-label small fw-semibold mb-1" for="perfFrom">From</label>
                        <input type="date" class="form-control form-control-sm" id="perfFrom" name="from" value="{{ $period['from']->toDateString() }}">
                    </div>
                    <div>
                        <label class="form-label small fw-semibold mb-1" for="perfTo">To</label>
                        <input type="date" class="form-control form-control-sm" id="perfTo" name="to" value="{{ $period['to']->toDateString() }}">
                    </div>
                </div>
                <div>
                    <label class="form-label small fw-semibold mb-1" for="perfBrgy">Barangay</label>
                    <select class="form-select form-select-sm" id="perfBrgy" name="brgy">
                        <option value="">All barangays</option>
                        @foreach($barangays as $id => $name)
                            <option value="{{ $id }}" @selected($barangayId === (int) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-success btn-sm fw-bold"><i class="bi bi-funnel me-1"></i> Show</button>
            </form>

            @include('reports.partials.document-header', [
                'title' => 'Performance Report',
                'period' => $period['label'],
                'description' => 'Processing times, reach per barangay and Social Pension claim rates' . ($barangayName ? ' — Barangay ' . $barangayName : ' — all barangays') . '.',
            ])

            <p class="perf-note mb-3">
                Days are calendar days. Only records with the needed dates are counted (for example, masterlist imports have no registration history);
                the <strong>Counted</strong> column shows how many. Period: <strong>{{ $period['label'] }}</strong>{{ $barangayName ? ' · Barangay ' . $barangayName : '' }}.
            </p>

            {{-- 1. Processing times --}}
            @php
                $timeSections = [
                    ['title' => '1. Registration (approved in the period)', 'data' => $report['registration'], 'rows' => $report['registration']['rows'] ?? [], 'first' => 'Step'],
                    ['title' => '2. Service applications (claimed in the period)', 'data' => $report['services'], 'rows' => ($report['services']['ready'] ?? false) ? array_merge([$report['services']['whole']], $report['services']['per_service']) : [], 'first' => 'Service'],
                    ['title' => '3. Time at each step of a service application', 'data' => $report['services'], 'rows' => $report['services']['per_step'] ?? [], 'first' => 'Step (who has it)'],
                    ['title' => '4. OSCA ID', 'data' => $report['ids'], 'rows' => $report['ids']['rows'] ?? [], 'first' => 'Step'],
                ];
            @endphp
            <h5 class="fw-bold mt-2 mb-2">I. Processing Time (days)</h5>
            @foreach($timeSections as $section)
                <div class="content-card mb-3 perf-section">
                    <h6 class="fw-bold mb-2">{{ $section['title'] }}</h6>
                    @if(!($section['data']['ready'] ?? false))
                        <p class="perf-empty small mb-0">Not available on this system.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table custom-table align-middle mb-0">
                                <thead><tr><th>{{ $section['first'] }}</th><th class="text-end">Counted</th><th class="text-end">Average</th><th class="text-end">Median</th><th class="text-end">Longest</th></tr></thead>
                                <tbody>
                                    @forelse($section['rows'] as $row)
                                        <tr @class(['fw-bold' => str_contains($row['label'], 'whole process') || str_contains($row['label'], 'all services')])>
                                            <td>{{ $row['label'] }}</td>
                                            <td class="text-end perf-num">{{ $row['count'] }}</td>
                                            <td class="text-end perf-num">{{ $fmt($row['average']) }}</td>
                                            <td class="text-end perf-num">{{ $fmt($row['median']) }}</td>
                                            <td class="text-end perf-num">{{ $fmt($row['longest']) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center perf-empty py-3">No records in this period.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endforeach

            {{-- 2. Reach --}}
            <h5 class="fw-bold mt-4 mb-2">II. Reach per Barangay</h5>
            <div class="content-card mb-3 perf-section">
                <p class="perf-note mb-2">Members = approved, active and living seniors. Online accounts are as of today; new registrations and seniors served are for the period. Served = received a service or a pension / allowance. Older records with no recorded source are not counted as online or staff-encoded.</p>
                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead><tr><th>Barangay</th><th class="text-end">Members</th><th class="text-end">With online account</th><th class="text-end">New: online</th><th class="text-end">New: encoded by staff</th><th class="text-end">Served</th></tr></thead>
                        <tbody>
                            @forelse($report['reach']['rows'] as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row['barangay'] }}</td>
                                    <td class="text-end perf-num">{{ number_format($row['members']) }}</td>
                                    <td class="text-end perf-num">{{ number_format($row['with_account']) }} <span class="text-muted small">({{ $pct($row['with_account'], $row['members']) }})</span></td>
                                    <td class="text-end perf-num">{{ number_format($row['registered_online']) }}</td>
                                    <td class="text-end perf-num">{{ number_format($row['registered_by_staff']) }}</td>
                                    <td class="text-end perf-num">{{ number_format($row['served']) }} <span class="text-muted small">({{ $pct($row['served'], $row['members']) }})</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center perf-empty py-3">No seniors yet.</td></tr>
                            @endforelse
                        </tbody>
                        @if(count($report['reach']['rows']) > 1)
                            @php $t = $report['reach']['totals']; @endphp
                            <tfoot>
                                <tr class="fw-bold">
                                    <td>Total</td>
                                    <td class="text-end perf-num">{{ number_format($t['members']) }}</td>
                                    <td class="text-end perf-num">{{ number_format($t['with_account']) }} <span class="small">({{ $pct($t['with_account'], $t['members']) }})</span></td>
                                    <td class="text-end perf-num">{{ number_format($t['registered_online']) }}</td>
                                    <td class="text-end perf-num">{{ number_format($t['registered_by_staff']) }}</td>
                                    <td class="text-end perf-num">{{ number_format($t['served']) }} <span class="small">({{ $pct($t['served'], $t['members']) }})</span></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>

            {{-- 3. Pension --}}
            <h5 class="fw-bold mt-4 mb-2">III. Social Pension Payouts</h5>
            <div class="content-card mb-3 perf-section">
                <p class="perf-note mb-2">Payouts dated in the period. The list of seniors comes from the LGU masterlist.</p>
                @if(!($report['pension']['ready'] ?? false))
                    <p class="perf-empty small mb-0">Not available on this system.</p>
                @else
                    <div class="table-responsive">
                        <table class="table custom-table align-middle mb-0">
                            <thead><tr><th>Payout</th><th class="text-end">On the list</th><th class="text-end">Claimed on the day</th><th class="text-end">Claimed at follow-up</th><th class="text-end">Not claimed</th><th class="text-end">By a representative</th><th class="text-end">Claim rate</th></tr></thead>
                            <tbody>
                                @forelse($report['pension']['rows'] as $row)
                                    <tr>
                                        <td><div class="fw-semibold">{{ $row['title'] }}</div><div class="small text-muted">{{ \Illuminate\Support\Carbon::parse($row['date'])->format('M j, Y') }}</div></td>
                                        <td class="text-end perf-num">{{ number_format($row['listed']) }}</td>
                                        <td class="text-end perf-num">{{ number_format($row['on_the_day']) }}</td>
                                        <td class="text-end perf-num">{{ number_format($row['at_follow_up']) }}</td>
                                        <td class="text-end perf-num">{{ number_format($row['not_claimed']) }}</td>
                                        <td class="text-end perf-num">{{ number_format($row['by_representative']) }}</td>
                                        <td class="text-end perf-num fw-bold">{{ $row['claim_rate'] === null ? '—' : number_format($row['claim_rate'], 1) . '%' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center perf-empty py-3">No Social Pension payout in this period.</td></tr>
                                @endforelse
                            </tbody>
                            @if(count($report['pension']['rows']) > 1)
                                @php $t = $report['pension']['totals']; @endphp
                                <tfoot>
                                    <tr class="fw-bold">
                                        <td>Total</td>
                                        <td class="text-end perf-num">{{ number_format($t['listed']) }}</td>
                                        <td class="text-end perf-num">{{ number_format($t['on_the_day']) }}</td>
                                        <td class="text-end perf-num">{{ number_format($t['at_follow_up']) }}</td>
                                        <td class="text-end perf-num">{{ number_format($t['not_claimed']) }}</td>
                                        <td class="text-end perf-num">{{ number_format($t['by_representative']) }}</td>
                                        <td class="text-end perf-num">{{ $t['claim_rate'] === null ? '—' : number_format($t['claim_rate'], 1) . '%' }}</td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                @endif
            </div>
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
