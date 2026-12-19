<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Incentives - SeniorCare</title>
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

        body {
            background-color: var(--light-bg);
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text-dark);
            overflow-x: hidden;
            font-size: 0.9rem;
        }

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
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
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

        .dashboard-container {
            padding: 20px 28px;
        }

        .filter-container,
        .table-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: 16px;
            margin-bottom: 16px;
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

        .custom-table tbody tr:nth-child(even) {
            background-color: #fafafa;
        }

        .custom-table tbody tr:hover {
            background-color: #f1f5f9;
        }

        .badge {
            border-radius: 3px;
            font-weight: 600;
        }

        .btn-primary, .btn-success {
            background-color: var(--primary-green) !important;
            border-color: var(--primary-green) !important;
            color: #fff !important;
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.85rem;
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

        @media (max-width: 991px) {
            .sidebar-panel { margin-left: calc(-1 * var(--sidebar-width)); }
            .sidebar-panel.show { margin-left: 0; }
            .main-workspace { margin-left: 0; }
            .dashboard-container { padding: 15px; }
            .workspace-banner { padding: 12px 15px; }
        }
    </style>
    <style>@include('admin.head.reports._formal-overrides')</style>
    <style>
        .incentive-card-head { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; margin-bottom: 12px; }
        .incentive-card-head h2 { margin: 0; color: var(--primary-green); font-size: 1.02rem; font-weight: 700; }
        .incentive-card-head p { margin: 2px 0 0; color: var(--text-muted); font-size: .82rem; }
        .incentive-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
        .incentive-tabs a { padding: 7px 12px; border: 1px solid var(--card-border); border-radius: 4px; background: #fff; color: var(--text-dark); font-size: .84rem; font-weight: 600; text-decoration: none; }
        .incentive-tabs a.active { border-color: var(--primary-green); background: var(--primary-green); color: #fff; }
        .incentive-tabs small { opacity: .75; font-weight: 500; }
        .incentive-state { display: inline-block; padding: 3px 8px; border-radius: 3px; font-size: .75rem; font-weight: 700; white-space: nowrap; }
        .incentive-state.is-available, .incentive-state.is-upcoming, .incentive-state.is-returned, .incentive-state.is-pending { border: 1px solid #e7d48f; background: #fdf8e6; color: #7a5c00; }
        .incentive-state.is-verified, .incentive-state.is-endorsed { border: 1px solid #b9d8bd; background: #eef7ef; color: #225026; }
        .incentive-state.is-scheduled { background: #225026; color: #fff; }
        .incentive-state.is-claimed { border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; }
        .incentive-state.is-rejected { border: 1px solid #e6b8b8; background: #fdf0f0; color: #a12626; }
        .incentive-soon { display: block; margin-top: 3px; color: #a12626; font-size: .78rem; font-weight: 700; }
        .incentive-sub { display: block; color: var(--text-muted); font-size: .76rem; }
        .incentive-action { white-space: nowrap; }
        .incentive-action form { display: inline; }
        .incentive-action .btn { display: inline-flex; gap: 5px; align-items: center; width: auto !important; min-width: 0; height: auto; margin: 2px 0; padding: 4px 10px !important; }
        .incentive-steps { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px; margin-bottom: 16px; }
        .incentive-step { padding: 12px 14px; border: 1px solid var(--card-border); border-radius: 4px; background: #fff; }
        .incentive-step h3 { margin: 0 0 4px; font-size: .9rem; font-weight: 700; }
        .incentive-step p { margin: 0 0 8px; color: var(--text-muted); font-size: .8rem; }
        .incentive-step .btn { width: auto !important; height: auto; padding: 5px 10px !important; }
        .incentive-batch { display: flex; flex-wrap: wrap; gap: 6px 14px; align-items: center; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #e2e8f0; font-size: .85rem; }
        .incentive-batch:last-child { border-bottom: 0; }
        .incentive-batch .btn { width: auto !important; height: auto; padding: 3px 9px !important; }
        .incentive-dialog { width: min(480px, calc(100% - 24px)); padding: 0; border: 0; border-radius: 6px; box-shadow: 0 18px 50px rgba(13, 36, 15, .3); }
        .incentive-dialog::backdrop { background: rgba(13, 36, 15, .55); }
        .incentive-dialog form { padding: 18px 20px; }
        .incentive-dialog h2 { margin: 0 0 4px; color: var(--primary-green); font-size: 1.05rem; font-weight: 700; }
        .incentive-dialog .dialog-foot { display: flex; gap: 8px; justify-content: flex-end; margin-top: 14px; }
        .incentive-dialog .dialog-foot .btn { width: auto !important; }
        .incentive-empty { padding: 30px 12px; color: var(--text-muted); text-align: center; }
        @media (max-width: 767px) {
            .incentive-stack { min-width: 0 !important; }
            .incentive-stack thead { display: none; }
            .incentive-stack, .incentive-stack tbody, .incentive-stack tr, .incentive-stack td { display: block; width: 100%; }
            .incentive-stack tr { margin-bottom: 10px; padding: 10px 12px; border: 1px solid var(--card-border); border-radius: 4px; background: #fff; }
            .incentive-stack td { display: flex; gap: 12px; justify-content: space-between; padding: 4px 0 !important; border: 0 !important; text-align: right; }
            .incentive-stack td::before { content: attr(data-label); flex: 0 0 34%; color: var(--text-muted); font-size: .76rem; font-weight: 700; text-align: left; text-transform: uppercase; }
            .incentive-stack td.incentive-action { flex-wrap: wrap; justify-content: stretch; white-space: normal; }
            .incentive-stack td.incentive-action::before { display: none; }
            .incentive-stack td.incentive-action .btn, .incentive-stack td.incentive-action form { flex: 1 1 auto; justify-content: center; }
        }
    </style>
</head>
<body>
<div class="container-fluid p-0">
    @include('admin.head.partials.sidebar')

    @php
        $programs = \App\Services\SeniorIncentives::programs();
        $canReturn = \App\Services\SeniorIncentives::canReturn();
        $buckets = [
            'pending' => 'To verify', 'returned' => 'Returned, waiting for the senior', 'verified' => 'Verified', 'endorsed' => 'Endorsed', 'scheduled' => 'Scheduled',
            'available' => 'Eligible, not yet applied', 'ending_soon' => 'Ending soon, not applied', 'upcoming' => 'Can apply early (ECAP)',
            'claimed' => 'Claimed', 'rejected' => 'Rejected',
        ];
        $tabLink = fn ($key) => route('admin.reports.incentives', array_filter(['program' => $key, 'status' => request('status'), 'barangay' => request('barangay'), 'search' => request('search')]));
    @endphp

    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border no-print" id="sidebarToggle"><i class="bi bi-list fs-4"></i></button>
                <div>
                    {{-- One of the services under Service Applications: its applicants, with the verify / endorse / payout steps. --}}
                    <h4 class="fw-bold mb-0" style="font-size: 1.35rem;">{{ $program ? $programs[$program]['label'] : 'Financial Incentives' }}</h4>
                    <small class="text-secondary fw-semibold">{{ $program ? $programs[$program]['agency'] . ' cash incentive' : 'Provincial, Municipal and National (ECAP) cash incentives' }}</small>
                </div>
            </div>
            <div class="d-flex gap-2 no-print">
                <button onclick="window.print()" class="btn btn-sm btn-outline-secondary fw-bold"><i class="bi bi-printer me-1"></i> Print</button>
            </div>
        </header>

        <div class="dashboard-container">
            @include('reports.partials.document-header', ['title' => 'Senior Incentive Report'])
            @include('admin.head.partials.incentive_tabs', ['active' => 'applications'])

            @if(session('success'))<div class="alert alert-success no-print">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="alert alert-danger no-print">{{ session('error') }}</div>@endif
            @if($errors->any())<div class="alert alert-danger no-print">{{ $errors->first() }}</div>@endif
            @unless($ready)
                <div class="alert alert-warning no-print"><i class="bi bi-database-exclamation me-1"></i> The payout tables are not in the database yet. Run the incentive payout SQL in phpMyAdmin to endorse and schedule payouts.</div>
            @endunless

            <nav class="incentive-tabs no-print" aria-label="Program">
                <a href="{{ $tabLink(null) }}" class="{{ $program ? '' : 'active' }}">All programs</a>
                @foreach($programs as $key => $rules)
                    <a href="{{ $tabLink($key) }}" class="{{ $program === $key ? 'active' : '' }}">{{ $rules['label'] }} <small>· {{ $rules['agency'] }}</small></a>
                @endforeach
            </nav>

            <section class="osca-stat-grid no-print">
                <a href="{{ route('admin.reports.incentives', array_filter(['program' => $program, 'status' => 'pending'])) }}" class="osca-stat tone-gold">
                    <span class="osca-stat-icon"><i class="bi bi-file-earmark-check"></i></span>
                    <span><span class="osca-stat-value d-block">{{ $counts['pending'] ?? 0 }}</span><span class="osca-stat-label d-block">To verify</span></span>
                </a>
                <a href="{{ route('admin.reports.incentives', array_filter(['program' => $program, 'status' => 'ending_soon'])) }}" class="osca-stat tone-red">
                    <span class="osca-stat-icon"><i class="bi bi-hourglass-bottom"></i></span>
                    <span><span class="osca-stat-value d-block">{{ $counts['ending_soon'] ?? 0 }}</span><span class="osca-stat-label d-block">Ending soon, not applied</span><span class="osca-stat-hint">Lost after the bracket ends</span></span>
                </a>
                <a href="{{ route('admin.reports.incentives', array_filter(['program' => $program, 'status' => 'scheduled'])) }}" class="osca-stat tone-green">
                    <span class="osca-stat-icon"><i class="bi bi-calendar-check"></i></span>
                    <span><span class="osca-stat-value d-block">{{ $counts['scheduled'] ?? 0 }}</span><span class="osca-stat-label d-block">Scheduled for payout</span></span>
                </a>
                <a href="{{ route('admin.reports.incentives', array_filter(['program' => $program, 'status' => 'claimed'])) }}" class="osca-stat tone-green">
                    <span class="osca-stat-icon"><i class="bi bi-cash-coin"></i></span>
                    <span><span class="osca-stat-value d-block">₱{{ number_format($program ? $outcomes->by_program[$program]->claimed_amount : $outcomes->claimed_amount, 2) }}</span><span class="osca-stat-label d-block">{{ $program ? $outcomes->by_program[$program]->claimed : $outcomes->claimed }} received in total</span></span>
                </a>
            </section>

            @if($ready)
                <section class="incentive-steps no-print">
                    @foreach($program ? [$program => $programs[$program]] : $programs as $key => $rules)
                        <div class="incentive-step">
                            <h3>{{ $rules['label'] }}</h3>
                            <p>{{ $verifiedCounts[$key] }} verified, waiting for the {{ $quarter }} list to the {{ $rules['agency'] }}. {{ $endorsedCounts[$key] }} endorsed, waiting for a payout date.</p>
                            <div class="d-flex flex-wrap gap-2">
                                @if($verifiedCounts[$key] > 0)
                                    <form method="POST" action="{{ route('admin.reports.incentives.endorse') }}" data-confirm="Add the {{ $verifiedCounts[$key] }} verified application(s) to the {{ $quarter }} list to the {{ $rules['agency'] }}? The seniors will be told." data-confirm-ok="Endorse" data-confirm-tone="success">
                                        @csrf
                                        <input type="hidden" name="program" value="{{ $key }}">
                                        <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-send"></i> Endorse to {{ $rules['agency'] }}</button>
                                    </form>
                                @endif
                                @if($endorsedCounts[$key] > 0)
                                    <button type="button" class="btn btn-sm btn-success" data-dialog-open="scheduleDialog" data-program="{{ $key }}" data-title="{{ $rules['label'] }} payout - {{ $quarter }}"><i class="bi bi-calendar-plus"></i> Schedule payout</button>
                                @endif
                                <a href="{{ route('admin.reports.incentives.list', ['program' => $key, 'period' => $quarter]) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> {{ $quarter }} list</a>
                            </div>
                        </div>
                    @endforeach
                </section>
            @endif

            <section class="content-card">
                <div class="incentive-card-head">
                    <div>
                        <h2><i class="bi bi-gift me-1"></i> {{ $program ? $programs[$program]['label'] : 'All Incentives' }}</h2>
                        <p>One claim per age bracket and program. Steps: verify the requirements, endorse to the agency, schedule the payout, then record who received it.</p>
                    </div>
                    <span class="badge bg-success">{{ $records->count() }} records</span>
                </div>

                <form method="GET" action="{{ route('admin.reports.incentives') }}" class="row g-2 align-items-end mb-3 no-print">
                    <input type="hidden" name="program" value="{{ $program }}">
                    <div class="col-12 col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1" for="incentiveMobility">Mobility</label>
                        <select id="incentiveMobility" name="mobility" class="form-select form-select-sm">
                            <option value="">Everyone</option>
                            @foreach(array_keys(\App\Models\Senior::MOBILITY) as $mobility)
                                <option value="{{ $mobility }}" @selected(request('mobility') === $mobility)>{{ $mobility }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1" for="incentiveSearch">Search</label>
                        <input type="search" id="incentiveSearch" name="search" class="form-control form-control-sm" placeholder="Senior's name" value="{{ request('search') }}">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1" for="incentiveStatus">Status</label>
                        <select id="incentiveStatus" name="status" class="form-select form-select-sm">
                            <option value="">All statuses</option>
                            @foreach($buckets as $value => $label)
                                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }} ({{ $counts[$value] ?? 0 }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1" for="incentiveBarangay">Barangay</label>
                        <select id="incentiveBarangay" name="barangay" class="form-select form-select-sm">
                            <option value="">All barangays</option>
                            @foreach($barangays as $barangay)
                                <option value="{{ $barangay->id }}" @selected((string) request('barangay') === (string) $barangay->id)>{{ $barangay->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn btn-sm btn-success w-100"><i class="bi bi-funnel me-1"></i>Filter</button>
                    </div>
                </form>

                @if($records->isEmpty())
                    <div class="incentive-empty"><i class="bi bi-gift fs-3 d-block mb-1"></i>No incentive records found.</div>
                @else
                    <div class="table-responsive">
                        <table class="table custom-table incentive-stack align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="text-start">Senior</th>
                                    <th>Age</th>
                                    <th>Barangay</th>
                                    <th>Incentive</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th class="no-print">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($records as $record)
                                    <tr>
                                        <td class="text-start fw-bold" data-label="Senior"><span>{{ $record->full_name }}@if(in_array($record->mobility_status ?? null, ['Bedridden', 'Needs assistance'], true)) <span class="incentive-sub text-danger"><i class="bi bi-house-heart"></i> {{ $record->mobility_status }}</span>@endif</span></td>
                                        <td data-label="Age">{{ $record->current_age }}</td>
                                        <td data-label="Barangay">{{ $record->barangay_name ?? '—' }}</td>
                                        <td data-label="Incentive"><span>{{ $record->program_label }} <span class="incentive-sub">Age {{ $record->bracket }} · {{ $record->agency }}</span></span></td>
                                        <td data-label="Amount">{{ $record->amount_label }}</td>
                                        <td data-label="Status"><span>
                                            <span class="incentive-state is-{{ $record->bucket }}" @if($record->reject_reason) title="{{ $record->reject_reason }}" @endif>{{ $record->bucket === 'returned' ? 'Returned' : ($record->step_status ?? ($record->bucket === 'upcoming' ? 'Can apply early' : 'Not yet applied')) }}</span>
                                            @if($record->bucket === 'returned')
                                                <span class="incentive-sub" style="white-space: normal;">{{ $record->document_request }}</span>
                                            @elseif($record->ending_soon)
                                                <span class="incentive-soon"><i class="bi bi-exclamation-triangle-fill"></i> Ends {{ $record->deadline->format('M d, Y') }}</span>
                                            @elseif($record->bucket === 'scheduled' && !empty($record->payout_date))
                                                <span class="incentive-sub">{{ \Carbon\Carbon::parse($record->payout_date)->format('M d, Y') }} · {{ $record->venue }}</span>
                                            @elseif($record->bucket === 'claimed' && ($record->claimed_by ?? null) === 'representative')
                                                <span class="incentive-sub">By {{ $record->representative_name }}</span>
                                            @elseif($record->bucket === 'endorsed' && !empty($record->endorsement_period))
                                                <span class="incentive-sub">{{ $record->endorsement_period }} list</span>
                                            @endif
                                        </span></td>
                                        <td class="incentive-action no-print" data-label="Action">
                                            @if(in_array($record->bucket, ['pending', 'returned'], true))
                                                @if(count($record->files))<a href="{{ route('admin.applications.documents', $record->application_id) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-printer"></i> Print documents</a>@endif
                                                @foreach($record->files as $index => $fileName)
                                                    <a href="{{ route('admin.reports.incentives.file', ['application' => $record->application_id, 'file' => $index]) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="{{ $fileName }}"><i class="bi bi-paperclip"></i> File {{ $index + 1 }}</a>
                                                @endforeach
                                                <form method="POST" action="{{ route('admin.reports.incentives.verify', $record->application_id) }}" data-confirm="The requirements of {{ $record->full_name }} are complete and correct?" data-confirm-ok="Verify" data-confirm-tone="success">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check2"></i> Verify</button>
                                                </form>
                                                @if($canReturn && $record->bucket === 'pending')
                                                    <button type="button" class="btn btn-sm btn-outline-success" data-dialog-open="returnDialog" data-action="{{ route('admin.reports.incentives.return', $record->application_id) }}" data-name="{{ $record->full_name }}"><i class="bi bi-arrow-return-left"></i> Return</button>
                                                @endif
                                            @endif
                                            @if(in_array($record->bucket, ['pending', 'returned', 'verified', 'endorsed'], true))
                                                <button type="button" class="btn btn-sm btn-outline-danger" data-dialog-open="rejectDialog" data-action="{{ route('admin.reports.incentives.reject', $record->application_id) }}" data-name="{{ $record->full_name }}"><i class="bi bi-x-lg"></i> Reject</button>
                                            @elseif($record->bucket === 'scheduled')
                                                <button type="button" class="btn btn-sm btn-success" data-dialog-open="claimDialog" data-action="{{ route('admin.reports.incentives.claim', $record->application_id) }}" data-name="{{ $record->full_name }}" data-amount="{{ $record->amount_label }}"><i class="bi bi-check2-circle"></i> Record Received</button>
                                            @elseif($record->bucket === 'available')
                                                <form method="POST" action="{{ route('admin.reports.incentives.record', $record->id) }}" data-confirm="Record that {{ $record->full_name }} already received the {{ $record->program_label }} for age {{ $record->bracket }}? They will no longer be asked to apply for it." data-confirm-ok="Record" data-confirm-tone="success">
                                                    @csrf
                                                    <input type="hidden" name="program" value="{{ $record->program }}">
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="bi bi-journal-check"></i> Already Claimed</button>
                                                </form>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            @if($batches->isNotEmpty())
                <section class="content-card mt-3 no-print">
                    <div class="incentive-card-head">
                        <div>
                            <h2><i class="bi bi-calendar-event me-1"></i> Payout Schedules</h2>
                            <p>Print the list for the payout day. It has a column for the signature or thumbmark.</p>
                        </div>
                    </div>
                    @foreach($batches as $batch)
                        <div class="incentive-batch">
                            <div>
                                <strong>{{ $batch->title }}</strong>
                                <span class="incentive-sub">{{ \Carbon\Carbon::parse($batch->payout_date)->format('M d, Y') }}@if($batch->payout_time), {{ $batch->payout_time }}@endif · {{ $batch->venue }} · {{ \App\Services\SeniorIncentives::PAYOUT_MODES[$batch->mode] ?? $batch->mode }}</span>
                            </div>
                            <div class="d-flex gap-2 align-items-center">
                                <span class="badge bg-light text-dark border">{{ $batch->claimed }} / {{ $batch->count }} received</span>
                                <a href="{{ route('admin.reports.incentives.list', ['batch' => $batch->id]) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> Payout list</a>
                            </div>
                        </div>
                    @endforeach
                </section>
            @endif
        </div>
    </main>
</div>

<dialog class="incentive-dialog" id="rejectDialog" aria-labelledby="rejectDialogTitle">
    <form method="POST">
        @csrf
        <h2 id="rejectDialogTitle">Reject application</h2>
        <p class="small text-muted" data-dialog-name></p>
        <label class="form-label small fw-bold" for="rejectReason">Reason (the senior will see this)</label>
        <textarea id="rejectReason" name="reason" class="form-control" rows="3" maxlength="255" required placeholder="e.g. The birth certificate is not readable. Upload a clearer copy."></textarea>
        <div class="dialog-foot">
            <button type="button" class="btn btn-outline-secondary" data-dialog-close>Cancel</button>
            <button type="submit" class="btn btn-danger">Reject</button>
        </div>
    </form>
</dialog>

<dialog class="incentive-dialog" id="claimDialog" aria-labelledby="claimDialogTitle">
    <form method="POST">
        @csrf
        <h2 id="claimDialogTitle">Record as received</h2>
        <p class="small text-muted" data-dialog-name></p>
        <label class="form-label small fw-bold" for="claimedBy">Received by</label>
        <select id="claimedBy" name="claimed_by" class="form-select mb-2" data-claimed-by>
            <option value="senior">The senior</option>
            <option value="representative">A representative</option>
        </select>
        <div data-representative hidden>
            <label class="form-label small fw-bold" for="representativeName">Representative's name</label>
            <input type="text" id="representativeName" name="representative_name" class="form-control mb-2" maxlength="150">
            <label class="form-label small fw-bold" for="representativeRelation">Relationship to the senior</label>
            <input type="text" id="representativeRelation" name="representative_relation" class="form-control mb-2" maxlength="80" placeholder="e.g. Daughter">
            <p class="small text-muted mb-0">Check the authorization letter, the representative's ID and a recent photo of the senior.</p>
        </div>
        <div class="dialog-foot">
            <button type="button" class="btn btn-outline-secondary" data-dialog-close>Cancel</button>
            <button type="submit" class="btn btn-success">Record</button>
        </div>
    </form>
</dialog>

<dialog class="incentive-dialog" id="returnDialog" aria-labelledby="returnDialogTitle">
    <form method="POST">
        @csrf
        <h2 id="returnDialogTitle">Return for correction</h2>
        <p class="small text-muted" data-dialog-name></p>
        <label class="form-label small fw-bold" for="returnReason">What to correct or add</label>
        <textarea id="returnReason" name="reason" class="form-control" rows="3" maxlength="500" required placeholder="e.g. Malabo ang Birth Certificate, mag-upload ng mas malinaw"></textarea>
        <div class="dialog-foot">
            <button type="button" class="btn btn-outline-secondary" data-dialog-close>Cancel</button>
            <button type="submit" class="btn btn-success">Return and notify</button>
        </div>
    </form>
</dialog>

<dialog class="incentive-dialog" id="scheduleDialog" aria-labelledby="scheduleDialogTitle">
    <form method="POST" action="{{ route('admin.reports.incentives.schedule') }}">
        @csrf
        <input type="hidden" name="program" data-dialog-program>
        <h2 id="scheduleDialogTitle">Schedule payout</h2>
        <p class="small text-muted">All endorsed applications of this program are added, or only one barangay's. The seniors and their barangay are notified.</p>
        <label class="form-label small fw-bold" for="batchTitle">Title</label>
        <input type="text" id="batchTitle" name="title" class="form-control mb-2" maxlength="150" required data-dialog-title>
        <div class="row g-2">
            <div class="col-6">
                <label class="form-label small fw-bold" for="batchDate">Date</label>
                <input type="date" id="batchDate" name="payout_date" class="form-control" min="{{ today()->addDay()->toDateString() }}" required>
            </div>
            <div class="col-6">
                <label class="form-label small fw-bold" for="batchTime">Time</label>
                <input type="text" id="batchTime" name="payout_time" class="form-control" maxlength="40" placeholder="e.g. 8:00 AM">
            </div>
        </div>
        <label class="form-label small fw-bold mt-2" for="batchVenue">Place</label>
        <input type="text" id="batchVenue" name="venue" class="form-control mb-2" maxlength="255" required placeholder="e.g. Bansud Municipal Gym">
        <div class="row g-2">
            <div class="col-6">
                <label class="form-label small fw-bold" for="batchMode">How</label>
                <select id="batchMode" name="mode" class="form-select">
                    @foreach(\App\Services\SeniorIncentives::PAYOUT_MODES as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6">
                <label class="form-label small fw-bold" for="batchBarangay">Barangay</label>
                <select id="batchBarangay" name="barangay_id" class="form-select">
                    <option value="">All barangays</option>
                    @foreach($barangays as $barangay)
                        <option value="{{ $barangay->id }}">{{ $barangay->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <label class="form-label small fw-bold mt-2" for="batchNotes">Notes (optional)</label>
        <textarea id="batchNotes" name="notes" class="form-control" rows="2" maxlength="1000"></textarea>
        <div class="dialog-foot">
            <button type="button" class="btn btn-outline-secondary" data-dialog-close>Cancel</button>
            <button type="submit" class="btn btn-success">Schedule and notify</button>
        </div>
    </form>
</dialog>

<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));

    // Centered dialogs for reject, received and schedule. The button fills in the row's details.
    document.querySelectorAll('[data-dialog-open]').forEach((button) => button.addEventListener('click', () => {
        const dialog = document.getElementById(button.dataset.dialogOpen);
        const form = dialog.querySelector('form');
        if (button.dataset.action) form.action = button.dataset.action;
        const name = dialog.querySelector('[data-dialog-name]');
        if (name) name.textContent = [button.dataset.name, button.dataset.amount].filter(Boolean).join(' · ');
        if (button.dataset.program) dialog.querySelector('[data-dialog-program]').value = button.dataset.program;
        if (button.dataset.title) dialog.querySelector('[data-dialog-title]').value = button.dataset.title;
        dialog.showModal();
    }));
    document.querySelectorAll('[data-dialog-close]').forEach((button) => button.addEventListener('click', () => button.closest('dialog').close()));
    document.querySelectorAll('.incentive-dialog').forEach((dialog) => dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); }));
    const claimedBy = document.querySelector('[data-claimed-by]');
    claimedBy.addEventListener('change', () => {
        const representative = document.querySelector('[data-representative]');
        representative.hidden = claimedBy.value !== 'representative';
        representative.querySelector('input').required = !representative.hidden;
    });
</script>
@include('reports.partials.report-kit')
</body>
</html>
