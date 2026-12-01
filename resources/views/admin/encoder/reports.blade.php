<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Encoder | OSCA SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-green: #225026;
            --hover-green: #295b2e;
            --accent-lime: #ffffff;
            --light-bg: #f4f6f9;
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
            font-size: 0.9rem;
        }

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

        .metric-card h2, .metric-value {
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

        .table-card, .content-card, .filter-container {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: 16px;
        }
        .filter-container { margin-bottom: 16px; }

        .filter-label {
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            margin-bottom: 4px;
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
            padding: 8px 10px;
            border: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        .custom-table td {
            padding: 6px 10px;
            vertical-align: middle;
            border: 1px solid #e2e8f0;
            color: #1e293b;
        }

        .custom-table tbody tr:nth-child(even) { background-color: #fafafa; }
        .custom-table tbody tr:hover { background-color: #f1f5f9; }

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
            box-shadow: 0 0 0 0.2rem rgba(63, 98, 18, 0.15);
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

        /* Report tabs (encoder reports) */
        .report-tab {
            display: inline-flex;
            align-items: center;
            padding: 10px 16px;
            border: none;
            border-bottom: 3px solid transparent;
            border-radius: 0;
            background: transparent;
            color: var(--text-muted);
            font-weight: 600;
            font-size: 0.85rem;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .report-tab:hover {
            border-bottom-color: #a7c49f;
            color: var(--primary-green);
        }
        .report-tab.active {
            border-bottom-color: var(--primary-green);
            color: var(--primary-green) !important;
            background: #f3f8f3;
        }

        .report-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 2px;
            border-bottom: 1px solid var(--card-border);
            margin-bottom: 16px;
        }

        .report-stat-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: 14px 16px;
            height: 100%;
        }
        .report-stat-card .label {
            color: var(--text-muted);
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .report-stat-card .value {
            color: var(--text-dark);
            font-size: 1.65rem;
            font-weight: 700;
            line-height: 1.1;
            margin-top: 5px;
        }

        .btn-print {
            background: var(--primary-green);
            color: #fff;
            border: none;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 4px;
            font-size: 0.85rem;
        }
        .btn-print:hover {
            background: var(--hover-green);
            color: #fff;
        }

        /* Formal print styles */
        .print-header { display: none; }
        .print-footer { display: none; }

        .print-header .republic {
            font-size: 11pt; font-weight: 700; text-transform: uppercase;
            margin: 0 0 2px 0; letter-spacing: 0.5px;
        }
        .print-header .address { font-size: 10pt; margin: 0 0 1px 0; }
        .print-header .office {
            font-size: 12pt; font-weight: 700; margin: 4px 0 2px 0; text-transform: uppercase;
        }
        .print-header .print-title {
            text-align: center; font-size: 13pt; font-weight: 700;
            text-transform: uppercase; margin: 14px 0 6px 0; letter-spacing: 0.3px;
        }
        .print-header .print-subtitle {
            text-align: center; font-size: 10pt; margin-bottom: 8px;
        }
        .print-header .print-meta {
            display: flex; justify-content: space-between; font-size: 9pt;
            margin-top: 10px; border-top: 1px solid #999; border-bottom: 1px solid #999;
            padding: 6px 0;
        }
        .print-footer { margin-top: 40px; page-break-inside: avoid; }
        .print-footer .sig-row { display: flex; justify-content: space-between; margin-top: 20px; }
        .print-footer .sig-box { width: 40%; text-align: center; }
        .print-footer .sig-line {
            border-top: 1px solid #000; margin-top: 50px; padding-top: 6px;
            font-size: 10pt; font-weight: 600;
        }
        .print-footer .sig-role { font-size: 9pt; color: #333; margin-top: 2px; }
        .print-footer .generated-note {
            text-align: center; font-size: 8pt; color: #666; margin-top: 24px; font-style: italic;
        }

        .report-document-header {
            background: #fff;
            border: 1px solid var(--card-border);
            border-top: 4px solid var(--primary-green);
            padding: 18px 22px;
            margin-bottom: 16px;
        }
        .report-document-header .eyebrow {
            color: var(--primary-green);
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .report-document-header h1 {
            font-size: 1.35rem;
            font-weight: 700;
            margin: 3px 0 2px;
            color: #111827;
        }
        .report-document-header .office-line {
            color: var(--text-muted);
            font-size: 0.82rem;
        }
        .report-meta {
            border-top: 1px solid #e2e8f0;
            margin-top: 14px;
            padding-top: 10px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px 28px;
            color: var(--text-muted);
            font-size: 0.78rem;
        }
        .report-meta strong { color: var(--text-dark); }
        .report-sheet { border-top: 2px solid #dbe4dc; }

        @media print {
            body { background: #fff !important; color: #000 !important; font-size: 10pt; }
            .enc-sidebar, .sidebar-panel, .workspace-banner, .d-print-none,
            .report-tab, .btn, #sidebarToggle { display: none !important; }
            .main-workspace { margin-left: 0 !important; }
            .dashboard-container { padding: 0 !important; }
            .content-card, .table-card { border: none !important; box-shadow: none !important; padding: 0 !important; }
            .print-header { display: block !important; text-align: center; margin-bottom: 16px; border-bottom: 2px solid #000; padding-bottom: 10px; }
            .print-footer { display: block !important; }
            .custom-table th { background: #e8e8e8 !important; color: #000 !important; border: 1px solid #000 !important; font-size: 8.5pt !important; }
            .custom-table td { border: 1px solid #555 !important; color: #000 !important; font-size: 9pt !important; }
            .badge {
                border: 0 !important;
                border-radius: 0 !important;
                padding: 0 !important;
                color: #000 !important;
                background: transparent !important;
                font-weight: 400 !important;
            }
            a { text-decoration: none; color: #000; }
        }

        @media (max-width: 991px) {
            .main-workspace { margin-left: 0; }
            .dashboard-container { padding: 15px; }
            .workspace-banner { padding: 12px 15px; }
        }

        @include('admin.encoder.partials.sidebar-styles')
        @include('reports.partials.print-styles', ['printPageSize' => 'A4 landscape'])
    </style>



</head>
<body>

@php
    $titles = [
        'registration' => 'Registration Report',
        'senior_list'  => 'Senior List Report',
        'daily'        => 'Daily Registration Report',
    ];
    $reportTitle = is_string($reportType) && isset($titles[$reportType])
        ? $titles[$reportType]
        : 'Report';
    $selectedStatus = $selectedStatus ?? 'Pending';
@endphp

<div class="container-fluid p-0">
    @include('admin.encoder.partials.sidebar')

    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div>
                    <h4 class="fw-bold mb-0" style="font-size: 1.3rem;">{{ $reportTitle }}</h4>
                    <small class="text-secondary fw-semibold">Encoder Portal | OSCA SeniorCare</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 0.9rem;">Encoder</span>
                    <small class="fw-semibold" class="text-secondary">
                        <i class="bi bi-circle-fill me-1" style="font-size:0.5rem;"></i> Online
                    </small>
                </div>
                <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm text-white"
                     style="width:42px;height:42px;background:#65a30d;">
                    <i class="bi bi-person-fill fs-5"></i>
                </div>
            </div>
        </header>

        <div class="dashboard-container">

            <section class="report-document-header d-print-none" aria-label="Report information">
                <div class="eyebrow">Official Administrative Report</div>
                <h1>{{ $reportTitle }}</h1>
                <div class="office-line">Office of Senior Citizens Affairs (OSCA) &middot; Municipality of Bansud, Oriental Mindoro</div>
                <div class="report-meta">
                    <span><strong>Prepared for:</strong> OSCA Records and Review</span>
                    <span><strong>Date generated:</strong> {{ now()->format('F d, Y g:i A') }}</span>
                    @if($reportType == 'daily' && isset($today))
                        <span><strong>Reporting date:</strong> {{ \Carbon\Carbon::parse($today)->format('F d, Y') }}</span>
                    @else
                        <span><strong>Coverage:</strong> Current registered records</span>
                    @endif
                </div>
            </section>

            <div class="row g-3 mb-3 d-print-none">
                <div class="col-6 col-md-3">
                    <div class="report-stat-card" style="border-left:4px solid #475569;">
                        <div class="label">Total Registered</div>
                        <div class="value">{{ $reportSummary['total'] ?? 0 }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="report-stat-card" style="border-left:4px solid #d97706;">
                        <div class="label">Pending Review</div>
                        <div class="value">{{ $reportSummary['pending'] ?? 0 }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="report-stat-card" style="border-left:4px solid #16a34a;">
                        <div class="label">Approved</div>
                        <div class="value">{{ $reportSummary['approved'] ?? 0 }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="report-stat-card" style="border-left:4px solid #dc2626;">
                        <div class="label">Rejected</div>
                        <div class="value">{{ $reportSummary['rejected'] ?? 0 }}</div>
                    </div>
                </div>
            </div>

            <!-- Printable Official Header (visible only when printing) -->
            <div class="print-header">
                <p class="republic">Republic of the Philippines</p>
                <p class="address">Province of Oriental Mindoro</p>
                <p class="office">Office of Senior Citizens Affairs (OSCA)</p>
                <p class="address">Municipality of Bansud, Oriental Mindoro</p>
                <div class="print-title">{{ $reportTitle === 'Report' ? 'SUMMARY REPORT' : $reportTitle }}</div>
                @if($reportType == 'daily' && isset($today))
                    <div class="print-subtitle">Date: {{ \Carbon\Carbon::parse($today)->format('F d, Y') }}</div>
                @endif
                <div class="print-meta">
                    <span>Date Generated: {{ now()->format('F d, Y g:i A') }}</span>
                    <span>Status: {{ $selectedStatus }}</span>
                    @if(request('barangay_id'))
                        <span>Barangay record ID: {{ request('barangay_id') }}</span>
                    @endif
                    @if(request('from_date') || request('to_date'))
                        <span>Registration dates: {{ request('from_date') ?: 'Any start date' }} to {{ request('to_date') ?: 'Current date' }}</span>
                    @endif
                </div>
            </div>

            <div class="filter-container d-print-none mb-4">
                <form method="GET" action="{{ request()->url() }}" class="row g-3 align-items-end">
                    <input type="hidden" name="status" value="{{ $selectedStatus }}">

                    <div class="col-md-4">
                        <label class="filter-label">Barangay</label>
                        <select name="barangay_id" class="form-select">
                            <option value="">All Barangays</option>
                            @foreach(collect($barangays ?? []) as $barangay)
                                <option value="{{ $barangay->id }}" {{ request('barangay_id') == $barangay->id ? 'selected' : '' }}>
                                    {{ $barangay->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="filter-label">From Date</label>
                        <input type="date" name="from_date" class="form-control" value="{{ request('from_date') ?? $fromDate ?? '' }}">
                    </div>

                    <div class="col-md-3">
                        <label class="filter-label">To Date</label>
                        <input type="date" name="to_date" class="form-control" value="{{ request('to_date') ?? $toDate ?? '' }}">
                    </div>

                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                        <a href="{{ request()->url() }}?status={{ $selectedStatus }}" class="btn btn-outline-secondary w-100">Reset</a>
                    </div>
                </form>
            </div>

            <!-- Report Type Tabs -->
            <nav class="report-tabs d-print-none" aria-label="Report sections">
                <a href="{{ route('admin.encoder.reports.registration', ['status' => $selectedStatus, 'barangay_id' => request('barangay_id'), 'from_date' => request('from_date') ?? $fromDate ?? null, 'to_date' => request('to_date') ?? $toDate ?? null]) }}"
                   class="report-tab {{ $reportType == 'registration' ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-check me-1"></i> Registration
                </a>
                <a href="{{ route('admin.encoder.reports.senior.list', ['status' => $selectedStatus, 'barangay_id' => request('barangay_id'), 'from_date' => request('from_date') ?? $fromDate ?? null, 'to_date' => request('to_date') ?? $toDate ?? null]) }}"
                   class="report-tab {{ $reportType == 'senior_list' ? 'active' : '' }}">
                    <i class="bi bi-list-ul me-1"></i> Senior List
                </a>
                <a href="{{ route('admin.encoder.reports.daily.registration', ['status' => $selectedStatus, 'barangay_id' => request('barangay_id'), 'from_date' => request('from_date') ?? $fromDate ?? null, 'to_date' => request('to_date') ?? $toDate ?? null]) }}"
                   class="report-tab {{ $reportType == 'daily' ? 'active' : '' }}">
                    <i class="bi bi-calendar-event me-1"></i> Daily Registration
                </a>
            </nav>

            @if($reportType == 'daily' && isset($today))
                <p class="text-muted mb-3 d-print-none">
                    Showing seniors registered on
                    <strong>{{ \Carbon\Carbon::parse($today)->format('M d, Y') }}</strong>
                </p>
            @endif

            <div class="content-card report-sheet">
                <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom d-print-none">
                    <h6 class="fw-bold m-0">
                        <i class="bi bi-bar-chart-fill me-2" class="text-secondary"></i>
                        {{ $reportTitle }}
                    </h6>
                    <a href="{{ route('admin.encoder.reports.print', ['reportType' => $reportType === 'senior_list' ? 'senior-list' : ($reportType === 'daily' ? 'daily-registration' : 'registration'), 'status' => $selectedStatus, 'barangay_id' => request('barangay_id'), 'from_date' => request('from_date') ?? $fromDate ?? null, 'to_date' => request('to_date') ?? $toDate ?? null]) }}"
                       target="_blank" class="btn btn-print btn-sm">
                        <i class="bi bi-printer me-1"></i> Print Report
                    </a>
                </div>
                @if($reportType === 'senior_list')
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-3 border-bottom d-print-none">
                        <div>
                            <div class="fw-semibold">Ipadala ang kasalukuyang listahan sa MSWDO President</div>
                            <small class="text-muted">Includes the status and filters selected for the report.</small>
                        </div>
                        <form method="POST" action="{{ route('admin.encoder.reports.senior.list.send') }}">
                            @csrf
                            <input type="hidden" name="status" value="{{ $selectedStatus }}">
                            <input type="hidden" name="barangay_id" value="{{ request('barangay_id') }}">
                            <input type="hidden" name="from_date" value="{{ request('from_date') ?? $fromDate ?? '' }}">
                            <input type="hidden" name="to_date" value="{{ request('to_date') ?? $toDate ?? '' }}">
                            <button type="submit" class="btn btn-success btn-sm">
                                <i class="bi bi-send me-1"></i> Send to MSWDO
                            </button>
                        </form>
                    </div>
                @endif
                @if(session('success'))
                    <div class="alert alert-success mx-4 mt-3 mb-0 d-print-none">{{ session('success') }}</div>
                @endif
                @if($errors->has('report'))
                    <div class="alert alert-warning mx-4 mt-3 mb-0 d-print-none">{{ $errors->first('report') }}</div>
                @endif
                @if($errors->any() && !$errors->has('report'))
                    <div class="alert alert-danger mx-4 mt-3 mb-0 d-print-none">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                @php
                    $statusTabs = [
                        'Pending' => 'warning',
                        'Interview' => 'info',
                        'Approved' => 'success',
                        'Rejected' => 'danger',
                    ];
                @endphp
                <ul class="nav nav-tabs px-3 pt-2 d-print-none" role="tablist">
                    @foreach($statusTabs as $status => $color)
                        <li class="nav-item" role="presentation">
                            <a class="nav-link {{ $status === $selectedStatus ? 'active' : '' }}"
                               href="{{ request()->url() }}?status={{ $status }}&barangay_id={{ request('barangay_id') }}&from_date={{ request('from_date') ?? $fromDate ?? '' }}&to_date={{ request('to_date') ?? $toDate ?? '' }}">
                                {{ $status }}
                                <span class="badge bg-{{ $color }}-subtle text-{{ $color }}-emphasis border ms-1 rounded-pill">
                                    {{ $reportSummary[strtolower($status)] ?? 0 }}
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                <div class="tab-content">
                    @foreach($statusTabs as $status => $color)
                        <div class="tab-pane fade {{ $status === $selectedStatus ? 'show active' : '' }}" id="report-{{ strtolower($status) }}">
                            <div class="table-responsive">
                                <table class="table custom-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th class="ps-4">OSCA ID</th>
                                            <th>Name</th>
                                            <th>Barangay</th>
                                            <th>Status</th>
                                            <th>Date Registered</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($grouped[$status] ?? [] as $senior)
                                            <tr>
                                                <td class="ps-4 fw-bold text-muted">{{ $senior->osca_id_no ?? $senior->osca_no ?? '—' }}</td>
                                                <td class="fw-semibold">{{ $senior->last_name }}, {{ $senior->first_name }}</td>
                                                <td>{{ $senior->barangay->name ?? $senior->barangay ?? '—' }}</td>
                                                <td><span class="badge bg-{{ $color }}-subtle text-{{ $color }}-emphasis border border-{{ $color }}-subtle rounded-pill px-2 py-1">{{ $status }}</span></td>
                                                <td class="small text-muted">{{ $senior->created_at ? \Carbon\Carbon::parse($senior->created_at)->format('M d, Y') : '—' }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="text-center py-5 text-muted"><i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>No {{ strtolower($status) }} records found.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Formal signature block (print only) --}}
            <div class="print-footer">
                <div class="sig-row">
                    <div class="sig-box">
                        <div class="sig-line">Prepared By</div>
                        <div class="sig-role">OSCA Encoder / Staff</div>
                    </div>
                    <div class="sig-box">
                        <div class="sig-line">Certified True and Correct By</div>
                        <div class="sig-role">OSCA Head / Municipal OSCA Officer</div>
                    </div>
                </div>
                <div class="generated-note">Generated via OSCA SeniorCare System — Encoder Portal</div>
            </div>

        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
</script>
@include('reports.partials.report-kit')
</body>
</html>
