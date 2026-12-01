@extends('layouts.staff')

@section('title', 'Conversation')
@section('page_title', 'Conversation')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="{{ route('staff.messages') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back to Inbox
    </a>
</div>

<div class="content-card" style="display:flex;flex-direction:column;height:calc(100vh - 220px);min-height:420px;">
    {{-- Header --}}
    <div class="px-3 py-3 border-bottom d-flex align-items-center gap-3">
        @php
            $senior = optional($conversation->senior);
            $initial = strtoupper(substr($senior->first_name ?? 'S', 0, 1));
        @endphp
        <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white shrink-0"
             style="width:40px;height:40px;background:#0f766e;font-size:0.9rem;">
            {{ $initial }}
        </div>
        <div>
            <div class="fw-semibold" style="font-size:0.95rem;">
                {{ $senior->last_name ?? '—' }}, {{ $senior->first_name ?? 'Senior' }}
            </div>
            <small class="text-muted">Senior Citizen</small>
        </div>
    </div>

    {{-- Messages --}}
    <div class="grow overflow-auto p-3" id="chatBody" style="background:#f8fafc;">
        @foreach($conversation->messages as $msg)
            @php $mine = $msg->sender_type === 'admin'; @endphp
            <div class="d-flex mb-3 {{ $mine ? 'justify-content-end' : 'justify-content-start' }}">
                <div class="px-3 py-2 rounded-3 {{ $mine ? 'chat-bubble--mine' : 'chat-bubble--other' }}" style="max-width:75%; font-size:0.9rem; line-height:1.45;">
                    <div class="small fw-semibold mb-1" style="opacity:0.85;font-size:0.72rem;">
                        {{ method_exists($msg, 'senderLabel') ? $msg->senderLabel() : ($mine ? 'You' : 'Senior') }}
                    </div>
                    <div>{{ $msg->body }}</div>
                    <div class="small mt-1 text-end" style="opacity:0.75;font-size:0.7rem;">
                        {{ optional($msg->created_at)->format('M d, g:i A') }}
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if(!request()->boolean('read_receipt'))
        <form id="chatReadReceiptForm" method="POST" action="{{ route('staff.messages.read', $conversation->id) }}" class="d-none">
            @csrf
            <button type="submit">Mark messages as read</button>
        </form>
    @endif

    {{-- Reply form --}}
    <div class="p-3 border-top">
        <form method="POST" action="{{ route('staff.messages.reply', $conversation->id) }}" class="d-flex gap-2">
            @csrf
            <input type="text"
                   name="body"
                   class="form-control form-control-sm"
                   placeholder="Type a reply..."
                   required
                   autocomplete="off">
            <button type="submit" class="btn btn-teal btn-sm px-3">
                <i class="bi bi-send-fill"></i>
            </button>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const el = document.getElementById('chatBody');
    if (el) el.scrollTop = el.scrollHeight;
    document.getElementById('chatReadReceiptForm')?.requestSubmit();
</script>
@endpush
@endsection
