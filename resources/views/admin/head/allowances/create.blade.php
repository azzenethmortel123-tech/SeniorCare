<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Pension / Allowance Release - SeniorCare</title>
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

        .dashboard-container { padding: 14px 20px 28px; }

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
            font-size: 0.72rem;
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
                    <h4 class="fw-bold mb-0" style="font-size: 1.35rem;">Create Pension / Allowance Release</h4>
                    <small class="text-secondary fw-semibold">Office of Senior Citizens Affairs | Bansud, Oriental Mindoro</small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 0.9rem;">Head Administrator</span>
                    <small class="text-success fw-semibold"><i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i> Online</small>
                </div>
                <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px;">
                    <i class="bi bi-person-fill fs-4"></i>
                </div>
            </div>
        </header>

        <div class="dashboard-container">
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

            <div class="content-card">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <i class="bi bi-cash-coin text-success fs-4"></i>
                    <h5 class="fw-bold mb-0">Pension / Allowance Details</h5>
                </div>

                <section class="table-card p-3 mb-4" id="activePensionRoster" aria-labelledby="pensionRosterHeading">
                    @if($pendingRosterImports->isNotEmpty())
                        <div class="alert alert-info">
                            <strong>LGU-submitted pension rosters awaiting review and payout scheduling</strong>
                            <div class="table-responsive mt-2">
                                <table class="table table-sm table-bordered align-middle mb-0">
                                    <thead><tr><th>Release</th><th>Source file</th><th>Matched</th><th>LGU budget</th><th>Submitted</th><th>Review</th></tr></thead>
                                    <tbody>
                                    @foreach($pendingRosterImports as $pendingImport)
                                        <tr>
                                            <td>{{ $pendingImport->release_title }}</td>
                                            <td>{{ $pendingImport->file_name }}</td>
                                            <td>{{ $pendingImport->matched_count }} / {{ $pendingImport->row_count }}</td>
                                            <td>₱{{ number_format((float) $pendingImport->total_budget, 2) }}</td>
                                            <td>{{ \Illuminate\Support\Carbon::parse($pendingImport->submitted_at)->format('M j, Y g:i A') }}</td>
                                            <td><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.head.allowances.create', ['roster_import_id' => $pendingImport->id]) }}">Review batch</a></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-secondary">No LGU-submitted Social Pension roster is awaiting review.</div>
                    @endif

                    @if($rosterPreview)
                        <div class="border-top mt-3 pt-3">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                <div>
                                    <div class="fw-bold">{{ $rosterPreview->release_title }}</div>
                                    <div class="small text-muted">{{ $rosterPreview->file_name }} · {{ number_format($rosterPreview->matched_count) }} of {{ number_format($rosterPreview->row_count) }} recipients matched and submitted by LGU.</div>
                                    <div class="small mt-1">
                                        Budget ₱{{ number_format((float) $rosterPreview->total_budget, 2) }}
                                        · Standard amount ₱{{ number_format((float) $rosterPreview->social_pension_monthly_amount, 2) }} / month
                                        · {{ $rosterPreview->social_pension_coverage_months }} month(s)
                                        · {{ config('portal_content.allowance_funding_levels.' . $rosterPreview->funding_level) }}
                                        {{ $rosterPreview->funding_agency ? '— ' . $rosterPreview->funding_agency : '' }}
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                <form method="POST" action="{{ route('admin.head.allowances.pension_roster.release', $rosterPreview->id) }}" class="d-flex flex-wrap align-items-end gap-2">
                                    @csrf
                                    @php
                                        $payoutReady = \App\Services\PensionPayoutSchedule::ready();
                                        $agreedPayout = $payoutReady ? \App\Services\PensionPayoutSchedule::agreedDate($rosterPreview) : null;
                                    @endphp
                                    @if($payoutReady)
                                        {{-- Set by the MSWDO (LGU-funded) or agreed by the MSWDO and the LGU (DSWD). --}}
                                        <div>
                                            <span class="form-label small mb-1 d-block">Payout date ({{ \App\Services\PensionPayoutSchedule::sourceLabel($rosterPreview->funding_level) }})</span>
                                            @if($agreedPayout)
                                                <strong>{{ \App\Services\PensionPayoutSchedule::when($rosterPreview) }}</strong>
                                            @else
                                                <span class="text-danger small">Waiting for {{ \App\Services\PensionPayoutSchedule::isDswd($rosterPreview->funding_level) ? 'the MSWDO and the LGU to agree on' : 'the MSWDO to set' }} the payout date{{ ($rosterPreview->payout_status ?? null) === 'proposed' ? ' (proposed: ' . \App\Services\PensionPayoutSchedule::when($rosterPreview) . ')' : '' }}.</span>
                                            @endif
                                        </div>
                                    @else
                                        <div>
                                            <label class="form-label small mb-1" for="pensionReleaseDate">Payout date</label>
                                            <input class="form-control form-control-sm" type="date" id="pensionReleaseDate" name="date_released" min="{{ today()->addDay()->toDateString() }}" required>
                                        </div>
                                    @endif
                                    <label class="form-check small pb-1">
                                        <input class="form-check-input" type="checkbox" name="head_reviewed" value="1" required>
                                        I reviewed the submitted beneficiary list and LGU amount details.
                                    </label>
                                    <button type="submit" class="btn btn-success btn-sm" @disabled($payoutReady && !$agreedPayout)>Approve and schedule payout</button>
                                </form>
                                <form method="POST" action="{{ route('admin.head.allowances.pension_roster.return', $rosterPreview->id) }}" class="d-flex gap-2">
                                    @csrf
                                    <input name="review_note" class="form-control form-control-sm" maxlength="1000" placeholder="Reason for returning to LGU" required>
                                    <button class="btn btn-sm btn-outline-danger text-nowrap" type="submit">Return to LGU</button>
                                </form>
                            </div>
                            @if($rosterPreview->barangayCounts->isNotEmpty())
                                <div class="small mt-2">
                                    <strong>Matched recipients by Barangay:</strong>
                                    {{ $rosterPreview->barangayCounts->map(fn ($count, $name) => "{$name}: {$count}")->implode(' · ') }}
                                </div>
                            @endif
                            <div class="table-responsive mt-2" style="max-height: 420px;">
                                <table class="table table-sm custom-table mb-0">
                                    <thead><tr><th>Excel row</th><th>Uploaded recipient</th><th>OSCA ID</th><th>Barangay</th><th>Match result</th></tr></thead>
                                    <tbody>
                                        @foreach($rosterPreview->entries as $entry)
                                            <tr>
                                                <td>{{ $entry->row_number }}</td>
                                                <td>{{ trim("{$entry->last_name}, {$entry->first_name} {$entry->middle_name}") }}</td>
                                                <td>{{ $entry->provided_osca_id ?: '—' }}</td>
                                                <td>{{ $entry->barangay_name ?? '—' }}</td>
                                                <td>
                                                    <span class="badge {{ $entry->status === 'matched' ? 'bg-success' : 'bg-danger' }}">{{ ucfirst($entry->status) }}</span>
                                                    @if($entry->reason)<div class="small text-danger">{{ $entry->reason }}</div>@endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </section>

                <!-- Main Form -->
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
</body>
</html>
