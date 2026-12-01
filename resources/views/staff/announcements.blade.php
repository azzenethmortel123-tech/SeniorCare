@extends('layouts.staff')

@section('title', 'Announcements')
@section('page_title', 'Announcements')

@section('content')

@php
    $announcementItems = $announcements ?? collect();
    $upcomingCount = $announcementItems->filter(fn ($item) => isset($item->date) && $item->date >= now()->toDateString())->count();
    $pastCount = $announcementItems->filter(fn ($item) => isset($item->date) && $item->date < now()->toDateString())->count();
@endphp

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div><div class="metric-label">Total Posts</div><h2>{{ $announcementItems->count() }}</h2></div>
            <div class="stat-icon bg-icon-green"><i class="bi bi-megaphone-fill"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div><div class="metric-label">Upcoming</div><h2>{{ $upcomingCount }}</h2></div>
            <div class="stat-icon bg-icon-blue"><i class="bi bi-calendar-event-fill"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div><div class="metric-label">Past Posts</div><h2>{{ $pastCount }}</h2></div>
            <div class="stat-icon bg-icon-amber"><i class="bi bi-archive-fill"></i></div>
        </div>
    </div>
</div>

<div class="content-card">
    <div class="d-flex justify-content-between align-items-center px-3 py-3 border-bottom">
        <div>
            <h6 class="fw-bold m-0"><i class="bi bi-megaphone-fill text-success me-2"></i>OSCA Announcements</h6>
            <small class="text-muted">Current and past announcements</small>
        </div>
        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-2">View only</span>
    </div>

    <div class="table-responsive">
        <table class="table custom-table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-3">Title</th>
                    <th>Purpose</th>
                    <th>Venue</th>
                    <th>Date &amp; Time</th>
                    <th>Audience</th>
                    <th class="pe-3">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($announcements ?? [] as $item)
                    <tr>
                        <td class="ps-3 fw-semibold">{{ $item->title ?? '—' }}</td>
                        <td class="text-muted small">{{ $item->purpose ?? $item->description ?? '—' }}</td>
                        <td>{{ $item->venue ?? $item->location ?? '—' }}</td>
                        <td class="text-muted">
                            @if(isset($item->date))
                                {{ \Carbon\Carbon::parse($item->date)->format('M d, Y') }}
                                @if(isset($item->time))
                                    <br><small>{{ $item->time }}</small>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            <span class="badge rounded-pill badge-soft-green">
                                {{ $item->target_audience ?? $item->audience ?? 'N/A' }}
                            </span>
                        </td>
                        <td class="pe-3">
                            @if(isset($item->status) && strtolower($item->status) == 'active')
                                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">Active</span>
                            @elseif(isset($item->status))
                                <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">{{ $item->status }}</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="bi bi-megaphone fs-3 d-block mb-2 opacity-50"></i>
                            No announcements available.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
