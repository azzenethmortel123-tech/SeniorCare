@extends('layouts.senior')

@section('title', __('Announcements'))
@section('page_title', __('Notices and Announcements'))
@section('page_subtitle', __('Notices and schedules from OSCA'))

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <span class="sc-pill"><i class="bi bi-geo-alt-fill"></i> {{ __('Barangay') }} {{ $barangay->name ?? 'N/A' }}</span>
        <span class="text-muted">{{ $announcements->count() }} {{ __('announcement(s)') }}</span>
    </div>

    @forelse($announcements as $row)
        @php($date = \Carbon\Carbon::parse($row->date))
        <article class="sc-card d-flex gap-3 align-items-start">
            <div class="text-center flex-shrink-0" style="width:64px;padding:8px 0;border:1px solid var(--sc-line);background:var(--sc-green-tint);border-radius:4px;">
                <div class="text-uppercase fw-semibold" style="color:var(--sc-green);font-size:.8rem;">{{ $date->format('M') }}</div>
                <div style="font-size:1.5rem;line-height:1;color:var(--sc-ink);">{{ $date->format('d') }}</div>
            </div>
            <div class="flex-grow-1">
                <h2 class="h6 fw-semibold mb-1">{{ $row->purpose ?? $row->title ?? '' }}</h2>
                <div class="d-flex flex-wrap gap-3 text-muted" style="font-size:.92rem;">
                    <span><i class="bi bi-calendar3"></i> {{ $date->format('l, F d, Y') }}@if(!empty($row->time)) · {{ $row->time }}@endif</span>
                    @if(!empty($row->place))<span><i class="bi bi-geo-alt"></i> {{ $row->place }}</span>@endif
                    <span><i class="bi bi-people"></i> {{ $row->audience ?? __('All Senior Citizens') }}</span>
                </div>
            </div>
        </article>
    @empty
        <div class="sc-card sc-empty">
            <i class="bi bi-megaphone"></i>
            <strong class="d-block">{{ __('No new announcements') }}</strong>
            {{ __('There are no notices for your barangay right now.') }}
        </div>
    @endforelse
@endsection
