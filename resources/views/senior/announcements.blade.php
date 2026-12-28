@extends('layouts.senior')

@section('title', __('Announcements'))
@section('page_title', __('Notices and Announcements'))
@section('page_subtitle', __('Notices and schedules from OSCA'))

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <span class="sc-pill"><i class="bi bi-geo-alt-fill"></i> {{ __('Barangay') }} {{ $barangay->name ?? 'N/A' }}</span>
        <span class="text-muted">{{ $announcements->count() }} {{ __('announcement(s)') }}</span>
    </div>

    @if(($events ?? collect())->isNotEmpty())
        <section class="sc-card" id="events">
            <div class="sc-card-head">
                <h2><i class="bi bi-calendar-event"></i> {{ __('Upcoming events') }}</h2>
                <p>{{ __('Tell OSCA if you will attend, so they know how many to prepare for.') }}</p>
            </div>
            @foreach($events as $event)
                @php $eventDate = \Carbon\Carbon::parse($event->date); $eventText = \Illuminate\Support\Str::limit(trim(strip_tags((string) $event->description)), 220); @endphp
                <article class="sc-event {{ $loop->last ? '' : 'mb-3 pb-3 border-bottom' }}" data-sc-read>
                    <div class="d-flex gap-3 align-items-start">
                        <div class="text-center flex-shrink-0" style="width:64px;padding:8px 0;border:1px solid var(--sc-line);background:var(--sc-gold-soft);border-radius:4px;" data-sc-read-skip>
                            <div class="text-uppercase fw-semibold" style="color:var(--sc-gold-dark);font-size:.88rem;">{{ $eventDate->translatedFormat('M') }}</div>
                            <div style="font-size:1.5rem;line-height:1;color:var(--sc-ink);">{{ $eventDate->format('d') }}</div>
                        </div>
                        <div class="flex-grow-1" style="min-width:0;" data-sc-read-slot>
                            <h3 class="h6 fw-semibold mb-1">{{ $event->title }}</h3>
                            <div class="text-muted" style="font-size:.92rem;"><i class="bi bi-calendar3"></i> {{ $eventDate->translatedFormat('l, F j, Y') }}</div>
                            @if($eventText !== '')<p class="mb-0 mt-1" style="overflow-wrap:anywhere;">{{ $eventText }}</p>@endif
                        </div>
                    </div>
                    @include('senior.partials.rsvp', ['kind' => 'event', 'refId' => $event->id, 'answer' => $eventAnswers['event:' . $event->id] ?? null])
                </article>
            @endforeach
        </section>
    @endif

    @forelse($announcements as $row)
        @php $date = \Carbon\Carbon::parse($row->date); @endphp
        <article class="sc-card d-flex gap-3 align-items-start" data-sc-read>
            <div class="text-center flex-shrink-0" style="width:64px;padding:8px 0;border:1px solid var(--sc-line);background:var(--sc-green-tint);border-radius:4px;" data-sc-read-skip>
                <div class="text-uppercase fw-semibold" style="color:var(--sc-green);font-size:.88rem;">{{ $date->translatedFormat('M') }}</div>
                <div style="font-size:1.5rem;line-height:1;color:var(--sc-ink);">{{ $date->format('d') }}</div>
            </div>
            @php
                // The title is the heading and the purpose is the text under it; an older record may have only one of them.
                $heading = trim((string) ($row->title ?? '')) ?: trim((string) ($row->purpose ?? ''));
                $details = trim((string) ($row->purpose ?? ''));
                $timeText = null;
                if (!empty($row->time)) {
                    try { $timeText = \Carbon\Carbon::parse($row->time)->format('g:i A'); } catch (\Throwable $e) { $timeText = $row->time; }
                }
            @endphp
            <div class="flex-grow-1" style="min-width:0;" data-sc-read-slot>
                <h2 class="h6 fw-semibold mb-1">{{ $heading }}</h2>
                @if($details !== '' && $details !== $heading)
                    <p class="mb-2" style="overflow-wrap:anywhere;">{{ $details }}</p>
                @endif
                <div class="d-flex flex-wrap gap-2 gap-sm-3 text-muted" style="font-size:.92rem;">
                    <span><i class="bi bi-calendar3"></i> {{ $date->translatedFormat('l, F j, Y') }}@if($timeText) · {{ $timeText }}@endif</span>
                    @if(!empty($row->place))<span><i class="bi bi-geo-alt"></i> {{ $row->place }}</span>@endif
                    <span><i class="bi bi-people"></i> {{ $row->audience ?? __('All Senior Citizens') }}</span>
                </div>
            </div>
        </article>
    @empty
        @include('senior.partials.empty', ['icon' => 'bi-megaphone', 'title' => __('No new announcements'), 'text' => __('There are no notices for your barangay right now.')])
    @endforelse
@endsection
