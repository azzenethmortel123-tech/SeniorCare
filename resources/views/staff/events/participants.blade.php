@extends('layouts.staff')

@section('title', 'Participants')
@section('page_title', 'Event Participants')

@section('content')

<div class="page-header d-flex justify-content-between align-items-start">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="rounded-2 d-inline-flex align-items-center justify-content-center text-white" style="width:34px;height:34px;background:var(--primary-green);">
                <i class="bi bi-calendar-event-fill"></i>
            </span>
            <div>
                <h5 class="mb-0">{{ $event->title ?? 'Event' }}</h5>
                <p class="mb-0">
                    {{ $event ? \Carbon\Carbon::parse($event->date)->format('F d, Y') : '' }}
                    @if(!empty($event->time)) · {{ \Carbon\Carbon::parse($event->time)->format('g:i A') }} @endif
                </p>
            </div>
        </div>
    </div>
    <a href="{{ route('staff.events') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back to Events
    </a>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div><div class="metric-label">Participants</div><h2>{{ $attendanceSummary['total'] }}</h2></div>
            <div class="stat-icon bg-icon-blue"><i class="bi bi-people-fill"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div><div class="metric-label">Present</div><h2>{{ $attendanceSummary['present'] }}</h2></div>
            <div class="stat-icon bg-icon-green"><i class="bi bi-check-circle-fill"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div><div class="metric-label">Absent</div><h2>{{ $attendanceSummary['absent'] }}</h2></div>
            <div class="stat-icon bg-icon-red"><i class="bi bi-x-circle-fill"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div><div class="metric-label">Unmarked</div><h2>{{ $attendanceSummary['unmarked'] }}</h2></div>
            <div class="stat-icon bg-icon-amber"><i class="bi bi-hourglass-split"></i></div>
        </div>
    </div>
</div>

@if($attendanceOpen)
    <div class="alert alert-success d-flex align-items-center gap-2 py-2">
        <i class="bi bi-clipboard-check-fill"></i>
        <span>Attendance is open for this event.</span>
    </div>
@else
    <div class="alert alert-info d-flex align-items-center gap-2 py-2">
        <i class="bi bi-clock"></i>
        <span>Attendance will open on {{ $eventStart->format('M d, Y g:i A') }}.</span>
    </div>
@endif

<div class="content-card">
    <div class="px-3 py-3 border-bottom d-flex justify-content-between align-items-center">
        <div>
            <h6 class="fw-bold mb-0"><i class="bi bi-people-fill text-success me-2"></i>Event Participants</h6>
            <small class="text-muted">Registered seniors for this event</small>
        </div>
        @if($attendanceOpen)
            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">Attendance open</span>
        @else
            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">View only</span>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table custom-table align-middle mb-0">
            <thead>
                <tr>
                    <th class="text-center" style="width:5%;">#</th>
                    <th>OSCA ID</th>
                    <th>Name</th>
                    <th>Barangay</th>
                    <th class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($participants as $p)
                    <tr>
                        <td class="text-center text-muted">{{ $loop->iteration }}</td>
                        <td>{{ $p->osca_id_no ?? '—' }}</td>
                        <td class="fw-medium">{{ $p->last_name }}, {{ $p->first_name }}</td>
                        <td>{{ $p->barangay }}</td>
                        <td class="text-center">
                            @if($p->status == 'Present')
                                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle"><i class="bi bi-check-circle me-1"></i>Present</span>
                            @elseif($p->status == 'Absent')
                                <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle"><i class="bi bi-x-circle me-1"></i>Absent</span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle"><i class="bi bi-clock me-1"></i>Registered</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-5">No participants registered for this event.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 py-2 border-top small text-muted">Attendance is recorded by the Barangay Admin for each assigned Barangay.</div>
</div>
@endsection
