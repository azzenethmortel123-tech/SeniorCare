<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Allowances | Encoder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --enc-primary: var(--os-forest-2, #1B4A35);
            --enc-primary-strong: var(--os-forest-2, #1B4A35);
            --enc-soft-bg: #f4f8f1;
            --enc-panel: #ffffff;
            --enc-panel-2: #edf5e8;
            --enc-border: #dfead9;
            --enc-text: var(--os-text, #1f2937);
            --enc-muted: var(--os-text-2, #64748b);
            --enc-width: 260px;
        }

        body {
            background: var(--enc-soft-bg);
            font-family: Arial, Helvetica, sans-serif;
            color: var(--enc-text);
        }

        .main-workspace {
            margin-left: var(--enc-width);
            min-height: 100vh;
        }

        .workspace-banner {
            background: #fff;
            border-bottom: 1px solid var(--enc-border);
            padding: 16px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .dashboard-container {
            padding: 22px 28px 28px;
        }

        a.stat-mini-card.stat-link { color: inherit; text-decoration: none; transition: box-shadow .15s ease, transform .15s ease; }
        a.stat-mini-card.stat-link:hover { box-shadow: 0 6px 16px rgba(15, 23, 42, .1); transform: translateY(-1px); }
        .stat-mini-card {
            background: #fff;
            border: 1px solid var(--enc-border);
            border-left: 4px solid var(--enc-primary);
            border-radius: 4px;
            padding: 12px 14px;
            min-height: 82px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .stat-mini-icon {
            width: 42px;
            height: 42px;
            border-radius: 4px;
            display: grid;
            place-items: center;
            background: var(--enc-panel-2);
            color: var(--enc-primary-strong);
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .stat-mini-value {
            font-size: 1.3rem;
            font-weight: 800;
            line-height: 1.1;
            color: var(--enc-text);
        }

        .stat-mini-label {
            margin-top: 4px;
            font-size: .78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--enc-muted);
        }

        .filter-container,
        .table-card,
        .content-card {
            background: var(--enc-panel);
            border: 1px solid var(--enc-border);
            border-radius: 4px;
        }

        .filter-container {
            padding: 16px;
            margin-bottom: 16px;
        }

        .filter-label {
            display: block;
            font-size: .78rem;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.06em;
            color: var(--enc-muted);
            margin-bottom: 6px;
        }

        .table-card {
            padding: 16px;
        }

        .table-card h6 {
            color: var(--enc-primary-strong);
            font-size: 1.05rem;
            font-weight: 800;
            margin: 0;
        }

        .custom-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.82rem;
        }

        .custom-table th {
            background: var(--os-ivory-2, #f8faf9);
            color: var(--os-text-soft, #334155);
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            padding: 10px 12px;
            border: 1px solid var(--os-forest-soft, #e5efe7);
            white-space: nowrap;
        }

        .custom-table td {
            padding: 10px 12px;
            border: 1px solid var(--os-forest-soft, #e5efe7);
            vertical-align: middle;
            color: var(--os-text, #1e293b);
        }

        .custom-table tbody tr:nth-child(even) {
            background: var(--os-ivory-2, #fafdfb);
        }

        .custom-table tbody tr:hover {
            background: var(--os-forest-soft, #f3faf4);
        }

        .form-control,
        .form-select,
        .btn,
        .input-group-text {
            border-radius: 4px;
        }

        .form-control,
        .form-select {
            border-color: var(--enc-border);
            font-size: 0.875rem;
            background: var(--os-ivory-2, #fbfdfb);
        }

        .form-control:focus,
        .form-select:focus {
            border-color: rgba(139, 176, 145, 0.6);
            box-shadow: 0 0 0 0.18rem rgba(139, 176, 145, 0.12);
        }

        .btn-success,
        .btn-primary {
            font-weight: 700;
            box-shadow: none;
        }

        .btn-outline-secondary,
        .btn-outline-success,
        .btn-outline-danger {
            border-radius: 4px;
            font-weight: 600;
        }

        .badge {
            border-radius: 3px;
            font-weight: 700;
        }

        .alert {
            border-radius: 4px;
            font-size: 0.875rem;
        }

        .modal-content {
            border: 0;
            border-radius: 4px;
            overflow: hidden;
        }

        .modal-header {
            background: var(--os-forest-soft, #f3faf4);
            border-bottom: 1px solid var(--enc-border);
        }

        @media (max-width: 991px) {
            .main-workspace { margin-left: 0; }
            .workspace-banner { padding: 12px 16px; }
            .dashboard-container { padding: 16px; }
        }

        @include('admin.encoder.partials.sidebar-styles')
    </style>
</head>
<body class="encoder-module">
@include('admin.encoder.partials.sidebar')
<main class="main-workspace">
    <header class="workspace-banner">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-light d-lg-none border" id="sidebarToggle" type="button"><i class="bi bi-list fs-4"></i></button>
            <div>
                <h4 class="fw-bold mb-0" style="font-size: 1.35rem; color: var(--enc-primary-strong);">Allowance Release Management</h4>
                <small class="text-muted fw-semibold">Office of Senior Citizens Affairs | Bansud, Oriental Mindoro</small>
            </div>
        </div>

        <div class="d-flex align-items-center gap-3">
            <div id="headBellWrap">
                @include('partials.admin_notification_bell')
            </div>
            <div class="text-end d-none d-sm-block">
                <span class="d-block fw-bold text-dark" style="font-size: 0.9rem;">Encoder</span>
                <small class="text-success fw-semibold">
                    <i class="bi bi-circle-fill me-1" style="font-size: .78rem;"></i> Online
                </small>
            </div>
            <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width:44px; height:44px;">
                <i class="bi bi-person-fill fs-4"></i>
            </div>
        </div>
    </header>

    <div class="dashboard-container">
        @include('admin.encoder.partials.allowance_tabs', ['active' => 'releases'])
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-3">
                <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-warning alert-dismissible fade show mb-3">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        <div class="alert alert-info d-flex align-items-start gap-2 mb-3">
            <i class="bi bi-info-circle-fill mt-1"></i>
            <div>
                <strong>View-only:</strong> Encoder can review existing releases. The OSCA Head creates and approves releases after reviewing the budget and recipient list.
            </div>
        </div>

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show mb-3">
                <ul class="mb-0 small">
                    @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <a href="{{ route('admin.encoder.allowances') }}" class="stat-mini-card stat-link" title="Show active releases">
                    <div class="stat-mini-icon"><i class="bi bi-cash-stack"></i></div>
                    <div>
                        <div class="stat-mini-value">{{ $stats['total_releases'] ?? 0 }}</div>
                        <div class="stat-mini-label">Aktibong Releases</div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('admin.encoder.allowances', ['claim_status' => 'eligible']) }}" class="stat-mini-card stat-link" title="Show releases with eligible seniors">
                    <div class="stat-mini-icon"><i class="bi bi-people-fill"></i></div>
                    <div>
                        <div class="stat-mini-value">{{ $stats['total_eligible'] ?? 0 }}</div>
                        <div class="stat-mini-label">Total Eligible</div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('admin.encoder.allowances', ['claim_status' => 'claimed']) }}" class="stat-mini-card stat-link" title="Show releases with claimed allowances">
                    <div class="stat-mini-icon" style="background:#e9fff1; color:#0f766e;"><i class="bi bi-check-circle-fill"></i></div>
                    <div>
                        <div class="stat-mini-value">{{ $stats['total_claimed'] ?? 0 }}</div>
                        <div class="stat-mini-label">Claimed</div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('admin.encoder.allowances', ['archived' => 1]) }}" class="stat-mini-card stat-link" title="Show archived releases">
                    <div class="stat-mini-icon" style="background:#eef2ff; color:var(--os-text-soft, #475569);"><i class="bi bi-archive-fill"></i></div>
                    <div>
                        <div class="stat-mini-value">{{ $stats['archived'] ?? 0 }}</div>
                        <div class="stat-mini-label">Archived</div>
                    </div>
                </a>
            </div>
        </div>

        <div class="filter-container">
            <form method="GET" action="{{ route('admin.encoder.allowances') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="filter-label">Search Release Title</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                            <input type="text" name="search" value="{{ request('search') }}" class="form-control border-start-0 ps-0" placeholder="Release title..." autocomplete="off">
                        </div>
                    </div>
                    <div class="col-md-5">
                        <label class="filter-label">Barangay Scope</label>
                        <select name="barangay" class="form-select">
                            <option value="">All Barangays</option>
                            @foreach($barangays as $b)
                                <option value="{{ $b->name }}" {{ request('barangay') == $b->name ? 'selected' : '' }}>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        @if(request()->hasAny(['search', 'barangay']))
                            <a href="{{ route('admin.encoder.allowances') }}" class="btn btn-outline-secondary w-100">
                                <i class="bi bi-arrow-clockwise me-1"></i> Clear
                            </a>
                        @else
                            <button type="submit" class="btn btn-success w-100">Filter</button>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <div class="table-card">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h6><i class="bi bi-cash-stack me-2"></i> Active Allowance Releases</h6>
                    <small class="text-muted">Current allowance releases</small>
                </div>
                <span class="small text-muted">Final release is created by OSCA Head after DSS review.</span>
            </div>

            <div class="table-responsive">
                <table class="custom-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 60px;">ID</th>
                            <th>Release Title</th>
                            <th>Saklaw (Barangay)</th>
                            <th>Date Released</th>
                            <th class="text-center">Eligible</th>
                            <th class="text-center">Claimed</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($releases as $r)
                            <tr>
                                <td><span class="fw-bold text-secondary">#{{ $r->id }}</span></td>
                                <td>
                                    <div class="fw-bold" style="color: var(--enc-primary-strong);">{{ $r->title }}</div>
                                    <small class="text-muted">{{ \App\Services\IncentivePayouts::typeLabel($r->release_type ?? null, config('portal_content.allowance_categories.' . ($r->program_key ?? ''), 'Allowance')) }}</small>
                                    <small class="d-block text-muted">
                                        {{ config('portal_content.allowance_funding_levels.' . ($r->funding_level ?? ''), 'Not recorded') }}{{ $r->funding_agency ? ' — ' . $r->funding_agency : '' }}
                                    </small>
                                </td>
                                <td>{{ $r->barangay_name ?? 'All' }}</td>
                                <td>{{ \Carbon\Carbon::parse($r->date_released)->format('M d, Y') }}</td>
                                <td class="text-center">{{ $r->eligible_count ?? 0 }}</td>
                                <td class="text-center">{{ $r->claimed_count ?? 0 }}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-outline-success btn-sm" onclick="window.location='{{ route('admin.encoder.allowances', ['search' => $r->title]) }}'">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-5">
                                    <i class="bi bi-cash-stack fs-1 d-block mb-2 text-secondary" style="opacity: 0.5;"></i>
                                    No allowance release found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $releases->links() }}</div>
        </div>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('sidebarToggle')?.addEventListener('click', () => document.getElementById('sidebarPanel')?.classList.toggle('show'));
</script>
@include('partials.confirm-modal')
</body>
</html>
