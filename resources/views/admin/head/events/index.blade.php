@extends('admin.head.layout')

@section('title', 'Events Management')

@section('page_title', 'Events Management')

@section('page_subtitle', 'Plan events and track attendance')

@section('body_class', 'events-page')

@push('styles')
<style>
</style>
<link rel="stylesheet" href="{{ asset('assets/css/pages/shared-4.css') }}?v=1">
<style>

</style>
<link rel="stylesheet" href="{{ asset('assets/css/pages/shared-6.css') }}?v=1">
<style>

        /* Table Card & Structure */
</style>
<link rel="stylesheet" href="{{ asset('assets/css/pages/shared-3.css') }}?v=1">
<style>

        /* Buttons consistent with dashboard */
</style>
<link rel="stylesheet" href="{{ asset('assets/css/pages/shared-5.css') }}?v=1">
<style>

        .badge {
            border-radius: 3px;
            font-weight: 600;
        }

        .preview-modal .modal-dialog { max-width: 800px; }
        .preview-modal .modal-content { border: 0; border-radius: 4px; overflow: hidden; }
        .preview-frame { display: block; width: 100%; height: min(72vh, 640px); border: 0; }

        .events-page .filter-container { padding: 12px; margin-bottom: 12px; }
        .events-page .table-card { padding: 12px; }
        .events-page .custom-table { font-size: 0.8rem; }
        .events-page .custom-table th { padding: 7px 8px; }
        .events-page .custom-table td { padding: 6px 8px; }
        .events-page .badge { border-radius: 2px; font-size: .78rem; font-weight: 600; }
        .events-page .action-btn { padding: 3px 7px; font-size: .78rem; }
        .events-page .stat-mini-card {
            display: flex;
            align-items: center;
            gap: 0;
            min-height: 68px;
            padding: 10px 12px;
            border: 1px solid var(--card-border);
            border-left: 4px solid var(--primary-green);
            border-radius: 2px;
            background: #fff;
            color: inherit;
            text-decoration: none;
            transition: box-shadow .15s ease, transform .15s ease;
        }
        .events-page a.stat-mini-card:hover {
            color: inherit;
            box-shadow: 0 4px 12px rgba(15, 23, 42, .12);
            transform: translateY(-1px);
        }
        .events-page a.stat-mini-card:focus-visible {
            outline: 3px solid rgba(37, 99, 235, .45);
            outline-offset: 2px;
        }
        .events-page .stat-mini-icon {
            display: grid;
            place-items: center;
            width: 34px;
            height: 34px;
            flex: 0 0 auto;
            border: 1px solid var(--os-border-strong, #cbd5e1);
            border-radius: 2px;
            background: var(--os-ivory, #f1f5f3) !important;
            color: var(--primary-green) !important;
            font-size: 1rem;
        }
        .events-page .stat-mini-value { color: var(--text-dark); font-size: 1.2rem; font-weight: 800; line-height: 1; }
        .events-page .stat-mini-label { margin-top: 4px; color: var(--text-muted); font-size: .78rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .events-page .audience-badge { border-color: var(--os-border-strong, #cbd5e1) !important; background: var(--os-ivory-2, #f8fafc) !important; color: var(--os-text-soft, #334155) !important; border-radius: 2px; }

        @media (max-width: 991px) {
            .sidebar-panel { margin-left: calc(-1 * var(--sidebar-width)); }
            .sidebar-panel.show { margin-left: 0; }
            .main-workspace { margin-left: 0; }
            .dashboard-container { padding: 15px; }
            .workspace-banner { padding: 12px 15px; }
        }
    </style>
@include('partials.dash_styles')
@endpush

@section('content')

            @if($errors->any())
                <div class="alert alert-danger py-2 mb-3">{{ $errors->first() }}</div>
            @endif

            <!-- Stat Summary Strip -->
            <div class="dh-stats is-three">
                <a href="{{ route('admin.head.events', ['period' => 'incoming']) }}" class="dh-stat is-dark" aria-label="Show incoming events">
                    <span>Incoming</span>
                    <strong>{{ $stats['upcoming'] }}</strong>
                    <small>Approved events scheduled ahead</small>
                </a>
                <a href="{{ route('admin.head.events', ['period' => 'today']) }}" class="dh-stat" aria-label="Show today's events">
                    <span>Today</span>
                    <strong>{{ $stats['today'] }}</strong>
                    <small>Approved events scheduled today</small>
                </a>
                <a href="{{ route('admin.head.events', ['archived' => 1]) }}" class="dh-stat" aria-label="Show archived events">
                    <span>Archived</span>
                    <strong>{{ $stats['archived'] ?? 0 }}</strong>
                    <small>Archived events</small>
                </a>
            </div>

            {{-- Auto-filter --}}
            <div class="filter-container">
                <form method="GET" action="{{ route('admin.head.events') }}" id="filterForm" data-live-filter>
                    @if($showArchived ?? false)
                        <input type="hidden" name="archived" value="1">
                    @endif
                    @if(!empty($filters['period']))
                        <input type="hidden" name="period" value="{{ $filters['period'] }}">
                    @endif
                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="filter-label">Search Title</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                <input type="text" name="title" id="filterTitle" value="{{ request('title') }}"
                                       class="form-control bg-light border-start-0 ps-0"
                                       placeholder="Event title..." autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="filter-label">Target Audience</label>
                            <select name="target_audience" class="form-select bg-light auto-filter">
                                <option value="">All Audiences</option>
                                <option value="Officers" {{ request('target_audience') == 'Officers' ? 'selected' : '' }}>Officers</option>
                                <option value="Seniors" {{ request('target_audience') == 'Seniors' ? 'selected' : '' }}>Seniors</option>
                                <option value="Panglahatan" {{ request('target_audience') == 'Panglahatan' ? 'selected' : '' }}>Panglahatan</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="filter-label">Date of Event</label>
                            <input type="date" name="date" value="{{ request('date') }}"
                                   class="form-control bg-light auto-filter">
                        </div>
                        <div class="col-md-3">
                            @if(request()->hasAny(['title','target_audience','date','period']))
                                <a href="{{ route('admin.head.events') }}" class="btn btn-outline-secondary w-100 fw-semibold">
                                    <i class="bi bi-arrow-clockwise me-1"></i> Clear
                                </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
            <div class="table-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold m-0">
                            {{ ($showArchived ?? false) ? 'Archived Events' : (($filters['period'] ?? '') === 'incoming' ? 'Incoming Events' : (($filters['period'] ?? '') === 'today' ? "Today's Events" : 'Scheduled Events')) }}
                        </h6>
                        <small class="text-muted">{{ ($showArchived ?? false) ? 'Past events' : 'Scheduled events' }}</small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a href="{{ route('admin.head.events.create') }}" class="btn btn-success btn-sm fw-bold">
                            <i class="bi bi-calendar-plus me-1"></i> Add Program / Event
                        </a>
                        <span class="text-muted small">{{ method_exists($events, 'total') ? $events->total() : count($events) }} record(s)</span>
                    </div>
                </div>
                @include('partials.reject_reason_dialog')
                @include('partials.bulk_actions', [
                        'formId' => 'bulkEventsForm',
                        'action' => route('admin.head.content.bulk_review', 'events'),
                        'noun' => 'event',
                        'hint' => 'Only items awaiting review have a checkbox.',
                        'actions' => [
                            ['name' => 'decision', 'value' => 'approve', 'label' => 'Approve all', 'icon' => 'bi-check2-all', 'class' => 'btn-success', 'confirm' => 'Approve and publish all selected events. Covered seniors will receive an email.', 'tone' => 'success'],
                            ['name' => 'decision', 'value' => 'reject', 'label' => 'Reject all', 'icon' => 'bi-x-circle', 'class' => 'btn-outline-danger', 'reason' => true],
                        ],
                    ])
                <div data-live-results>
                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width:36px;"><input type="checkbox" class="form-check-input" data-bulk-all="bulkEventsForm" aria-label="Select all awaiting review"></th>
                                <th>ID</th>
                                <th>Type</th>
                                <th>Event Title</th>
                                <th>Date</th>
                                <th>Audience</th>
                                <th>Barangay Coverage</th>
                                <th>Review Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($events as $event)
                                <tr>
                                    <td>
                                        @if($event->approval_status === 'pending' && empty($event->archived))
                                            <input type="checkbox" class="form-check-input osca-bulk-check" name="ids[]" value="{{ $event->id }}" form="bulkEventsForm" aria-label="Select: {{ $event->title }}">
                                        @endif
                                    </td>
                                    <td class="fw-bold text-secondary">#{{ $event->id }}</td>
                                    <td><span class="badge bg-info-subtle text-info-emphasis border">{{ config('portal_content.event_categories.' . ($event->category ?? ''), 'Other') }}</span></td>
                                    <td>
                                        <div class="fw-bold text-success">{{ $event->title }}</div>
                                        <small class="text-muted text-wrap d-block" style="max-width: 260px;">
                                            {{ \Illuminate\Support\Str::limit($event->description ?? '', 60) }}
                                        </small>
                                    </td>
                                    <td>
                                        <i class="bi bi-calendar3 text-muted small me-1"></i>
                                        {{ $event->date }}
                                    </td>
                                    <td>
                                        @php
                                            $audiences = array_filter(explode(',', $event->target_audience ?? ''));
                                        @endphp
                                        @forelse($audiences as $aud)
                                            @if($aud == 'Officers')
                                                <span class="badge bg-primary-subtle text-primary-emphasis border audience-badge me-1 mb-1 d-inline-block">
                                                    <i class="bi bi-person-badge-fill me-1"></i> Officers
                                                </span>
                                            @elseif($aud == 'Seniors')
                                                <span class="badge bg-info-subtle text-info-emphasis border audience-badge me-1 mb-1 d-inline-block">
                                                    <i class="bi bi-heart-fill me-1"></i> Seniors
                                                </span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary-emphasis border audience-badge me-1 mb-1 d-inline-block">
                                                    <i class="bi bi-people-fill me-1"></i> {{ $aud }}
                                                </span>
                                            @endif
                                        @empty
                                            <span class="text-muted small">&mdash;</span>
                                        @endforelse
                                    </td>
                                    <td>
                                        @php $brgyCount = $event->barangay_count ?? null; @endphp
                                        @if(!is_null($brgyCount))
                                            <span class="badge bg-success-subtle text-success-emphasis border audience-badge">
                                                <i class="bi bi-geo-alt-fill me-1"></i>
                                                {{ $brgyCount == 0 ? 'None assigned' : $brgyCount.' barangay(s)' }}
                                            </span>
                                        @else
                                            <span class="text-muted small">&mdash;</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($event->approval_status === 'pending')
                                            <span class="badge bg-warning-subtle text-warning-emphasis border">Pending review</span>
                                        @elseif($event->approval_status === 'rejected')
                                            <span class="badge bg-danger-subtle text-danger-emphasis border">Rejected</span>
                                        @else
                                            <span class="badge bg-success-subtle text-success-emphasis border">Published</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-1 flex-wrap">
                                            <a href="{{ route('admin.events.view', $event->id) }}"
                                               class="btn btn-sm btn-outline-success action-btn">
                                                <i class="bi bi-eye"></i> View
                                            </a>
                                            <a href="{{ route('admin.events.participants', $event->id) }}"
                                               class="btn btn-sm btn-outline-secondary action-btn">
                                                <i class="bi bi-people"></i> Participants
                                            </a>
                                            @if($event->approval_status === 'pending')
                                                <form method="POST" action="{{ route('admin.head.events.approve', $event->id) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success">Approve &amp; Publish</button>
                                                </form>
                                                <button type="button" class="btn btn-sm btn-outline-danger" data-reject-url="{{ route('admin.head.events.reject', $event->id) }}" data-reject-heading="Reject event" data-reject-title="{{ $event->title }}">Reject</button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-5">
                                        <i class="bi bi-calendar-x fs-1 d-block mb-2 text-secondary" style="opacity: 0.5;"></i>
                                        No events found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if(method_exists($events, 'hasPages') && $events->hasPages())
                    <div class="mt-4 d-flex justify-content-end">
                        {{ $events->links() }}
                    </div>
                @endif
                </div>
            </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<div class="modal fade preview-modal" id="eventPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-header py-2">
                <div><h5 class="modal-title fw-bold" id="eventPreviewTitle">Event</h5><small class="text-muted">Read-only details</small></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0"><iframe class="preview-frame" id="eventPreviewFrame" title="Event details"></iframe></div>
        </div>
    </div>
</div>

<script>
    // Delegated, so it still works after the list is refreshed while searching.
    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href*="/admin/events/"][href$="/view"]');
        if (!link) return;
        {
            event.preventDefault();
            document.getElementById('eventPreviewFrame').src = link.href + '?embed=1';
            document.getElementById('eventPreviewTitle').textContent = link.closest('tr')?.querySelector('td:nth-child(2)')?.textContent.trim() || 'Event';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('eventPreviewModal')).show();
        }
    });

    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
    }
    document.querySelectorAll('.auto-filter').forEach(function (el) {
        el.addEventListener('change', function () {
            /* handled by osca-live-filter.js */
        });
    });
    let searchTimer = null;
    const titleInput = document.getElementById('filterTitle');
    if (titleInput) {
        titleInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                /* handled by osca-live-filter.js */
            }, 500);
        });
    }
</script>
@endpush
