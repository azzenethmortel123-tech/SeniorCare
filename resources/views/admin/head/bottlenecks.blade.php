@extends('admin.head.layout')

@section('title', 'Decision Support (DSS)')
@section('page_title', 'Decision Support (DSS)')
@section('page_subtitle', 'Bottlenecks: where applications wait the longest')

@section('page_actions')
    <form method="GET" action="{{ route('admin.head.bottlenecks') }}" class="d-flex gap-2 bp-noprint">
        <select name="kind" class="form-select form-select-sm" aria-label="Applications" onchange="this.form.submit()">
            @foreach(\App\Services\ApplicationBottlenecks::KINDS as $key => $label)
                <option value="{{ $key }}" @selected($kind === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-secondary btn-sm" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print</button>
    </form>
@endsection

@include('admin.head.partials.dss_page_styles')

@php
    $stuckDays = \App\Services\ApplicationBottlenecks::STUCK_DAYS;
    $rows = $now['rows'];
    $worst = $now['by_holder']->first();
    $tone = fn ($days) => $days >= $stuckDays * 2 ? 'is-low' : ($days >= $stuckDays ? 'is-mid' : 'is-high');
@endphp

@section('content')
    <div class="bp-noprint">@include('admin.head.partials.dss_tabs', ['active' => 'bottlenecks'])</div>
    <div class="bp-print-title">Application Bottlenecks ({{ \App\Services\ApplicationBottlenecks::KINDS[$kind] }}), {{ now()->format('M d, Y') }}</div>

    <p class="bp-note"><i class="bi bi-info-circle me-1"></i>
        The time at a step starts when the application reached that step. An application is counted as <strong>stuck</strong> after {{ $stuckDays }} days at the same step.
        "Waiting with" is who must act next. "Senior citizen" means it is ready and only needs to be claimed.
    </p>

    <section class="osca-stat-grid" aria-label="Bottleneck summary">
        <div class="osca-stat tone-green">
            <span class="osca-stat-icon"><i class="bi bi-inboxes"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($rows->count()) }}</span><span class="osca-stat-label d-block">Open applications</span></span>
        </div>
        <div class="osca-stat tone-red">
            <span class="osca-stat-icon"><i class="bi bi-hourglass-split"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($rows->where('days_at_step', '>=', $stuckDays)->count()) }}</span><span class="osca-stat-label d-block">Stuck {{ $stuckDays }}+ days at one step</span></span>
        </div>
        <div class="osca-stat tone-gold">
            <span class="osca-stat-icon"><i class="bi bi-sign-stop"></i></span>
            <span><span class="osca-stat-value d-block" style="font-size:1.05rem">{{ $worst && $worst->stuck ? $worst->label : 'None' }}</span><span class="osca-stat-label d-block">Most stuck applications{{ $worst && $worst->stuck ? ' (' . $worst->stuck . ')' : '' }}</span></span>
        </div>
    </section>

    <section class="bp-card">
        <h2>Right now, by who must act <small>most stuck first</small></h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead><tr><th>Waiting with</th><th class="num">Open</th><th class="num">Stuck {{ $stuckDays }}+ days</th><th class="num">Average days at the step</th><th class="num">Longest</th></tr></thead>
                <tbody>
                    @forelse($now['by_holder'] as $group)
                        <tr>
                            <td>{{ $group->label }}</td>
                            <td class="num">{{ number_format($group->count) }}</td>
                            <td class="num">{{ number_format($group->stuck) }}</td>
                            <td class="num"><span class="bp-pct {{ $tone($group->average) }}">{{ $group->average }}</span></td>
                            <td class="num">{{ $group->longest }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No open applications.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if($now['by_step']->isNotEmpty())
        <section class="bp-card">
            <h2>Right now, by service and step <small>longest average first</small></h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Service</th><th>Step</th><th>Waiting with</th><th class="num">Open</th><th class="num">Stuck</th><th class="num">Average days</th></tr></thead>
                    <tbody>
                        @foreach($now['by_step']->take(25) as $group)
                            <tr>
                                <td>{{ $group->label }}</td>
                                <td>{{ $group->step }}</td>
                                <td>{{ $group->holder }}</td>
                                <td class="num">{{ number_format($group->count) }}</td>
                                <td class="num">{{ number_format($group->stuck) }}</td>
                                <td class="num"><span class="bp-pct {{ $tone($group->average) }}">{{ $group->average }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if($rows->where('days_at_step', '>=', $stuckDays)->isNotEmpty())
        <section class="bp-card">
            <h2>Waiting the longest <small>first 15</small></h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Tracking no.</th><th>Senior</th><th>Service</th><th>Step</th><th>Waiting with</th><th class="num">Days at the step</th><th class="bp-noprint"></th></tr></thead>
                    <tbody>
                        @foreach($rows->where('days_at_step', '>=', $stuckDays)->take(15) as $row)
                            <tr>
                                <td class="text-nowrap">{{ \App\Services\ApplicationTracking::number($row) }}</td>
                                <td>{{ $row->last_name }}, {{ $row->first_name }}<div class="small text-muted">{{ $row->barangay_name }}</div></td>
                                <td>{{ $row->service_name }}</td>
                                <td>{{ $row->step_status }}</td>
                                <td>{{ $row->holder }}</td>
                                <td class="num"><span class="bp-pct {{ $tone($row->days_at_step) }}">{{ floor($row->days_at_step) }}</span></td>
                                <td class="bp-noprint text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.applications.track.show', $row->id) }}">Track</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <section class="bp-card">
        <h2>Last {{ \App\Services\ApplicationBottlenecks::MONTHS }} months: average days at each step <small>slowest step of each service marked</small></h2>
        @if($past['services']->isEmpty())
            <p class="text-muted text-center py-3 mb-0">No finished steps in the last {{ \App\Services\ApplicationBottlenecks::MONTHS }} months yet.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Service</th>@foreach($past['steps'] as $step)<th class="num">{{ $step }}</th>@endforeach<th class="num">Total</th></tr></thead>
                    <tbody>
                        @foreach($past['services'] as $service)
                            <tr>
                                <td>{{ $service->service }}</td>
                                @foreach($past['steps'] as $step)
                                    @php $cell = $service->cells[$step] ?? null; @endphp
                                    <td class="num">
                                        @if($cell)
                                            <span class="bp-pct {{ $service->slowest === $step ? $tone(max($cell['average'], $stuckDays)) : '' }}" title="{{ $cell['count'] }} application(s)">{{ $cell['average'] }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="num fw-bold">{{ $service->total }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
