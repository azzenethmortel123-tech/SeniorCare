@extends('admin.lgu.layout')

@section('title', 'Senior Masterlists')
@section('page_title', 'Received Masterlists')

@section('content')
    <p class="text-muted mb-3">Masterlists submitted by the OSCA Encoder, newest first.</p>
    

@include('partials.admin_todo')
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

    <section class="osca-stat-grid" aria-label="Submission summary">
        <div class="osca-stat tone-gold">
            <span class="osca-stat-icon"><i class="bi bi-hourglass-split"></i></span>
            <span>
                <span class="osca-stat-value d-block">{{ number_format($stats['submitted']) }}</span>
                <span class="osca-stat-label d-block">Not yet acknowledged</span>
                @if($stats['submitted'] > 0)<span class="osca-stat-hint">Needs review</span>@endif
            </span>
        </div>
        <div class="osca-stat tone-green">
            <span class="osca-stat-icon"><i class="bi bi-check2-circle"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($stats['acknowledged']) }}</span><span class="osca-stat-label d-block">Acknowledged</span></span>
        </div>
        <div class="osca-stat tone-red">
            <span class="osca-stat-icon"><i class="bi bi-arrow-counterclockwise"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($stats['returned']) }}</span><span class="osca-stat-label d-block">Returned</span></span>
        </div>
        <div class="osca-stat">
            <span class="osca-stat-icon"><i class="bi bi-calendar-check-fill"></i></span>
            <span>
                <span class="osca-stat-value d-block" style="font-size:1.05rem;">{{ $stats['latest']?->submitted_at->format('M d, Y') ?? 'None yet' }}</span>
                <span class="osca-stat-label d-block">Latest received</span>
            </span>
        </div>
    </section>

    @include('partials.masterlist.history', [
        'indexRoute' => 'admin.lgu.masterlists',
        'showRoute' => 'admin.lgu.masterlists.show',
        'downloadRoute' => 'admin.lgu.masterlists.download',
    ])
@endsection
