@extends('admin.head.layout')
@section('title', 'Pensions & Allowances')
@section('page_title', 'Pensions & Allowances')
@section('page_subtitle', 'Releases & Claims: who is eligible and who has claimed, per Barangay')

@push('styles')
    <style>
.rel-type { display: inline-block; margin-top: 2px; padding: 1px 8px; border-radius: 999px; font-size: .72rem; font-weight: 700; background: #eef2e6; color: #225026; }
.rel-type.is-pension { background: #e0ecfb; color: #1f4f8a; }
.rel-type.is-incentive { background: #fdf1d6; color: #7a5300; }
.rel-when { color: #64748b; font-size: .76rem; }
.rel-when.is-passed { color: #b42318; font-weight: 700; }
.rel-track { height: 8px; margin-top: 3px; border-radius: 999px; background: #ece6d6; overflow: hidden; }
.rel-track > i { display: block; height: 100%; background: var(--os-forest, #1d4a36); }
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
.dashboard-container { padding-bottom: 100px; }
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
.filter-container { padding: 12px; margin-bottom: 12px; }
.filter-label { display: block; min-height: 18px; }
.filter-input,
        .filter-select {
            height: 44px;
            border: 1px solid var(--card-border) !important;
            border-radius: 4px !important;
        }
.filter-input-group { height: 44px; }
.filter-input-group .input-group-text {
            border: 1px solid var(--card-border);
            border-right: 0;
            border-radius: 4px 0 0 4px;
        }
.filter-input-group .filter-input {
            border-left: 0 !important;
            border-radius: 0 4px 4px 0 !important;
        }
.filter-actions .btn { min-height: 44px; }
.table-card { overflow: hidden; }
.table-responsive { overflow-x: auto; }
.custom-table { min-width: 760px; }
.preview-modal .modal-dialog { max-width: 900px; }
.preview-modal .modal-content { border: 0; border-radius: 4px; overflow: hidden; }
.preview-frame { display: block; width: 100%; height: min(76vh, 720px); border: 0; }
@media (max-width: 575.98px) {
.stat-card-column { width: 100%; }
.dashboard-container { padding: 14px 12px 100px; }
}
    </style>
@endpush

@section('content')
            @include('admin.head.partials.pension_tabs', ['active' => 'releases'])

            @php
                $typeLabels = ['pension' => 'Social Pension', 'aid' => 'Ayuda / Allowance', 'incentive' => 'Financial Incentive'];
                $filterLink = fn (array $set) => route('admin.head.allowances', array_filter(array_merge(request()->except(['page']), $set), fn ($v) => $v !== null && $v !== ''));
            @endphp
            <section class="osca-stat-grid">
                <a href="{{ route('admin.head.allowances') }}" class="osca-stat tone-green">
                    <span class="osca-stat-icon"><i class="bi bi-cash-stack"></i></span>
                    <span><span class="osca-stat-value d-block">{{ number_format($stats['total_releases']) }}</span><span class="osca-stat-label d-block">Active releases</span></span>
                </a>
                <div class="osca-stat tone-gold">
                    <span class="osca-stat-icon"><i class="bi bi-people"></i></span>
                    <span><span class="osca-stat-value d-block">{{ number_format($stats['total_claimed']) }} / {{ number_format($stats['total_eligible']) }}</span><span class="osca-stat-label d-block">Claimed in active releases</span><span class="osca-stat-hint">{{ $stats['total_eligible'] ? round($stats['total_claimed'] / $stats['total_eligible'] * 100) : 0 }}% claimed</span></span>
                </div>
                <a href="{{ route('admin.head.allowances', ['stage' => 'to_close']) }}" class="osca-stat tone-red">
                    <span class="osca-stat-icon"><i class="bi bi-flag"></i></span>
                    <span><span class="osca-stat-value d-block">{{ number_format($stats['to_close']) }}</span><span class="osca-stat-label d-block">Payout day passed</span><span class="osca-stat-hint">Close them so the no-shows get a follow-up</span></span>
                </a>
                <a href="{{ route('admin.head.allowances', ['archived' => 1]) }}" class="osca-stat">
                    <span class="osca-stat-icon"><i class="bi bi-archive"></i></span>
                    <span><span class="osca-stat-value d-block">{{ number_format($stats['archived']) }}</span><span class="osca-stat-label d-block">Closed releases</span></span>
                </a>
            </section>

            <div class="filter-container">
                <form method="GET" action="{{ route('admin.head.allowances') }}" id="filterForm" data-live-filter>
                    @if($showArchived ?? false)<input type="hidden" name="archived" value="1">@endif
                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="filter-label" for="filterSearch">Search release title</label>
                            <div class="input-group filter-input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                <input type="text" name="search" id="filterSearch" value="{{ request('search') }}" class="form-control filter-input bg-light border-start-0 ps-0" placeholder="Release title..." autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="filter-label" for="filterType">Type</label>
                            <select name="type" id="filterType" class="form-select filter-select bg-light auto-filter">
                                <option value="">All types</option>
                                @foreach($typeLabels as $key => $label)<option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="filter-label" for="filterBarangay">Barangay scope</label>
                            <select name="barangay" id="filterBarangay" class="form-select filter-select bg-light auto-filter">
                                <option value="">All barangays</option>
                                @foreach($barangays as $b)<option value="{{ $b->name }}" @selected(request('barangay') == $b->name)>{{ $b->name }}</option>@endforeach
                            </select>
                        </div>
                        @unless($showArchived ?? false)
                            <div class="col-md-3">
                                <label class="filter-label" for="filterStage">Payout</label>
                                <select name="stage" id="filterStage" class="form-select filter-select bg-light auto-filter">
                                    <option value="">Any date</option>
                                    <option value="upcoming" @selected(request('stage') === 'upcoming')>Upcoming</option>
                                    <option value="to_close" @selected(request('stage') === 'to_close')>Payout day passed</option>
                                </select>
                            </div>
                        @endunless
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        @if(request()->hasAny(['search', 'barangay', 'type', 'stage']))
                            <a href="{{ route('admin.head.allowances', ($showArchived ?? false) ? ['archived' => 1] : []) }}" class="btn btn-outline-secondary fw-semibold"><i class="bi bi-arrow-clockwise me-1"></i> Clear</a>
                        @endif
                        <a href="{{ route('admin.head.allowances', ($showArchived ?? false) ? [] : ['archived' => 1]) }}" class="btn btn-outline-secondary fw-semibold ms-auto">
                            <i class="bi bi-archive me-1"></i>{{ ($showArchived ?? false) ? 'Back to active' : 'View closed releases' }}
                        </a>
                    </div>
                </form>
            </div>

            <div class="table-card">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <div>
                        <h6 class="fw-bold m-0">{{ ($showArchived ?? false) ? 'Closed releases' : 'Active releases' }}</h6>
                        <small class="text-muted">{{ ($showArchived ?? false) ? 'Payouts that were closed' : 'Pensions, ayuda and incentive payouts' }}</small>
                    </div>
                    @unless($showArchived ?? false)
                        <a href="{{ route('admin.head.allowances.create') }}" class="btn btn-success fw-semibold"><i class="bi bi-plus-lg me-1"></i> Create Pension / Allowance</a>
                    @endunless
                </div>
                <div data-live-results>
                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="text-start ps-4">Release</th>
                                <th class="text-start">Barangay</th>
                                <th class="text-start">Payout date</th>
                                <th class="text-start">Claimed</th>
                                <th class="text-end">Money</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($releases as $r)
                                @php
                                    $m = $money[$r->id] ?? \App\Services\ReleaseMoney::forRelease(0);
                                    $type = in_array($r->release_type, ['pension', \App\Services\IncentivePayouts::TYPE], true) ? $r->release_type : 'aid';
                                    $passed = $r->date_released && $r->date_released <= today()->toDateString();
                                    $budget = (float) ($r->total_budget ?? 0);
                                @endphp
                                <tr>
                                    <td class="text-start ps-4">
                                        <div class="fw-bold text-success">{{ $r->title }}</div>
                                        <span class="rel-type is-{{ $type }}">{{ $typeLabels[$type] }}</span>
                                        <small class="d-block text-muted">{{ config('portal_content.allowance_funding_levels.' . ($r->funding_level ?? ''), 'Not recorded') }}{{ $r->funding_agency ? ' — ' . $r->funding_agency : '' }}</small>
                                    </td>
                                    <td class="text-start"><span class="badge bg-light text-dark border">{{ $r->barangay_name ?? 'All Barangays' }}</span></td>
                                    <td class="small text-start">
                                        <i class="bi bi-calendar3 text-muted me-1"></i>{{ \Carbon\Carbon::parse($r->date_released)->format('M d, Y') }}
                                        @if(!($showArchived ?? false))
                                            <span class="d-block rel-when {{ $passed ? 'is-passed' : '' }}">{{ $passed ? 'Payout day passed' : \Carbon\Carbon::parse($r->date_released)->diffForHumans(today(), ['syntax' => \Carbon\CarbonInterface::DIFF_RELATIVE_TO_NOW, 'parts' => 1]) }}</span>
                                        @endif
                                    </td>
                                    <td class="text-start" style="min-width: 150px;">
                                        <div class="d-flex justify-content-between small"><span>{{ $m->claimed }} / {{ $m->count }}</span><strong>{{ $m->rate }}%</strong></div>
                                        <div class="rel-track" role="img" aria-label="{{ $m->rate }}% claimed"><i style="width: {{ $m->rate }}%"></i></div>
                                        @if($m->unclaimed)<small class="text-danger d-block">{{ $m->unclaimed }} not claimed</small>@endif
                                    </td>
                                    <td class="text-end small">
                                        <div><span class="text-muted">Received</span> <strong>₱{{ number_format($budget ?: $m->total_amount, 2) }}</strong></div>
                                        <div><span class="text-muted">Given</span> <strong class="text-success">₱{{ number_format($m->claimed_amount, 2) }}</strong></div>
                                        @if($m->unclaimed_amount > 0)<div><span class="text-muted">Not claimed</span> <strong class="text-danger">₱{{ number_format($m->unclaimed_amount, 2) }}</strong></div>@endif
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                                            <a href="{{ route('admin.head.allowances.view', $r->id) }}" class="btn btn-sm btn-outline-success action-btn"><i class="bi bi-eye"></i> View</a>
                                            @if(!($showArchived ?? false) && $r->approval_status === 'approved' && $passed)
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
                                        <div>No release matches the filter.</div>
                                        <small class="d-block mt-1">No releases yet? Click 'Create Pension / Allowance' to start.</small>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($releases->hasPages())
                    <div class="mt-3 d-flex justify-content-end p-3">{{ $releases->links() }}</div>
                @endif
                </div>
            </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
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


<script>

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
@endpush
