@extends('layouts.staff')
@section('title', 'Participants')

@section('content')
<div class="topbar">
    <div>
        <h3 class="fw-bold mb-0">Participants — {{ $event->title ?? 'Event' }}</h3>
        <small class="text-muted">{{ $event ? \Carbon\Carbon::parse($event->date)->format('M d, Y') : '' }}</small>
    </div>
    <a href="{{ route('staff.events') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back to Events</a>
</div>

<div class="card stat-card">
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>#</th><th>Name</th><th>Barangay</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($participants as $p)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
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
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No participants registered for this event yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
