@extends('layouts.staff')
@section('title', 'Mark Attendance')

@section('content')
<div class="topbar">
    <div>
        <h3 class="fw-bold mb-0">Mark Attendance — {{ $event->title ?? 'Event' }}</h3>
        <small class="text-muted">{{ $event ? \Carbon\Carbon::parse($event->date)->format('M d, Y') : '' }}</small>
    </div>
    <a href="{{ route('staff.attendance') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
</div>

@if($participants->isEmpty())
    <div class="alert alert-warning">
        No seniors are registered for this event yet. Assign barangays to this event from the Head Admin's Event Management page first.
    </div>
@endif

<div class="card stat-card">
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>#</th><th>OSCA ID</th><th>Name</th><th>Barangay</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
                @forelse($participants as $p)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $p->osca_id_no ?? '—' }}</td>
                        <td>{{ $p->last_name }}, {{ $p->first_name }}</td>
                        <td>{{ $p->barangay }}</td>
                        <td>
                            @if($p->status == 'Present')
                                <span class="badge bg-success">Present</span>
                            @elseif($p->status == 'Absent')
                                <span class="badge bg-danger">Absent</span>
                            @else
                                <span class="badge bg-secondary">Registered</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <form action="{{ route('staff.attendance.present', ['event' => $event->id, 'participant' => $p->id]) }}" method="POST" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-success" {{ $p->status == 'Present' ? 'disabled' : '' }}><i class="bi bi-check-lg"></i> Present</button>
                            </form>
                            <form action="{{ route('staff.attendance.absent', ['event' => $event->id, 'participant' => $p->id]) }}" method="POST" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-outline-danger" {{ $p->status == 'Absent' ? 'disabled' : '' }}><i class="bi bi-x-lg"></i> Absent</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No participants to mark.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($participants->isNotEmpty())
<div class="mt-3">
    <a href="{{ route('staff.attendance.report', $event->id) }}" class="btn btn-outline-secondary">
        <i class="bi bi-bar-chart"></i> View Attendance Report
    </a>
</div>
@endif
@endsection
