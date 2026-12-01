@extends('layouts.staff')

@section('title', 'Select Event')
@section('page_title', 'Mark Attendance')

@section('content')

<div class="page-header">
    <h5>Select Event</h5>
    <p>{{ ($showArchived ?? false) ? 'Review attendance for archived events.' : 'Choose an active event to mark attendance.' }}</p>
</div>

<div class="filter-bar">
    <form method="GET" class="row g-2 align-items-end">
        <input type="hidden" name="archived" value="{{ ($showArchived ?? false) ? 1 : 0 }}">
        <div class="col-md-4">
            <label class="form-label small text-muted mb-1">Filter by Date</label>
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
        <h6 class="fw-bold m-0">{{ ($showArchived ?? false) ? 'Archived Attendance Events' : 'Active Attendance Events' }}</h6>
        <a href="{{ route('staff.attendance', array_merge(request()->except(['page', 'archived']), ['archived' => ($showArchived ?? false) ? 0 : 1])) }}" class="btn btn-sm btn-outline-secondary">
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
                    <th class="text-end">Action</th>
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
                            <span class="badge rounded-pill" style="background:#ccfbf1;color:#0f766e;">
                                {{ $event->target_audience ?? 'N/A' }}
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('staff.attendance.mark', $event->id) }}" class="btn btn-teal btn-sm">
                                <i class="bi bi-clipboard-check me-1"></i> Mark Attendance
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-5">No events found.</td>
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
