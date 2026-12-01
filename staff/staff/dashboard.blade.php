@extends('layouts.staff')

@section('title', 'Dashboard')
@section('page_title', 'Staff Dashboard')

@section('content')

<div class="mb-4">
    <p class="text-muted mb-0">Welcome back, <strong>{{ session('admin') ?? 'Staff' }}</strong></p>
</div>

<!-- Metric Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-bold text-uppercase mb-1" style="font-size:0.72rem;letter-spacing:0.4px;">Upcoming Events</div>
                    <h3 class="fw-bold mb-0">{{ $upcomingEvents ?? 0 }}</h3>
                </div>
                <div class="stat-icon bg-icon-teal">
                    <i class="bi bi-calendar-event-fill"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-bold text-uppercase mb-1" style="font-size:0.72rem;letter-spacing:0.4px;">Unmarked Attendance</div>
                    <h3 class="fw-bold mb-0">{{ $pendingAttendance ?? 0 }}</h3>
                </div>
                <div class="stat-icon bg-icon-amber">
                    <i class="bi bi-clipboard-check-fill"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-bold text-uppercase mb-1" style="font-size:0.72rem;letter-spacing:0.4px;">Allowance Records</div>
                    <h3 class="fw-bold mb-0">{{ $allowanceReleases ?? 0 }}</h3>
                </div>
                <div class="stat-icon bg-icon-green">
                    <i class="bi bi-cash-coin"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Upcoming Events Table -->
<div class="content-card">
    <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom">
        <h6 class="fw-bold m-0">
            <i class="bi bi-calendar-event-fill me-2" style="color:#14b8a6;"></i> Upcoming Events
        </h6>
        <a href="{{ route('staff.events') }}" class="btn btn-sm fw-semibold" style="background:#ccfbf1;color:#0f766e;border:1px solid #99f6e4;">
            View All
        </a>
    </div>

    <div class="table-responsive">
        <table class="table custom-table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4">Title</th>
                    <th>Date</th>
                    <th>Audience</th>
                    <th class="text-end pe-4">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($nextEvents ?? [] as $event)
                    <tr>
                        <td class="ps-4 fw-semibold">{{ $event->title }}</td>
                        <td class="text-muted">
                            <i class="bi bi-calendar3 me-1"></i>
                            {{ \Carbon\Carbon::parse($event->date)->format('M d, Y') }}
                        </td>
                        <td>
                            <span class="badge rounded-pill px-2 py-1" style="background:#ccfbf1;color:#0f766e;">
                                {{ $event->target_audience ?? 'N/A' }}
                            </span>
                        </td>
                        <td class="text-end pe-4">
                            <a href="{{ route('staff.attendance.mark', $event->id) }}" class="btn btn-teal btn-sm px-3">
                                <i class="bi bi-clipboard-check me-1"></i> Mark Attendance
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center py-5 text-muted">
                            <i class="bi bi-calendar-x fs-1 d-block mb-2 opacity-50"></i>
                            No upcoming events.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
