@extends('layouts.staff')
@section('title', 'Attendance Management')

@section('content')
<div class="topbar">
    <h3 class="fw-bold mb-0">Attendance Management</h3>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-3">
        <input type="date" name="date" value="{{ request('date') }}" class="form-control">
    </div>
    <div class="col-md-2">
        <button class="btn btn-outline-success"><i class="bi bi-search"></i> Filter</button>
    </div>
</form>

<p class="text-muted">Select an event to mark senior attendance.</p>

<div class="card stat-card">
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Title</th><th>Date</th><th>Audience</th><th class="text-end">Action</th></tr></thead>
            <tbody>
                @forelse($events as $event)
                    <tr>
                        <td>{{ $event->title }}</td>
                        <td>{{ \Carbon\Carbon::parse($event->date)->format('M d, Y') }}</td>
                        <td><span class="badge bg-secondary">{{ $event->target_audience }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('staff.attendance.mark', $event->id) }}" class="btn btn-sm btn-success"><i class="bi bi-clipboard-check"></i> Mark Attendance</a>
                            <a href="{{ route('staff.attendance.report', $event->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-bar-chart"></i> Report</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No events found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $events->withQueryString()->links() }}</div>
@endsection
