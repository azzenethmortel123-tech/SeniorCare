@extends('layouts.barangay')
@section('title', 'Federation Broadcasts')
@section('page_title', 'Federation Broadcasts')
@section('page_subtitle', 'Coordination messages sent by the Federation President')

@section('content')
    <section class="content-card overflow-hidden">
        <div class="p-3 border-bottom">
            <h2 class="h6 fw-bold mb-1">Broadcast Inbox</h2>
            <p class="small text-muted mb-0">Read status is shared by Barangay Admins. Acknowledgment confirms that your Barangay has reviewed the message.</p>
        </div>
        <div class="list-group list-group-flush">
            @forelse($broadcasts as $broadcast)
                <article class="list-group-item p-3">
                    <div class="d-flex flex-wrap justify-content-between gap-3">
                        <div class="flex-grow-1">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                @if(!empty($broadcast->purpose))
                                    <span class="badge rounded-pill text-bg-light border">{{ \App\Http\Controllers\FederationPresidentController::BROADCAST_PURPOSES[$broadcast->purpose] ?? $broadcast->purpose }}</span>
                                @endif
                                <h3 class="h6 fw-bold mb-0">{{ $broadcast->title }}</h3>
                                <span class="badge {{ $broadcast->is_read ? 'text-bg-success' : 'text-bg-warning' }}">
                                    {{ $broadcast->is_read ? 'Read' : 'Unread' }}
                                </span>
                                @if($broadcast->receipt_tracking && $broadcast->acknowledged_at)
                                    <span class="badge text-bg-primary">Acknowledged</span>
                                @elseif(!$broadcast->receipt_tracking)
                                    <span class="badge text-bg-secondary">Earlier broadcast</span>
                                @endif
                            </div>
                            @include('partials.broadcast_schedule', ['broadcast' => $broadcast])
                            <p class="mb-2 text-break" style="white-space: pre-line;">{{ $broadcast->message }}</p>
                            @if(!empty($broadcast->minutes))
                                <div class="mb-2 p-2 small rounded border-start border-4 border-warning bg-warning-subtle" style="white-space: pre-line;"><strong class="d-block">Minutes / Remarks ng Federation</strong>{{ $broadcast->minutes }}</div>
                            @endif
                            <small class="text-muted">Sent {{ \Illuminate\Support\Carbon::parse($broadcast->created_at)->format('M d, Y g:i A') }}</small>
                            @if(!$broadcast->is_read && $broadcast->notification_id)
                                <form method="POST" action="{{ route('barangay.broadcasts.read', $broadcast->notification_id) }}" class="mt-2">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-envelope-open me-1"></i>Mark read
                                    </button>
                                </form>
                            @endif
                            @if($broadcast->receipt_tracking && $broadcast->acknowledged_at)
                                <small class="text-muted d-block">Acknowledged {{ \Illuminate\Support\Carbon::parse($broadcast->acknowledged_at)->format('M d, Y g:i A') }}</small>
                            @elseif(!$broadcast->receipt_tracking)
                                <small class="text-muted d-block">Read status is available; acknowledgment tracking was not enabled when this message was sent.</small>
                            @endif
                        </div>
                        @if($broadcast->receipt_tracking && !$broadcast->acknowledged_at)
                            <form method="POST" action="{{ route('barangay.broadcasts.acknowledge', $broadcast->id) }}" class="align-self-center">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-check2-circle me-1"></i>Acknowledge
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <div class="text-center text-muted py-5">No Federation broadcasts have been sent to this Barangay.</div>
            @endforelse
        </div>
        @if($broadcasts->hasPages())
            <div class="p-3">{{ $broadcasts->links() }}</div>
        @endif
    </section>
@endsection
