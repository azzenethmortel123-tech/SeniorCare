@extends('layouts.barangay')
@section('title', 'Reports')
@section('page_title', 'Reports')
@section('page_subtitle', 'Barangay reports and summaries')

@push('styles')
<style>
    .stat-mini {
        background: #fff; border: 1px solid var(--card-border); border-left: 4px solid var(--primary);
        border-radius: 2px; padding: 14px 16px; min-height: 78px;
        display: flex; align-items: center; justify-content: space-between;
    }
    a.stat-mini.stat-link { color: inherit; text-decoration: none; transition: box-shadow .15s ease, transform .15s ease; }
    a.stat-mini.stat-link:hover { box-shadow: 0 6px 16px rgba(15, 23, 42, .1); transform: translateY(-1px); }
    .stat-mini .num { font-size: 1.45rem; font-weight: 800; color: var(--text-dark); line-height: 1; }
    .stat-mini .lbl { margin-top: 5px; font-size: .78rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: .45px; font-weight: 700; }
    .stat-mini .stat-icon { width: 38px; height: 38px; display: grid; place-items: center; border: 1px solid var(--os-border-strong, #cbd5e1); border-radius: 2px; background: var(--os-ivory, #f1f5f3); color: var(--primary); font-size: 1rem; }
    .filter-bar {
        background: #fff; border: 1px solid var(--card-border); border-radius: 4px;
        padding: 12px; margin-bottom: 16px;
    }
    .badge-deceased { background: var(--os-danger-soft, #fee2e2); color: var(--os-danger, #b91c1c); }
    .badge-transferred { background: var(--os-warning-soft, #fef3c7); color: var(--os-warning-ink, #92400e); }
    .report-section-heading { display: flex; align-items: end; justify-content: space-between; gap: 16px; margin-bottom: 12px; }
    .report-section-heading h5 { font-size: 1rem; margin: 0; }
    .report-section-heading p { color: var(--text-muted); font-size: .8rem; margin: 4px 0 0; }
    .reports-overview { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    .reports-overview > div, .archive-overview > div { width: auto; }
    .archive-overview { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
    .report-table-card { background: #fff; border: 1px solid var(--card-border); border-radius: 4px; overflow: hidden; }
    .report-table-card .table-responsive { max-width: 100%; }
    .report-tabs { display: flex; flex-wrap: wrap; gap: 2px; border-bottom: 1px solid var(--card-border); margin-bottom: 16px; }
    .report-tab { display: inline-flex; align-items: center; padding: 10px 16px; border: 0; border-bottom: 3px solid transparent; color: var(--text-muted); font-size: .85rem; font-weight: 600; text-decoration: none; }
    .report-tab:hover { color: var(--primary); border-bottom-color: #a7c49f; }.report-tab.active { color: var(--primary); border-bottom-color: var(--primary); background: var(--os-forest-soft, #f3f8f3); }
    .report-sheet { border-top: 2px solid #dbe4dc; }
    .report-sheet-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 16px; border-bottom: 1px solid var(--card-border); }
    .report-sheet-head h6 { margin: 0; font-size: .9rem; font-weight: 700; }.report-sheet-head p { margin: 3px 0 0; color: var(--text-muted); font-size: .78rem; }
    .report-primary-tabs { margin-bottom: 16px; }.report-primary-tabs .report-tab { padding-left: 14px; padding-right: 14px; }
    .status-tabs { margin: 0; padding: 8px 16px 0; }
    .report-sheet-head .osca-cover-open { margin-left: auto; }
    .report-sheet-head .btn { background: var(--primary, var(--os-forest-2, #1B4A35)); border-color: var(--primary, var(--os-forest-2, #1B4A35)); color: #fff; }.report-sheet-head .btn:hover { background: var(--os-forest-2, #295b2e); border-color: var(--os-forest-2, #295b2e); }
    .report-document-header { background: #fff; border: 1px solid var(--card-border); border-top: 4px solid var(--primary); padding: 16px 20px; margin-bottom: 16px; }
    .report-document-header .eyebrow { color: var(--primary); font-size: .78rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
    .report-document-header h1 { color: var(--text-dark); font-size: 1.3rem; font-weight: 700; margin: 3px 0 2px; }
    .report-document-header .office-line { color: var(--text-muted); font-size: .8rem; }
    .report-document-header .meta { display: flex; flex-wrap: wrap; gap: 8px 24px; border-top: 1px solid var(--os-beige, #e2e8f0); margin-top: 12px; padding-top: 9px; color: var(--text-muted); font-size: .76rem; }
    .report-document-header .meta strong { color: var(--text-dark); }
    .secondary-overview { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin: -4px 0 22px; max-width: 50%; }
    @media (max-width: 767.98px) {
        .reports-overview { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
        .archive-overview { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
        .secondary-overview { max-width: none; gap: 8px; }
        .report-section-heading { align-items: flex-start; flex-direction: column; gap: 2px; }.report-tab { padding: 9px 11px; }
    }
    .print-actions { display: flex; gap: 8px; }
    .print-actions .btn { border-radius: 4px; font-size: .8rem; font-weight: 600; }
    .print-header, .print-footer { display: none; }
    .print-header .republic { font-size: 11pt; font-weight: 700; text-transform: uppercase; margin: 0 0 2px; letter-spacing: .5px; }
    .print-header .address { font-size: 10pt; margin: 0 0 1px; }
    .print-header .office { font-size: 12pt; font-weight: 700; margin: 4px 0 2px; text-transform: uppercase; }
    .print-header .print-title { text-align: center; font-size: 13pt; font-weight: 700; text-transform: uppercase; margin: 14px 0 6px; letter-spacing: .3px; }
    .print-header .print-subtitle { text-align: center; font-size: 10pt; margin-bottom: 8px; }
    .print-header .print-meta { display: flex; justify-content: space-between; gap: 16px; font-size: 9pt; margin-top: 10px; border-top: 1px solid #999; border-bottom: 1px solid #999; padding: 6px 0; }
    .print-footer { margin-top: 42px; page-break-inside: avoid; }.print-footer .sig-row { display: flex; justify-content: space-between; gap: 40px; margin-top: 20px; }.print-footer .sig-box { width: 40%; text-align: center; }.print-footer .sig-line { border-top: 1px solid #000; margin-top: 42px; padding-top: 6px; font-size: 10pt; font-weight: 600; }.print-footer .sig-role { font-size: 9pt; color: #333; margin-top: 2px; }.print-footer .generated-note { text-align: center; font-size: 8pt; color: #666; margin-top: 24px; font-style: italic; }
    @media print {
        @page { size: A4; margin: 14mm; }
        body { background: #fff !important; color: var(--os-text, #111827) !important; font-size: 10pt; }
        .sidebar-panel, .sidebar-toggle-btn, .sidebar-backdrop, .workspace-banner, .print-actions, .report-tabs,
        .filter-bar, .btn, form[data-confirm], .admin-floating-chat, [id*="floatingChat"] { display: none !important; }
        .main-workspace { margin-left: 0 !important; min-height: 0 !important; }
        .page-wrap { max-width: none !important; padding: 0 !important; }
        .print-header { display: block; text-align: center; margin-bottom: 16px; border-bottom: 2px solid #000; padding-bottom: 10px; }
        .print-header .republic, .print-header .address, .print-header .office { text-align: center; }
        .print-footer { display: block; }
        .stat-mini { min-height: 58px; padding: 9px 12px; box-shadow: none !important; }
        .stat-mini .stat-icon { display: none; }
        .report-section-heading { margin-bottom: 8px; }
        .report-section-heading p { color: var(--os-text-soft, #475569); }
        .report-table-card { border: 1px solid var(--os-text-soft, #334155); border-radius: 0; }
        .custom-table { font-size: 9pt !important; }
        .custom-table th { background: var(--os-forest-soft, #e5efe7) !important; color: var(--os-forest, #17381a) !important; border: 1px solid var(--os-text-3, #94a3b8) !important; }
        .custom-table td { border: 1px solid var(--os-border-strong, #cbd5e1) !important; }
        .archive-section .report-table-card th:last-child,
        .archive-section .report-table-card td:last-child { display: none; }
        .report-document-header, .report-tabs { display: none !important; }
        .print-archived .summary-section, .print-archived .summary-heading, .print-archived #senior-status { display: none !important; }
    }
</style>
<style>@include('reports.partials.print-styles')</style>
@endpush

@section('content')
@include('partials.confirm-modal')
@include('reports.partials.viewer', ['viewerReports' => \App\Services\ReportCatalog::barangay(), 'viewerReleases' => \App\Services\ReportCatalog::barangayReleases()])

<details class="osca-rv-more" data-rv-more>
    <summary><i class="bi bi-table"></i> Show the on-screen tables and actions</summary>

@php
    $statusTabs = ['Pending' => 'warning', 'Interview' => 'info', 'Approved' => 'success', 'Rejected' => 'danger'];
    $selectedStatus = array_key_exists(request('status', 'Pending'), $statusTabs) ? request('status', 'Pending') : 'Pending';
    $selectedRecords = $grouped->get($selectedStatus, collect());
@endphp
<div class="print-header">
    <p class="republic">Republic of the Philippines</p>
    <p class="address">Province of Oriental Mindoro</p>
    <p class="office">Office of Senior Citizens Affairs (OSCA)</p>
    <p class="address">Municipality of Bansud, Oriental Mindoro</p>
    <div class="print-title">Barangay Senior Citizen Report</div>
    <div class="print-subtitle">{{ $barangayName }} &middot; {{ $selectedStatus ?? 'Pending' }} Senior Records and Archived Records</div>
    <div class="print-meta">
        <span><strong>Date Generated:</strong> {{ now()->format('F d, Y g:i A') }}</span>
        <span><strong>Prepared for:</strong> Barangay Records and Review</span>
        <span><strong>Archive filters:</strong> {{ $filterDate ?: 'Any date' }}; {{ $filterAge ?: 'All age groups' }}; {{ $filterType }}</span>
    </div>
</div>
<section class="report-document-header">
    <div class="eyebrow">Official Barangay Administrative Report</div>
    <h1>Senior Citizen Records and Archive Report</h1>
    <div class="office-line">Office of Senior Citizens Affairs (OSCA) &middot; Barangay {{ $barangayName }}</div>
    <div class="meta">
        <span><strong>Generated:</strong> {{ now()->format('F d, Y g:i A') }}</span>
        <span><strong>Coverage:</strong> Current barangay records</span>
        <span><strong>View:</strong> {{ $selectedStatus }} status report</span>
    </div>
</section>
<!-- Overview -->
<div class="reports-overview summary-section mb-4">
    <div>
        <a href="{{ route('barangay.seniors', ['status' => 'all']) }}" class="stat-mini stat-link" title="Open total seniors in Seniors"><div><div class="num">{{ $summary['total'] }}</div><div class="lbl">Total Seniors</div></div><div class="stat-icon"><i class="bi bi-people-fill"></i></div></a>
    </div>
    <div>
        <a href="{{ route('barangay.seniors', ['status' => 'Approved']) }}" class="stat-mini stat-link" title="Open approved in Seniors"><div><div class="num">{{ $summary['approved'] }}</div><div class="lbl">Approved</div></div><div class="stat-icon text-success"><i class="bi bi-check-circle-fill"></i></div></a>
    </div>
    <div>
        <a href="{{ route('barangay.seniors', ['status' => 'Pending']) }}" class="stat-mini stat-link" title="Open pending in Seniors"><div><div class="num">{{ $summary['pending'] }}</div><div class="lbl">Pending</div></div><div class="stat-icon text-warning"><i class="bi bi-hourglass-split"></i></div></a>
    </div>
    <div>
        <a href="{{ route('barangay.seniors', ['status' => 'Rejected']) }}" class="stat-mini stat-link" title="Open rejected in Seniors"><div><div class="num">{{ $summary['rejected'] }}</div><div class="lbl">Rejected</div></div><div class="stat-icon text-danger"><i class="bi bi-x-circle-fill"></i></div></a>
    </div>
</div>
<nav class="report-tabs report-primary-tabs" aria-label="Barangay report sections">
    <a href="#senior-status" class="report-tab active"><i class="bi bi-list-ul me-1"></i> Senior Status</a>
    <a href="#archived" class="report-tab"><i class="bi bi-archive me-1"></i> Archived Records</a>
</nav>

<div id="senior-status" class="report-table-card report-sheet mb-4">
    <div class="report-sheet-head">
        <div><h6><i class="bi bi-bar-chart-fill text-success me-2"></i>{{ $selectedStatus }} Senior Report</h6><p>Barangay-scoped senior records for review.</p></div>
        <button type="button" class="btn btn-sm btn-outline-success fw-bold" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print Report</button>
    </div>
    <div class="report-tabs status-tabs" aria-label="Senior status sections">
        @foreach($statusTabs as $status => $color)
            <a href="{{ route('barangay.reports', ['status' => $status]) }}#senior-status" class="report-tab {{ $selectedStatus === $status ? 'active' : '' }}">
                {{ $status }} <span class="badge bg-{{ $color }}-subtle text-{{ $color }}-emphasis border ms-1">{{ $grouped->get($status, collect())->count() }}</span>
            </a>
        @endforeach
    </div>
    <div class="table-responsive">
        <table class="table custom-table align-middle mb-0">
            <thead><tr><th class="ps-3">OSCA ID</th><th>Name</th><th>Age</th><th>Status</th><th>Date Registered</th></tr></thead>
            <tbody>
                @forelse($selectedRecords as $senior)
                    <tr>
                        <td class="ps-3 fw-bold text-muted">{{ $senior->osca_id_no ?? $senior->osca_no ?? '—' }}</td>
                        <td class="fw-semibold">{{ $senior->last_name }}, {{ $senior->first_name }}</td>
                        <td>{{ $senior->age ?? '—' }}</td>
                        <td><span class="badge bg-{{ $statusTabs[$selectedStatus] }}-subtle text-{{ $statusTabs[$selectedStatus] }}-emphasis border border-{{ $statusTabs[$selectedStatus] }}-subtle">{{ $selectedStatus }}</span></td>
                        <td class="small text-muted">{{ $senior->created_at ? \Carbon\Carbon::parse($senior->created_at)->format('M d, Y') : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-5"><i class="bi bi-file-earmark-x fs-3 d-block mb-2 opacity-50"></i>No {{ strtolower($selectedStatus) }} senior records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Archived Report -->
<div id="archived" class="archive-section">
    <div class="report-section-heading"><div><h5><i class="bi bi-archive-fill text-success me-2"></i>Archived Records</h5><p>Deceased and transferred senior records.</p></div><div class="print-actions"><button type="button" class="btn btn-outline-secondary btn-sm" onclick="printArchivedReport()"><i class="bi bi-printer me-1"></i> Print Archived</button></div></div>

    <div class="archive-overview mb-3">
        <div><a href="{{ route('barangay.reports', array_merge(request()->only(['date', 'age_group']), ['type' => 'all'])) }}#archived" class="stat-mini stat-link {{ $filterType === 'all' ? 'is-current' : '' }}" title="Show total archived"><div><div class="num">{{ $archivedSummary['total'] }}</div><div class="lbl">Total Archived</div></div><div class="stat-icon text-secondary"><i class="bi bi-archive-fill"></i></div></a></div>
        <div><a href="{{ route('barangay.reports', array_merge(request()->only(['date', 'age_group']), ['type' => 'Deceased'])) }}#archived" class="stat-mini stat-link {{ $filterType === 'Deceased' ? 'is-current' : '' }}" title="Show deceased"><div><div class="num">{{ $archivedSummary['deceased'] }}</div><div class="lbl">Deceased</div></div><div class="stat-icon text-danger"><i class="bi bi-person-x-fill"></i></div></a></div>
        <div><a href="{{ route('barangay.reports', array_merge(request()->only(['date', 'age_group']), ['type' => 'Transferred'])) }}#archived" class="stat-mini stat-link {{ $filterType === 'Transferred' ? 'is-current' : '' }}" title="Show transferred"><div><div class="num">{{ $archivedSummary['transferred'] }}</div><div class="lbl">Transferred</div></div><div class="stat-icon text-warning"><i class="bi bi-arrow-left-right"></i></div></a></div>
    </div>

    <form method="GET" action="{{ route('barangay.reports') }}#archived" class="filter-bar row g-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1">Archive Date</label>
            <input type="date" name="date" value="{{ $filterDate }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Age Group</label>
            <select name="age_group" class="form-select form-select-sm">
                <option value="">All Age Groups</option>
                @foreach(['60-69','70-79','80-89','90+'] as $ag)
                    <option value="{{ $ag }}" @selected($filterAge === $ag)>{{ $ag }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Type</label>
            <select name="type" class="form-select form-select-sm">
                <option value="all" @selected($filterType === 'all')>All</option>
                <option value="Deceased" @selected($filterType === 'Deceased')>Deceased Only</option>
                <option value="Transferred" @selected($filterType === 'Transferred')>Transferred Only</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-sm" style="background:linear-gradient(135deg,var(--os-forest-2, #225026),var(--os-forest, #17381a)); color:#fff;">
                <i class="bi bi-funnel-fill me-1"></i> Filter
            </button>
            <a href="{{ route('barangay.reports') }}#archived" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="report-table-card">
        <div class="table-responsive">
            <table class="table custom-table mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Age</th>
                        <th>Sitio</th>
                        <th>Type</th>
                        <th>Reason / Notes</th>
                        <th>Archive Date</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($archivedSeniors as $senior)
                        @php
                            $isDeceased = str_starts_with($senior->deactivation_reason ?? '', 'Deceased');
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $senior->last_name }}, {{ $senior->first_name }}</td>
                            <td>{{ $senior->age }}</td>
                            <td>{{ optional($sitioZones->firstWhere('id', $senior->sitio_zone_id))->name ?? '—' }}</td>
                            <td>
                                <span class="badge {{ $isDeceased ? 'badge-deceased' : 'badge-transferred' }}">
                                    {{ $isDeceased ? 'Deceased' : 'Transferred' }}
                                </span>
                            </td>
                            <td class="small text-muted">{{ $senior->deactivation_reason }}</td>
                            <td>{{ $senior->deactivated_at ? \Illuminate\Support\Carbon::parse($senior->deactivated_at)->format('M d, Y') : '—' }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('barangay.seniors.restore', $senior->id) }}"
                                      data-confirm="Send the restore request for {{ $senior->first_name }} to the Encoder and Federation?">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="Request restore">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Request restore
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                No archived records match this filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="print-footer">
    <div class="sig-row">
        <div class="sig-box"><div class="sig-line">{{ session('brgy_staff_name') ?: session('admin', 'Barangay Administrator') }}</div><div class="sig-role">Barangay Administrator</div></div>
        <div class="sig-box"><div class="sig-line">____________________________</div><div class="sig-role">Received / Reviewed by</div></div>
    </div>
    <div class="generated-note">This is a system-generated report from OSCA SeniorCare.</div>
</div>
</details>
@include('reports.partials.report-kit')
@endsection

@push('scripts')
<script>
    function printArchivedReport() {
        document.body.classList.add('print-archived');
        window.print();
    }

    window.addEventListener('afterprint', () => document.body.classList.remove('print-archived'));
</script>
@endpush
