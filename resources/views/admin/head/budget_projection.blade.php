@extends('admin.head.layout')

@section('title', 'Decision Support (DSS)')
@section('page_title', 'Decision Support (DSS)')
@section('page_subtitle', 'Budget Projection: seniors reaching an age-incentive milestone and the amount each program will need')

@section('page_actions')
    <form method="GET" action="{{ route('admin.head.budget_projection') }}" class="d-flex gap-2 bp-noprint">
        <select name="year" class="form-select form-select-sm" aria-label="Year" onchange="this.form.submit()">
            @foreach($years as $option)
                <option value="{{ $option }}" @selected($projection['year'] === $option)>{{ $option }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-secondary btn-sm" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print</button>
    </form>
@endsection

@push('styles')
<style>
    .bp-card { margin-bottom: 14px; border: 1px solid var(--osca-border, #dfe5dc); border-radius: var(--osca-radius, 12px); background: #fff; box-shadow: var(--osca-shadow, none); }
    .bp-card > h2 { margin: 0; padding: 12px 16px; border-bottom: 1px solid var(--osca-border, #dfe5dc); font-size: 1rem; font-weight: 700; }
    .bp-card > h2 small { margin-left: 6px; color: var(--os-text-2, #64748b); font-weight: 400; font-size: .85rem; }
    .bp-card .table { margin: 0; }
    .bp-card .table th { font-size: .8rem; white-space: nowrap; }
    .bp-card .table td.num, .bp-card .table th.num { text-align: right; white-space: nowrap; }
    .bp-card .table tfoot td { font-weight: 700; }
    .bp-note { color: var(--os-text-2, #64748b); font-size: .85rem; }
    .bp-print-title { display: none; }
    @media print {
        .bp-noprint, .sidebar-panel, .osca-module-tabs, nav { display: none !important; }
        .bp-print-title { display: block; margin-bottom: 8px; font-size: 1.1rem; font-weight: 700; }
        .bp-card { box-shadow: none; break-inside: avoid; }
    }
</style>
@endpush

@php
    $peso = fn ($value) => '₱' . number_format($value, 2);
    $programs = $projection['programs'];
@endphp

@section('content')
    <div class="bp-noprint">@include('admin.head.partials.dss_tabs', ['active' => 'budget'])</div>
    <div class="bp-print-title">Age Incentive Budget Projection for {{ $projection['year'] }}</div>

    <p class="bp-note"><i class="bi bi-info-circle me-1"></i> Counts living, active seniors in the masterlist who turn a milestone age in {{ $projection['year'] }}, using the brackets and amounts in the service setup. Seniors who are not yet registered, late claims and the DSWD Social Pension are not included.</p>

    @if(!$programs)
        @include('partials.empty_state', ['icon' => 'bi-cash-stack', 'boxed' => true, 'title' => 'No active age incentive', 'text' => 'Set up the age incentives in Service Applications first.'])
    @else
        <section class="osca-stat-grid" aria-label="Projection summary">
            <div class="osca-stat tone-green">
                <span class="osca-stat-icon"><i class="bi bi-cash-stack"></i></span>
                <span><span class="osca-stat-value d-block">{{ $peso($projection['amount']) }}</span><span class="osca-stat-label d-block">Total needed in {{ $projection['year'] }}</span><span class="osca-stat-hint">{{ number_format($projection['count']) }} grant(s)</span></span>
            </div>
            @foreach($programs as $program)
                <div class="osca-stat {{ ['tone-gold', 'tone-teal', 'tone-slate'][$loop->index % 3] }}">
                    <span class="osca-stat-icon"><i class="bi bi-gift"></i></span>
                    <span><span class="osca-stat-value d-block">{{ $peso($program['amount']) }}</span><span class="osca-stat-label d-block">{{ $program['label'] }}</span><span class="osca-stat-hint">{{ number_format($program['count']) }} senior(s) · {{ $program['agency'] }}</span></span>
                </div>
            @endforeach
        </section>

        @if($projection['no_birthdate'])
            <div class="alert alert-warning py-2"><i class="bi bi-exclamation-triangle me-1"></i> {{ number_format($projection['no_birthdate']) }} senior(s) have no birthdate and are not counted. Add their birthdate in the masterlist.</div>
        @endif

        <section class="bp-card">
            <h2>By Barangay <small>number of grants and amount</small></h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th>Barangay</th>
                            @foreach($programs as $program)<th class="num">{{ $program['label'] }}</th>@endforeach
                            <th class="num">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($projection['barangays'] as $name => $row)
                            <tr>
                                <td>{{ $name }}</td>
                                @foreach($programs as $key => $program)
                                    <td class="num">@if(isset($row[$key])){{ $row[$key]['count'] }} · {{ $peso($row[$key]['amount']) }}@else — @endif</td>
                                @endforeach
                                <td class="num">{{ $peso(collect($row)->sum('amount')) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($programs) + 2 }}" class="text-center text-muted py-3">No senior reaches a milestone age in {{ $projection['year'] }}.</td></tr>
                        @endforelse
                    </tbody>
                    @if($projection['barangays'])
                        <tfoot>
                            <tr>
                                <td>Total</td>
                                @foreach($programs as $program)<td class="num">{{ $program['count'] }} · {{ $peso($program['amount']) }}</td>@endforeach
                                <td class="num">{{ $peso($projection['amount']) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </section>

        @foreach($programs as $program)
            <section class="bp-card">
                <h2>{{ $program['label'] }} <small>{{ $program['agency'] }}, by age</small></h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Turning</th><th class="num">Amount each</th><th class="num">Seniors</th><th class="num">Total</th></tr></thead>
                        <tbody>
                            @forelse($program['milestones'] as $age => $milestone)
                                <tr><td>{{ $age }}@if($milestone['label'] !== (string) $age) <span class="text-muted small">({{ $milestone['label'] }} bracket)</span>@endif</td><td class="num">{{ $peso($milestone['each']) }}</td><td class="num">{{ number_format($milestone['count']) }}</td><td class="num">{{ $peso($milestone['amount']) }}</td></tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">No senior reaches an age of this program in {{ $projection['year'] }}.</td></tr>
                            @endforelse
                        </tbody>
                        @if($program['milestones'])
                            <tfoot><tr><td colspan="2">Total</td><td class="num">{{ number_format($program['count']) }}</td><td class="num">{{ $peso($program['amount']) }}</td></tr></tfoot>
                        @endif
                    </table>
                </div>
            </section>
        @endforeach

        <p class="bp-note">Based on {{ number_format($projection['seniors']) }} senior(s) in the masterlist as of {{ now()->format('M d, Y') }}. The brackets and amounts are set in <a href="{{ route('admin.head.services') }}">Service Applications</a>, under the service setup.</p>
    @endif
@endsection
