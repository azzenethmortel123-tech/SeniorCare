@extends('admin.federation.layout')

@section('title', 'Events')
@section('page_title', 'Events')
@section('page_subtitle', 'Review the Barangay audience before forwarding approved OSCA events')

@section('content')
    <div class="row g-3">
        @forelse($events as $event)
            <div class="col-12 col-xl-6">
                <article class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
                            <h3 class="h5 fw-bold mb-0">{{ $event->title }}</h3>
                            @if($event->category)
                                <span class="badge text-bg-info">{{ $event->category }}</span>
                            @endif
                        </div>
                        @if($event->description)<p class="text-muted mb-3">{{ $event->description }}</p>@endif
                        <div class="small text-muted d-flex flex-wrap gap-3 mb-3">
                            @if($event->date)<span><i class="bi bi-calendar3 me-1"></i>{{ \Illuminate\Support\Carbon::parse($event->date)->format('M d, Y') }}</span>@endif
                            {{-- Events have a date only; time and venue are shown when a record has them. --}}
                            @if(!empty($event->time))<span><i class="bi bi-clock me-1"></i>{{ \Illuminate\Support\Carbon::parse($event->time)->format('g:i A') }}</span>@endif
                            @php $eventPlace = ($event->venue ?? null) ?: ($event->location ?? null); @endphp
                            @if($eventPlace)<span><i class="bi bi-geo-alt me-1"></i>{{ $eventPlace }}</span>@endif
                            @if($event->target_audience)<span><i class="bi bi-people me-1"></i>{{ $event->target_audience }}</span>@endif
                        </div>
                        <div class="alert {{ $event->barangay_coverage ? 'alert-info' : 'alert-warning' }} py-2 small">
                            <strong>Barangay audience:</strong>
                            {{ $event->barangay_coverage ?: 'All Barangays (no specific Barangay assignment)' }}
                        </div>
                        @if($event->federation_forwarded_at)
                            <span class="badge text-bg-success"><i class="bi bi-check2-circle me-1"></i>Forwarded to Barangays {{ \Illuminate\Support\Carbon::parse($event->federation_forwarded_at)->format('M d, Y') }}</span>
                        @else
                            <form method="POST" action="{{ route('admin.federation.events.forward', $event->id) }}" data-confirm="{{ $event->barangay_coverage ? 'Forward this event and its eligible senior roster to the listed Barangays?' : 'This event has no Barangay assignments. Forward it to ALL Barangays?' }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-send me-1"></i>Forward to Barangays</button>
                            </form>
                        @endif
                    </div>
                </article>
            </div>
        @empty
            <div class="col-12"><div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">There are no published events right now.</div></div></div>
        @endforelse
    </div>
    @if($events->hasPages())<div class="mt-3">{{ $events->links() }}</div>@endif
@endsection
