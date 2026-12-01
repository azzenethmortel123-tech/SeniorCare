<style>
    .senior-dashboard-summary {
        --sds-green: var(--osca-green, #1e4d23);
        --sds-green-dark: var(--osca-green-dark, #123015);
        --sds-green-soft: var(--osca-green-soft, #eaf5ec);
        --sds-gold: var(--osca-gold, #d97706);
        --sds-border: var(--osca-border, #dbe5dc);
        --sds-muted: var(--osca-muted, #5b6b62);
        --sds-radius: var(--osca-radius, 12px);
        --sds-shadow: var(--osca-shadow, 0 4px 14px rgba(18, 48, 21, .05));
    }

    /* Status cards */
    .senior-dashboard-summary .senior-summary-banner {
        position: relative;
        min-height: 112px;
        overflow: hidden;
        border: 1px solid var(--sds-border) !important;
        border-radius: var(--sds-radius) !important;
        background: #fff !important;
        box-shadow: var(--sds-shadow) !important;
        transition: transform .18s ease, box-shadow .18s ease;
    }

    .senior-dashboard-summary .senior-summary-banner::before {
        position: absolute;
        inset: 0 0 auto;
        height: 4px;
        background: var(--summary-accent);
        content: "";
    }

    .senior-dashboard-summary a.senior-summary-banner { color: inherit; text-decoration: none; cursor: pointer; }
    .senior-dashboard-summary a.senior-summary-banner:focus-visible { outline: 3px solid var(--osca-gold-bright, #f5b83d); outline-offset: 2px; }

    .senior-dashboard-summary .senior-summary-banner:hover {
        transform: translateY(-2px);
        box-shadow: var(--osca-shadow-lg, 0 10px 28px rgba(18, 48, 21, .1)) !important;
    }

    .senior-dashboard-summary .senior-summary-banner .card-body {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 18px 16px;
    }

    .senior-dashboard-summary .metric-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .senior-dashboard-summary .senior-summary-banner .metric-label {
        margin: 0;
        color: var(--sds-muted);
        font-size: .74rem;
        font-weight: 700;
        letter-spacing: .05em;
        line-height: 1.3;
        text-transform: uppercase;
    }

    .senior-dashboard-summary .metric-chip {
        display: grid;
        flex: 0 0 auto;
        width: 32px;
        height: 32px;
        place-items: center;
        border-radius: 9px;
        background: color-mix(in srgb, var(--summary-accent) 12%, #fff);
        color: var(--summary-accent);
        font-size: .95rem;
    }

    .senior-dashboard-summary .senior-summary-banner .metric-value {
        margin: 0;
        color: var(--osca-text, #0f172a) !important;
        font-size: 1.85rem;
        font-weight: 800;
        letter-spacing: -.02em;
        line-height: 1;
    }

    .senior-summary-banner--total { --summary-accent: var(--osca-status-total, #1e4d23); }
    .senior-summary-banner--pending { --summary-accent: var(--osca-status-pending, #b45309); }
    .senior-summary-banner--interview { --summary-accent: var(--osca-status-interview, #0e7490); }
    .senior-summary-banner--approved { --summary-accent: var(--osca-status-approved, #2f7d3a); }
    .senior-summary-banner--rejected { --summary-accent: var(--osca-status-rejected, #b42318); }
    .senior-summary-banner--other { --summary-accent: var(--osca-status-other, #64748b); }

    /* Total card is the hero of the row */
    .senior-dashboard-summary .senior-summary-banner--total {
        border-color: transparent !important;
        background: linear-gradient(135deg, var(--sds-green) 0%, var(--sds-green-dark) 100%) !important;
    }

    .senior-dashboard-summary .senior-summary-banner--total::before {
        background: var(--osca-gold-bright, #f5b83d);
    }

    .senior-dashboard-summary .senior-summary-banner--total .metric-label {
        color: rgba(255, 255, 255, .78);
    }

    .senior-dashboard-summary .senior-summary-banner--total .metric-value {
        color: #fff !important;
    }

    .senior-dashboard-summary .senior-summary-banner--total .metric-chip {
        background: rgba(255, 255, 255, .14);
        color: var(--osca-gold-bright, #f5b83d);
    }

    /* Panels */
    .senior-dashboard-summary .summary-panel {
        overflow: hidden;
        border: 1px solid var(--sds-border) !important;
        border-radius: var(--sds-radius) !important;
        background: #fff;
        box-shadow: var(--sds-shadow) !important;
    }

    .senior-dashboard-summary .summary-panel > .card-header {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 16px 20px !important;
        border-bottom: 1px solid var(--sds-border);
        background: #fff;
    }

    .senior-dashboard-summary .panel-icon {
        display: grid;
        flex: 0 0 auto;
        width: 36px;
        height: 36px;
        place-items: center;
        border-radius: 10px;
        background: var(--sds-green-soft);
        color: var(--sds-green);
        font-size: 1.05rem;
    }

    .senior-dashboard-summary .summary-panel--health .panel-icon {
        background: #fdecea;
        color: var(--osca-status-rejected, #b42318);
    }

    .senior-dashboard-summary .summary-panel--actions .panel-icon {
        background: var(--osca-gold-soft, #fef3c7);
        color: var(--sds-gold);
    }

    .senior-dashboard-summary .summary-panel h2 {
        color: var(--sds-green-dark);
        font-size: 1rem;
        font-weight: 800;
    }

    .senior-dashboard-summary .summary-panel--health {
        border-left: 4px solid var(--osca-status-rejected, #b42318) !important;
    }

    .senior-dashboard-summary .summary-table th {
        color: #3d4f43;
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .senior-dashboard-summary .summary-table td {
        vertical-align: middle;
    }

    /* Barangay tiles */
    .senior-dashboard-summary .area-tile-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
        gap: 12px;
    }

    .senior-dashboard-summary .area-tile-heading {
        grid-column: 1 / -1;
        margin: 0;
        color: var(--sds-green-dark);
    }

    .senior-dashboard-summary .area-tile {
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-width: 0;
        padding: 13px 14px 12px;
        border: 1px solid var(--sds-border);
        border-radius: 10px;
        background: var(--osca-green-tint, #f3f8f3);
        color: var(--osca-text, #0f172a);
        transition: border-color .15s ease, background .15s ease;
    }

    .senior-dashboard-summary .area-tile:hover {
        border-color: rgba(30, 77, 35, .35);
        background: #fff;
    }

    .senior-dashboard-summary .area-tile--featured {
        border-color: transparent;
        background: var(--sds-green);
        color: #fff;
    }

    .senior-dashboard-summary .area-tile--featured:hover {
        background: var(--sds-green-dark);
    }

    .senior-dashboard-summary .area-tile-top {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .senior-dashboard-summary .area-tile-icon {
        flex: 0 0 auto;
        color: var(--sds-gold);
        font-size: 1rem;
    }

    .senior-dashboard-summary .area-tile--featured .area-tile-icon {
        color: var(--osca-gold-bright, #f5b83d);
    }

    .senior-dashboard-summary .area-tile-name {
        flex: 1 1 auto;
        min-width: 0;
        overflow: hidden;
        font-size: .82rem;
        font-weight: 700;
        line-height: 1.25;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .senior-dashboard-summary .area-tile-total {
        flex: 0 0 auto;
        color: var(--sds-green-dark);
        font-size: 1rem;
        font-weight: 800;
        line-height: 1;
    }

    .senior-dashboard-summary .area-tile--featured .area-tile-total {
        color: #fff;
    }

    .senior-dashboard-summary .area-tile-bar {
        height: 5px;
        overflow: hidden;
        border-radius: 999px;
        background: rgba(30, 77, 35, .1);
    }

    .senior-dashboard-summary .area-tile-bar > span {
        display: block;
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, var(--sds-green), #3f8a4a);
    }

    .senior-dashboard-summary .area-tile--featured .area-tile-bar {
        background: rgba(255, 255, 255, .2);
    }

    .senior-dashboard-summary .area-tile--featured .area-tile-bar > span {
        background: var(--osca-gold-bright, #f5b83d);
    }

    /* Quick actions */
    .senior-dashboard-summary .quick-action {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-height: 42px;
        padding: 9px 14px;
        border: 1px solid var(--sds-border);
        border-radius: 10px;
        background: #fff;
        color: var(--sds-green-dark);
        font-size: .86rem;
        font-weight: 700;
        text-decoration: none;
        transition: border-color .15s ease, background .15s ease, transform .15s ease;
    }

    .senior-dashboard-summary .quick-action i {
        color: var(--sds-gold);
    }

    .senior-dashboard-summary .quick-action:hover {
        transform: translateY(-1px);
        border-color: rgba(30, 77, 35, .4);
        background: var(--sds-green-soft);
        color: var(--sds-green-dark);
    }

    @media (prefers-reduced-motion: reduce) {
        .senior-dashboard-summary .senior-summary-banner,
        .senior-dashboard-summary .quick-action {
            transition: none;
        }
    }

    @media (max-width: 575.98px) {
        .senior-dashboard-summary .senior-summary-banner {
            min-height: 96px;
        }

        .senior-dashboard-summary .senior-summary-banner .card-body {
            padding: 15px 13px 13px;
        }

        .senior-dashboard-summary .senior-summary-banner .metric-value {
            font-size: 1.55rem;
        }

        .senior-dashboard-summary .metric-chip {
            display: none;
        }
    }
</style>

@php
    $summaryAreaMax = max(1, collect($dashboardSummary['areas'])->max('total') ?? 0);
    // Each banner opens this role's senior list filtered to that status (no list page for other roles).
    $summaryListRoute = [
        'barangay_admin' => 'barangay.seniors',
        'head_admin' => 'admin.head.seniors',
        'encoder' => 'admin.encoder.senior_management.search.records',
    ][session('role')] ?? null;
    $summaryListUrl = fn (?string $status) => $summaryListRoute && \Illuminate\Support\Facades\Route::has($summaryListRoute)
        ? route($summaryListRoute, $status ? ['status' => $status] : [])
        : null;
@endphp

<div class="senior-dashboard-summary">
<div class="row g-3 mb-4">
    @foreach([
        ['label' => 'Total Seniors', 'value' => $dashboardSummary['total'], 'style' => 'total', 'icon' => 'bi-people-fill', 'status' => null],
        ['label' => 'Pending', 'value' => $dashboardSummary['pending'], 'style' => 'pending', 'icon' => 'bi-hourglass-split', 'status' => 'Pending'],
        ['label' => 'For Interview', 'value' => $dashboardSummary['interview'], 'style' => 'interview', 'icon' => 'bi-chat-square-text', 'status' => 'Interview'],
        ['label' => 'Approved', 'value' => $dashboardSummary['approved'], 'style' => 'approved', 'icon' => 'bi-patch-check-fill', 'status' => 'Approved'],
        ['label' => 'Rejected', 'value' => $dashboardSummary['rejected'], 'style' => 'rejected', 'icon' => 'bi-x-octagon', 'status' => 'Rejected'],
        ['label' => 'Other Statuses', 'value' => $dashboardSummary['other'], 'style' => 'other', 'icon' => 'bi-three-dots', 'status' => 'Other'],
    ] as $metric)
        @php $metricUrl = $summaryListUrl($metric['status']); @endphp
        <div class="col-6 col-md-4 col-xl-2">
            <{{ $metricUrl ? 'a' : 'div' }} @if($metricUrl) href="{{ $metricUrl }}" aria-label="View {{ $metric['label'] }} ({{ $metric['value'] }})" @endif class="card h-100 senior-summary-banner senior-summary-banner--{{ $metric['style'] }} {{ $metricUrl ? 'is-link' : '' }}">
                <div class="card-body">
                    <div class="metric-head">
                        <div class="metric-label">{{ $metric['label'] }}</div>
                        <span class="metric-chip" aria-hidden="true"><i class="bi {{ $metric['icon'] }}"></i></span>
                    </div>
                    <p class="metric-value">{{ number_format($metric['value']) }}</p>
                </div>
            </{{ $metricUrl ? 'a' : 'div' }}>
        </div>
    @endforeach
</div>

@if(in_array(session('role'), ['head_admin', 'federation_president', 'encoder'], true))
    <div class="card summary-panel summary-panel--health mb-4">
        <div class="card-header">
            <span class="panel-icon" aria-hidden="true"><i class="bi bi-heart-pulse-fill"></i></span>
            <div>
                <h2 class="mb-1">Urgenteng health follow-up</h2>
                <p class="small text-muted mb-0">Records flagged as possibly contagious when untreated. Confirm with a health professional; this is not a diagnosis.</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 summary-table">
                <thead class="table-light">
                    <tr>
                        <th>Senior</th>
                        <th>Barangay</th>
                        <th>Condition recorded</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dashboardSummary['urgent_health_alerts'] as $alert)
                        <tr>
                            <td class="fw-semibold">{{ trim($alert->first_name . ' ' . ($alert->middle_name ?? '') . ' ' . $alert->last_name) }}</td>
                            <td>{{ $alert->barangay_name ?? '—' }}</td>
                            <td>{{ $alert->illness_name }}</td>
                            <td>
                                <a class="btn btn-sm btn-outline-danger" href="{{ route('admin.health-profile.show', $alert->senior_id, false) }}">
                                    <i class="bi bi-shield-plus me-1"></i>Confidential follow-up
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4"><i class="bi bi-check2-circle text-success me-1"></i>No records currently match the urgent follow-up criteria.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="card summary-panel summary-panel--areas">
    <div class="card-header">
        <span class="panel-icon" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></span>
        <div>
            <h2 class="mb-1">{{ session('role') === 'barangay_admin' ? 'Total Seniors in Barangay' : 'Total Seniors per Barangay' }}</h2>
            <p class="small text-muted mb-0">The total includes every registration status.</p>
        </div>
    </div>

    <div class="card-body p-3 p-md-4">
        <div class="area-tile-grid">
        @forelse($dashboardSummary['areas'] as $area)
            @if(session('role') === 'barangay_admin')
                @php $siteMax = max(1, collect($area['sites'])->max('total') ?? 0); @endphp
                <h3 class="h6 fw-bold area-tile-heading">{{ $area['name'] }}</h3>
                <div class="area-tile area-tile--featured">
                    <div class="area-tile-top">
                        <i class="bi bi-people-fill area-tile-icon" aria-hidden="true"></i>
                        <span class="area-tile-name">All Seniors</span>
                        <span class="area-tile-total">{{ number_format($area['total']) }}</span>
                    </div>
                    <div class="area-tile-bar" aria-hidden="true"><span style="width: 100%"></span></div>
                </div>
                @foreach($area['sites'] as $site)
                    <div class="area-tile">
                        <div class="area-tile-top">
                            <i class="bi bi-geo-alt area-tile-icon" aria-hidden="true"></i>
                            <span class="area-tile-name" title="{{ $site['name'] }}">{{ $site['name'] }}</span>
                            <span class="area-tile-total">{{ number_format($site['total']) }}</span>
                        </div>
                        <div class="area-tile-bar" aria-hidden="true"><span style="width: {{ round($site['total'] / $siteMax * 100) }}%"></span></div>
                    </div>
                @endforeach
            @else
                <div class="area-tile">
                    <div class="area-tile-top">
                        <i class="bi bi-geo-alt-fill area-tile-icon" aria-hidden="true"></i>
                        <span class="area-tile-name" title="{{ $area['name'] }}">{{ $area['name'] }}</span>
                        <span class="area-tile-total">{{ number_format($area['total']) }}</span>
                    </div>
                    <div class="area-tile-bar" aria-hidden="true"><span style="width: {{ round($area['total'] / $summaryAreaMax * 100) }}%"></span></div>
                </div>
            @endif
        @empty
            <p class="text-center text-muted py-3 mb-0" style="grid-column: 1 / -1;">No barangays to report yet.</p>
        @endforelse
        </div>
    </div>
</div>

<div class="card summary-panel summary-panel--actions mt-4">
    <div class="card-header align-items-center">
        <span class="panel-icon" aria-hidden="true"><i class="bi bi-lightning-charge-fill"></i></span>
        <h2 class="mb-0">Mabilisang Gawain</h2>
    </div>
    <div class="card-body d-flex flex-wrap gap-2 p-3 p-md-4">
        @switch(session('role'))
            @case('head_admin')
            @case('federation_president')
                <a class="quick-action" href="{{ route('admin.head.services') }}"><i class="bi bi-clipboard-check"></i>Review service applications</a>
                <a class="quick-action" href="{{ route('admin.head.announcements') }}"><i class="bi bi-megaphone"></i>Manage announcements</a>
                @break
            @case('encoder')
                <a class="quick-action" href="{{ route('admin.encoder.senior_management.update.status') }}"><i class="bi bi-person-vcard"></i>Review senior registrations</a>
                <a class="quick-action" href="{{ route('admin.encoder.senior_management.register') }}"><i class="bi bi-person-plus"></i>Register a senior</a>
                @break
            @case('barangay_admin')
                <a class="quick-action" href="{{ route('barangay.seniors') }}"><i class="bi bi-people"></i>View barangay seniors</a>
                <a class="quick-action" href="{{ route('barangay.seniors.register') }}"><i class="bi bi-person-plus"></i>Register a senior</a>
                @break
            @case('staff')
                <a class="quick-action" href="{{ route('staff.events') }}"><i class="bi bi-calendar-event"></i>View events</a>
                <a class="quick-action" href="{{ route('staff.attendance') }}"><i class="bi bi-clipboard-check"></i>View attendance</a>
                <a class="quick-action" href="{{ route('staff.allowances') }}"><i class="bi bi-cash-coin"></i>View allowances</a>
                @break
            @case('system_admin')
                <a class="quick-action" href="{{ route('admin.system.accounts') }}"><i class="bi bi-person-gear"></i>Manage admin accounts</a>
                <a class="quick-action" href="{{ route('admin.system.activity') }}"><i class="bi bi-clock-history"></i>View system activity</a>
                @break
        @endswitch
    </div>
</div>
</div>
