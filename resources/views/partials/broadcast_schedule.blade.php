{{-- Date, time and venue of a Federation broadcast, when it has any. --}}
@if(!empty($broadcast->event_date) || !empty($broadcast->event_time) || !empty($broadcast->venue))
    <div class="d-flex flex-wrap gap-2 mb-2 small">
        @if(!empty($broadcast->event_date))
            <span class="badge rounded-pill text-bg-success-subtle border border-success-subtle text-success-emphasis">
                <i class="bi bi-calendar-event me-1"></i>{{ \Illuminate\Support\Carbon::parse($broadcast->event_date)->format('D, M d, Y') }}
            </span>
        @endif
        @if(!empty($broadcast->event_time))
            <span class="badge rounded-pill text-bg-warning-subtle border border-warning-subtle text-warning-emphasis">
                <i class="bi bi-clock me-1"></i>{{ \Illuminate\Support\Carbon::parse($broadcast->event_time)->format('g:i A') }}
            </span>
        @endif
        @if(!empty($broadcast->venue))
            <span class="badge rounded-pill text-bg-light border text-dark">
                <i class="bi bi-geo-alt me-1"></i>{{ $broadcast->venue }}
            </span>
        @endif
    </div>
@endif
