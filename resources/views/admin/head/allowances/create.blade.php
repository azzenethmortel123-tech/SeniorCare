<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pensions & Allowances - SeniorCare</title>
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

        /* Direct, clean Arial / Helvetica font */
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

        .dashboard-container { padding: 14px 20px 28px; }
        .setup-kinds { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .setup-kind { display: flex; gap: 12px; align-items: flex-start; padding: 14px 16px; border: 1px solid var(--card-border); border-radius: 12px; background: #fff; color: inherit; text-decoration: none; transition: border-color .15s ease, box-shadow .15s ease; }
        .setup-kind > i { display: grid; place-items: center; flex: 0 0 auto; width: 40px; height: 40px; border-radius: 10px; background: #edf5ee; color: var(--primary-green); font-size: 1.15rem; }
        .setup-kind strong { display: block; font-size: 1rem; color: var(--text-dark); }
        .setup-kind small { display: block; margin-top: 2px; color: var(--text-muted); line-height: 1.35; }
        .setup-kind:hover { border-color: var(--primary-green); color: inherit; }
        .setup-kind.is-on { border: 2px solid var(--primary-green); background: #f3f8f2; box-shadow: 0 4px 14px rgba(34, 80, 38, .12); }
        .setup-kind.is-on > i { background: var(--primary-green); color: #fff; }
        @media (max-width: 575.98px) { .setup-kinds { grid-template-columns: 1fr; } }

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
        .content-card { padding: 12px; }
        .release-form-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }
        .release-field { min-width: 0; }
        .release-field--full { grid-column: 1 / -1; }
        .release-field > .form-label {
            display: flex;
            align-items: flex-end;
            height: 2.3rem;
            margin-bottom: 4px;
            line-height: 1.15;
            font-size: 0.82rem;
            font-weight: 600;
        }
        .release-field .form-control,
        .release-field .form-select { height: 38px; padding-top: 6px; padding-bottom: 6px; }
        .release-field textarea.form-control { height: auto; min-height: 64px; }
        .release-field .field-help {
            display: block;
            min-height: 1.15rem;
            margin-top: 3px;
            font-size: .78rem;
            line-height: 1.15;
        }
        .pension-field-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }
        .allowance-form-grid .alert { padding: 9px 12px; }
        .allowance-form-grid .table-card { border-radius: 4px; }
        .allowance-form-grid .custom-table { min-width: 900px; }
        .allowance-form-grid .custom-table th,
        .allowance-form-grid .custom-table td { padding: 6px 8px; }
        #activePensionRoster { padding: 12px !important; margin-bottom: 12px !important; }
        #activePensionRoster .small.text-muted { line-height: 1.3; }
        .content-card > .d-flex.mb-2 { margin-bottom: 8px !important; }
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
            .release-form-grid, .pension-field-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 575px) {
            .release-form-grid, .pension-field-grid { grid-template-columns: 1fr; }
            .release-field--full { grid-column: auto; }
            .content-card { padding: 10px; }
        }
    </style>
    <style>
        .roster-modes { display: inline-flex; flex-wrap: wrap; gap: 4px; padding: 4px; border: 1px solid #d9e2d6; border-radius: 10px; background: #f4f7f2; }
        .roster-modes button { border: 0; border-radius: 7px; padding: 6px 12px; background: transparent; color: var(--os-forest-2, #225026); font-size: .85rem; font-weight: 600; }
        .roster-modes button.is-on { background: var(--os-forest-2, #225026); color: #fff; }
        .roster-pick-tools { display: grid; grid-template-columns: minmax(0, 1fr) 200px auto; gap: 8px; align-items: center; }
        .roster-pick-table { max-height: 420px; overflow: auto; border: 1px solid var(--os-beige, #e2e8f0); border-radius: 8px; }
        .roster-pick-table thead th { position: sticky; top: 0; z-index: 1; background: var(--os-ivory-2, #f8fafc); font-size: .78rem; white-space: nowrap; }
        .roster-pick-table td { font-size: .85rem; }
        .roster-pick-table tr.is-ticked td { background: #eef7ee; }
        .roster-pick-table tr { cursor: pointer; }
        @media (max-width: 767px) { .roster-pick-tools { grid-template-columns: 1fr; } }
    </style>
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
                    <h4 class="fw-bold mb-0" style="font-size: 1.35rem;">Pensions &amp; Allowances</h4>
                    <small class="text-secondary fw-semibold">Masterlist &amp; Setup: upload the LGU list and set up a release</small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 0.9rem;">Head Administrator</span>
                    <small class="text-success fw-semibold"><i class="bi bi-circle-fill me-1" style="font-size: .78rem;"></i> Online</small>
                </div>
                <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px;">
                    <i class="bi bi-person-fill fs-4"></i>
                </div>
            </div>
        </header>

        <div class="dashboard-container">
            @include('admin.head.partials.pension_tabs', ['active' => 'setup'])
            @if($errors->any())
                <div class="alert alert-danger">
                    <strong>The release was not saved. Please check the following:</strong>
                    <ul class="mb-0 mt-2">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php
                // Two different releases: the Social Pension comes from the LGU masterlist; an allowance / ayuda from OSCA's own list.
                // Only the chosen one is shown. A failed allowance form comes back to the allowance side.
                $setupKind = !$rosterPreview && (request('kind') === 'aid' || old('release_type') === 'aid') ? 'aid' : 'pension';
            @endphp
            <div class="content-card">
                <h5 class="fw-bold mb-2">What are you setting up?</h5>
                <div class="setup-kinds mb-4" role="tablist" aria-label="Kind of release">
                    <a href="{{ route('admin.head.allowances.create') }}" role="tab" aria-selected="{{ $setupKind === 'pension' ? 'true' : 'false' }}" @class(['setup-kind', 'is-on' => $setupKind === 'pension'])>
                        <i class="bi bi-people-fill"></i>
                        <span><strong>Social Pension</strong><small>Upload the LGU masterlist first. The release (title, amount, payout date) is set up after the list is checked.</small></span>
                    </a>
                    <a href="{{ route('admin.head.allowances.create', ['kind' => 'aid']) }}" role="tab" aria-selected="{{ $setupKind === 'aid' ? 'true' : 'false' }}" @class(['setup-kind', 'is-on' => $setupKind === 'aid'])>
                        <i class="bi bi-gift-fill"></i>
                        <span><strong>Allowance / Ayuda</strong><small>Other assistance (not the Social Pension), given from OSCA's own list of eligible seniors.</small></span>
                    </a>
                </div>

                <div @if($setupKind !== 'pension') hidden @endif>
                <section class="table-card p-3 mb-4" id="activePensionRoster" aria-labelledby="pensionRosterHeading">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                        <div>
                            <h6 class="fw-bold mb-1" id="pensionRosterHeading"><i class="bi bi-people-fill text-success me-1"></i> Social Pension Roster</h6>
                            <p class="small text-muted mb-0">Upload the official list. The system counts the seniors right away and matches each one to an OSCA record. Set the amounts and the payout date: the list goes straight to the Federation (sorted per Barangay) and to each Barangay Admin.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a class="btn btn-sm btn-outline-success" href="{{ route('admin.head.pension_roster.template') }}"><i class="bi bi-download me-1"></i> Excel template</a>
                            <a class="btn btn-sm btn-outline-success" href="{{ route('admin.head.pension_roster.template', ['format' => 'csv']) }}"><i class="bi bi-filetype-csv me-1"></i> CSV template</a>
                        </div>
                    </div>

                    {{-- Two ways to make the list: a file, or ticking seniors in the system. Both give the same columns and checks. --}}
                    @php $pickFirst = $errors->has('senior_ids'); @endphp
                    <div class="roster-modes mb-3" role="tablist" aria-label="How to make the list">
                        <button type="button" role="tab" data-roster-mode="file" aria-selected="{{ $pickFirst ? 'false' : 'true' }}" @class(['is-on' => !$pickFirst])><i class="bi bi-file-earmark-spreadsheet me-1"></i> Upload Excel / CSV</button>
                        <button type="button" role="tab" data-roster-mode="pick" aria-selected="{{ $pickFirst ? 'true' : 'false' }}" @class(['is-on' => $pickFirst])><i class="bi bi-ui-checks me-1"></i> Tick seniors in the system</button>
                    </div>

                    <div data-roster-pane="file" @if($pickFirst) hidden @endif>
                        <form method="POST" action="{{ route('admin.head.pension_roster.upload') }}" enctype="multipart/form-data" class="row g-2 align-items-end mb-3">
                            @csrf
                            <div class="col-12 col-md-8">
                                <label class="form-label small fw-semibold mb-1" for="rosterFile">Official pension list (.xlsx or .csv: OSCA ID No, First Name, Middle Name, Last Name, Birthdate)</label>
                                <input class="form-control form-control-sm @error('roster_file') is-invalid @enderror" type="file" id="rosterFile" name="roster_file" accept=".xlsx,.csv" required>
                                @error('roster_file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-4">
                                <button class="btn btn-success btn-sm w-100" type="submit"><i class="bi bi-upload me-1"></i> Upload and count</button>
                            </div>
                        </form>
                    </div>

                    <div data-roster-pane="pick" class="roster-pick mb-3" @unless($pickFirst) hidden @endunless>
                        <p class="small text-muted mb-2">Search and tick the seniors little by little; your ticks are kept even if you leave the page. The list uses the same columns as the file and is counted and matched the same way.</p>
                        <div class="roster-pick-tools">
                            <input type="search" class="form-control form-control-sm" placeholder="Search name or OSCA ID" data-pick-search aria-label="Search name or OSCA ID">
                            <select class="form-select form-select-sm" data-pick-barangay aria-label="Barangay"><option value="">All barangays</option></select>
                            <label class="form-check small mb-0"><input type="checkbox" class="form-check-input" data-pick-only> <span class="form-check-label">Ticked only</span></label>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2 my-2 small">
                            <strong><span data-pick-count>0</span> ticked</strong>
                            <span class="text-muted" data-pick-shown></span>
                            <button type="button" class="btn btn-link btn-sm p-0" data-pick-all>Tick all shown</button>
                            <button type="button" class="btn btn-link btn-sm p-0" data-pick-none>Untick all shown</button>
                            <button type="button" class="btn btn-link btn-sm p-0 text-danger" data-pick-clear>Clear all ticks</button>
                        </div>
                        <div class="table-responsive roster-pick-table">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead><tr><th style="width:34px"></th><th>OSCA ID No</th><th>First Name</th><th>Middle Name</th><th>Last Name</th><th>Birthdate</th><th>Barangay</th></tr></thead>
                                <tbody data-pick-rows><tr><td colspan="7" class="text-center text-muted py-3">Loading seniors…</td></tr></tbody>
                            </table>
                        </div>
                        <button type="button" class="btn btn-outline-secondary btn-sm mt-2" data-pick-more hidden>Show more</button>
                        @error('senior_ids')<div class="alert alert-danger small py-2 mt-2 mb-0">{{ $message }}</div>@enderror
                        <form method="POST" action="{{ route('admin.head.pension_roster.pick') }}" class="d-flex flex-wrap gap-2 justify-content-end mt-3" data-pick-form>
                            @csrf
                            <input type="hidden" name="senior_ids" data-pick-ids>
                            <button type="button" class="btn btn-outline-success btn-sm" data-pick-csv disabled><i class="bi bi-download me-1"></i> Download ticked as CSV</button>
                            <button type="submit" class="btn btn-success btn-sm" data-pick-submit disabled><i class="bi bi-check2-square me-1"></i> Count and match <span data-pick-count>0</span> senior(s)</button>
                        </form>
                    </div>

                    @if($pendingRosterImports->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered align-middle mb-0">
                                <thead><tr><th>List</th><th>Seniors on the list</th><th>Matched</th><th>Status</th><th></th></tr></thead>
                                <tbody>
                                @foreach($pendingRosterImports as $pendingImport)
                                    <tr @class(['table-success' => $rosterPreview && $rosterPreview->id === $pendingImport->id])>
                                        <td>{{ $pendingImport->release_title ?: $pendingImport->file_name }}<div class="small text-muted">{{ \Illuminate\Support\Carbon::parse($pendingImport->created_at)->format('M j, Y g:i A') }}</div></td>
                                        <td>{{ number_format($pendingImport->row_count) }}</td>
                                        <td>{{ number_format($pendingImport->matched_count) }}@if($pendingImport->row_count - $pendingImport->matched_count - (int) ($pendingImport->held_count ?? 0) > 0) <span class="text-danger small">({{ $pendingImport->row_count - $pendingImport->matched_count - (int) ($pendingImport->held_count ?? 0) }} to fix)</span>@endif @if(($pendingImport->held_count ?? 0) > 0)<span class="small" style="color:#92400e">({{ $pendingImport->held_count }} deceased/archived)</span>@endif</td>
                                        <td>{{ $pendingImport->status === 'submitted' ? 'Sent by the Encoder' : 'Being checked' }}</td>
                                        <td><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.head.allowances.create', ['roster_import_id' => $pendingImport->id]) }}#activePensionRoster">Open</a></td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @if(($rosterHistory ?? collect())->isNotEmpty())
                        <details class="mt-3" id="masterlistHistory" @if(!$rosterPreview) open @endif>
                            <summary class="fw-bold mb-2">Imported masterlists <span class="text-muted fw-normal">(newest first; kept as the official record)</span></summary>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered align-middle mb-0">
                                    <thead><tr><th>Imported</th><th>File / list</th><th>Imported by</th><th class="text-end">Seniors</th><th>Status</th><th>Payout</th><th></th></tr></thead>
                                    <tbody>
                                    @foreach($rosterHistory as $import)
                                        <tr>
                                            <td data-label="Imported">{{ \Illuminate\Support\Carbon::parse($import->created_at)->format('M j, Y g:i A') }}</td>
                                            <td data-label="File / list">{{ $import->release_title ?: $import->file_name }}@if($import->release_title)<div class="small text-muted">{{ $import->file_name }}</div>@endif</td>
                                            <td data-label="Imported by">{{ $import->imported_by_name ?: '—' }}</td>
                                            <td class="text-end" data-label="Seniors">{{ number_format((int) $import->row_count) }}</td>
                                            <td data-label="Status"><x-status-badge :status="match ($import->status) { 'active' => 'Active', 'superseded' => 'Superseded', 'returned' => 'Returned', 'submitted' => 'Submitted', default => 'Being checked' }" /></td>
                                            <td data-label="Payout">
                                                @if(!empty($import->release_id))
                                                    <a href="{{ route('admin.head.allowances.view', $import->release_id) }}">{{ \Illuminate\Support\Carbon::parse($import->release_date)->format('M j, Y') }}</a>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-1">
                                                    <a class="btn btn-sm btn-outline-success" href="{{ route('admin.head.pension_roster.download', $import->id) }}"><i class="bi bi-download me-1" aria-hidden="true"></i> Download</a>
                                                    @if((int) ($import->held_count ?? 0) > 0)
                                                        <a class="btn btn-sm btn-outline-warning text-nowrap" href="{{ route('admin.head.pension_roster.report_to_lgu', $import->id) }}" target="_blank" rel="noopener" title="{{ $import->held_count }} deceased or archived in OSCA records"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i> Report to LGU ({{ $import->held_count }})</a>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    @endif

                    @if($rosterPreview)
                        @php
                            $toFix = (int) $rosterPreview->to_fix_count;
                            $heldRows = $rosterPreview->entries->where('status', 'held');
                            $ownRoster = in_array($rosterPreview->status, ['preview', 'returned'], true);
                        @endphp
                        <div class="border-top mt-3 pt-3">
                            <div class="fw-bold mb-2">{{ $rosterPreview->release_title ?: $rosterPreview->file_name }}</div>
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                <span class="badge text-bg-light border fs-6 fw-semibold">{{ number_format($rosterPreview->row_count) }} senior(s) on the list</span>
                                <span class="badge text-bg-success fs-6 fw-semibold">{{ number_format($rosterPreview->matched_count) }} matched</span>
                                @if($toFix > 0)<span class="badge text-bg-danger fs-6 fw-semibold">{{ $toFix }} to fix</span>@endif
                                @if($heldRows->isNotEmpty())<span class="badge text-bg-warning fs-6 fw-semibold">{{ $heldRows->count() }} deceased/archived</span>@endif
                            </div>
                            @if($heldRows->isNotEmpty())
                                <div class="alert alert-warning py-2 small mb-2" role="alert">
                                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $heldRows->count() }} senior(s) on this LGU list are deceased or archived in OSCA records</div>
                                    <ul class="mb-1 ps-3">
                                        @foreach($heldRows->take(10) as $heldRow)
                                            <li>Row {{ $heldRow->row_number }}: {{ trim("{$heldRow->last_name}, {$heldRow->first_name}") }}{{ $heldRow->matched_osca_id ? " (OSCA ID {$heldRow->matched_osca_id})" : '' }}: {{ $heldRow->reason }}</li>
                                        @endforeach
                                        @if($heldRows->count() > 10)<li>and {{ $heldRows->count() - 10 }} more (see the table below).</li>@endif
                                    </ul>
                                    The list is kept as the LGU sent it. These rows get no payout. Report them to the LGU so it can update its masterlist.
                                    <div class="d-flex flex-wrap gap-2 mt-2">
                                        <a class="btn btn-sm btn-warning fw-semibold" href="{{ route('admin.head.pension_roster.report_to_lgu', $rosterPreview->id) }}" target="_blank" rel="noopener"><i class="bi bi-printer me-1" aria-hidden="true"></i> Print report to LGU</a>
                                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.head.pension_roster.report_to_lgu', [$rosterPreview->id, 'format' => 'csv']) }}"><i class="bi bi-download me-1" aria-hidden="true"></i> CSV</a>
                                    </div>
                                </div>
                            @endif
                            @if($rosterPreview->barangayCounts->isNotEmpty())
                                <div class="small mb-2"><strong>Per Barangay:</strong>
                                    {{ $rosterPreview->barangayCounts->map(fn ($count, $name) => "{$name}: {$count}")->implode(' · ') }}
                                </div>
                            @endif

                            @if($ownRoster)
                                @if($toFix > 0)
                                    <div class="alert alert-warning py-2 small mb-2">Fix the rows marked in red below (OSCA ID, name or birthday) so every senior matches an OSCA record. Then set the amounts and the payout date.</div>
                                @endif
                                <form method="POST" action="{{ route('admin.head.pension_roster.release', $rosterPreview->id) }}" class="border rounded p-3 mb-3 bg-light" id="rosterReleaseForm" data-seniors="{{ (int) $rosterPreview->matched_count }}">
                                    @csrf
                                    <div class="row g-2">
                                        <div class="col-12 col-md-6">
                                            <label class="form-label small mb-1" for="rosterTitle">Release title</label>
                                            <input class="form-control form-control-sm" id="rosterTitle" name="release_title" maxlength="255" required
                                                   value="{{ old('release_title', $rosterPreview->release_title ?: 'Social Pension — ' . pathinfo($rosterPreview->file_name, PATHINFO_FILENAME)) }}">
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="form-label small mb-1" for="rosterFunding">Funding source</label>
                                            <select class="form-select form-select-sm" id="rosterFunding" name="funding_level" required>
                                                @foreach(config('portal_content.allowance_funding_levels') as $key => $label)
                                                    <option value="{{ $key }}" @selected(old('funding_level', $rosterPreview->funding_level ?: 'government_agency') === $key)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="form-label small mb-1" for="rosterAgency">Agency</label>
                                            <input class="form-control form-control-sm" id="rosterAgency" name="funding_agency" maxlength="150" value="{{ old('funding_agency', $rosterPreview->funding_agency ?: 'DSWD') }}">
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="form-label small mb-1" for="rosterMonths">Payout every</label>
                                            <select class="form-select form-select-sm" id="rosterMonths" name="social_pension_coverage_months" required>
                                                @foreach([1 => 'Month', 3 => 'Quarter (3 months)', 6 => '6 months', 12 => 'Year (12 months)'] as $months => $label)
                                                    <option value="{{ $months }}" @selected((int) old('social_pension_coverage_months', $rosterPreview->social_pension_coverage_months ?: 3) === $months)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="form-label small mb-1" for="rosterMonthly">Amount per month (₱)</label>
                                            <input class="form-control form-control-sm" type="number" id="rosterMonthly" name="social_pension_monthly_amount" step="0.01" max="999999.99"
                                                   min="{{ config('social_pension.minimum_monthly_stipend') }}" required
                                                   value="{{ old('social_pension_monthly_amount', $rosterPreview->social_pension_monthly_amount ?: config('social_pension.minimum_monthly_stipend')) }}">
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="form-label small mb-1" for="rosterBudget">Total amount received (₱)</label>
                                            <input class="form-control form-control-sm" type="number" id="rosterBudget" name="total_budget" step="0.01" min="0.01" max="9999999999.99" required
                                                   value="{{ old('total_budget', $rosterPreview->total_budget) }}">
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="form-label small mb-1" for="rosterDate">Payout date</label>
                                            <input class="form-control form-control-sm" type="date" id="rosterDate" name="date_released" min="{{ today()->addDay()->toDateString() }}" value="{{ old('date_released') }}" required>
                                        </div>
                                    </div>
                                    <div class="small mt-2" id="rosterBalance" aria-live="polite"></div>
                                    <div class="d-flex flex-wrap gap-2 mt-2">
                                        <button type="button" class="btn btn-outline-secondary btn-sm" id="rosterUseNeeded">Use the needed total</button>
                                        <button type="submit" class="btn btn-success btn-sm" @disabled($toFix > 0)><i class="bi bi-send-check me-1"></i> Approve and send to Federation &amp; Barangays</button>
                                    </div>
                                </form>
                            @else
                                <div class="small mb-2">
                                    Sent by the Encoder · Total ₱{{ number_format((float) $rosterPreview->total_budget, 2) }}
                                    · ₱{{ number_format((float) $rosterPreview->social_pension_monthly_amount, 2) }} a month for {{ $rosterPreview->social_pension_coverage_months }} month(s)
                                    = ₱{{ number_format((float) $rosterPreview->social_pension_monthly_amount * (int) $rosterPreview->social_pension_coverage_months, 2) }} each
                                </div>
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <form method="POST" action="{{ route('admin.head.allowances.pension_roster.release', $rosterPreview->id) }}" class="d-flex flex-wrap align-items-end gap-2">
                                        @csrf
                                        <div>
                                            <label class="form-label small mb-1" for="pensionReleaseDate">Payout date</label>
                                            <input class="form-control form-control-sm" type="date" id="pensionReleaseDate" name="date_released" min="{{ today()->addDay()->toDateString() }}" value="{{ old('date_released') }}" required>
                                        </div>
                                        <label class="form-check small pb-1">
                                            <input class="form-check-input" type="checkbox" name="head_reviewed" value="1" required>
                                            I checked the list and the amounts.
                                        </label>
                                        <button type="submit" class="btn btn-success btn-sm">Approve and send to Federation &amp; Barangays</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.head.allowances.pension_roster.return', $rosterPreview->id) }}" class="d-flex gap-2">
                                        @csrf
                                        <input name="review_note" class="form-control form-control-sm" maxlength="1000" placeholder="Why it is set aside" required>
                                        <button class="btn btn-sm btn-outline-danger text-nowrap" type="submit">Set aside</button>
                                    </form>
                                </div>
                            @endif

                            <div class="table-responsive" style="max-height: 460px;">
                                <table class="table table-sm custom-table mb-0">
                                    <thead><tr><th>Row</th><th>Senior on the list</th><th>Barangay</th><th>Result</th></tr></thead>
                                    <tbody>
                                        @foreach($rosterPreview->entries as $entry)
                                            <tr @class(['table-danger' => !in_array($entry->status, ['matched', 'held'], true), 'table-warning' => $entry->status === 'held'])>
                                                <td>{{ $entry->row_number }}</td>
                                                <td>
                                                    @if($ownRoster && !in_array($entry->status, ['matched', 'held'], true))
                                                        <form method="POST" action="{{ route('admin.head.pension_roster.entries.update', [$rosterPreview->id, $entry->id]) }}" class="d-flex flex-wrap gap-1 align-items-center">
                                                            @csrf
                                                            <input class="form-control form-control-sm" name="provided_osca_id" value="{{ $entry->provided_osca_id }}" placeholder="OSCA ID" aria-label="OSCA ID" style="width:120px">
                                                            <input class="form-control form-control-sm" name="first_name" value="{{ $entry->first_name }}" placeholder="First name" aria-label="First name" required style="width:120px">
                                                            <input class="form-control form-control-sm" name="middle_name" value="{{ $entry->middle_name }}" placeholder="Middle" aria-label="Middle name" style="width:100px">
                                                            <input class="form-control form-control-sm" name="last_name" value="{{ $entry->last_name }}" placeholder="Last name" aria-label="Last name" required style="width:120px">
                                                            <input class="form-control form-control-sm" type="date" name="birthdate" value="{{ $entry->birthdate }}" aria-label="Birthdate" required style="width:140px">
                                                            <button class="btn btn-outline-primary btn-sm" type="submit">Save</button>
                                                        </form>
                                                    @else
                                                        {{ trim("{$entry->last_name}, {$entry->first_name} {$entry->middle_name}") }}
                                                        <div class="small text-muted">{{ $entry->matched_osca_id ?: ($entry->provided_osca_id ?: 'No OSCA ID') }} · {{ $entry->birthdate }}</div>
                                                    @endif
                                                </td>
                                                <td>{{ $entry->barangay_name ?? '—' }}</td>
                                                <td>
                                                    <span class="badge {{ $entry->status === 'matched' ? 'bg-success' : ($entry->status === 'held' ? 'text-bg-warning' : 'bg-danger') }}">{{ $entry->status === 'held' ? 'No payout' : ucfirst(str_replace('_', ' ', $entry->status)) }}</span>
                                                    @if($entry->reason)<div @class(['small', 'text-danger' => $entry->status !== 'held']) @if($entry->status === 'held') style="color:#92400e" @endif>{{ $entry->reason }}</div>@endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <script>
                            // Live check that the total balances: seniors x amount per month x months.
                            (() => {
                                const form = document.getElementById('rosterReleaseForm');
                                if (!form) return;
                                const seniors = Number(form.dataset.seniors || 0);
                                const months = form.querySelector('#rosterMonths');
                                const monthly = form.querySelector('#rosterMonthly');
                                const budget = form.querySelector('#rosterBudget');
                                const out = document.getElementById('rosterBalance');
                                const peso = (n) => '₱' + n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                                const needed = () => Math.round(seniors * Number(monthly.value || 0) * Number(months.value || 0) * 100) / 100;
                                const update = () => {
                                    const each = Number(monthly.value || 0) * Number(months.value || 0);
                                    const total = needed();
                                    const entered = Math.round(Number(budget.value || 0) * 100) / 100;
                                    let status = '<span class="text-muted">Enter the total amount received.</span>';
                                    if (budget.value !== '') {
                                        const gap = Math.round((entered - total) * 100) / 100;
                                        status = gap === 0
                                            ? '<span class="text-success fw-semibold"><i class="bi bi-check-circle-fill"></i> Balanced</span>'
                                            : '<span class="text-danger fw-semibold"><i class="bi bi-x-circle-fill"></i> Not balanced: ' + (gap < 0 ? 'short' : 'over') + ' by ' + peso(Math.abs(gap)) + '</span>';
                                    }
                                    out.innerHTML = '<strong>' + seniors + '</strong> senior(s) × ' + peso(each) + ' each = <strong>' + peso(total) + '</strong> needed. ' + status;
                                };
                                document.getElementById('rosterUseNeeded').addEventListener('click', () => { budget.value = needed().toFixed(2); update(); });
                                [months, monthly, budget].forEach((el) => el.addEventListener('input', update));
                                update();
                            })();
                        </script>
                    @endif
                </section>
                </div>

                <!-- Allowance / Ayuda: a separate release from OSCA's own list (not the LGU masterlist). -->
                <div @if($setupKind !== 'aid') hidden @endif>
                <div class="alert alert-light border small mb-3"><i class="bi bi-info-circle me-1"></i> For the <strong>Social Pension</strong>, use the LGU masterlist instead (<a href="{{ route('admin.head.allowances.create') }}">Social Pension</a>). This form is for other assistance only.</div>
                <form method="POST" action="{{ route('admin.head.allowances.store') }}">
                    @csrf

                    <div class="release-form-grid allowance-form-grid">
                        <!-- Release Title -->
                        <div class="release-field">
                            <label class="form-label">Release Title</label>
                            <input type="text" name="title" class="form-control" value="{{ old('title') }}" placeholder="e.g. Q1 2027 Allowance Distribution" required>
                        </div>

                        <input type="hidden" name="release_type" id="releaseType" value="aid">

                        <div class="release-field">
                            <label class="form-label" for="fundingLevel">Funding Source</label>
                            <select name="funding_level" id="fundingLevel" class="form-select @error('funding_level') is-invalid @enderror" required>
                                <option value="">Select a funding source</option>
                                @foreach(config('portal_content.allowance_funding_levels') as $key => $label)
                                    <option value="{{ $key }}" @selected(old('funding_level') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('funding_level')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="release-field">
                            <label class="form-label" for="fundingAgency">Agency Name</label>
                            <input type="text" name="funding_agency" id="fundingAgency" class="form-control @error('funding_agency') is-invalid @enderror"
                                   maxlength="150" value="{{ old('funding_agency') }}" placeholder="e.g. DSWD, DOH">
                            @error('funding_agency')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="release-field">
                            <label class="form-label">Total Budget (₱)</label>
                            <input type="number" name="total_budget" id="totalBudget" class="form-control" min="0.01" max="9999999999.99" step="0.01" value="{{ old('total_budget') }}" required>
                        </div>

                        <div class="release-field release-field--full">
                            <div class="alert alert-info mb-0">
                                <strong>Equal Distribution:</strong>
                                <span id="allocationPreview">The budget distribution across all eligible recipients will appear here.</span>
                            </div>
                        </div>

                        <!-- Date Released -->
                        <div class="release-field">
                            <label class="form-label">Release Date</label>
                            <input type="date" name="date_released" class="form-control" min="{{ today()->addDay()->toDateString() }}" value="{{ old('date_released') }}" required>
                        </div>

                        <div class="release-field release-field--full">
                            <label class="form-label">Who receives this ayuda?</label>
                            <div class="d-flex flex-column gap-2">
                                @foreach([
                                    'all' => ['All eligible seniors', 'The budget is shared equally by everyone.'],
                                    'limited' => ['Limited slots', 'For a small budget: the system picks by priority, verified IP first, then the oldest.'],
                                    'ip_only' => ['Verified IP seniors only', 'For assistance meant for Indigenous People.'],
                                ] as $modeKey => [$modeLabel, $modeHint])
                                    <label class="d-flex gap-2 align-items-start border rounded p-2">
                                        <input class="form-check-input mt-1" type="radio" name="selection_mode" value="{{ $modeKey }}" @checked(old('selection_mode', 'all') === $modeKey)>
                                        <span><strong>{{ $modeLabel }}</strong><small class="d-block text-muted">{{ $modeHint }}</small></span>
                                    </label>
                                @endforeach
                            </div>
                            <div class="mt-2" id="slotLimitWrap" hidden>
                                <label class="form-label" for="slotLimit">Number of slots</label>
                                <input type="number" class="form-control" id="slotLimit" name="slot_limit" min="1" max="{{ max(1, $eligibleCount) }}" value="{{ old('slot_limit') }}" style="max-width:200px;">
                            </div>
                            <small class="text-muted d-block mt-1">The system only recommends. Review the list below before you create the release.</small>
                        </div>

                        <div class="release-field release-field--full" id="allowanceRecipientPreview">
                            <div class="table-card p-0">
                                <div class="p-3 border-bottom d-flex flex-wrap justify-content-between gap-2">
                                    <div>
                                        <div class="fw-bold">Allowance / Ayuda Release Preview — all barangays</div>
                                    </div>
                                    <div class="text-md-end small">
                                        <div><strong>Recipients:</strong> <span id="aidPreviewCount">{{ number_format($eligibleCount) }}</span> of {{ number_format($eligibleCount) }} eligible</div>
                                        <div><strong>Funding:</strong> <span id="aidPreviewFunding">Not selected</span></div>
                                        <div><strong>Total budget:</strong> ₱<span id="aidPreviewBudget">0.00</span></div>
                                        <div><strong>Amount per senior:</strong> ₱<span id="aidPreviewAmount">0.00</span></div>
                                    </div>
                                </div>
                                <div class="table-responsive" style="max-height: 460px;">
                                    <table class="table custom-table mb-0">
                                        <thead>
                                            <tr><th>No.</th><th>Senior</th><th>OSCA ID</th><th>Barangay</th><th class="text-end">Amount per senior</th></tr>
                                        </thead>
                                        <tbody>
                                            @forelse($eligibleSeniors as $index => $candidate)
                                                @php $candidateIp = \App\Services\BeneficiaryPrioritizationService::isVerifiedIp($candidate); @endphp
                                                <tr class="aid-preview-row" data-ip="{{ $candidateIp ? '1' : '0' }}">
                                                    <td>{{ $index + 1 }}</td>
                                                    <td>{{ $candidate->last_name }}, {{ $candidate->first_name }} {{ $candidate->middle_name }} @if($candidateIp)<span class="badge bg-success ms-1">Verified IP</span>@endif</td>
                                                    <td>{{ $candidate->osca_id_no ?: '—' }}</td>
                                                    <td>{{ $candidate->barangay_name ?? 'Unassigned' }}</td>
                                                    <td class="text-end">₱<span class="aid-preview-row-amount">0.00</span></td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="5" class="text-center text-muted py-3">No eligible seniors in the current records.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="release-field release-field--full">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="selection_reviewed" value="1" id="selectionReviewed" required @checked(old('selection_reviewed'))>
                                <label class="form-check-label" for="selectionReviewed">
                                    I confirm that I reviewed the recipient roster, budget, and final release.
                                </label>
                            </div>
                        </div>

                        <!-- Remarks -->
                        <div class="release-field release-field--full">
                            <label class="form-label">Remarks</label>
                            <textarea name="remarks" class="form-control" rows="2" placeholder="Optional"></textarea>
                        </div>

                        <!-- Actions -->
                        <div class="release-field release-field--full d-flex align-items-center justify-content-end gap-2 pt-2 border-top">
                            <a href="{{ route('admin.head.allowances') }}" class="btn btn-light border fw-semibold px-4">
                                Cancel
                            </a>
                            <button type="submit" class="btn btn-success fw-bold px-4" style="background-color: var(--primary-green); border: none;">
                                <i class="bi bi-save-fill me-1"></i> Create Release
                            </button>
                        </div>
                    </div>
                </form>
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
        sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
    }

    const fundingLevel = document.getElementById('fundingLevel');
    const fundingAgency = document.getElementById('fundingAgency');
    const totalBudget = document.getElementById('totalBudget');
    const allocationPreview = document.getElementById('allocationPreview');
    const previewRows = Array.from(document.querySelectorAll('.aid-preview-row'));
    const slotLimit = document.getElementById('slotLimit');
    const selectionMode = () => document.querySelector('input[name="selection_mode"]:checked')?.value || 'all';
    let aidEligibleCount = {{ (int) $eligibleCount }};

    // The rows are already in priority order, so limited slots are simply the first rows.
    function applySelection() {
        const mode = selectionMode();
        const slots = Number.parseInt(slotLimit.value || '0', 10);
        let shown = 0;
        previewRows.forEach((row, index) => {
            const included = mode === 'ip_only' ? row.dataset.ip === '1' : (mode === 'limited' ? index < slots : true);
            row.hidden = !included;
            if (included) shown += 1;
        });
        aidEligibleCount = shown;
        document.getElementById('aidPreviewCount').textContent = shown.toLocaleString();
        document.getElementById('slotLimitWrap').hidden = mode !== 'limited';
        slotLimit.required = mode === 'limited';
    }

    function updateAllowancePreview() {
        applySelection();
        const budgetCents = Math.round(Number.parseFloat(totalBudget.value || '0') * 100);
        const eachCents = aidEligibleCount ? Math.floor(budgetCents / aidEligibleCount) : 0;
        const remainderCents = budgetCents - (eachCents * aidEligibleCount);
        const fundingSource = fundingLevel.options[fundingLevel.selectedIndex]?.text || 'Not selected';
        const displayFundingSource = fundingLevel.value === 'government_agency' && fundingAgency.value.trim()
            ? `${fundingAgency.value.trim()} (${fundingSource})`
            : fundingSource;
        document.getElementById('aidPreviewFunding').textContent = displayFundingSource;
        document.getElementById('aidPreviewBudget').textContent = (budgetCents / 100).toFixed(2);
        document.getElementById('aidPreviewAmount').textContent = (eachCents / 100).toFixed(2);
        document.querySelectorAll('.aid-preview-row-amount').forEach(element => {
            element.textContent = (eachCents / 100).toFixed(2);
        });
        if (!aidEligibleCount || budgetCents < 1) {
            allocationPreview.textContent = 'Eligible recipients and a valid budget are required to calculate the distribution.';
        } else {
            allocationPreview.textContent = `${aidEligibleCount} senior(s) × ₱${(eachCents / 100).toFixed(2)} each. Unallocated balance: ₱${(remainderCents / 100).toFixed(2)}.`;
        }
    }

    totalBudget.addEventListener('input', updateAllowancePreview);
    slotLimit.addEventListener('input', updateAllowancePreview);
    document.querySelectorAll('input[name="selection_mode"]').forEach(radio => radio.addEventListener('change', updateAllowancePreview));
    fundingLevel.addEventListener('change', () => {
        fundingAgency.required = fundingLevel.value === 'government_agency';
        if (!fundingAgency.required) fundingAgency.value = '';
        updateAllowancePreview();
    });
    fundingAgency.addEventListener('input', updateAllowancePreview);
    fundingAgency.required = fundingLevel.value === 'government_agency';
    updateAllowancePreview();
</script>
<script>
// Roster: upload a file, or tick seniors in the system (same columns as the file).
(() => {
    const modes = document.querySelectorAll('[data-roster-mode]');
    const pick = document.querySelector('[data-roster-pane="pick"]');
    if (!pick) return;
    let loaded = false;
    modes.forEach((btn) => btn.addEventListener('click', () => {
        modes.forEach((b) => { const on = b === btn; b.classList.toggle('is-on', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); });
        document.querySelectorAll('[data-roster-pane]').forEach((pane) => { pane.hidden = pane.dataset.rosterPane !== btn.dataset.rosterMode; });
        if (btn.dataset.rosterMode === 'pick') load();
    }));

    const KEY = 'osca.rosterPick.v1';
    const listUrl = @json(route('admin.head.pension_roster.pick_list'));
    const $ = (sel) => pick.querySelector(sel);
    const rowsEl = $('[data-pick-rows]');
    const search = $('[data-pick-search]');
    const brgy = $('[data-pick-barangay]');
    const only = $('[data-pick-only]');
    const more = $('[data-pick-more]');
    const PAGE = 200;
    let seniors = [];
    let shown = [];
    let limit = PAGE;
    let ticked = new Set();
    try { ticked = new Set(JSON.parse(localStorage.getItem(KEY) || '[]')); } catch (e) {}

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const norm = (s) => String(s).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    const save = () => { try { localStorage.setItem(KEY, JSON.stringify([...ticked])); } catch (e) {} };

    function counts() {
        pick.querySelectorAll('[data-pick-count]').forEach((el) => { el.textContent = ticked.size; });
        $('[data-pick-submit]').disabled = ticked.size === 0;
        $('[data-pick-csv]').disabled = ticked.size === 0;
        $('[data-pick-ids]').value = [...ticked].join(',');
    }

    function render() {
        const q = norm(search.value.trim());
        shown = seniors.filter((s) => (!brgy.value || s.barangay === brgy.value)
            && (!only.checked || ticked.has(s.id))
            && (!q || s._key.includes(q)));
        rowsEl.innerHTML = shown.length ? shown.slice(0, limit).map((s) => `<tr data-id="${s.id}" class="${ticked.has(s.id) ? 'is-ticked' : ''}">
            <td><input type="checkbox" class="form-check-input" ${ticked.has(s.id) ? 'checked' : ''} aria-label="Tick ${esc(s.last)}, ${esc(s.first)}"></td>
            <td>${esc(s.osca) || '<span class="text-muted">—</span>'}</td><td>${esc(s.first)}</td><td>${esc(s.middle)}</td><td>${esc(s.last)}</td><td>${esc(s.birthdate)}</td><td class="text-muted">${esc(s.barangay)}</td></tr>`).join('')
            : `<tr><td colspan="7" class="text-center text-muted py-3">${seniors.length ? 'No senior matches.' : 'No approved, active seniors found.'}</td></tr>`;
        $('[data-pick-shown]').textContent = shown.length > limit ? `Showing ${limit} of ${shown.length}` : `${shown.length} shown`;
        more.hidden = shown.length <= limit;
        counts();
    }

    async function load() {
        if (loaded) return;
        loaded = true;
        try {
            const res = await fetch(listUrl, { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error();
            seniors = (await res.json()).seniors.map((s) => ({ ...s, _key: norm([s.osca, s.first, s.middle, s.last, s.last + ', ' + s.first, s.first + ' ' + s.last].join(' ')) }));
            // Ticks of seniors no longer on the list (archived, deceased) are dropped.
            const ids = new Set(seniors.map((s) => s.id));
            ticked = new Set([...ticked].filter((id) => ids.has(id)));
            save();
            [...new Set(seniors.map((s) => s.barangay).filter(Boolean))].sort().forEach((name) => brgy.add(new Option(name, name)));
            render();
        } catch (e) {
            loaded = false;
            rowsEl.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-3">Could not load the seniors. Check the connection and open this tab again.</td></tr>';
        }
    }

    rowsEl.addEventListener('click', (event) => {
        const tr = event.target.closest('tr[data-id]');
        if (!tr) return;
        const id = +tr.dataset.id;
        ticked.has(id) ? ticked.delete(id) : ticked.add(id);
        tr.classList.toggle('is-ticked', ticked.has(id));
        tr.querySelector('input').checked = ticked.has(id);
        save();
        if (only.checked) render(); else counts();
    });
    let timer;
    search.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => { limit = PAGE; render(); }, 150); });
    brgy.addEventListener('change', () => { limit = PAGE; render(); });
    only.addEventListener('change', () => { limit = PAGE; render(); });
    more.addEventListener('click', () => { limit += PAGE; render(); });
    $('[data-pick-all]').addEventListener('click', () => { shown.forEach((s) => ticked.add(s.id)); save(); render(); });
    $('[data-pick-none]').addEventListener('click', () => { shown.forEach((s) => ticked.delete(s.id)); save(); render(); });
    $('[data-pick-clear]').addEventListener('click', () => { ticked.clear(); save(); render(); });

    // The same columns as the roster file, so it can be kept or edited in Excel and uploaded later.
    $('[data-pick-csv]').addEventListener('click', () => {
        const cell = (v) => /[",\r\n]/.test(v) ? '"' + String(v).replace(/"/g, '""') + '"' : String(v);
        const lines = [['OSCA ID No', 'First Name', 'Middle Name', 'Last Name', 'Birthdate'].join(',')];
        seniors.filter((s) => ticked.has(s.id)).forEach((s) => lines.push([s.osca, s.first, s.middle, s.last, s.birthdate].map(cell).join(',')));
        const blob = new Blob(['\ufeff' + lines.join('\r\n') + '\r\n'], { type: 'text/csv;charset=utf-8' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'social-pension-roster.csv';
        document.body.appendChild(a);
        a.click();
        a.remove();
    });

    // Once sent, the list lives on as a roster; the ticks start fresh.
    $('[data-pick-form]').addEventListener('submit', () => { try { localStorage.removeItem(KEY); } catch (e) {} });

    if (!pick.hidden) load();
    counts();
})();
</script>
</body>
</html>
