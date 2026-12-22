<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
        body.head-chat-page .card-box { border-radius: 5px; box-shadow: 0 1px 4px rgba(15,23,42,.05); }
        body.head-chat-page .page-top { display: none !important; }
        @media (max-width: 991.98px) {
            .head-chat-workspace { margin-left: 0; }
            .head-chat-content { padding: 15px; }
            .workspace-banner { padding: 12px 15px; }
        }
        .page { max-width: 760px; margin: 12px auto; padding: 0 10px; }
        .card-box {
            background: #fff; border-radius: 6px; border: 1px solid var(--os-beige, #d9e1dc);
            box-shadow: 0 1px 4px rgba(20,40,26,.06); overflow: hidden;
        }
        .card-head {
            background: #f4f7f4; color: var(--os-text-soft, #334155); padding: 9px 12px; font-weight: 650; font-size: .78rem;
            border-bottom: 1px solid #e1e8e2;
        }
        .conv-row {
            display: block; padding: 8px 12px; border-bottom: 1px solid var(--os-forest-soft, #edf1ee); font-size: .82rem;
            text-decoration: none; color: inherit;
        }
        .conv-row:hover { background: #f5f8f5; }
        .conv-row small { font-size: .78rem; }
        .inbox-empty {
            min-height: 200px;
            padding: 20px 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            background: #fff;
        }
        .inbox-empty-art {
            width: 42px;
            height: 42px;
            margin-bottom: 10px;
            display: grid;
            place-items: center;
            border: 1px solid #d7e9d9;
            border-radius: 7px;
            background: var(--os-forest-soft, #edf4ee);
            color: var(--primary-green);
            font-size: 1.25rem;
        }
        .inbox-empty h2 { margin: 0 0 5px; color: var(--os-text, #1f2937); font-size: .95rem; font-weight: 700; }
        .inbox-empty p { max-width: 290px; margin: 0 0 10px; color: var(--os-text-2, #56625A); font-size: .76rem; line-height: 1.45; }
        .inbox-empty-action {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 11px;
            border-radius: 5px;
            background: var(--primary-green);
            color: #fff;
            text-decoration: none;
            font-size: .8rem;
            font-weight: 650;
            transition: background .15s ease;
        }
        .inbox-empty-action:hover { background: var(--os-forest, #183c1c); color: #fff; }
        .inbox-empty-note { margin-top: 13px; color: var(--os-text-3, #94a3b8); font-size: .78rem; }

        /* Embed / floating mode */
        body.embed { background: #fff; }
        body.embed .page { max-width: 100%; margin: 0; padding: 0; }
        body.embed .card-box { border: none; border-radius: 0; box-shadow: none; }
        body.embed .page-top { display: none !important; }
        body.embed .card-head { padding: 8px 12px; font-size: .8rem; }
        body.embed .conv-row { padding: 8px 12px; }
        body.embed .inbox-empty { min-height: 180px; padding: 18px 14px; }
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
    <div class="page-top d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0"><i class="bi bi-chat-dots text-success me-2"></i>Messages</h4>
        <a href="javascript:history.back()" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>

    <div class="card-box">
        <div class="card-head d-flex justify-content-between align-items-center">
            <span>Inbox — {{ ucfirst(str_replace('_', ' ', session('role') ?? 'Admin')) }}</span>
            @unless(request('embed'))
                <a href="{{ route('admin.chat.compose') }}" class="btn btn-sm btn-light py-0 px-2" style="font-size:.78rem;">
                    <i class="bi bi-pencil-square me-1"></i>Compose
                </a>
            @endunless
        </div>

        @forelse($conversations as $c)
            <a href="{{ route('admin.chat.show', ['id' => $c->id, 'embed' => request('embed') ? 1 : null]) }}"
               class="conv-row">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="fw-semibold">
                            {{ $c->display_name ?? (optional($c->senior)->last_name . ', ' . optional($c->senior)->first_name) }}
                            <small class="text-muted">{{ $c->display_context ?? 'Senior' }}</small>
                        </div>
                        <small class="text-muted">
                            {{ \Illuminate\Support\Str::limit(optional($c->latestMessage)->body ?? '—', 70) }}
                        </small>
                    </div>
                    <small class="text-muted text-nowrap ms-2">
                        {{ optional($c->last_message_at)->format('M d, g:i A') }}
                    </small>
                </div>
            </a>
        @empty
            <div class="inbox-empty">
                <div class="inbox-empty-art"><i class="bi bi-chat-heart"></i></div>
                <h2>No messages yet</h2>
                <p>
                    @if(session('role') === 'federation_president')
                        Your private conversations with Barangay Admins appear here.
                    @else
                        Your private conversations with other admins and seniors appear here.
                    @endif
                </p>
                <a href="{{ route('admin.chat.compose', ['embed' => request('embed') ? 1 : null]) }}" class="inbox-empty-action">
                    <i class="bi bi-pencil-square"></i> Start a conversation
                </a>
                <span class="inbox-empty-note">Only you and the recipient can see admin messages.</span>
            </div>
        @endforelse
    </div>

    @if(method_exists($conversations, 'links'))
        <div class="mt-3 px-2">{{ $conversations->withQueryString()->links() }}</div>
    @endif
</div>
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
