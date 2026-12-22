@extends('admin.federation.layout')

@section('title', 'Federation Reports')
@section('page_title', 'Federation Reports')
@section('page_subtitle', 'Pick a report to view, print or export')

@push('styles')
<style>
    .fr-section-title { display: flex; gap: 10px; align-items: center; margin: 0; color: var(--osca-green-dark); font-size: 1rem; font-weight: 800; }
    .fr-section-title i { display: grid; width: 34px; height: 34px; place-items: center; border-radius: 10px; background: var(--osca-green); color: var(--osca-gold-bright); font-size: .95rem; }
    .fr-bars { display: grid; gap: 8px; }
    .fr-bar { display: grid; grid-template-columns: minmax(120px, 170px) 1fr 44px; gap: 10px; align-items: center; font-size: .86rem; }
    .fr-bar-track { height: 10px; overflow: hidden; border-radius: 999px; background: var(--os-forest-soft, #edf2ee); }
    .fr-bar-fill { height: 100%; border-radius: 999px; background: var(--osca-green-mid); }
    .fr-bar-fill.tone-gold { background: var(--osca-gold); }
    .fr-bar-fill.tone-red { background: var(--osca-status-rejected); }
    .fr-bar-fill.tone-teal { background: var(--osca-status-interview); }
    .fr-kv { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px; }
    .fr-kv div { padding: 10px 12px; border: 1px solid var(--osca-border); border-radius: 10px; background: var(--os-ivory-2, #fbfdfb); }
    .fr-kv dt { color: var(--osca-muted); font-size: .78rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; }
    .fr-kv dd { margin: 2px 0 0; color: var(--osca-text); font-size: 1.35rem; font-weight: 800; line-height: 1.1; }
    .fr-print-head { display: none; }
    @media print {
        .fed-sidebar, .fed-topbar, .fr-no-print, .admin-floating-chat, .osca-toasts { display: none !important; }
        .fed-main { margin-left: 0 !important; }
        .fr-print-head { display: block; margin-bottom: 12px; }
        .osca-panel, .osca-stat { break-inside: avoid; box-shadow: none !important; }
    }
</style>
@endpush

@section('content')
@include('reports.partials.viewer', ['viewerReports' => \App\Services\ReportCatalog::federation()])

<details class="osca-rv-more" data-rv-more>
    <summary><i class="bi bi-table"></i> Show the on-screen tables and actions</summary>

    @php
        $pct = fn ($part, $whole) => $whole > 0 ? round($part / $whole * 100) : 0;
        $beneficiaries = $payout->sum();
        $claimed = (int) ($payout['Claimed'] ?? 0);
        $noShow = (int) ($payout['No Show'] ?? 0);
        $notYet = (int) ($payout['Not Yet Claimed'] ?? 0);
        $completed = (int) ($applicationStages['Claimed'] ?? 0);
        $rejectedApps = (int) ($applicationStages['Rejected'] ?? 0);
        $inProgress = $applicationTotal - $completed - $rejectedApps;
        $stageTone = ['Pending' => 'tone-gold', 'Rejected' => 'tone-red', 'Claimed' => '', 'Ready for Pickup' => 'tone-teal'];
    @endphp

    <div class="fr-print-head">
        <h1 class="h4 fw-bold mb-0">OSCA Federation Report</h1>
        <div class="text-muted">{{ $periodLabel }} · {{ $rangeLabel }} · Prepared {{ now()->format('M d, Y g:i A') }}</div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3 fr-no-print">
        <div>
            <h2 class="h4 fw-bold mb-1">Federation Reports</h2>
            <p class="text-muted mb-0">Summary of Federation work: service applications, pension releases, barangay reports, OSCA IDs and broadcasts.</p>
        </div>
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <select name="period" class="form-select form-select-sm" style="min-width: 170px;" onchange="this.form.submit()" aria-label="Period">
                @foreach($periods as $key => $label)
                    <option value="{{ $key }}" @selected($period === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="button" class="btn btn-sm btn-success" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
        </form>
    </div>
    <p class="small text-muted fr-no-print"><i class="bi bi-calendar3"></i> {{ $periodLabel }}: {{ $rangeLabel }}</p>

    <section class="osca-stat-grid" aria-label="Summary">
        <div class="osca-stat">
            <span class="osca-stat-icon"><i class="bi bi-file-earmark-text-fill"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($applicationTotal) }}</span><span class="osca-stat-label d-block">Service applications</span></span>
        </div>
        <div class="osca-stat tone-green">
            <span class="osca-stat-icon"><i class="bi bi-cash-stack"></i></span>
            <span><span class="osca-stat-value d-block">{{ $pct($claimed, $beneficiaries) }}%</span><span class="osca-stat-label d-block">Pensions claimed</span></span>
        </div>
        <div class="osca-stat tone-gold">
            <span class="osca-stat-icon"><i class="bi bi-inbox-fill"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($archive['submitted']) }}</span><span class="osca-stat-label d-block">Barangay reports</span></span>
        </div>
        <div class="osca-stat tone-teal">
            <span class="osca-stat-icon"><i class="bi bi-person-vcard-fill"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($ids['collected']) }}/{{ number_format($ids['notified']) }}</span><span class="osca-stat-label d-block">OSCA IDs collected</span></span>
        </div>
        <div class="osca-stat tone-slate">
            <span class="osca-stat-icon"><i class="bi bi-broadcast"></i></span>
            <span><span class="osca-stat-value d-block">{{ $pct($broadcasts['acknowledged'], $broadcasts['recipients']) }}%</span><span class="osca-stat-label d-block">Broadcast acknowledged</span></span>
        </div>
    </section>

    <div class="row g-3">
        <div class="col-xl-6">
            <section class="osca-panel h-100">
                <div class="osca-panel-head"><h3 class="fr-section-title"><i class="bi bi-file-earmark-text-fill"></i> Service Applications</h3></div>
                <div class="osca-panel-body">
                    <dl class="fr-kv mb-3">
                        <div><dt>Total</dt><dd>{{ number_format($applicationTotal) }}</dd></div>
                        <div><dt>In progress</dt><dd>{{ number_format($inProgress) }}</dd></div>
                        <div><dt>Completed (Claimed)</dt><dd>{{ number_format($completed) }}</dd></div>
                        <div><dt>Rejected</dt><dd>{{ number_format($rejectedApps) }}</dd></div>
                    </dl>
                    <div class="small fw-bold text-muted text-uppercase mb-2">By stage</div>
                    <div class="fr-bars mb-3">
                        @foreach($stages as $stage)
                            @php $value = (int) ($applicationStages[$stage] ?? 0); @endphp
                            <div class="fr-bar">
                                <span>{{ $stage }}</span>
                                <span class="fr-bar-track"><span class="fr-bar-fill {{ $stageTone[$stage] ?? '' }}" style="width: {{ $pct($value, max(1, $applicationTotal)) }}%"></span></span>
                                <strong class="text-end">{{ $value }}</strong>
                            </div>
                        @endforeach
                    </div>
                    <div class="small fw-bold text-muted text-uppercase mb-2">Most requested services</div>
                    @forelse($topServices as $service)
                        <div class="d-flex justify-content-between border-bottom py-1 small"><span>{{ $service->service_name }}</span><strong>{{ $service->total }}</strong></div>
                    @empty
                        <p class="small text-muted mb-0">No applications in this period.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="col-xl-6">
            <section class="osca-panel h-100">
                <div class="osca-panel-head"><h3 class="fr-section-title"><i class="bi bi-cash-stack"></i> Pension Releases</h3></div>
                <div class="osca-panel-body">
                    <dl class="fr-kv mb-3">
                        <div><dt>Lists distributed</dt><dd>{{ number_format($releaseCount) }}</dd></div>
                        <div><dt>Beneficiaries</dt><dd>{{ number_format($beneficiaries) }}</dd></div>
                        <div><dt>Claimed</dt><dd>{{ number_format($claimed) }}</dd></div>
                        <div><dt>No-show</dt><dd>{{ number_format($noShow) }}</dd></div>
                    </dl>
                    <div class="fr-bars">
                        <div class="fr-bar"><span>Claimed</span><span class="fr-bar-track"><span class="fr-bar-fill" style="width: {{ $pct($claimed, $beneficiaries) }}%"></span></span><strong class="text-end">{{ $pct($claimed, $beneficiaries) }}%</strong></div>
                        <div class="fr-bar"><span>Not yet claimed</span><span class="fr-bar-track"><span class="fr-bar-fill tone-gold" style="width: {{ $pct($notYet, $beneficiaries) }}%"></span></span><strong class="text-end">{{ $pct($notYet, $beneficiaries) }}%</strong></div>
                        <div class="fr-bar"><span>No-show</span><span class="fr-bar-track"><span class="fr-bar-fill tone-red" style="width: {{ $pct($noShow, $beneficiaries) }}%"></span></span><strong class="text-end">{{ $pct($noShow, $beneficiaries) }}%</strong></div>
                    </div>
                    @if($releaseCount === 0)
                        <p class="small text-muted mt-3 mb-0">No pension lists were distributed by Federation in this period.</p>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <section class="osca-panel h-100">
                <div class="osca-panel-head"><h3 class="fr-section-title"><i class="bi bi-inbox-fill"></i> Barangay Reports</h3></div>
                <div class="osca-panel-body">
                    <dl class="fr-kv">
                        <div><dt>Received</dt><dd>{{ number_format($archive['submitted']) }}</dd></div>
                        <div><dt>Not yet reviewed</dt><dd>{{ number_format($archive['to_forward']) }}</dd></div>
                        <div><dt>Reviewed</dt><dd>{{ number_format($archive['forwarded']) }}</dd></div>
                        <div><dt>Implemented</dt><dd>{{ number_format($archive['approved']) }}</dd></div>
                        <div><dt>Rejected</dt><dd>{{ number_format($archive['rejected']) }}</dd></div>
                    </dl>
                </div>
            </section>
        </div>
        <div class="col-lg-4">
            <section class="osca-panel h-100">
                <div class="osca-panel-head"><h3 class="fr-section-title"><i class="bi bi-person-vcard-fill"></i> OSCA ID Handoffs</h3></div>
                <div class="osca-panel-body">
                    <dl class="fr-kv">
                        <div><dt>Notified</dt><dd>{{ number_format($ids['notified']) }}</dd></div>
                        <div><dt>Ready for pickup</dt><dd>{{ number_format($ids['ready']) }}</dd></div>
                        <div><dt>Collected</dt><dd>{{ number_format($ids['collected']) }}</dd></div>
                    </dl>
                </div>
            </section>
        </div>
        <div class="col-lg-4">
            <section class="osca-panel h-100">
                <div class="osca-panel-head"><h3 class="fr-section-title"><i class="bi bi-broadcast"></i> Broadcasts</h3></div>
                <div class="osca-panel-body">
                    <dl class="fr-kv">
                        <div><dt>Sent</dt><dd>{{ number_format($broadcasts['sent']) }}</dd></div>
                        <div><dt>Barangays reached</dt><dd>{{ number_format($broadcasts['recipients']) }}</dd></div>
                        <div><dt>Acknowledged</dt><dd>{{ number_format($broadcasts['acknowledged']) }}</dd></div>
                    </dl>
                </div>
            </section>
        </div>

        <div class="col-12">
            <section class="osca-panel">
                <div class="osca-panel-head"><h3 class="fr-section-title"><i class="bi bi-geo-alt-fill"></i> Per Barangay</h3></div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Barangay</th>
                                <th class="text-end">Service applications</th>
                                <th class="text-end">Pension beneficiaries</th>
                                <th class="text-end">Claimed</th>
                                <th class="text-end">No-show</th>
                                <th class="text-end">Reports to Federation</th>
                                <th class="text-end">Broadcast ack.</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($perBarangay as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row->name }}</td>
                                    <td class="text-end">{{ number_format($row->applications) }}</td>
                                    <td class="text-end">{{ number_format($row->beneficiaries) }}</td>
                                    <td class="text-end">{{ number_format($row->claimed) }} <small class="text-muted">({{ $pct($row->claimed, $row->beneficiaries) }}%)</small></td>
                                    <td class="text-end {{ $row->no_show > 0 ? 'text-danger fw-semibold' : '' }}">{{ number_format($row->no_show) }}</td>
                                    <td class="text-end">{{ number_format($row->archive_reports) }}</td>
                                    <td class="text-end">{{ $row->acknowledged }}/{{ $row->broadcasts }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">No barangays.</td></tr>
                            @endforelse
                        </tbody>
                        @if($perBarangay->isNotEmpty())
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td>Total</td>
                                    <td class="text-end">{{ number_format($perBarangay->sum('applications')) }}</td>
                                    <td class="text-end">{{ number_format($perBarangay->sum('beneficiaries')) }}</td>
                                    <td class="text-end">{{ number_format($perBarangay->sum('claimed')) }}</td>
                                    <td class="text-end">{{ number_format($perBarangay->sum('no_show')) }}</td>
                                    <td class="text-end">{{ number_format($perBarangay->sum('archive_reports')) }}</td>
                                    <td class="text-end">{{ $perBarangay->sum('acknowledged') }}/{{ $perBarangay->sum('broadcasts') }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </section>
        </div>
    </div>
</details>
@include('reports.partials.report-kit')
@endsection
