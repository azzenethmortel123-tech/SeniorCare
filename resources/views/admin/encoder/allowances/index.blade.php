@extends('admin.encoder.layout')
@section('title', 'Allowance Releases')
@section('page_title', 'Allowance Releases')
@section('page_subtitle', 'View only: pensions, ayuda and incentive payouts set up by the OSCA Head')

@section('styles')
    <style>
        .enc-filter { margin-bottom: 14px; padding: 14px 16px; border: 1px solid var(--os-beige, #e2e8f0); border-radius: 14px; background: #fff; }
        .enc-filter label { display: block; margin-bottom: 4px; color: #475569; font-size: .75rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; }
        .enc-card { padding: 14px 16px; border: 1px solid var(--os-beige, #e2e8f0); border-radius: 14px; background: #fff; }
        .enc-card h2 { margin: 0; color: #225026; font-size: 1.05rem; font-weight: 700; }
        .rel-type { display: inline-block; margin-top: 2px; padding: 1px 8px; border-radius: 999px; font-size: .72rem; font-weight: 700; background: #eef2e6; color: #225026; }
        .rel-type.is-pension { background: #e0ecfb; color: #1f4f8a; }
        .rel-type.is-incentive { background: #fdf1d6; color: #7a5300; }
        .rel-when { color: #64748b; font-size: .76rem; }
        .rel-when.is-passed { color: #b42318; font-weight: 700; }
        .rel-track { height: 8px; margin-top: 3px; border-radius: 999px; background: #ece6d6; overflow: hidden; }
        .rel-track > i { display: block; height: 100%; background: var(--os-forest, #1d4a36); }
        .rel-brgy summary { cursor: pointer; color: #225026; font-size: .8rem; font-weight: 700; }
        .rel-brgy ul { margin: 6px 0 0; padding: 0; list-style: none; font-size: .8rem; }
        .rel-brgy li { display: flex; justify-content: space-between; gap: 10px; padding: 2px 0; border-bottom: 1px dashed #e7e2d4; }
    </style>
@endsection

@section('content')
    @include('admin.encoder.partials.allowance_tabs', ['active' => 'releases'])
    @if(isset($errors) && $errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    @php $typeLabels = ['pension' => 'Social Pension', 'aid' => 'Ayuda / Allowance', 'incentive' => 'Financial Incentive']; @endphp
    <p class="text-muted small mb-3"><i class="bi bi-info-circle me-1"></i> View only. The OSCA Head sets up the releases and the Barangay records each claim. Unclaimed pensions held at the office are recorded in <a href="{{ route('admin.encoder.pension_held') }}">Held at Office</a>.</p>

    <section class="osca-stat-grid">
        <a href="{{ route('admin.encoder.allowances') }}" class="osca-stat tone-green">
            <span class="osca-stat-icon"><i class="bi bi-cash-stack"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($stats['total_releases']) }}</span><span class="osca-stat-label d-block">Active releases</span></span>
        </a>
        <div class="osca-stat tone-gold">
            <span class="osca-stat-icon"><i class="bi bi-people"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($stats['total_claimed']) }} / {{ number_format($stats['total_eligible']) }}</span><span class="osca-stat-label d-block">Claimed in active releases</span><span class="osca-stat-hint">{{ $stats['total_eligible'] ? round($stats['total_claimed'] / $stats['total_eligible'] * 100) : 0 }}% claimed</span></span>
        </div>
        <a href="{{ route('admin.encoder.allowances', ['stage' => 'upcoming']) }}" class="osca-stat">
            <span class="osca-stat-icon"><i class="bi bi-calendar-event"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($stats['upcoming']) }}</span><span class="osca-stat-label d-block">Upcoming payouts</span></span>
        </a>
        <a href="{{ route('admin.encoder.allowances', ['archived' => 1]) }}" class="osca-stat">
            <span class="osca-stat-icon"><i class="bi bi-archive"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($stats['archived']) }}</span><span class="osca-stat-label d-block">Closed releases</span></span>
        </a>
    </section>

    <form method="GET" action="{{ route('admin.encoder.allowances') }}" class="enc-filter" data-live-filter>
        @if($showArchived)<input type="hidden" name="archived" value="1">@endif
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="encSearch">Search release title</label>
                <input type="search" id="encSearch" name="search" value="{{ request('search') }}" class="form-control" placeholder="Release title..." autocomplete="off">
            </div>
            <div class="col-md-3">
                <label for="encType">Type</label>
                <select id="encType" name="type" class="form-select auto-filter">
                    <option value="">All types</option>
                    @foreach($typeLabels as $key => $label)<option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="encBarangay">Barangay scope</label>
                <select id="encBarangay" name="barangay" class="form-select auto-filter">
                    <option value="">All barangays</option>
                    @foreach($barangays as $b)<option value="{{ $b->name }}" @selected(request('barangay') == $b->name)>{{ $b->name }}</option>@endforeach
                </select>
            </div>
            @unless($showArchived)
                <div class="col-md-3">
                    <label for="encStage">Payout</label>
                    <select id="encStage" name="stage" class="form-select auto-filter">
                        <option value="">Any date</option>
                        <option value="upcoming" @selected(request('stage') === 'upcoming')>Upcoming</option>
                        <option value="to_close" @selected(request('stage') === 'to_close')>Payout day passed</option>
                    </select>
                </div>
            @endunless
        </div>
        <div class="d-flex flex-wrap gap-2 mt-3">
            <button type="submit" class="btn btn-success btn-sm">Filter</button>
            @if(request()->hasAny(['search', 'barangay', 'type', 'stage']))
                <a href="{{ route('admin.encoder.allowances', $showArchived ? ['archived' => 1] : []) }}" class="btn btn-outline-secondary btn-sm">Clear</a>
            @endif
            <a href="{{ route('admin.encoder.allowances', $showArchived ? [] : ['archived' => 1]) }}" class="btn btn-outline-secondary btn-sm ms-auto"><i class="bi bi-archive me-1"></i>{{ $showArchived ? 'Back to active' : 'View closed releases' }}</a>
        </div>
    </form>

    <section class="enc-card" data-live-results>
        <h2 class="h6 fw-bold mb-2">{{ $showArchived ? 'Closed releases' : 'Active releases' }}</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr><th>Release</th><th>Barangay</th><th>Payout date</th><th>Claimed</th><th class="text-end">Money</th></tr>
                </thead>
                <tbody>
                    @forelse($releases as $r)
                        @php
                            $m = $money[$r->id] ?? \App\Services\ReleaseMoney::forRelease(0);
                            $type = in_array($r->release_type, ['pension', \App\Services\IncentivePayouts::TYPE], true) ? $r->release_type : 'aid';
                            $passed = $r->date_released && $r->date_released <= today()->toDateString();
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-bold text-success">{{ $r->title }}</div>
                                <span class="rel-type is-{{ $type }}">{{ $typeLabels[$type] }}</span>
                                <small class="d-block text-muted">{{ config('portal_content.allowance_funding_levels.' . ($r->funding_level ?? ''), 'Not recorded') }}{{ $r->funding_agency ? ' — ' . $r->funding_agency : '' }}</small>
                            </td>
                            <td>{{ $r->barangay_name ?? 'All barangays' }}</td>
                            <td class="small">
                                {{ \Carbon\Carbon::parse($r->date_released)->format('M d, Y') }}
                                @unless($showArchived)<span class="d-block rel-when {{ $passed ? 'is-passed' : '' }}">{{ $passed ? 'Payout day passed' : \Carbon\Carbon::parse($r->date_released)->diffForHumans(today(), ['syntax' => \Carbon\CarbonInterface::DIFF_RELATIVE_TO_NOW, 'parts' => 1]) }}</span>@endunless
                            </td>
                            <td style="min-width: 170px;">
                                <div class="d-flex justify-content-between small"><span>{{ $m->claimed }} / {{ $m->count }}</span><strong>{{ $m->rate }}%</strong></div>
                                <div class="rel-track" role="img" aria-label="{{ $m->rate }}% claimed"><i style="width: {{ $m->rate }}%"></i></div>
                                @if(!empty($perBarangay[$r->id]))
                                    <details class="rel-brgy mt-1">
                                        <summary>Per barangay</summary>
                                        <ul>@foreach($perBarangay[$r->id] as $name => $row)<li><span>{{ $name }}</span><strong>{{ $row['claimed'] }} / {{ $row['total'] }}</strong></li>@endforeach</ul>
                                    </details>
                                @endif
                            </td>
                            <td class="text-end small">
                                <div><span class="text-muted">Received</span> <strong>₱{{ number_format((float) ($r->total_budget ?? 0) ?: $m->total_amount, 2) }}</strong></div>
                                <div><span class="text-muted">Given</span> <strong class="text-success">₱{{ number_format($m->claimed_amount, 2) }}</strong></div>
                                @if($m->unclaimed_amount > 0)<div><span class="text-muted">Not claimed</span> <strong class="text-danger">₱{{ number_format($m->unclaimed_amount, 2) }}</strong></div>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-5"><i class="bi bi-cash-stack fs-1 d-block mb-2" style="opacity:.5"></i>No release matches the filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($releases->hasPages())<div class="mt-3">{{ $releases->links() }}</div>@endif
    </section>
@endsection

@section('scripts')
    @include('partials.confirm-modal')
@endsection
