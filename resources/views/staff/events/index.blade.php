@extends('layouts.staff')

@section('title', 'Events')
@section('page_title', 'View Events')

@section('content')

@include('partials.confirm-modal')

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div><div class="metric-label">Active Events</div><h2>{{ $stats['total'] ?? 0 }}</h2></div>
            <div class="stat-icon bg-icon-green"><i class="bi bi-calendar-event-fill"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div><div class="metric-label">Upcoming</div><h2>{{ $stats['upcoming'] ?? 0 }}</h2></div>
            <div class="stat-icon bg-icon-blue"><i class="bi bi-hourglass-split"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div><div class="metric-label">Today</div><h2>{{ $stats['today'] ?? 0 }}</h2></div>
            <div class="stat-icon bg-icon-amber"><i class="bi bi-calendar-day-fill"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div><div class="metric-label">Archived</div><h2>{{ $stats['archived'] ?? 0 }}</h2></div>
            <div class="stat-icon bg-icon-blue"><i class="bi bi-archive-fill"></i></div>
        </div>
    </div>
</div>

<div class="filter-bar p-3">
    <form method="GET" class="row g-2 align-items-end">
        <input type="hidden" name="archived" value="{{ ($showArchived ?? false) ? 1 : 0 }}">
        <div class="col-md-4">
            <label class="form-label small text-muted mb-1">Search by Title</label>
            <input type="text" name="title" value="{{ request('title') }}" class="form-control form-control-sm" placeholder="Event title">
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Date</label>
            <input type="date" name="date" value="{{ request('date') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-teal btn-sm w-100">
                <i class="bi bi-search me-1"></i> Filter
            </button>
        </div>
    </form>
</div>

<div class="content-card">
    <div class="d-flex justify-content-between align-items-center px-3 py-3 border-bottom">
        <div>
            <h6 class="fw-bold m-0"><i class="bi bi-calendar-event-fill text-success me-2"></i>{{ ($showArchived ?? false) ? 'Archived Events' : 'Active Events' }}</h6>
            <small class="text-muted">{{ $events->total() }} record(s)</small>
        </div>
        <a href="{{ route('staff.events', array_merge(request()->except(['page', 'archived']), ['archived' => ($showArchived ?? false) ? 0 : 1])) }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-archive me-1"></i>{{ ($showArchived ?? false) ? 'Back to Active' : 'View Archived' }}
        </a>
    </div>
    <div class="table-responsive">
        <table class="table custom-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Date</th>
                    <th>Audience</th>
                    <th>Description</th>
                    @if($showArchived ?? false)<th>Summary</th><th>Ended</th>@endif
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($events as $event)
                    <tr>
                        <td class="fw-medium">{{ $event->title }}</td>
                        <td class="text-muted">
                            <i class="bi bi-calendar3 me-1"></i>
                            {{ \Carbon\Carbon::parse($event->date)->format('M d, Y') }}
                        </td>
                        <td>
                            <span class="badge rounded-pill badge-soft-green">
                                {{ $event->target_audience ?? 'N/A' }}
                            </span>
                        </td>
                        <td class="text-muted small" style="max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            {{ $event->description ?? '—' }}
                        </td>
                        @if($showArchived ?? false)
                            @php($eventSummary = $activitySummaries->get($event->id))
                            <td class="small text-muted">
                                @if($eventSummary)
                                    {{ $eventSummary->summary['present'] ?? 0 }} present · {{ $eventSummary->summary['absent'] ?? 0 }} absent
                                @else
                                    —
                                @endif
                            </td>
                            <td class="small text-muted">{{ $eventSummary?->ended_at?->format('M d, Y') ?? '—' }}</td>
                        @endif
                        <td class="text-end">
                            <div class="d-flex flex-column align-items-end gap-1">
                                <a href="{{ route('staff.events.participants', $event->id) }}" class="btn btn-sm btn-outline-teal">
                                    <i class="bi bi-eye me-1"></i> View Event
                                </a>
                                @if(!($showArchived ?? false))
                                    <form method="POST" action="{{ route('staff.events.end', $event->id) }}" class="d-inline" data-confirm="End this event and generate its summary report?">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-teal">
                                            <i class="bi bi-check2-circle me-1"></i> End Activity
                                        </button>
                                    </form>
                                @else
                                    @if($event->photo_path)
                                        <a href="{{ asset('storage/' . $event->photo_path) }}" target="_blank" rel="noopener" class="small">Tingnan ang kasalukuyang larawan</a>
                                    @endif
                                    <form method="POST" action="{{ route('staff.events.photo', $event->id) }}" enctype="multipart/form-data" class="d-flex flex-wrap justify-content-end gap-1">
                                        @csrf
                                        <label class="visually-hidden" for="event-photo-{{ $event->id }}">Larawan ng {{ $event->title }}</label>
                                        <input id="event-photo-{{ $event->id }}" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required class="form-control form-control-sm" style="max-width:190px;">
                                        <button type="submit" class="btn btn-sm btn-teal">
                                            <i class="bi bi-upload me-1"></i>{{ $event->photo_path ? 'Palitan' : 'Mag-upload' }}
                                        </button>
                                    </form>
                                    @error('photo')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ ($showArchived ?? false) ? 7 : 5 }}" class="text-center text-muted py-5">No events found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($events->hasPages())
    <div class="mt-3 d-flex justify-content-center">
        {{ $events->links() }}
    </div>
@endif
@endsection
