@extends('admin.head.layout')

@section('title', 'Decision Support (DSS)')
@section('page_title', 'Decision Support (DSS)')
@section('page_subtitle', 'Data Completeness: which senior details are still missing, per barangay')

@section('page_actions')
    <button class="btn btn-outline-secondary btn-sm bp-noprint" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print</button>
@endsection

@include('admin.head.partials.dss_page_styles')
@push('styles')
<style>
    /* Many detail columns: let the headers wrap and center the percentages so the table fits the page. */
    .bp-card .dc-table th.num { white-space: normal; min-width: 5.5em; max-width: 8em; text-align: center; vertical-align: bottom; line-height: 1.25; }
    .bp-card .dc-table th { vertical-align: bottom; }
    .bp-card .dc-table td.num { text-align: center; }
</style>
@endpush

@php
    $fields = $summary['fields'];
    $pct = fn ($part, $whole) => $whole ? (int) round($part / $whole * 100) : 0;
    $tone = fn ($value) => $value >= 90 ? 'is-high' : ($value >= 60 ? 'is-mid' : 'is-low');
    $total = $summary['total'];
@endphp

@section('content')
    <div class="bp-noprint">@include('admin.head.partials.dss_tabs', ['active' => 'completeness'])</div>
    <div class="bp-print-title">Data Completeness of Senior Records, {{ now()->format('M d, Y') }}</div>

    <p class="bp-note"><i class="bi bi-info-circle me-1"></i> Living, active seniors in the masterlist. The DSS ranking, the incentive brackets and the SMS notices use these details, so a missing one can leave a senior ranked wrongly, left out, or never texted. Choose a barangay to see who is missing what.</p>

    @if(!$total['members'])
        @include('partials.empty_state', ['icon' => 'bi-clipboard-check', 'boxed' => true, 'title' => 'No seniors yet', 'text' => 'Approved seniors will be counted here.'])
    @else
        <section class="osca-stat-grid" aria-label="Completeness summary">
            <div class="osca-stat tone-green">
                <span class="osca-stat-icon"><i class="bi bi-clipboard-check"></i></span>
                <span><span class="osca-stat-value d-block">{{ $pct($total['complete'], $total['members']) }}%</span><span class="osca-stat-label d-block">Fully complete records</span><span class="osca-stat-hint">{{ number_format($total['complete']) }} of {{ number_format($total['members']) }}</span></span>
            </div>
            @foreach(array_slice(array_keys($fields), 0, 3) as $key)
                <div class="osca-stat {{ ['tone-gold', 'tone-teal', 'tone-slate'][$loop->index] }}">
                    <span class="osca-stat-icon"><i class="bi {{ ['bi-phone', 'bi-calendar-date', 'bi-person-vcard'][$loop->index] }}"></i></span>
                    <span><span class="osca-stat-value d-block">{{ number_format($total['members'] - $total['have'][$key]) }}</span><span class="osca-stat-label d-block">{{ $fields[$key][0] }} missing</span><span class="osca-stat-hint">{{ $fields[$key][1] }}</span></span>
                </div>
            @endforeach
        </section>

        <section class="bp-card">
            <h2>By Barangay <small>share of seniors who have each detail</small></h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle dc-table">
                    <thead>
                        <tr>
                            <th>Barangay</th>
                            <th class="num">Seniors</th>
                            @foreach($fields as $key => [$label, $why])<th class="num" title="{{ $why }}">{{ $label }}</th>@endforeach
                            <th class="num">Fully complete</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($summary['rows'] as $name => $row)
                            <tr @class(['table-active' => $barangayId && $barangayId === (int) $row['barangay_id']])>
                                <td>@if($row['barangay_id'])<a href="{{ route('admin.head.data_completeness', ['barangay' => $row['barangay_id']]) }}#missing">{{ $name }}</a>@else{{ $name }}@endif</td>
                                <td class="num">{{ number_format($row['members']) }}</td>
                                @foreach(array_keys($fields) as $key)
                                    @php $value = $pct($row['have'][$key], $row['members']); @endphp
                                    <td class="num"><span class="bp-pct {{ $tone($value) }}">{{ $value }}%</span></td>
                                @endforeach
                                @php $value = $pct($row['complete'], $row['members']); @endphp
                                <td class="num"><span class="bp-pct {{ $tone($value) }}">{{ $value }}%</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                    @if(count($summary['rows']) > 1)
                        <tfoot>
                            <tr>
                                <td>All barangays</td>
                                <td class="num">{{ number_format($total['members']) }}</td>
                                @foreach(array_keys($fields) as $key)<td class="num">{{ $pct($total['have'][$key], $total['members']) }}%</td>@endforeach
                                <td class="num">{{ $pct($total['complete'], $total['members']) }}%</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </section>

        @if($barangay)
            <section class="bp-card" id="missing">
                <h2>{{ $barangay }} <small>{{ number_format($incomplete->count()) }} senior(s) with missing details, most missing first</small></h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Senior</th><th>Missing</th><th class="bp-noprint"></th></tr></thead>
                        <tbody>
                            @forelse($incomplete->take(300) as $senior)
                                <tr>
                                    <td>{{ $senior->last_name }}, {{ $senior->first_name }}</td>
                                    <td>@foreach($senior->missing as $key)<span class="bp-tag">{{ $fields[$key][0] }}</span>@endforeach</td>
                                    <td class="text-end bp-noprint"><a href="{{ route('admin.seniors.show', $senior->id) }}" class="btn btn-sm btn-outline-success">View</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">Every record in this barangay is complete.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($incomplete->count() > 300)<p class="bp-note px-3 pb-2 mb-0">Showing the first 300.</p>@endif
            </section>
            <p class="bp-note">The Barangay Admin and the Encoder can fill in the missing details in the senior's record. The senior's profile also lists what to ask under "Follow up with the senior".</p>
        @endif
    @endif
@endsection
