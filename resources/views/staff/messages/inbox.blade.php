@extends('layouts.staff')

@section('title', 'Messages')
@section('page_title', 'Messages')

@section('content')

<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('staff.messages.compose') }}" class="btn btn-primary btn-sm text-nowrap">
        <i class="bi bi-pencil-square me-1"></i> Compose
    </a>
</div>

<div class="content-card">
    <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
        <h6 class="fw-bold m-0">
            <i class="bi bi-chat-dots me-2" style="color:#0f766e;"></i>Conversations
        </h6>
    </div>

    @forelse($conversations ?? [] as $c)
        @php
            $senior = $c->senior ?? null;
            $latestMsg = $c->latestMessage ?? $c->messages->last() ?? null;
            $firstName = optional($senior)->first_name ?? 'Senior';
            $lastName = optional($senior)->last_name ?? 'User';
            $initial = strtoupper(substr($firstName, 0, 1));
        @endphp
        <a href="{{ route('staff.messages.show', $c->id) }}"
           class="conversation-item d-flex align-items-center gap-3 px-3 py-3 border-bottom text-decoration-none text-dark">
            <div class="rounded-circle d-flex align-items-center justify-content-center shrink-0 fw-bold text-white"
                 style="width:42px;height:42px;background:#0f766e;font-size:0.95rem;">
                {{ $initial }}
            </div>
            <div class="grow min-w-0">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="fw-semibold text-truncate" style="font-size:0.9rem;">
                        {{ $lastName }}, {{ $firstName }}
                    </span>
                    @if(isset($c->unread_count) && $c->unread_count > 0)
                        <span class="badge bg-danger rounded-pill" style="font-size:0.68rem;">
                            {{ $c->unread_count }} new
                        </span>
                    @endif
                </div>
                <p class="text-muted text-truncate mb-0" style="font-size:0.82rem;">
                    {{ \Illuminate\Support\Str::limit(optional($latestMsg)->body ?? '— No messages yet —', 80) }}
                </p>
            </div>
            <div class="text-end shrink-0">
                <small class="text-muted d-block" style="font-size:0.75rem;">
                    {{ optional($c->last_message_at ?? optional($latestMsg)->created_at)->format('M d, g:i A') ?? '—' }}
                </small>
                <i class="bi bi-chevron-right text-muted opacity-50 small"></i>
            </div>
        </a>
    @empty
        <div class="text-center text-muted py-5">
            <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
            <h6 class="fw-semibold text-dark mb-1">No Messages Yet</h6>
            <p class="small mb-0">Incoming conversations from senior citizens will appear here.</p>
        </div>
    @endforelse
</div>

@if(isset($conversations) && method_exists($conversations, 'links') && $conversations->hasPages())
    <div class="mt-3 d-flex justify-content-center">
        {{ $conversations->links() }}
    </div>
@endif

@endsection
