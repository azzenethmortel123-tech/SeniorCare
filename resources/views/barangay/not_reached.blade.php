@extends('layouts.barangay')

@section('title', 'Not Yet Reached')
@section('page_title', 'Not Yet Reached')
@section('page_subtitle', 'Seniors of Barangay ' . $barangayName . ' not served in the last ' . \App\Services\NotYetReached::MONTHS . ' months')

@section('page_actions')
    <button class="btn btn-outline-secondary btn-sm bp-noprint" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print the list</button>
@endsection

@include('admin.head.partials.dss_page_styles')

@section('content')
    <div class="bp-print-title">Seniors Not Yet Reached — Barangay {{ $barangayName }}, {{ now()->format('M d, Y') }}</div>

    <p class="bp-note"><i class="bi bi-info-circle me-1"></i>
        These approved seniors had no service or incentive application and no pension or allowance claimed in the last {{ \App\Services\NotYetReached::MONTHS }} months.
        Those at the top are the hardest to reach on their own (no phone, no account, very old, PWD, trouble walking). Visit or call them first,
        ask what they need, and press <strong>Apply</strong> to send a service or an open incentive for them.
    </p>

    <section class="osca-stat-grid" aria-label="Reach summary">
        <div class="osca-stat tone-gold">
            <span class="osca-stat-icon"><i class="bi bi-person-exclamation"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($list->count()) }}</span><span class="osca-stat-label d-block">Not yet reached</span></span>
        </div>
        <div class="osca-stat tone-red">
            <span class="osca-stat-icon"><i class="bi bi-telephone-x"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($list->where('has_phone', false)->count()) }}</span><span class="osca-stat-label d-block">No phone number: visit in person</span></span>
        </div>
        <div class="osca-stat tone-teal">
            <span class="osca-stat-icon"><i class="bi bi-person-x"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($list->where('has_account', false)->count()) }}</span><span class="osca-stat-label d-block">No online account</span></span>
        </div>
    </section>

    <section class="bp-card">
        <h2>Seniors <small>hardest to reach first</small></h2>
        @include('partials.not_reached_table', ['rows' => $list, 'showBarangay' => false, 'applyRoute' => 'barangay.seniors.apply'])
    </section>
@endsection
