@extends('layouts.staff')
@section('title', 'Reports')

@section('content')
<div class="topbar">
    <h3 class="fw-bold mb-0">Reports</h3>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card stat-card p-4">
            <h5><i class="bi bi-cash-coin text-success"></i> Allowance Release Report</h5>
            <p class="text-muted mb-3">Summary of claimed vs. unclaimed allowances across all barangays.</p>
            <a href="{{ route('staff.reports.allowance') }}" class="btn btn-success">View Report</a>
        </div>
    </div>
</div>

<div class="card stat-card">
    <div class="card-header bg-white fw-semibold">Attendance Reports by Event</div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Event</th><th>Date</th><th class="text-end">Action</th></tr></thead>
            <tbody>
                @forelse($events as $event)
                    <tr>
                        <td>{{ $event->title }}</td>
                        <td>{{ \Carbon\Carbon::parse($event->date)->format('M d, Y') }}</td>
                        <td class="text-end">
                            <a href="{{ route('staff.attendance.report', $event->id) }}" class="btn btn-sm btn-outline-success">
                                <i class="bi bi-bar-chart"></i> View Attendance Report
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-4">No events yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
