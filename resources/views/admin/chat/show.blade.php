<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --primary-green: var(--os-forest-2, #225026); --light-bg: var(--os-ivory, #f4f6f9); }
        body { background: var(--light-bg); font-family: Arial, Helvetica, sans-serif; margin: 0; color: #17251b; }
        body.head-chat-page { font-size: .88rem; }
        .head-chat-workspace { min-height: 100vh; margin-left: 260px; }
        .workspace-banner { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 14px 28px; background: #fff; border-bottom: 1px solid var(--os-border-strong, #cbd5e1); }
        #headBellWrap #adminBellBtn { color: #52685a !important; }
        .head-chat-content { padding: 20px 28px; }
        body.head-chat-page .page { max-width: 100%; margin: 0 auto; padding: 0; }
        body.head-chat-page .chat-wrap { height: min(72vh, 760px); min-height: 420px; }
        @media (max-width: 991.98px) {
            .head-chat-workspace { margin-left: 0; }
            .head-chat-content { padding: 15px; }
            .workspace-banner { padding: 12px 15px; }
        }
        .page { max-width: 640px; margin: 12px auto; padding: 0 10px; }
        .chat-wrap {
            background: #fff; border-radius: 6px; border: 1px solid var(--os-beige, #d9e1dc);
            box-shadow: 0 1px 4px rgba(20,40,26,.06); overflow: hidden;
            display: flex; flex-direction: column; height: 64vh; min-height: 320px;
        }
        .chat-head {
            background: var(--primary-green); color: #fff; padding: 8px 11px; font-weight: 650; font-size: .82rem;
        }
        .chat-body { flex: 1; overflow-y: auto; padding: 10px; background: #f5f7f6; }
        .bubble {
            max-width: 82%; padding: 7px 9px; border-radius: 7px;
            margin-bottom: 6px; font-size: 0.8rem; line-height: 1.4;
        }
        .bubble-me { background: var(--primary-green); color: #fff; margin-left: auto; border-bottom-right-radius: 4px; }
        .bubble-them { background: #fff; border: 1px solid var(--os-beige, #e2e8f0); margin-right: auto; border-bottom-left-radius: 4px; }
        .bubble-meta { font-size: .78rem; opacity: 0.85; margin-bottom: 3px; font-weight: 600; }
        .chat-foot { padding: 7px 9px; border-top: 1px solid var(--os-beige, #d9e1dc); }
        .chat-foot .form-control { min-height: 36px; border-radius: 5px; font-size: .8rem; }
        .chat-foot .btn { min-height: 36px; border-radius: 5px; }

        body.embed { background: #fff; }
        body.embed .page { max-width: 100%; margin: 0; padding: 0; height: 100vh; }
        body.embed .chat-wrap { height: 100vh; min-height: 0; border: none; border-radius: 0; box-shadow: none; }
        body.embed .page-back { display: none; }
    </style>
</head>
@php
    $headChatPage = !request('embed') && session('role') === 'head_admin';
@endphp
<body class="{{ request('embed') ? 'embed' : ($headChatPage ? 'head-chat-page' : '') }}">
@if($headChatPage)
    @include('admin.head.partials.sidebar')
    <main class="head-chat-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-light d-lg-none border" id="sidebarToggle" type="button" aria-label="Toggle navigation" aria-controls="sidebarPanel" aria-expanded="false">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h5 class="fw-bold mb-0">Messages &amp; Inquiries</h5>
                    <small class="text-muted">Private conversations with seniors and administrators</small>
                </div>
            </div>
            <div id="headBellWrap">@include('partials.admin_notification_bell')</div>
        </header>
        <div class="head-chat-content">
@endif
<div class="page">
    <div class="page-back mb-2">
        <a href="{{ route('admin.chat.inbox', request('embed') ? ['embed' => 1] : []) }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Inbox
        </a>
    </div>

    <div class="chat-wrap">
        <div class="chat-head d-flex justify-content-between align-items-center">
            <div>
                {{ $conversationTitle }}
                <span class="fw-normal opacity-75" style="font-size: 0.85rem;">· {{ $conversationSubtitle }}</span>
            </div>
            @if(request('embed'))
                <a href="{{ route('admin.chat.inbox', ['embed' => 1]) }}" class="btn btn-sm btn-light py-0 px-2" style="font-size:0.75rem;">
                    <i class="bi bi-arrow-left"></i> Inbox
                </a>
            @endif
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
                <button type="submit" class="btn btn-success px-3" style="background: var(--primary-green); border: none;">
                    <i class="bi bi-send-fill"></i>
                </button>
            </form>
        </div>
    </div>
</div>
<script>
    const el = document.getElementById('chatBody');
    if (el) el.scrollTop = el.scrollHeight;
    document.getElementById('chatReadReceiptForm')?.requestSubmit();
</script>
@if($headChatPage)
        </div>
    </main>
    <script>
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebarPanel = document.getElementById('sidebarPanel');
        if (sidebarToggle && sidebarPanel) {
            sidebarToggle.addEventListener('click', () => {
                const isOpen = sidebarPanel.classList.toggle('show');
                sidebarToggle.setAttribute('aria-expanded', String(isOpen));
            });
        }
    </script>
@endif
</body>
</html>
