@extends('layouts.barangay')

@section('title', 'Announcements')
@section('page_title', 'Announcements')
@section('page_subtitle', 'OSCA announcements and community updates')

@section('content')
@php
    $statCards = [
        ['label' => 'Active', 'value' => $stats['total'] ?? 0, 'icon' => 'bi-megaphone-fill', 'color' => '#1B4A35', 'show' => null],
        ['label' => 'Upcoming', 'value' => $stats['upcoming'] ?? 0, 'icon' => 'bi-calendar-event-fill', 'color' => '#1B4A35', 'show' => 'upcoming'],
        ['label' => 'Today', 'value' => $stats['today'] ?? 0, 'icon' => 'bi-calendar-day-fill', 'color' => '#B7791F', 'show' => 'today'],
    ];
@endphp

<div class="row g-3 mb-3">
    @foreach($statCards as $card)
        <div class="col-6 col-md-4">
            <a href="{{ route('barangay.announcements', array_filter(['show' => $card['show'], 'q' => $query !== '' ? $query : null])) }}" class="head-stat-card head-stat-link {{ ($show ?? null) === $card['show'] ? 'is-current' : '' }}" title="Show {{ strtolower($card['label']) }}">
                <div class="head-stat-icon" style="--icon-color: {{ $card['color'] }}"><i class="bi {{ $card['icon'] }}"></i></div>
                <div><div class="head-stat-value">{{ $card['value'] }}</div><div class="head-stat-label">{{ $card['label'] }}</div></div>
            </a>
        </div>
    @endforeach
</div>

<div class="content-card announcement-panel">
    <div class="announcement-panel-head">
        <div>
            <h6><i class="bi bi-megaphone-fill"></i> Latest Announcements</h6>
            <p>View-only updates published by the OSCA office.</p>
        </div>
        <form method="GET" action="{{ route('barangay.announcements') }}" class="announcement-search">
            <label class="visually-hidden" for="announcementSearch">Search announcements</label>
            <i class="bi bi-search"></i>
            @if($show ?? null)<input type="hidden" name="show" value="{{ $show }}">@endif
            <input id="announcementSearch" type="search" name="q" value="{{ $query }}" placeholder="Search announcements">
            @if($query !== '')
                <a href="{{ route('barangay.announcements') }}" aria-label="Clear search"><i class="bi bi-x-lg"></i></a>
            @endif
        </form>
    </div>

    <div class="table-responsive">
        <table class="table custom-table align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th class="ps-3">Title</th>
                    <th>Purpose</th>
                    <th>Place</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Audience</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
        @forelse($announcements as $announcement)
            @php
                $date = $announcement->date ? \Carbon\Carbon::parse($announcement->date) : null;
                $audience = $announcement->audience ?? $announcement->target_audience ?? '';
                $audience = in_array($audience, ['', 'Panglahatan', 'General'], true) ? 'General Public' : $audience;
            @endphp
            <tr>
                <td><span class="fw-bold text-secondary">#{{ $announcement->id }}</span></td>
                <td class="ps-3 fw-bold announcement-title"><i class="bi bi-megaphone-fill me-2"></i>{{ $announcement->title ?: 'OSCA Announcement' }}</td>
                <td class="text-truncate" style="max-width:240px;">{{ $announcement->purpose ?: '—' }}</td>
                <td><i class="bi bi-geo-alt text-danger me-1"></i>{{ $announcement->place ?: '—' }}</td>
                <td class="small">{{ $date ? $date->format('M d, Y') : '—' }}</td>
                <td class="small">{{ $announcement->time ? \Carbon\Carbon::parse($announcement->time)->format('g:i A') : '—' }}</td>
                <td><span class="audience-badge">{{ $audience }}</span></td>
                <td class="text-center"><button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#announcementViewModal" data-title="{{ $announcement->title }}" data-purpose="{{ $announcement->purpose }}" data-place="{{ $announcement->place }}" data-date="{{ $date?->format('M d, Y') }}" data-time="{{ $announcement->time ? \Carbon\Carbon::parse($announcement->time)->format('g:i A') : '' }}" data-audience="{{ $audience }}"><i class="bi bi-eye"></i> View</button></td>
            </tr>
        @empty
            <tr><td colspan="8" class="announcement-empty"><i class="bi bi-megaphone"></i><strong>No announcements found</strong><span>{{ $query ? 'Try a different search term.' : 'No new announcements right now.' }}</span></td></tr>
        @endforelse
            </tbody>
        </table>
    </div>

    @if($announcements->hasPages())
        <div class="announcement-pagination">{{ $announcements->links() }}</div>
    @endif
</div>

<div class="modal fade" id="announcementViewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title fw-bold"><i class="bi bi-megaphone-fill text-success me-2"></i><span id="announcementViewTitle">Announcement</span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><p id="announcementViewPurpose" class="mb-3"></p><dl class="row small mb-0"><dt class="col-4">Place</dt><dd class="col-8" id="announcementViewPlace"></dd><dt class="col-4">Date</dt><dd class="col-8" id="announcementViewDate"></dd><dt class="col-4">Time</dt><dd class="col-8" id="announcementViewTime"></dd><dt class="col-4">Audience</dt><dd class="col-8" id="announcementViewAudience"></dd></dl></div>
    </div></div>
</div>
@endsection

@push('styles')
<style>
    .announcement-intro { display:flex; align-items:center; justify-content:space-between; gap:24px; background:linear-gradient(105deg,var(--os-forest, #17381a),#2b6735); color:#fff; padding:22px 26px; margin-bottom:16px; border-radius:4px; }
    .announcement-intro h1 { font-size:1.45rem; margin:5px 0 4px; font-weight:700; }
    .announcement-intro p { margin:0; color:rgba(255,255,255,.76); }
    .eyebrow { color:var(--os-success-soft, #d7f0da); font-size:.78rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
    .intro-mark { width:54px; height:54px; display:grid; place-items:center; border:1px solid rgba(255,255,255,.2); color:var(--os-amber, #f4d03f); font-size:1.45rem; }
    .announcement-stat { display:flex; align-items:center; justify-content:space-between; min-height:94px; padding:16px; background:#fff; border:1px solid var(--card-border); border-left:4px solid var(--primary); border-radius:4px; }
    .announcement-stat.blue { border-left-color:#3b82f6; }.announcement-stat.amber { border-left-color:var(--os-warning, #f59e0b); }
    .announcement-stat-label { color:var(--text-muted); font-size:.78rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; }
    .announcement-stat-value { color:var(--text-dark); font-size:1.6rem; font-weight:700; line-height:1.1; margin-top:5px; }
    .announcement-stat-icon { width:42px; height:42px; display:grid; place-items:center; border-radius:4px; background:var(--os-forest-soft, #edf7ee); color:var(--primary); font-size:1.2rem; }
    .announcement-stat.blue .announcement-stat-icon { background:var(--os-info-soft, #eff6ff); color:var(--os-info, #1d4ed8); }.announcement-stat.amber .announcement-stat-icon { background:var(--os-warning-soft, #fff7ed); color:var(--os-warning, #b45309); }
    .announcement-panel { overflow:hidden; }
    .announcement-panel-head { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:18px 20px; border-bottom:1px solid var(--card-border); }
    .announcement-panel-head h6 { margin:0; color:var(--text-dark); font-size:.95rem; font-weight:700; }.announcement-panel-head h6 i { color:var(--primary); margin-right:8px; }
    .announcement-panel-head p { margin:4px 0 0; color:var(--text-muted); font-size:.8rem; }
    .announcement-search { position:relative; width:min(280px,100%); }.announcement-search > i { position:absolute; left:11px; top:10px; color:var(--text-muted); }.announcement-search input { width:100%; padding:8px 34px; border:1px solid var(--os-border-strong, #cbd5e1); border-radius:3px; font-size:.82rem; }.announcement-search input:focus { outline:0; border-color:var(--primary); box-shadow:0 0 0 3px rgba(34,80,38,.1); }.announcement-search a { position:absolute; right:10px; top:9px; color:var(--text-muted); }
    .announcement-list { padding:0 20px; }.announcement-item { display:flex; gap:16px; padding:19px 0; border-bottom:1px solid var(--os-forest-soft, #edf1ee); }.announcement-item:last-child { border-bottom:0; }.announcement-date { width:48px; height:54px; flex:0 0 48px; display:flex; flex-direction:column; align-items:center; justify-content:center; background:var(--os-forest-soft, #edf4ee); color:var(--primary); border-radius:3px; }.announcement-date.today { background:var(--os-warning-soft, #fff7ed); color:var(--os-warning, #b45309); }.announcement-date strong { font-size:1.2rem; line-height:1; }.announcement-date span { font-size:.78rem; font-weight:700; text-transform:uppercase; margin-top:4px; }.announcement-date i { font-size:1.25rem; }
    .announcement-copy { min-width:0; flex:1; }.announcement-copy h3 { margin:0; font-size:.95rem; font-weight:700; color:var(--text-dark); }.announcement-copy p { margin:5px 0 8px; color:var(--text-muted); font-size:.84rem; line-height:1.5; }.announcement-meta { display:flex; flex-wrap:wrap; gap:12px; color:var(--os-text-2, #64748b); font-size:.75rem; }.announcement-meta span { display:inline-flex; align-items:center; gap:5px; }.announcement-meta i { color:var(--primary); }
    .announcement-status { padding:3px 7px; border:1px solid #dbe4dd; color:#38633e; background:var(--os-forest-soft, #f0f7f1); border-radius:3px; font-size:.78rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; }.announcement-status.today { color:var(--os-warning-ink, #a16207); background:var(--os-warning-soft, #fff7ed); border-color:var(--os-warning-soft, #fed7aa); }.announcement-status.published { color:var(--os-text-2, #64748b); background:var(--os-ivory-2, #f8fafc); border-color:var(--os-beige, #e2e8f0); }
    .announcement-empty { padding:52px 20px; text-align:center; color:var(--text-muted); }.announcement-empty i { display:block; color:var(--os-text-3, #a8b8aa); font-size:2rem; margin-bottom:10px; }.announcement-empty h3 { color:var(--text-dark); font-size:.95rem; margin:0 0 5px; }.announcement-empty p { margin:0; font-size:.82rem; }.announcement-pagination { padding:14px 20px; border-top:1px solid var(--card-border); }.announcement-pagination .pagination { margin:0; justify-content:flex-end; }.announcement-pagination .page-link { color:var(--primary); border-radius:3px; }
a.head-stat-card { color:inherit; text-decoration:none; }
    .head-stat-card { display:flex; align-items:center; gap:10px; min-height:68px; padding:10px 12px; border:1px solid var(--card-border); border-left:4px solid var(--primary); border-radius:2px; background:#fff; }.head-stat-icon { display:grid; place-items:center; width:34px; height:34px; flex:0 0 auto; border:1px solid var(--os-border-strong, #cbd5e1); border-radius:2px; background:var(--os-ivory, #f1f5f3); color:var(--icon-color); font-size:1rem; }.head-stat-value { color:var(--text-dark); font-size:1.2rem; font-weight:800; line-height:1; }.head-stat-label { margin-top:4px; color:var(--text-muted); font-size:.78rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; }.announcement-panel { padding:12px; }.announcement-panel .announcement-panel-head { padding:0 0 12px; border-bottom:0; }.announcement-title { color:var(--primary); }.audience-badge { display:inline-block; padding:3px 8px; border:1px solid var(--os-border-strong, #cbd5e1); background:var(--os-ivory-2, #f8fafc); color:var(--os-text-soft, #334155); border-radius:2px; font-size:.78rem; font-weight:600; }.announcement-empty { padding:55px 20px !important; }.announcement-empty strong,.announcement-empty span { display:block; }.announcement-empty strong { color:var(--text-dark); font-size:.95rem; }.announcement-empty span { font-size:.82rem; margin-top:4px; }
    @media (max-width: 767.98px) { .announcement-intro { padding:18px; }.intro-mark { display:none; }.announcement-panel-head { align-items:stretch; flex-direction:column; }.announcement-search { width:100%; }.announcement-list { padding:0 14px; }.announcement-item { gap:11px; }.announcement-meta { gap:7px; }.announcement-meta span { width:100%; } }
</style>
@endpush

@push('scripts')
<script>
    document.getElementById('announcementViewModal')?.addEventListener('show.bs.modal', event => {
        const button = event.relatedTarget;
        const fields = ['title', 'purpose', 'place', 'date', 'time', 'audience'];
        fields.forEach(field => { const target = document.getElementById(`announcementView${field.charAt(0).toUpperCase()}${field.slice(1)}`); if (target) target.textContent = button.dataset[field] || '—'; });
    });
</script>
@endpush
