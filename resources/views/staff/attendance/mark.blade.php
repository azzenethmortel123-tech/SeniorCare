@extends('layouts.staff')

@section('title', 'Event Attendance')
@section('page_title', 'Event Attendance')

@section('content')

<div class="page-header d-flex justify-content-between align-items-start">
    <div>
        <h5>{{ $event->title ?? 'Event' }}</h5>
        <p>{{ $event ? \Carbon\Carbon::parse($event->date)->format('F d, Y') : '' }}</p>
    </div>
    <a href="{{ route('staff.attendance') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back
    </a>
</div>

@if($participants->isEmpty())
    <div class="alert alert-warning">
        No seniors are registered for this event yet. Federation forwards approved events and eligible senior rosters to the assigned Barangays.
    </div>
@endif

<div class="content-card">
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
                                <span class="badge bg-success">Present</span>
                            @elseif($p->status == 'Absent')
                                <span class="badge bg-danger">Absent</span>
                            @else
                                <span class="badge bg-secondary">Registered</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">No participants to view.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="alert alert-info mt-3">Barangay Admins record attendance for eligible seniors in their own Barangay. Staff access is read-only.</div>
</div>

@if($participants->isNotEmpty())
<div class="mt-3">
    <a href="{{ route('staff.attendance.report', $event->id) }}" class="btn btn-outline-teal btn-sm">
        <i class="bi bi-bar-chart me-1"></i> View Attendance Report
    </a>
</div>
@endif
@endsection
