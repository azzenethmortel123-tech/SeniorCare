@extends('layouts.barangay')
@section('title', 'Events')
@section('page_title', 'Events')
@section('page_subtitle', 'Barangay events and attendance')

@section('content')
@php($eventItems = $events ?? collect())
<div class="row g-3 mb-3">
    @foreach([
        ['label' => 'Recent Events', 'value' => $stats['total'] ?? 0, 'icon' => 'bi-calendar-event-fill', 'color' => '#1B4A35', 'show' => null],
        ['label' => 'Upcoming', 'value' => $stats['upcoming'] ?? 0, 'icon' => 'bi-hourglass-split', 'color' => '#1B4A35', 'show' => 'upcoming'],
        ['label' => 'Today', 'value' => $stats['today'] ?? 0, 'icon' => 'bi-calendar-day-fill', 'color' => '#B7791F', 'show' => 'today'],
        ['label' => 'Archived', 'value' => $stats['archived'] ?? 0, 'icon' => 'bi-archive-fill', 'color' => '#64748b', 'show' => 'archived'],
    ] as $stat)
        <div class="col-6 col-md-3">
            <a href="{{ route('barangay.events', array_filter(['show' => $stat['show'], 'q' => $query ?: null])) }}" class="head-stat-card head-stat-link {{ ($show ?? null) === $stat['show'] ? 'is-current' : '' }}" title="Show {{ strtolower($stat['label']) }}">
                <div class="head-stat-icon" style="--icon-color: {{ $stat['color'] }}"><i class="bi {{ $stat['icon'] }}"></i></div>
                <div><div class="head-stat-value">{{ $stat['value'] }}</div><div class="head-stat-label">{{ $stat['label'] }}</div></div>
            </a>
        </div>
    @endforeach
</div>

<div class="content-card event-panel head-table-card">
    <div class="event-panel-head mb-3">
        <div>
            <h6><i class="bi bi-calendar-event-fill"></i> Scheduled Events</h6>
            <p>View-only schedule and attendance tracking for {{ $barangayName ?? 'your barangay' }}.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="event-count">{{ $eventItems->count() }} event{{ $eventItems->count() === 1 ? '' : 's' }}</span>
            <form method="GET" action="{{ route('barangay.events') }}" class="d-flex gap-2">
                @if($show ?? null)<input type="hidden" name="show" value="{{ $show }}">@endif
                <input type="search" name="q" value="{{ $query ?? '' }}" class="form-control form-control-sm" placeholder="Search events" aria-label="Search events">
                <button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="Search events"><i class="bi bi-search"></i></button>
            </form>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table custom-table align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Event Title</th>
                    <th>Date</th>
                    <th>Audience</th>
                    <th>Barangay Coverage</th>
                    <th class="text-end pe-4">Attendance</th>
                </tr>
            </thead>
            <tbody>
                @forelse($eventItems as $event)
                    <tr>
                        <td><span class="fw-bold text-secondary">#{{ $event->id }}</span></td>
                        <td class="fw-semibold">{{ $event->title }}</td>
                        <td class="small text-muted">{{ isset($event->date) ? \Carbon\Carbon::parse($event->date)->format('M d, Y') : '—' }}</td>
                        <td><span class="event-audience">{{ $event->target_audience ?? 'N/A' }}</span></td>
                        <td>{{ $event->barangay_coverage ?: 'All barangays' }}</td>
                        <td class="text-end pe-4">
                            <a href="{{ route('barangay.events.attendance', $event->id) }}" class="btn event-action btn-sm">
                                <i class="bi bi-clipboard-check-fill me-1"></i> View attendance
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">@include('partials.empty_state', ['icon' => 'bi-calendar-x', 'title' => 'No events found', 'text' => 'No events scheduled right now.'])</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('styles')
<style>
    .event-intro { display:flex; align-items:center; justify-content:space-between; gap:24px; background:linear-gradient(105deg,var(--os-forest, #17381a),#2b6735); color:#fff; padding:22px 26px; margin-bottom:16px; border-radius:4px; }
    .event-intro h1 { font-size:1.45rem; margin:5px 0 4px; font-weight:700; }.event-intro p { margin:0; color:rgba(255,255,255,.76); }.event-eyebrow { color:var(--os-success-soft, #d7f0da); font-size:.78rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }.event-intro-mark { width:54px; height:54px; display:grid; place-items:center; border:1px solid rgba(255,255,255,.2); color:var(--os-amber, #f4d03f); font-size:1.45rem; }
    .event-panel { overflow:hidden; }.event-panel-head { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:18px 20px; border-bottom:1px solid var(--card-border); }.event-panel-head h6 { margin:0; color:var(--text-dark); font-size:.95rem; font-weight:700; }.event-panel-head h6 i { color:var(--primary); margin-right:8px; }.event-panel-head p { margin:4px 0 0; color:var(--text-muted); font-size:.8rem; }.event-count { padding:5px 9px; background:var(--os-forest-soft, #edf4ee); color:var(--primary); border:1px solid #dbe8dc; border-radius:3px; font-size:.78rem; font-weight:700; }
    .event-audience { display:inline-block; padding:4px 8px; background:var(--os-forest-soft, #edf4ee); color:var(--os-forest, #17381a); border-radius:3px; font-size:.75rem; font-weight:600; }.event-action { background:var(--os-forest-soft, #edf4ee); color:var(--os-forest, #17381a); font-weight:600; }.event-action:hover { background:#dcebdd; color:var(--os-forest, #17381a); }.event-empty { padding:55px 20px !important; text-align:center; color:var(--text-muted); }.event-empty i,.event-empty strong,.event-empty span { display:block; }.event-empty i { color:var(--os-text-3, #a8b8aa); font-size:2rem; margin-bottom:10px; }.event-empty strong { color:var(--text-dark); font-size:.95rem; }.event-empty span { font-size:.82rem; margin-top:4px; }
a.head-stat-card { color:inherit; text-decoration:none; }
    .head-stat-card { display:flex; align-items:center; gap:10px; min-height:68px; padding:10px 12px; border:1px solid var(--card-border); border-left:4px solid var(--primary); border-radius:2px; background:#fff; }.head-stat-icon { display:grid; place-items:center; width:34px; height:34px; flex:0 0 auto; border:1px solid var(--os-border-strong, #cbd5e1); border-radius:2px; background:var(--os-ivory, #f1f5f3); color:var(--icon-color); font-size:1rem; }.head-stat-value { color:var(--text-dark); font-size:1.2rem; font-weight:800; line-height:1; }.head-stat-label { margin-top:4px; color:var(--text-muted); font-size:.78rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; }.head-table-card { padding:12px; }.head-table-card .event-panel-head { padding:0 0 12px; border-bottom:0; }
    @media (max-width:767.98px) { .event-intro { padding:18px; }.event-intro-mark { display:none; }.event-panel-head { align-items:stretch; flex-direction:column; }.event-count { align-self:flex-start; }.event-action { white-space:nowrap; } }
</style>
@endpush
