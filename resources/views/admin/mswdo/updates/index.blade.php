@extends('admin.mswdo.layout')

@section('title', 'Events & Announcements')
@section('page_title', 'Events & Announcements')

@section('content')
    <div class="mb-4">
        <h2 class="h4 fw-bold mb-1">Published Community Updates</h2>
        <p class="text-muted mb-0">Approved, active events and announcements. This page is read-only.</p>
    </div>

    <section class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h3 class="h6 fw-bold mb-0">Upcoming Events</h3>
            <span class="badge text-bg-light border">{{ $events->count() }} shown</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Event</th><th>Type</th><th>Date</th><th>Time</th><th>Location</th><th>Audience</th></tr>
                </thead>
                <tbody>
                    @forelse($events as $event)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $event->title }}</div>
                                @if($event->description)
                                    <div class="small text-muted">{{ \Illuminate\Support\Str::limit($event->description, 160) }}</div>
                                @endif
                            </td>
                            <td>{{ config('portal_content.event_categories.' . ($event->category ?? ''), 'Other') }}</td>
                            <td>{{ $event->date ? \Carbon\Carbon::parse($event->date)->format('M d, Y') : '—' }}</td>
                            <td>{{ $event->time ? \Carbon\Carbon::parse($event->time)->format('g:i A') : '—' }}</td>
                            <td>{{ $event->location ?? $event->venue ?? '—' }}</td>
                            <td>{{ $event->target_audience ?? 'All' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No published events are currently listed.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h3 class="h6 fw-bold mb-0">Published Announcements</h3>
            <span class="badge text-bg-light border">{{ $announcements->count() }} shown</span>
        </div>
        <div class="list-group list-group-flush">
            @forelse($announcements as $announcement)
                <article class="list-group-item p-3 p-lg-4">
                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                        <h4 class="h6 fw-bold mb-0">{{ $announcement->title }}</h4>
                        <span class="badge text-bg-success">Published</span>
                    </div>
                    <div class="small text-muted mb-2">
                        {{ config('portal_content.announcement_categories.' . ($announcement->category ?? ''), 'General Advisory') }}
                        @if($announcement->date)
                            <span class="mx-1">·</span>{{ \Carbon\Carbon::parse($announcement->date)->format('M d, Y') }}
                        @endif
                        @if($announcement->place)
                            <span class="mx-1">·</span>{{ $announcement->place }}
                        @endif
                    </div>
                    <p class="mb-0 text-secondary">{{ $announcement->purpose ?? $announcement->description ?? 'No additional details provided.' }}</p>
                </article>
            @empty
                <div class="list-group-item text-center text-muted py-4">No published announcements are currently listed.</div>
            @endforelse
        </div>
    </section>
@endsection
