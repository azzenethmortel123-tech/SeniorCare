@extends('layouts.senior')

@section('title', __('What I Received'))
@section('page_title', __('What I Received'))
@section('page_subtitle', __('Pension, payouts, aid and services you have received'))
@section('page_actions')
    @if($items->isNotEmpty())
        <button type="button" class="sc-btn outline small sc-no-print" onclick="window.print()"><i class="bi bi-printer"></i> {{ __('Print') }}</button>
    @endif
@endsection

@php
    $svc = \App\Services\SeniorBenefitsReceived::class;
    $kindLabel = fn ($kind) => __($svc::kindLabel($kind));
    $middle = filled($senior->middle_name ?? null) ? ' ' . $senior->middle_name : '';
@endphp

@section('content')
    <style>
        .sc-benefit-list { margin: 0; padding: 0; list-style: none; }
        .sc-benefit-list > li { display: flex; gap: 12px; align-items: flex-start; padding: 12px 0; border-bottom: 1px solid var(--os-forest-soft); }
        .sc-benefit-list > li:last-child { border-bottom: 0; }
        .sc-benefit-date { flex: 0 0 64px; text-align: center; border-radius: 8px; background: var(--sc-green-soft); color: var(--sc-green); padding: 6px 4px; line-height: 1.15; }
        .sc-benefit-date b { display: block; font-size: 1.25rem; }
        .sc-benefit-date small { display: block; font-size: .75rem; font-weight: 600; text-transform: uppercase; }
        .sc-benefit-body { flex: 1 1 auto; min-width: 0; }
        .sc-benefit-body strong { display: block; color: var(--sc-ink); overflow-wrap: anywhere; }
        .sc-benefit-body span { display: block; color: var(--sc-muted); font-size: .9rem; }
        .sc-benefit-amount { flex: 0 0 auto; font-weight: 700; color: var(--sc-green-dark, #1d5b2a); white-space: nowrap; }
        .sc-year-filter { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
        .sc-year-filter a { padding: 6px 14px; border: 2px solid var(--sc-green); border-radius: 999px; color: var(--sc-green); font-weight: 600; text-decoration: none; }
        .sc-year-filter a.active { background: var(--sc-green); color: #fff; }
        .sc-benefit-sum { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
        .sc-benefit-sum > div { display: grid; grid-template-columns: 44px 1fr; grid-template-rows: auto auto; column-gap: 12px; align-items: center; padding: 14px 16px; border: 1px solid var(--sc-line); border-radius: var(--sc-radius); background: #fff; box-shadow: var(--sc-shadow); }
        .sc-benefit-sum i { grid-row: span 2; display: grid; width: 44px; height: 44px; place-items: center; border-radius: 8px; background: var(--sc-green-soft); color: var(--sc-green); font-size: 1.25rem; }
        .sc-benefit-sum span { color: var(--sc-muted); font-size: .88rem; line-height: 1.3; }
        .sc-benefit-sum strong { color: var(--sc-ink); font-size: 1.2rem; }
        .sc-benefit-sum > div:nth-child(2) i { background: var(--sc-gold-soft); color: var(--sc-gold-dark); }
        .sc-benefit-sum > div:nth-child(3) i { background: var(--sc-teal-soft); color: var(--sc-teal); }
        @media (max-width: 700px) {
            .sc-benefit-sum { grid-template-columns: 1fr 1fr; gap: 10px; }
            .sc-benefit-sum > .is-main { grid-column: span 2; }
            .sc-benefit-sum > div:not(.is-main) { grid-template-columns: 1fr; padding: 12px; }
            .sc-benefit-sum > div:not(.is-main) i { grid-row: auto; width: 36px; height: 36px; font-size: 1.05rem; margin-bottom: 6px; }
            .sc-benefit-sum strong { font-size: 1.1rem; }
        }
        .sc-print-head { display: none; }
        @media print {
            .sc-sidebar, .sc-topbar, .sc-bottomnav, .sc-drawer-backdrop, .sc-no-print, .sc-year-filter, .sc-page-actions, footer { display: none !important; }
            .sc-print-head { display: block; margin-bottom: 12px; }
            .sc-card { box-shadow: none !important; border: 1px solid #ccc; }
            .sc-benefit-sum { grid-template-columns: repeat(3, 1fr); }
            .sc-benefit-sum > .is-main { grid-column: auto; }
            .senior-assistant-widget, .sc-fab { display: none !important; }
            .sc-main { margin-left: 0 !important; padding-bottom: 0 !important; }
        }
    </style>

    <div class="sc-print-head">
        <strong>{{ $senior->first_name }}{{ $middle }} {{ $senior->last_name }}</strong>
        @if(filled($senior->osca_id_no ?? null)) · OSCA ID {{ $senior->osca_id_no }} @endif
        <div>{{ __('Printed on :date', ['date' => now()->translatedFormat('F j, Y')]) }}@if($year) · {{ __('Year') }} {{ $year }} @endif</div>
    </div>

    <div class="sc-benefit-sum">
        <div class="is-main"><i class="bi bi-cash-stack" aria-hidden="true"></i><span>{{ __('Total cash received') }}</span><strong>₱{{ number_format($summary['cash_total'], 2) }}</strong></div>
        <div><i class="bi bi-calendar-check" aria-hidden="true"></i><span>{{ __('Received this year (:year)', ['year' => now()->year]) }}</span><strong>₱{{ number_format($summary['cash_this_year'], 2) }}</strong></div>
        <div><i class="bi bi-gift" aria-hidden="true"></i><span>{{ __('Items received') }}</span><strong>{{ $summary['count'] }}</strong></div>
    </div>

    <section class="sc-card">
        <div class="sc-card-head">
            <h2><i class="bi bi-list-check"></i> {{ __('List of what I received') }}</h2>
            <p>{{ __('Newest first. Only what was claimed or completed is listed.') }}</p>
        </div>

        @if(count($years) > 1)
            <nav class="sc-year-filter" aria-label="{{ __('Year') }}">
                <a href="{{ route('senior.benefits') }}" class="{{ $year ? '' : 'active' }}" @unless($year) aria-current="page" @endunless>{{ __('All years') }}</a>
                @foreach($years as $y)
                    <a href="{{ route('senior.benefits', ['year' => $y]) }}" class="{{ $year === $y ? 'active' : '' }}" @if($year === $y) aria-current="page" @endif>{{ $y }}</a>
                @endforeach
            </nav>
        @endif

        @if($items->isNotEmpty())
            @if($year)
                <p class="sc-help">{{ __('In :year: :count items, ₱:amount in cash.', ['year' => $year, 'count' => $shown['count'], 'amount' => number_format($shown['cash_total'], 2)]) }}</p>
            @endif
            <ul class="sc-benefit-list">
                @foreach($items as $item)
                    @php $date = \Carbon\Carbon::parse($item['date']); @endphp
                    <li>
                        <div class="sc-benefit-date"><small>{{ $date->translatedFormat('M') }}</small><b>{{ $date->format('j') }}</b><small>{{ $date->format('Y') }}</small></div>
                        <div class="sc-benefit-body">
                            <strong>{{ $item['title'] }}</strong>
                            <span><i class="bi {{ $svc::kindIcon($item['kind']) }}" aria-hidden="true"></i> {{ $kindLabel($item['kind']) }}@if($item['late']) · {{ __('claimed late') }}@endif</span>
                            @if($item['representative'])<span>{{ __('Claimed by :name for you', ['name' => $item['representative']]) }}</span>@endif
                        </div>
                        @if($item['amount'] !== null)<div class="sc-benefit-amount">₱{{ number_format($item['amount'], 2) }}</div>@endif
                    </li>
                @endforeach
            </ul>
        @else
            @include('senior.partials.empty', ['card' => false, 'icon' => 'bi-gift', 'title' => __('Nothing received yet.'), 'text' => __('Claimed pension, payouts, aid and completed services will show here.')])
        @endif
    </section>

    <p class="sc-help sc-no-print">{{ __('If something you received is missing or wrong, message OSCA in Messages.') }}</p>
@endsection
