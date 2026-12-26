@extends('layouts.barangay')
@section('title', 'Messages')
@section('page_title', 'Messages')
@section('page_subtitle', 'Private conversations with other admins and your seniors')

@push('styles')
<style>
    .messages-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 16px;
        background: linear-gradient(120deg, var(--primary), #34703a);
        color: #fff;
        border-radius: 14px 14px 0 0;
    }
    .messages-header h4 { margin: 0; color: #fff; font-size: 1rem; font-weight: 750; }
    .messages-header small { display: block; margin-top: 3px; color: rgba(255,255,255,.78); font-size: .75rem; }
    .messages-compose {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 1px solid rgba(255,255,255,.45);
        border-radius: 9px;
        padding: 7px 10px;
        background: rgba(255,255,255,.13);
        color: #fff;
        text-decoration: none;
        white-space: nowrap;
        font-size: .78rem;
        font-weight: 650;
    }
    .messages-compose:hover { background: rgba(255,255,255,.23); color: #fff; }
    .conv-row {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 15px;
        border-bottom: 1px solid var(--os-forest-soft, #edf1ee);
        text-decoration: none;
        color: inherit;
        transition: background .16s ease;
    }
    .conv-row:hover { background: #f4f8f4; }
    .conv-row:last-child { border-bottom: none; }
    .conv-avatar {
        flex: 0 0 42px;
        width: 42px;
        height: 42px;
        display: grid;
        place-items: center;
        border-radius: 14px;
        background: #e6f1e7;
        color: var(--primary);
        font-size: 1rem;
    }
    .conv-content { min-width: 0; flex: 1; }
    .conv-name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .88rem; }
    .conv-preview { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 3px; color: var(--os-text-2, #64748b); font-size: .76rem; }
    .conv-time { align-self: flex-start; padding-top: 2px; color: #748079; white-space: nowrap; font-size: .78rem; }
    .conv-empty { padding: 36px 16px; text-align: center; color: var(--os-text-2, #64748b); }
    .conv-empty-icon { width: 52px; height: 52px; display: grid; place-items: center; margin: 0 auto 10px; border-radius: 18px; background: var(--os-forest-soft, #edf5ee); color: var(--primary); font-size: 1.3rem; }
    .conv-empty { min-height: 230px; display:flex; flex-direction:column; align-items:center; justify-content:center; background:radial-gradient(ellipse at 50% 0%,rgba(220,239,222,.5),transparent 55%),#fff; }
    .conv-empty-icon { width:62px; height:62px; margin-bottom:12px; border:1px solid #d7e9d9; border-radius:21px; box-shadow:0 7px 18px rgba(34,80,38,.09); font-size:1.55rem; }
    .conv-empty strong { font-size:.94rem; }
    .conv-empty .small { max-width:250px; line-height:1.5; }
    .conv-empty-action { display:inline-flex; align-items:center; gap:7px; margin-top:14px; padding:8px 12px; border-radius:9px; background:var(--primary); color:#fff; text-decoration:none; font-size:.76rem; font-weight:650; }
    .conv-empty-action:hover { background:var(--os-forest, #183c1c); color:#fff; }
    body.chat-embed .messages-header { padding: 12px 14px; }
    body.chat-embed .messages-header h4 { font-size: .95rem; }
    body.chat-embed .conv-row { padding: 11px 13px; }
    body.chat-embed .conv-avatar { flex-basis: 40px; width: 40px; height: 40px; }
</style>
@endpush

@section('content')
<div class="content-card p-0 overflow-hidden mb-3">
    <div class="messages-header">
        <div>
        <h4><i class="bi bi-chat-dots-fill me-2"></i>Messages</h4>
        <small>Your private conversations with other admins and seniors.</small>
        </div>
        <a href="{{ route('admin.chat.compose', request('embed') ? ['embed' => 1] : []) }}" class="messages-compose">
            <i class="bi bi-pencil-square"></i><span>New message</span>
        </a>
    </div>
    @forelse($conversations as $c)
        <a href="{{ route('admin.chat.show', ['id' => $c->id, 'embed' => request('embed') ? 1 : null]) }}" class="conv-row">
            <span class="conv-avatar"><i class="bi bi-person-fill"></i></span>
            <span class="conv-content">
                <span class="conv-name fw-semibold d-block">
                    {{ $c->display_name ?? (optional($c->senior)->last_name . ', ' . optional($c->senior)->first_name) }}
                </span>
                <span class="small text-success">{{ $c->display_context ?? 'Senior' }}</span>
                <span class="conv-preview">
                    {{ \Illuminate\Support\Str::limit(optional($c->latestMessage)->body ?? '—', 90) }}
                </span>
            </span>
            <small class="conv-time">{{ optional($c->last_message_at)->format('M d, g:i A') }}</small>
        </a>
    @empty
        <div class="conv-empty">
            <span class="conv-empty-icon"><i class="bi bi-chat-heart"></i></span>
            <strong class="d-block text-dark mb-1">No messages yet</strong>
            <span class="small">Your private conversations with other admins and seniors in the barangay appear here.</span>
            <a href="{{ route('admin.chat.compose', request('embed') ? ['embed' => 1] : []) }}" class="conv-empty-action">
                <i class="bi bi-pencil-square"></i> Start a conversation
            </a>
        </div>
    @endforelse
</div>

@if(method_exists($conversations, 'links'))
    <div class="mt-3">{{ $conversations->links() }}</div>
@endif
@endsection
