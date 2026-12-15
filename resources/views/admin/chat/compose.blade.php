<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Message - SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
<style>
    :root { --primary-green: var(--os-forest-2, #225026); --border: var(--os-beige, #e2e8f0); --muted: var(--os-text-2, #64748b); }
    * { box-sizing: border-box; }
    body { margin: 0; background: var(--os-ivory, #f4f6f5); color: #17251b; font-family: Arial, Helvetica, sans-serif; }
    .compose-page { max-width: 560px; margin: 12px auto; padding: 0 10px; }
    body.head-chat-page { font-size: .88rem; }
    .head-chat-workspace { min-height: 100vh; margin-left: 260px; }
    .workspace-banner { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 14px 28px; background: #fff; border-bottom: 1px solid var(--os-border-strong, #cbd5e1); }
    #headBellWrap #adminBellBtn { color: #52685a !important; }
    .head-chat-content { padding: 20px 28px; }
    body.head-chat-page .compose-page { max-width: 760px; margin: 0 auto; padding: 0; }
    @media (max-width: 991.98px) {
        .head-chat-workspace { margin-left: 0; }
        .head-chat-content { padding: 15px; }
        .workspace-banner { padding: 12px 15px; }
    }
    .compose-card { background: #fff; border: 1px solid var(--os-beige, #d9e1dc); border-radius: 6px; overflow: hidden; }
    .compose-head { padding: 10px 12px; background: var(--primary-green); color: #fff; }
    .compose-head h5 { margin: 0; font-size: .88rem; font-weight: 700; }
    .compose-head p { margin: 2px 0 0; color: rgba(255,255,255,.78); font-size: .78rem; }
    .compose-form { padding: 12px; }
    .field { margin-bottom: 9px; }
    .field label { display: block; margin-bottom: 4px; font-size: .78rem; font-weight: 650; }
    .field select, .field textarea { width: 100%; border: 1px solid var(--os-border-strong, #cbd5e1); border-radius: 5px; padding: 7px 9px; font: inherit; font-size: .8rem; }
    .field textarea { min-height: 78px; resize: vertical; }
    .actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 12px; }
    .actions a, .actions button { border: 1px solid var(--border); border-radius: 5px; padding: 6px 9px; font-size: .78rem; text-decoration: none; cursor: pointer; }
    .actions a { color: var(--os-text-soft, #475569); background: #fff; }
    .actions button { color: #fff; background: var(--primary-green); border-color: var(--primary-green); }
    body.embed { background: #fff; }
    body.embed .compose-page { max-width: 100%; margin: 0; padding: 0; }
    body.embed .compose-card { border: 0; border-radius: 0; }
    body.embed .compose-head { padding: 10px 12px; }
    body.embed .compose-form { padding: 12px; }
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
<div class="compose-page">
    <div class="compose-card">
        <div class="compose-head">
            <h5><i class="bi bi-pencil-square me-2"></i>New Message</h5>
            <p>
                @if(session('role') === 'federation_president')
                    Send a private message to a Barangay Admin.
                @else
                    Send a private message to an admin or an approved senior.
                @endif
            </p>
        </div>
        <form method="POST" action="{{ route('admin.chat.compose.store') }}" class="compose-form">
            @csrf
            @if(request('embed'))<input type="hidden" name="embed" value="1">@endif
            <div class="field">
                <label for="recipient">Recipient</label>
                <select id="recipient" name="recipient" required>
                    <option value="">Select a recipient</option>
                    @if($adminRecipients->isNotEmpty())
                        <optgroup label="Admins">
                            @foreach($adminRecipients as $recipient)
                                <option value="{{ $recipient['value'] }}" @selected(old('recipient') === $recipient['value'])>
                                    {{ $recipient['name'] }} — {{ $recipient['role'] }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endif
                    @if($seniors->isNotEmpty())
                        <optgroup label="Seniors">
                            @foreach($seniors as $senior)
                                <option value="senior:{{ $senior->id }}" @selected(old('recipient') === 'senior:' . $senior->id)>
                                    {{ $senior->last_name }}, {{ $senior->first_name }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endif
                </select>
            </div>
            <div class="field">
                <label for="messageBody">Message</label>
                <textarea id="messageBody" name="body" maxlength="2000" required placeholder="Type your message..."></textarea>
            </div>
            <div class="actions">
                <a href="{{ route('admin.chat.inbox', ['embed' => request('embed') ? 1 : null]) }}">Cancel</a>
                <button type="submit"><i class="bi bi-send me-1"></i>Send Message</button>
            </div>
        </form>
    </div>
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
