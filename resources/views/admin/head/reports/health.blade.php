@extends('admin.head.layout')

@section('title', 'Health Monitoring')

@section('page_title', 'Health Monitoring')

@section('page_subtitle', 'Health records and flagged seniors')

@section('page_actions')
<div class="d-flex gap-2 no-print">
                <button onclick="window.print()" class="btn btn-sm btn-outline-secondary fw-bold"><i class="bi bi-printer me-1"></i> Print</button>
                <a href="{{ route('admin.head.reports') }}" class="btn btn-sm btn-outline-success fw-bold"><i class="bi bi-arrow-left me-1"></i> Back</a>
            </div>
@endsection

@push('styles')
<style>
</style>
<link rel="stylesheet" href="{{ asset('assets/css/pages/shared-1.css') }}?v=1">
<style>

    </style>
<style>@include('admin.head.reports._formal-overrides')</style>
<style>
        .health-card { margin-bottom: 18px; }
        .health-card-head { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; margin-bottom: 12px; }
        .health-card-head h2 { margin: 0; color: var(--primary-green); font-size: 1.02rem; font-weight: 700; }
        .health-card-head p { margin: 2px 0 0; color: var(--text-muted); font-size: .82rem; }
        .health-tag { display: inline-block; margin: 1px 3px 1px 0; padding: 2px 7px; border: 1px solid #cbd5e1; border-radius: 3px; background: #f8fafc; color: #334155; font-size: .76rem; font-weight: 600; }
        .health-tag.is-contagious { border-color: #e6b8b8; background: #fdf0f0; color: #a12626; }
        .health-tag.is-assess, .health-tag.is-untreated { border-color: #e7d48f; background: #fdf8e6; color: #7a5c00; }
        .health-level { display: inline-block; padding: 3px 8px; border-radius: 3px; font-size: .75rem; font-weight: 700; white-space: nowrap; }
        .health-level.is-urgent { background: #a12626; color: #fff; }
        .health-level.is-check { background: #fdf8e6; border: 1px solid #e7d48f; color: #7a5c00; }
        tr.health-priority td:first-child { box-shadow: inset 3px 0 0 #a12626; }
        .health-letter-cell .btn { display: inline-flex; gap: 5px; align-items: center; width: auto !important; min-width: 0; height: auto; padding: 4px 10px !important; }
        .health-empty { padding: 30px 12px; color: var(--text-muted); text-align: center; }
        /* Cards on a phone screen only; on paper the tables stay tables. */
        @media screen and (max-width: 767px) {
            .health-stack { min-width: 0 !important; }
            .health-stack thead { display: none; }
            .health-stack, .health-stack tbody, .health-stack tr, .health-stack td { display: block; width: 100%; }
            .health-stack tr { margin-bottom: 10px; padding: 10px 12px; border: 1px solid var(--card-border); border-radius: 4px; background: #fff; }
            .health-stack tr.health-priority { border-left: 4px solid #a12626; }
            .health-stack tr.health-priority td:first-child { box-shadow: none; }
            .health-stack td { display: flex; gap: 12px; justify-content: space-between; padding: 4px 0 !important; border: 0 !important; text-align: right; }
            .health-stack td::before { content: attr(data-label); flex: 0 0 38%; color: var(--text-muted); font-size: .76rem; font-weight: 700; text-align: left; text-transform: uppercase; }
            .health-stack td.health-letter-cell .btn { justify-content: center; width: 100% !important; }
            .health-stack td.health-letter-cell::before { display: none; }
        }
    </style>
@endpush

@section('content')
@include('partials.health_tabs', ['active' => 'checkups', 'checkupsUrl' => route('admin.reports.health'), 'referralsUrl' => route('admin.health_referrals.index')])
            @foreach(['success', 'warning'] as $tone)
                @if(session($tone))<div class="alert alert-{{ $tone }} no-print" role="status">{{ session($tone) }}</div>@endif
            @endforeach
            @include('reports.partials.document-header', ['title' => 'Health Monitoring Report'])

            <section class="osca-stat-grid no-print">
                <a href="{{ route('admin.reports.health') }}#flagged" class="osca-stat tone-gold">
                    <span class="osca-stat-icon"><i class="bi bi-capsule"></i></span>
                    <span>
                        <span class="osca-stat-value d-block">{{ $allFlags->count() }}</span>
                        <span class="osca-stat-label d-block">Illness not treated</span>
                    </span>
                </a>
                <a href="{{ route('admin.reports.health', ['level' => 'urgent']) }}#flagged" class="osca-stat tone-red">
                    <span class="osca-stat-icon"><i class="bi bi-exclamation-triangle-fill"></i></span>
                    <span>
                        <span class="osca-stat-value d-block">{{ $priorityCount }}</span>
                        <span class="osca-stat-label d-block">Priority check-up</span>
                        <span class="osca-stat-hint">Possibly contagious or not yet assessed</span>
                    </span>
                </a>
                <a href="{{ route('admin.reports.health', ['level' => 'check_up']) }}#flagged" class="osca-stat tone-green">
                    <span class="osca-stat-icon"><i class="bi bi-clipboard2-pulse"></i></span>
                    <span>
                        <span class="osca-stat-value d-block">{{ $allFlags->count() - $priorityCount }}</span>
                        <span class="osca-stat-label d-block">Check-up recommended</span>
                    </span>
                </a>
                <a href="#updates" class="osca-stat tone-green">
                    <span class="osca-stat-icon"><i class="bi bi-calendar-check"></i></span>
                    <span>
                        <span class="osca-stat-value d-block">{{ $submittedThisQuarter }} <small class="text-muted fs-6">/ {{ $totalSeniors }}</small></span>
                        <span class="osca-stat-label d-block">Health updates in Q{{ $currentQuarter }} {{ $currentYear }}</span>
                    </span>
                </a>
            </section>

            <section class="content-card health-card" id="flagged">
                <div class="health-card-head">
                    <div>
                        <h2><i class="bi bi-flag-fill me-1"></i> Seniors Needing a Check-up</h2>
                        <p>Priority cases come first, then the oldest. The system only recommends; a health professional decides.</p>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2 no-print">
                        <span class="badge bg-success">{{ $flagged->count() }} flagged</span>
                    </div>
                </div>
                @php $openReferrals = \App\Services\HealthReferrals::openForMany($flagged->pluck('senior_id')); @endphp

                <form method="GET" action="{{ route('admin.reports.health') }}#flagged" class="row g-2 align-items-end mb-3 no-print">
                    <input type="hidden" name="quarter" value="{{ request('quarter') }}">
                    <input type="hidden" name="year" value="{{ request('year') }}">
                    <div class="col-12 col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1" for="healthSearch">Search</label>
                        <input type="search" id="healthSearch" name="search" class="form-control form-control-sm" placeholder="Senior's name" value="{{ request('search') }}">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1" for="healthIllness">Illness</label>
                        <select id="healthIllness" name="illness" class="form-select form-select-sm">
                            <option value="">All illnesses</option>
                            @foreach($illnessOptions as $illness)
                                <option value="{{ $illness }}" @selected(request('illness') === $illness)>{{ $illness }}</option>
                            @endforeach
                            <option value="others" @selected(request('illness') === 'others')>Others (not on the list)</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1" for="healthLevel">Flag</label>
                        <select id="healthLevel" name="level" class="form-select form-select-sm">
                            <option value="">All flags</option>
                            <option value="urgent" @selected(request('level') === 'urgent')>Priority</option>
                            <option value="check_up" @selected(request('level') === 'check_up')>Check-up</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1" for="healthBarangay">Barangay</label>
                        <select id="healthBarangay" name="barangay_id" class="form-select form-select-sm">
                            <option value="">All</option>
                            @foreach($barangays as $barangay)
                                <option value="{{ $barangay->id }}" @selected((string) request('barangay_id') === (string) $barangay->id)>{{ $barangay->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <button type="submit" class="btn btn-sm btn-success w-100 fw-bold"><i class="bi bi-funnel-fill me-1"></i> Filter</button>
                    </div>
                </form>

                @if($flagged->isEmpty())
                    @include('partials.empty_state', ['icon' => 'bi-check-circle', 'title' => 'No flagged seniors for these filters.'])
                @else
                    <div class="table-responsive">
                        <table class="table custom-table align-middle mb-0 health-stack">
                            <thead>
                                <tr>
                                    <th>Senior</th>
                                    <th>Barangay</th>
                                    <th>Age</th>
                                    <th>Not treated</th>
                                    <th>Flag</th>
                                    <th class="no-print">Referral</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($flagged as $item)
                                    <tr class="{{ $item->level === 'urgent' ? 'health-priority' : '' }}">
                                        <td data-label="Senior" class="fw-semibold">{{ $item->name }}</td>
                                        <td data-label="Barangay">{{ $item->barangay_name }}</td>
                                        <td data-label="Age">{{ $item->age }}</td>
                                        <td data-label="Not treated">
                                            <span>
                                                @foreach($item->untreated as $illness)
                                                    @php
                                                        $tone = $item->contagious->contains($illness) ? 'is-contagious' : ($item->to_assess->contains($illness) ? 'is-assess' : 'is-untreated');
                                                        $note = ['is-contagious' => 'Possibly contagious', 'is-assess' => 'Needs assessment', 'is-untreated' => null][$tone];
                                                    @endphp
                                                    <span class="health-tag {{ $tone }}">{{ $illness }}@if($note) · {{ $note }}@endif</span>
                                                @endforeach
                                            </span>
                                        </td>
                                        <td data-label="Flag">
                                            <span class="health-level {{ $item->level === 'urgent' ? 'is-urgent' : 'is-check' }}">{{ $item->level === 'urgent' ? 'Priority' : 'Check-up' }}</span>
                                        </td>
                                        <td class="no-print health-letter-cell">
                                            @php $openReferral = $openReferrals->get($item->senior_id); @endphp
                                            @if($openReferral)
                                                <span class="d-inline-flex flex-wrap gap-1 align-items-center">
                                                    <a href="{{ route('admin.health_referrals.show', $openReferral->id) }}" class="btn btn-sm btn-outline-success text-nowrap" title="See what happened after the referral"><i class="bi bi-clock-history"></i> {{ \App\Services\HealthReferrals::label($openReferral->status) }}</a>
                                                    <a href="{{ route('admin.reports.health.letter', $item->senior_id) }}" class="btn btn-sm btn-outline-secondary text-nowrap" title="See the letter that was sent"><i class="bi bi-file-earmark-text"></i> Letter</a>
                                                </span>
                                            @elseif(\App\Services\HealthReferrals::ready())
                                                <form method="POST" action="{{ route('admin.reports.health.referral', $item->senior_id) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success text-nowrap" title="The senior gets the letter to print, and their barangay sees it"><i class="bi bi-send-check"></i> Send referral</button>
                                                </form>
                                            @else
                                                <a href="{{ route('admin.reports.health.letter', $item->senior_id) }}" class="btn btn-sm btn-outline-success text-nowrap"><i class="bi bi-file-earmark-text"></i> Letter</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="content-card health-card" id="updates">
                <div class="health-card-head">
                    <div>
                        <h2><i class="bi bi-clock-history me-1"></i> Quarterly Health Updates</h2>
                        <p>What seniors reported each quarter.</p>
                    </div>
                    <span class="badge bg-success">{{ $updates->count() }} records</span>
                </div>

                <form method="GET" action="{{ route('admin.reports.health') }}#updates" class="row g-2 align-items-end mb-3 no-print">
                    @foreach(['search', 'illness', 'level', 'barangay_id'] as $keep)
                        <input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">
                    @endforeach
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1" for="healthQuarter">Quarter</label>
                        <select id="healthQuarter" name="quarter" class="form-select form-select-sm">
                            <option value="">All</option>
                            @foreach([1, 2, 3, 4] as $q)
                                <option value="{{ $q }}" @selected((string) request('quarter') === (string) $q)>Q{{ $q }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1" for="healthYear">Year</label>
                        <input type="number" id="healthYear" name="year" class="form-control form-control-sm" placeholder="{{ $currentYear }}" value="{{ request('year') }}">
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn btn-sm btn-success w-100 fw-bold"><i class="bi bi-funnel-fill me-1"></i> Filter</button>
                    </div>
                </form>

                @if($updates->isEmpty())
                    @include('partials.empty_state', ['icon' => 'bi-heart-pulse', 'title' => 'No health updates recorded yet.'])
                @else
                    <div class="table-responsive">
                        <table class="table custom-table align-middle mb-0 health-stack">
                            <thead>
                                <tr>
                                    <th>Senior</th>
                                    <th>Barangay</th>
                                    <th>Quarter</th>
                                    <th>Weight</th>
                                    <th>Height</th>
                                    <th>Illnesses reported</th>
                                    <th>Notes</th>
                                    <th>Submitted</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($updates as $u)
                                    <tr>
                                        <td data-label="Senior" class="fw-semibold">{{ $u->last_name }}, {{ $u->first_name }}</td>
                                        <td data-label="Barangay">{{ $u->barangay_name ?? 'N/A' }}</td>
                                        <td data-label="Quarter">Q{{ $u->quarter }} {{ $u->year }}</td>
                                        <td data-label="Weight">{{ $u->weight_kg ? $u->weight_kg . ' kg' : '—' }}</td>
                                        <td data-label="Height">{{ $u->height_in ? $u->height_in . ' in' : '—' }}</td>
                                        <td data-label="Illnesses reported">
                                            <span>
                                                @forelse($illnessSnapshots->get($u->id, collect()) as $snapshot)
                                                    <span class="health-tag {{ $snapshot->treatment_status === 'Oo' ? '' : 'is-untreated' }}">{{ $snapshot->illness_name }} · {{ $snapshot->treatment_status === 'Oo' ? 'Treated' : 'Not treated' }}</span>
                                                @empty
                                                    —
                                                @endforelse
                                            </span>
                                        </td>
                                        <td data-label="Notes" class="small text-muted">{{ \Illuminate\Support\Str::limit($u->notes, 40) ?: '—' }}</td>
                                        <td data-label="Submitted" class="small text-muted">{{ \Carbon\Carbon::parse($u->submitted_at)->format('M d, Y') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
</script>
@include('reports.partials.report-kit')
@endpush
