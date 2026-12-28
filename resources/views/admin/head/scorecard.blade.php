@extends('admin.head.layout')

@section('title', 'Decision Support (DSS)')
@section('page_title', 'Decision Support (DSS)')
@section('page_subtitle', 'Barangay Scorecard: one ranking from five measures, and what to improve first')

@section('page_actions')
    <button class="btn btn-outline-secondary btn-sm bp-noprint" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print</button>
@endsection

@include('admin.head.partials.dss_page_styles')

@php
    $measures = \App\Services\BarangayScorecard::MEASURES;
    $tone = fn ($value) => $value === null ? '' : ($value >= 85 ? 'is-high' : ($value >= 70 ? 'is-mid' : 'is-low'));
@endphp

@push('styles')
<style>
    .sc-grade { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: .78rem; font-weight: 700; white-space: nowrap; }
    .sc-grade.tone-green { background: #e3f1e5; color: #1f5f2c; }
    .sc-grade.tone-gold { background: #fdf1d6; color: #8a5a00; }
    .sc-grade.tone-red { background: #fde2e1; color: #9b1c1c; }
    .sc-grade.tone-muted { background: #f1efe8; color: #64748b; }
    .sc-rank { font-weight: 800; color: var(--osca-green-900, #123d2a); }
    .sc-score { font-size: 1.05rem; font-weight: 800; }
    .sc-measures { margin: 0; padding-left: 1.1rem; }
    .sc-measures li { margin-bottom: 2px; }
    .sc-table th { white-space: normal !important; vertical-align: bottom; line-height: 1.2; }
    .sc-table td.sc-improve { min-width: 190px; }
    .sc-score-cell { white-space: nowrap; }
    .sc-score-cell .sc-grade { display: block; width: max-content; margin: 2px 0 0 auto; }
</style>
@endpush

@section('content')
    <div class="bp-noprint">@include('admin.head.partials.dss_tabs', ['active' => 'scorecard'])</div>
    <div class="bp-print-title">Barangay Scorecard, {{ now()->format('M d, Y') }}</div>

    <p class="bp-note"><i class="bi bi-info-circle me-1"></i>
        Each measure is 0 to 100. The score is the average of the measures that have data; "—" means no data yet and is left out, so no barangay loses points for it.
        85 and up is <strong>Good</strong>, 70 to 84 is <strong>Fair</strong>, below 70 <strong>Needs help</strong>.
    </p>
    <ul class="sc-measures bp-note mb-3">
        @foreach($measures as [$label, $what])
            <li><strong>{{ $label }}:</strong> {{ $what }}.</li>
        @endforeach
    </ul>

    <section class="bp-card">
        <h2>Ranking <small>best first</small></h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle sc-table">
                <thead>
                    <tr>
                        <th>#</th><th>Barangay</th><th class="num">Score</th>
                        @foreach($measures as [$label])<th class="num">{{ $label }}</th>@endforeach
                        <th>Improve first</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td class="sc-rank">{{ $row->rank }}</td>
                            <td>{{ $row->barangay }}</td>
                            <td class="num sc-score-cell"><span class="sc-score">{{ $row->score }}</span><span class="sc-grade tone-{{ $row->grade[1] }}">{{ $row->grade[0] }}</span></td>
                            @foreach(array_keys($measures) as $key)
                                @php $value = $row->values[$key]; $link = $value !== null ? \App\Services\BarangayScorecard::link($key, $row->barangay_id) : null; @endphp
                                <td class="num">
                                    @if($value === null)
                                        <span class="text-muted">—</span>
                                    @elseif($link)
                                        <a href="{{ $link }}" class="text-decoration-none"><span class="bp-pct {{ $tone($value) }}">{{ $value }}</span></a>
                                    @else
                                        <span class="bp-pct {{ $tone($value) }}">{{ $value }}</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="small sc-improve">
                                @if($row->weakest)
                                    @php $link = \App\Services\BarangayScorecard::link($row->weakest, $row->barangay_id); @endphp
                                    {{ $measures[$row->weakest][2] }}@if($link) <a class="bp-noprint" href="{{ $link }}">Open</a>@endif
                                @else
                                    <span class="text-muted">Nothing to fix</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ 4 + count($measures) }}" class="text-center text-muted py-3">No barangay data yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
