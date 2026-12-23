@extends('admin.head.layout')

@section('title', 'Decision Support (DSS)')
@section('page_title', 'Decision Support (DSS)')
@section('page_subtitle', 'Home Visits: seniors who may not be able to come to a payout')

@section('page_actions')
    <form method="GET" action="{{ route('admin.head.home_visits') }}" class="d-flex gap-2 bp-noprint">
        <select name="barangay" class="form-select form-select-sm" aria-label="Barangay" onchange="this.form.submit()">
            <option value="">All barangays</option>
            @foreach($barangays as $id => $name)
                <option value="{{ $id }}" @selected($barangayId === (int) $id)>{{ $name }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-secondary btn-sm" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print</button>
    </form>
@endsection

@include('admin.head.partials.dss_page_styles')

@php
    $suggested = $list->where('suggested', true);
    $marked = $list->where('marked', true);
@endphp

@section('content')
    <div class="bp-noprint">@include('admin.head.partials.dss_tabs', ['active' => 'home_visits'])</div>
    <div class="bp-print-title">Seniors for a Home Visit on Payout Day{{ $barangayId ? ' — ' . $barangays[$barangayId] : '' }}, {{ now()->format('M d, Y') }}</div>
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    @unless($ready)
        <div class="alert alert-warning">Run the latest migration first. Until then, the suggestions are shown but cannot be marked.</div>
    @endunless

    <p class="bp-note"><i class="bi bi-info-circle me-1"></i>
        The DSS suggests a senior when the points reach {{ \App\Services\HomeVisits::THRESHOLD }}:
        @foreach(\App\Services\HomeVisits::POINTS as [$points, $label]){{ $label }} (+{{ $points }}){{ $loop->last ? '.' : ', ' }}@endforeach
        Only you decide: mark the seniors who should get a home visit, and the Barangay will see them on Payout Day.
    </p>

    <section class="osca-stat-grid" aria-label="Home visit summary">
        <div class="osca-stat tone-gold">
            <span class="osca-stat-icon"><i class="bi bi-lightbulb"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($suggested->count()) }}</span><span class="osca-stat-label d-block">Suggested by the DSS</span></span>
        </div>
        <div class="osca-stat tone-green">
            <span class="osca-stat-icon"><i class="bi bi-house-heart"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($marked->count()) }}</span><span class="osca-stat-label d-block">Marked for a home visit</span></span>
        </div>
        <div class="osca-stat tone-teal">
            <span class="osca-stat-icon"><i class="bi bi-hourglass-split"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($suggested->where('marked', false)->count()) }}</span><span class="osca-stat-label d-block">Suggested, not yet decided</span></span>
        </div>
    </section>

    <section class="bp-card">
        <h2>Seniors <small>highest points first</small></h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead><tr><th>Senior</th><th>Barangay</th><th class="num">Points</th><th>Why</th><th>Home visit</th></tr></thead>
                <tbody>
                    @forelse($list as $senior)
                        <tr>
                            <td>
                                <a href="{{ route('admin.seniors.show', $senior->id) }}" class="fw-semibold">{{ $senior->last_name }}, {{ $senior->first_name }}</a>
                                @if(!empty($senior->address_line))<div class="small text-muted">{{ $senior->address_line }}</div>@endif
                            </td>
                            <td>{{ $senior->barangay ?: '—' }}</td>
                            <td class="num">{{ $senior->score }}</td>
                            <td>@foreach($senior->reasons as $reason)<span class="bp-tag">{{ $reason }}</span>@endforeach</td>
                            <td>
                                @if($senior->marked)
                                    <span class="badge text-bg-success"><i class="bi bi-house-heart me-1"></i>Marked</span>
                                    <div class="small text-muted">{{ \Illuminate\Support\Carbon::parse($senior->home_visit_at)->format('M d, Y') }}@if($senior->home_visit_by) · {{ $senior->home_visit_by }}@endif</div>
                                @endif
                                @if($ready)
                                    <form method="POST" action="{{ route('admin.head.home_visits.mark', $senior->id) }}" class="bp-noprint mt-1">
                                        @csrf
                                        <input type="hidden" name="on" value="{{ $senior->marked ? 0 : 1 }}">
                                        <button type="submit" class="btn btn-sm {{ $senior->marked ? 'btn-outline-secondary' : 'btn-success' }}">{{ $senior->marked ? 'Remove' : 'Mark for home visit' }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No senior reaches {{ \App\Services\HomeVisits::THRESHOLD }} points{{ $barangayId ? ' in this barangay' : '' }}. Fill in the walking condition in the records to get better suggestions.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
