@extends('layouts.staff')

@section('title', 'Reports')
@section('page_title', 'Reports')

@section('content')

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card p-4 h-100">
            <div class="d-flex align-items-start gap-3">
                <div class="stat-icon bg-icon-green"><i class="bi bi-people-fill"></i></div>
                <div>
                    <h6 class="fw-bold mb-1">Senior Summary Report</h6>
                    <p class="text-muted small mb-3">Active, pending, rejected, deceased, and pensioner counts.</p>
                    <a href="{{ route('staff.reports.seniors') }}" class="btn btn-teal btn-sm"><i class="bi bi-file-earmark-text me-1"></i> View Report</a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card p-4 h-100">
            <div class="d-flex align-items-start gap-3">
                <div class="stat-icon bg-icon-amber"><i class="bi bi-person-x-fill"></i></div>
                <div>
                    <h6 class="fw-bold mb-1">Social Pension No-Show List</h6>
                    <p class="text-muted small mb-3">Official list of pension beneficiaries who did not claim, for submission to the funding agency.</p>
                    <a href="{{ route('staff.reports.pension-no-shows') }}" class="btn btn-teal btn-sm"><i class="bi bi-file-earmark-text me-1"></i> View / Print List</a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card p-4 h-100">
            <div class="d-flex align-items-start gap-3">
                <div class="stat-icon bg-icon-green">
                    <i class="bi bi-cash-coin"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-1">Allowance Release Report</h6>
                    <p class="text-muted small mb-3">Summary of claimed vs. unclaimed allowances across all barangays.</p>
                    <a href="{{ route('staff.reports.allowance') }}" class="btn btn-teal btn-sm">
                        <i class="bi bi-file-earmark-text me-1"></i> View Report
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="stat-card p-4 h-100">
            <div class="d-flex align-items-start gap-3">
                <div class="stat-icon bg-icon-blue">
                    <i class="bi bi-journal-text"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-1">Daily Office Logbook Report</h6>
                    <p class="text-muted small mb-3">Everyday office log with filter by date and category.</p>
                    <form method="GET" action="{{ route('staff.logbook.report') }}" class="d-flex gap-2">
                        <input type="date" name="date" value="{{ now()->toDateString() }}" class="form-control form-control-sm">
                        <button type="submit" class="btn btn-teal btn-sm">
                            <i class="bi bi-file-earmark-text me-1"></i> View
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="content-card mb-4">
    <div class="d-flex justify-content-between align-items-center px-3 py-3 border-bottom">
        <div>
            <h6 class="fw-bold m-0"><i class="bi bi-archive-fill me-2 text-success"></i>Ended Activity Summary Reports</h6>
            <small class="text-muted">Automatically generated when Staff ends an event or allowance release.</small>
        </div>
        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">{{ $activitySummaries->count() }} reports</span>
    </div>
    <div class="table-responsive">
        <table class="table custom-table align-middle mb-0">
            <thead><tr><th>Type</th><th>Activity</th><th>Date</th><th>Summary</th><th>Ended At</th></tr></thead>
            <tbody>
                @forelse($activitySummaries as $activitySummary)
                    @php($summaryData = $activitySummary->summary ?? [])
                    <tr>
                        <td><span class="badge bg-secondary-subtle text-secondary-emphasis border">{{ ucfirst($activitySummary->activity_type) }}</span></td>
                        <td class="fw-semibold">{{ $activitySummary->title }}</td>
                        <td>{{ $activitySummary->activity_date ? $activitySummary->activity_date->format('M d, Y') : '—' }}</td>
                        <td class="small text-muted">
                            @if($activitySummary->activity_type === 'event')
                                {{ $summaryData['present'] ?? 0 }} present · {{ $summaryData['absent'] ?? 0 }} absent · {{ $summaryData['unmarked'] ?? 0 }} unmarked
                            @else
                                {{ $summaryData['claimed'] ?? 0 }} claimed · {{ $summaryData['unclaimed'] ?? 0 }} unclaimed · ₱{{ number_format($summaryData['total_amount'] ?? 0, 2) }} total
                            @endif
                        </td>
                        <td class="text-muted small">{{ $activitySummary->ended_at?->format('M d, Y g:i A') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No summary reports for ended activities yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="content-card">
    <div class="d-flex justify-content-between align-items-center px-3 py-3 border-bottom">
        <h6 class="fw-bold m-0">
            <i class="bi bi-clipboard-check me-2" style="color:#0f766e;"></i>Attendance Reports by Event
        </h6>
        <span class="text-muted small">Active events only</span>
    </div>
    <div class="table-responsive">
        <table class="table custom-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Event</th>
                    <th>Date</th>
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
                        <td class="text-end">
                            <a href="{{ route('staff.attendance.report', $event->id) }}" class="btn btn-sm btn-outline-teal">
                                <i class="bi bi-bar-chart me-1"></i> View Attendance Report
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center text-muted py-4">No events yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@include('reports.partials.report-kit')
@endsection
