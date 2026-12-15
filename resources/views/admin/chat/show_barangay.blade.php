@extends('layouts.barangay')
@section('title', 'Conversation')

@push('styles')
<style>
    .chat-wrap {
        background: #fff; border-radius: 16px; border: 1px solid var(--card-border);
        display: flex; flex-direction: column; height: min(68vh, 650px); min-height: 380px;
        box-shadow: 0 6px 22px rgba(15,23,42,.07); overflow: hidden;
    }
    .chat-head { display:flex; align-items:center; gap:11px; background:linear-gradient(120deg,var(--primary),#34703a); color:#fff; padding:13px 16px; font-weight:700; }
    .chat-head-avatar { width:38px;height:38px;flex:0 0 38px;display:grid;place-items:center;border-radius:13px;background:rgba(255,255,255,.16);font-size:1.05rem; }
    .chat-head-name { min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.9rem; }
    .chat-head-subtitle { display:block;margin-top:2px;color:rgba(255,255,255,.76);font-size:.78rem;font-weight:400; }
    .chat-body { flex: 1; overflow-y: auto; padding: 18px 16px; background:linear-gradient(180deg,var(--os-ivory-2, #f7faf7),#f3f6f8); }
    .bubble { width:fit-content; max-width:84%; padding:10px 13px; border-radius:16px; margin-bottom:12px; font-size:.9rem; line-height:1.48; overflow-wrap:anywhere; box-shadow:0 2px 5px rgba(15,23,42,.045); }
    .bubble-me { background:linear-gradient(145deg,#2f7137,var(--primary)); color:#fff; margin-left:auto; border-bottom-right-radius:5px; }
    .bubble-them { background:#fff; border:1px solid var(--card-border); margin-right:auto; border-bottom-left-radius:5px; }
    .bubble-meta { font-size:.78rem; opacity:.78; margin-bottom:4px; font-weight:650; }
    .chat-foot { padding:11px 12px; border-top:1px solid var(--card-border); background:#fff; }
    .chat-foot .form-control { min-height:42px; border-radius:12px; padding:9px 12px; font-size:.86rem; }
    .chat-send { width:43px;height:42px;display:grid;place-items:center;border-radius:12px;background:var(--primary);color:#fff;border:0; }
    .chat-send:hover { background:var(--os-forest, #183c1c);color:#fff; }
    body.chat-embed .chat-inbox-back { display:none; }
    body.chat-embed .chat-wrap { height:calc(100vh - 48px);height:calc(100dvh - 48px);min-height:0;border-radius:14px; }
    body.chat-embed .chat-body { padding:16px 13px; }
    @media(max-width:575.98px) { .bubble { max-width:91%; } .chat-body { padding:14px 11px; } }
</style>
@endpush

@section('content')
<div class="chat-inbox-back mb-2">
    <a href="{{ route('admin.chat.inbox', request('embed') ? ['embed' => 1] : []) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Messages
    </a>
</div>

<div class="chat-wrap">
    <div class="chat-head">
    <span class="chat-head-avatar"><i class="bi bi-person-fill"></i></span>
    <span class="chat-head-name">
        {{ $conversationTitle }}
        <span class="chat-head-subtitle">{{ $conversationSubtitle }}</span>
    </span>
    </div>

    <div class="chat-body" id="chatBody">
        @foreach($conversation->messages as $msg)
            @php
                $mine = $msg->sender_type === 'admin'
                    && (int) $msg->sender_id === (int) session('admin_id')
                    && ($msg->sender_source ?: 'admins') === session('account_source', 'admins');
            @endphp
            <div class="bubble {{ $mine ? 'bubble-me' : 'bubble-them' }}">
                <div class="bubble-meta">{{ $msg->senderLabel() }}</div>
                <div>{{ $msg->body }}</div>
                <div class="bubble-meta mt-1 text-end">
                    {{ optional($msg->created_at)->format('M d, g:i A') }}
                </div>
            </div>
        @endforeach
    </div>

    @if(!request()->boolean('read_receipt'))
        <form id="chatReadReceiptForm" method="POST" action="{{ route('admin.chat.read', $conversation->id) }}" class="d-none">
            @csrf
            @if(request('embed'))
                <input type="hidden" name="embed" value="1">
            @endif
            <button type="submit">Mark messages as read</button>
        </form>
    @endif

    <div class="chat-foot">
        <form method="POST" action="{{ route('admin.chat.reply', $conversation->id) }}" class="d-flex gap-2">
            @csrf
            @if(request('embed'))
                <input type="hidden" name="embed" value="1">
            @endif
            <input type="text" name="body" class="form-control" placeholder="Type a reply..." required autocomplete="off">
            <button type="submit" class="chat-send" aria-label="Send message">
                <i class="bi bi-send-fill"></i>
            </button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const el = document.getElementById('chatBody');
    if (el) el.scrollTop = el.scrollHeight;
    document.getElementById('chatReadReceiptForm')?.requestSubmit();
</script>
@endpush
