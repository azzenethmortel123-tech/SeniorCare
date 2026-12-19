<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Release - SeniorCare</title>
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

        @if(request('embed'))
            body { background: #fff; }
            .sidebar-panel, .workspace-banner { display: none !important; }
            .main-workspace { margin-left: 0; min-height: 0; }
            .dashboard-container { padding: 0 !important; }
        @endif
        .payout-move > summary { list-style: none; display: inline-block; }
        .payout-move > summary::-webkit-details-marker { display: none; }
    </style>
</head>
<body>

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
                    <h4 class="fw-bold mb-0" style="font-size: 1.35rem;">{{ $release->title }}</h4>
                    <small class="text-secondary fw-semibold">Office of Senior Citizens Affairs | Bansud, Oriental Mindoro</small>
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

        <!-- Content -->
        <div class="dashboard-container">

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-3">
                    <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <div class="mb-3">
                <a href="{{ route('admin.head.allowances') }}" class="btn btn-outline-secondary btn-sm fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i> Back to Allowances
                </a>
            </div>

            <!-- Release Info Card -->
            <div class="table-card mb-3">
                <div class="row g-3 align-items-center">
                    <div class="col-md-3">
                        <div class="filter-label mb-1">Saklaw (Barangay)</div>
                        <div class="fw-bold"><i class="bi bi-geo-alt-fill text-warning me-1"></i>{{ $release->barangay_name ?? 'All barangays' }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="filter-label mb-1">Date Released</div>
                        <div class="fw-bold"><i class="bi bi-calendar3 text-muted me-1"></i>{{ \Carbon\Carbon::parse($release->date_released)->format('M d, Y') }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="filter-label mb-1">Release Type</div>
                        <div class="fw-bold">{{ \App\Services\IncentivePayouts::typeLabel($release->release_type ?? null, 'Ayuda') }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="filter-label mb-1">Source of Funds</div>
                        <div class="fw-bold">
                            {{ config('portal_content.allowance_funding_levels.' . ($release->funding_level ?? ''), 'Not recorded') }}
                            @if($release->funding_agency)<small class="d-block text-muted">{{ $release->funding_agency }}</small>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="filter-label mb-1">Kabuuang Budget</div>
                        <div class="fw-bold">₱{{ number_format((float) ($release->total_budget ?? 0), 2) }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="filter-label mb-1">Amount per senior</div>
                        <div class="fw-bold">{{ ($release->release_type ?? '') === 'incentive' && (float) $release->equal_amount <= 0 ? 'By age bracket' : '₱' . number_format((float) ($release->equal_amount ?? 0), 2) }}</div>
                    </div>
                    @if(($release->release_type ?? '') === 'pension')
                        <div class="col-md-3">
                            <div class="filter-label mb-1">Buwanang stipend / covered months</div>
                            <div class="fw-bold">
                                ₱{{ number_format((float) ($release->social_pension_monthly_amount ?? 0), 2) }}
                                × {{ $release->social_pension_coverage_months ?? '—' }} months
                            </div>
                        </div>
                    @endif
                    <div class="col-md-3">
                        <div class="filter-label mb-1">Beneficiaries / Claimed</div>
                        <div class="fw-bold">
                            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle" style="font-size: 0.85rem;">
                                {{ $claimedCount }} / {{ $eligibleCount }}
                            </span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="filter-label mb-1">Slots</div>
                        <div class="fw-bold">{{ $release->beneficiary_slots ?? $eligibleCount }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="filter-label mb-1">Approval</div>
                        <div class="fw-bold">{{ ucfirst(str_replace('_', ' ', $release->approval_status ?? 'legacy')) }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="filter-label mb-1">Allocated / Claimed</div>
                        <div class="fw-bold">₱{{ number_format((float) $allocatedAmount, 2) }} / ₱{{ number_format((float) $claimedAmount, 2) }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="filter-label mb-1">Unallocated balance</div>
                        <div class="fw-bold">₱{{ number_format(max(0, (float) ($release->total_budget ?? 0) - (float) $allocatedAmount), 2) }}</div>
                    </div>
                    <div class="col-md-3 text-md-end">
                        <a href="{{ route('admin.head.allowances.print_release', $release->id) }}" class="btn btn-outline-success btn-sm fw-semibold" target="_blank">
                            <i class="bi bi-printer me-1"></i> Print List
                        </a>
                        <a href="{{ route('admin.head.allowances.no_show_report', $release->id) }}" class="btn btn-outline-secondary btn-sm fw-semibold mt-1 mt-md-0" target="_blank" rel="noopener">
                            <i class="bi bi-person-x me-1"></i> No-show report
                        </a>
                        <a href="{{ route('admin.head.allowances.payout_list', ['releaseId' => $release->id, 'type' => 'posting']) }}" class="btn btn-outline-secondary btn-sm fw-semibold mt-1" target="_blank" rel="noopener">
                            <i class="bi bi-pin-angle me-1"></i> List to post
                        </a>
                        <a href="{{ route('admin.head.allowances.payout_list', ['releaseId' => $release->id, 'type' => 'checklist']) }}" class="btn btn-outline-secondary btn-sm fw-semibold mt-1" target="_blank" rel="noopener">
                            <i class="bi bi-card-checklist me-1"></i> Payout checklist
                        </a>
                    </div>
                    @php
                        $canMoveDate = !$release->archived
                            && in_array($release->approval_status ?? 'approved', [null, '', 'approved'], true)
                            && \Carbon\Carbon::parse($release->date_released)->gte(today());
                    @endphp
                    @if(!$release->archived && ($release->approval_status ?? null) === 'approved' && $release->date_released && \Carbon\Carbon::parse($release->date_released)->lte(today()))
                        <form method="POST" action="{{ route('admin.head.allowances.end', $release->id) }}" class="col-12 pt-2 border-top mt-2"
                              data-confirm="Close this payout? Whoever did not claim will be recorded as No Show. Then set their next date in Follow-up &amp; Review."
                              data-confirm-title="Close payout" data-confirm-ok="Close payout" data-confirm-tone="warning">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm fw-semibold"><i class="bi bi-lock me-1"></i> Close payout</button>
                        </form>
                    @endif
                    @if($canMoveDate)
                        <div class="col-12 pt-2 border-top mt-2">
                            <details class="payout-move" @if($errors->has('date_released') || $errors->has('reason')) open @endif>
                                <summary class="btn btn-outline-secondary btn-sm fw-semibold">
                                    <i class="bi bi-calendar-event me-1"></i> Change payout date
                                </summary>
                                <form method="POST" action="{{ route('admin.head.allowances.payout_date', $release->id) }}"
                                      class="row g-2 align-items-end mt-2"
                                      data-confirm="Move the payout date? Seniors who have not claimed yet, the Barangays and the Federation will be told."
                                      data-confirm-title="Change payout date" data-confirm-ok="Move date" data-confirm-tone="warning">
                                    @csrf
                                    <div class="col-sm-4 col-md-3">
                                        <label class="filter-label mb-1" for="newPayoutDate">New payout date</label>
                                        <input type="date" id="newPayoutDate" name="date_released" class="form-control form-control-sm @error('date_released') is-invalid @enderror"
                                               min="{{ today()->addDay()->toDateString() }}" value="{{ old('date_released') }}" required>
                                        @error('date_released')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-sm-8 col-md-6">
                                        <label class="filter-label mb-1" for="payoutMoveReason">Reason (sent to the seniors)</label>
                                        <input type="text" id="payoutMoveReason" name="reason" maxlength="300" class="form-control form-control-sm @error('reason') is-invalid @enderror"
                                               value="{{ old('reason') }}" placeholder="e.g. The funds from the province arrive later" required>
                                        @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-3">
                                        <button type="submit" class="btn btn-success btn-sm fw-semibold w-100"><i class="bi bi-send me-1"></i> Move date and notify</button>
                                    </div>
                                    <div class="col-12 small text-muted">Only seniors on this list who have not claimed yet are told. A reminder also goes out the day before the new date.</div>
                                </form>
                            </details>
                        </div>
                    @endif
                    @if($release->remarks)
                        <div class="col-12 pt-2 border-top mt-2">
                            <div class="filter-label mb-1">Remarks</div>
                            <div class="small text-muted">{{ $release->remarks }}</div>
                        </div>
                    @endif
                </div>
            </div>

            @if($release->selection_override_reason)
                <div class="alert alert-warning">
                    <strong>Selection differed from DSS recommendation.</strong>
                    {{ $release->selection_override_reason }}
                </div>
            @endif
            @if($selectionAudit)
                <div class="alert alert-light border">
                    <strong>Decision audit:</strong>
                    {{ match($selectionAudit->action) {
                        'dss_selection_overridden' => 'DSS recommendation overridden',
                        'pension_release_approved' => 'Social Pension release reviewed and approved',
                        default => 'DSS recommendation reviewed and approved',
                    } }}
                    · Ruleset {{ $selectionAudit->ruleset_version }}
                    · {{ \Carbon\Carbon::parse($selectionAudit->created_at)->format('M d, Y g:i A') }}
                    @if($selectionAudit->actor_id)
                        · Admin #{{ $selectionAudit->actor_id }}
                    @endif
                    <div class="small text-muted">DSS policy status at release: {{ $selectionAudit->selection_snapshot['policy_status'] ?? 'not recorded' }}. Ruleset hash: {{ \Illuminate\Support\Str::limit($selectionAudit->ruleset_hash, 20) }}</div>
                </div>
            @endif

            @if($recipientDistribution->isNotEmpty())
                @php
                    $sum = fn ($field) => (float) $recipientDistribution->sum($field);
                @endphp
                <div class="table-card mb-3">
                    <div class="fw-bold mb-2">Distribution and claiming by barangay</div>
                    <small class="text-muted d-block mb-2">Claimed, not yet claimed and no-show counts come from the claims each Barangay Admin records.</small>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Barangay</th><th class="text-end">Seniors</th><th class="text-end">Claimed</th><th class="text-end">By representative</th><th class="text-end">Not yet claimed</th><th class="text-end">No show</th><th class="text-end">Allocated</th><th class="text-end">Released</th></tr></thead>
                            <tbody>
                                @foreach($recipientDistribution as $distribution)
                                    <tr>
                                        <td data-label="Barangay">{{ $distribution->barangay_name }}</td>
                                        <td class="text-end" data-label="Seniors">{{ number_format((int) $distribution->recipient_count) }}</td>
                                        <td class="text-end" data-label="Claimed">{{ number_format((int) $distribution->claimed_count) }}</td>
                                        <td class="text-end" data-label="By representative">{{ number_format((int) $distribution->representative_count) }}</td>
                                        <td class="text-end" data-label="Not yet claimed">{{ number_format((int) $distribution->recipient_count - (int) $distribution->claimed_count - (int) $distribution->no_show_count) }}</td>
                                        <td class="text-end" data-label="No show">{{ number_format((int) $distribution->no_show_count) }}</td>
                                        <td class="text-end" data-label="Allocated">₱{{ number_format((float) $distribution->allocated_amount, 2) }}</td>
                                        <td class="text-end" data-label="Released">₱{{ number_format((float) $distribution->claimed_amount, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="fw-bold">
                                <tr>
                                    <td>Total</td>
                                    <td class="text-end">{{ number_format($sum('recipient_count')) }}</td>
                                    <td class="text-end">{{ number_format($sum('claimed_count')) }}</td>
                                    <td class="text-end">{{ number_format($sum('representative_count')) }}</td>
                                    <td class="text-end">{{ number_format($sum('recipient_count') - $sum('claimed_count') - $sum('no_show_count')) }}</td>
                                    <td class="text-end">{{ number_format($sum('no_show_count')) }}</td>
                                    <td class="text-end">₱{{ number_format($sum('allocated_amount'), 2) }}</td>
                                    <td class="text-end">₱{{ number_format($sum('claimed_amount'), 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endif

            <!-- Filter -->
            <div class="filter-container">
                <form method="GET" action="{{ route('admin.head.allowances.view', $release->id) }}" id="filterForm" data-live-filter>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="filter-label">Search Senior</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                <input type="text" name="search" id="filterSearch" value="{{ request('search') }}"
                                       class="form-control bg-light border-start-0 ps-0"
                                       placeholder="Name..." autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="filter-label">Status</label>
                            <select name="status" class="form-select bg-light auto-filter">
                                <option value="">All</option>
                                <option value="Claimed" {{ request('status') == 'Claimed' ? 'selected' : '' }}>Claimed</option>
                                <option value="Not Yet Claimed" {{ request('status') == 'Not Yet Claimed' ? 'selected' : '' }}>Not Yet Claimed</option>
                                <option value="No Show" {{ request('status') == 'No Show' ? 'selected' : '' }}>No Show</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            @if(request()->hasAny(['search', 'status']))
                                <a href="{{ route('admin.head.allowances.view', $release->id) }}" class="btn btn-outline-secondary w-100 fw-semibold">
                                    <i class="bi bi-arrow-clockwise me-1"></i> Clear
                                </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>

            <!-- Eligible Seniors Table -->
            <div class="table-card">
                <div data-live-results>
                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Rank / Score</th>
                                <th class="ps-4">Name</th>
                                <th>Age</th>
                                <th>Barangay</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Representative</th>
                                <th>Patunay</th>
                                <th class="text-center pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($beneficiaries as $b)
                                <tr>
                                    <td>
                                        @if($b->priority_rank)
                                            #{{ $b->priority_rank }} · {{ $b->priority_score }}/100
                                            @if($b->priority_reasons)
                                                @php($reasons = json_decode($b->priority_reasons, true) ?: [])
                                                <div class="small text-muted" title="{{ implode('; ', $reasons) }}">
                                                    {{ \Illuminate\Support\Str::limit(implode('; ', $reasons), 45) }}
                                                </div>
                                            @endif
                                        @else
                                            <span class="text-muted">Social Pension</span>
                                        @endif
                                    </td>
                                    <td class="ps-4 fw-semibold">{{ $b->last_name }}, {{ $b->first_name }}</td>
                                    <td>{{ $b->age ?? '—' }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $b->barangay ?? '—' }}</span></td>
                                    <td>₱{{ number_format((float) $b->amount, 2) }}</td>
                                    <td>
                                        @if($b->status == 'Claimed')
                                            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">
                                                <i class="bi bi-check-circle-fill me-1"></i> Claimed
                                            </span>
                                        @elseif($b->status == 'No Show')
                                            <span class="badge bg-secondary-subtle text-secondary-emphasis border">
                                                No Show
                                            </span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                <i class="bi bi-clock-history me-1"></i> Not Yet Claimed
                                            </span>
                                        @endif
                                    </td>
                                    <td class="small">
                                        @if($b->representative_name)
                                            <i class="bi bi-person-badge text-primary me-1"></i>{{ $b->representative_name }}@if(!empty($b->representative_relation)) <span class="text-muted">({{ $b->representative_relation }})</span>@endif
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                        @if(!empty($b->marked_by_name))<div class="text-muted" style="font-size:.75rem">Recorded by {{ $b->marked_by_name }}</div>@endif
                                    </td>
                                    <td class="small">
                                        @if($b->proof_document_path)
                                            <a href="{{ \App\Services\SeniorFiles::url($b->proof_document_path) }}" target="_blank" class="text-decoration-none">
                                                <i class="bi bi-file-earmark-check text-success me-1"></i>View
                                            </a>
                                        @elseif($b->proof_notes)
                                            <span class="text-muted" title="{{ $b->proof_notes }}"><i class="bi bi-chat-left-text me-1"></i>{{ \Illuminate\Support\Str::limit($b->proof_notes, 20) }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="pe-4">
                                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                                            <a href="{{ route('admin.head.allowances.print', $b->id) }}" class="btn btn-sm btn-outline-secondary action-btn" aria-label="Print record">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                            @if($b->status !== 'Claimed')
                                                <a href="{{ route('admin.head.allowances.authorization_form', $b->id) }}" class="btn btn-sm btn-outline-secondary action-btn" title="Representative authorization form (.docx)" aria-label="Representative authorization form">
                                                    <i class="bi bi-file-earmark-word"></i>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-5">
                                        <i class="bi bi-people fs-1 d-block mb-2 text-secondary" style="opacity: 0.5;"></i>
                                        No beneficiary matches the filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($beneficiaries->hasPages())
                    <div class="mt-3 d-flex justify-content-end p-3">
                        {{ $beneficiaries->links() }}
                    </div>
                @endif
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
