@once
{{-- Included by several layouts and sidebars; render it once per page. --}}
{{-- Floating chat — uses admin/chat views (inbox + show) via embed mode --}}
<style>
body { --admin-chat-green: var(--os-forest-2, #225026); --admin-chat-green-dark: var(--os-forest, #183c1c); }
.float-chat-btn {
    position: fixed;
    bottom: 20px;
    right: 20px;
    width: 50px;
    height: 50px;
    border-radius: 8px;
    background: var(--admin-chat-green);
    color: #fff;
    border: none;
    box-shadow: 0 3px 10px rgba(24,60,28,.22);
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    cursor: pointer;
    transition: transform .2s ease, box-shadow .2s ease;
}
.float-chat-btn:hover {
    transform: translateY(-3px) scale(1.04);
    box-shadow: 0 5px 14px rgba(24,60,28,.28);
    color: #fff;
}
.float-chat-btn:focus-visible { outline: 3px solid #86b98b; outline-offset: 4px; }
.float-chat-window {
    position: fixed;
    bottom: 82px;
    right: 20px;
    width: 360px;
    max-width: min(360px, calc(100vw - 24px));
    height: 510px;
    max-height: calc(100dvh - 104px);
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 8px 28px rgba(15,23,42,.20);
    z-index: 9999;
    display: none;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid rgba(203,213,225,.9);
    transform-origin: bottom right;
}
.float-chat-window.open { display: flex; animation: chat-window-in .18s ease-out; }
@keyframes chat-window-in {
    from { opacity: 0; transform: translateY(10px) scale(.97); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}
.float-chat-header {
    background: linear-gradient(120deg, var(--os-forest-2, #225026), var(--os-forest-2, #32713a));
    color: #fff;
    padding: 10px 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-shrink: 0;
}
.float-chat-brand { display: flex; align-items: center; gap: 10px; min-width: 0; }
.float-chat-brand-icon {
    width: 32px;
    height: 32px;
    display: grid;
    place-items: center;
    border-radius: 6px;
    background: rgba(255,255,255,.16);
    font-size: 1.12rem;
}
.float-chat-brand strong { display: block; font-size: .96rem; line-height: 1.2; }
.float-chat-brand small { display: block; margin-top: 2px; color: rgba(255,255,255,.76); font-size: .78rem; font-weight: 400; }
.float-chat-actions { display: flex; align-items: center; gap: 4px; }
.float-chat-header button {
    width: 34px;
    height: 34px;
    display: grid;
    place-items: center;
    background: rgba(255,255,255,.12);
    border: none;
    color: #fff;
    cursor: pointer;
    font-size: .95rem;
    border-radius: 5px;
    transition: background .15s ease, transform .15s ease;
}
.float-chat-header button:hover { background: rgba(255,255,255,.25); transform: translateY(-1px); }
.float-chat-header button:focus-visible { outline: 2px solid #fff; outline-offset: 2px; }
.float-chat-frame {
    flex: 1;
    width: 100%;
    border: none;
    background: #fff;
}

/* Room under the last row of a page, so the chat button never covers page links or buttons at the end. */
body::after { content: ""; display: block; height: 76px; }
body.embed::after { content: none; }
@media print { body::after { content: none; } }

@media (max-width: 575.98px) {
    .float-chat-btn { right: 14px; bottom: 14px; width: 48px; height: 48px; }
    .float-chat-window {
        right: 8px;
        bottom: 72px;
        width: calc(100vw - 16px);
        max-width: none;
        /* Phones: the panel fills the screen above the chat button, so no page shows through around it. */
        top: 8px;
        height: auto;
        max-height: none;
        border-radius: 8px;
    }
}
</style>

<button type="button" class="float-chat-btn" id="floatChatBtn" title="Messages" aria-label="Open messages" aria-expanded="false">
    <i class="bi bi-chat-dots-fill"></i>
</button>

<div class="float-chat-window" id="floatChatWindow" role="dialog" aria-label="Admin messages" aria-modal="false">
    <div class="float-chat-header">
        <div class="float-chat-brand">
            <span class="float-chat-brand-icon"><i class="bi bi-chat-heart-fill"></i></span>
            <span><strong>Messages</strong><small>{{ session('role') === 'federation_president' ? 'Connect with Barangay Admins' : 'Connect with admins and seniors' }}</small></span>
        </div>
        <div class="float-chat-actions">
            <button type="button" id="fcCompose" title="Compose message" aria-label="Compose message"><i class="bi bi-pencil-square"></i></button>
            <button type="button" id="fcRefresh" title="Refresh inbox" aria-label="Refresh inbox"><i class="bi bi-arrow-clockwise"></i></button>
            <button type="button" id="floatChatClose" title="Close" aria-label="Close messages"><i class="bi bi-x-lg"></i></button>
        </div>
    </div>
    <iframe
        id="floatChatFrame"
        class="float-chat-frame"
        src="about:blank"
        title="Messages"
    ></iframe>
</div>

<script>
(function () {
    var inboxUrl = @json(route('admin.chat.inbox', ['embed' => 1]));
    var btn = document.getElementById('floatChatBtn');
    var win = document.getElementById('floatChatWindow');
    var frame = document.getElementById('floatChatFrame');
    var closeBtn = document.getElementById('floatChatClose');
    var refreshBtn = document.getElementById('fcRefresh');
    var composeBtn = document.getElementById('fcCompose');
    var composeUrl = @json(route('admin.chat.compose', ['embed' => 1]));
    var loaded = false;

    function openWin() {
        win.classList.add('open');
        btn.setAttribute('aria-expanded', 'true');
        if (!loaded) {
            frame.src = inboxUrl;
            loaded = true;
        }
    }
    function closeWin() {
        win.classList.remove('open');
        btn.setAttribute('aria-expanded', 'false');
    }

    if (btn) {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            if (win.classList.contains('open')) closeWin();
            else openWin();
        });
    }
    if (closeBtn) closeBtn.addEventListener('click', closeWin);
    if (composeBtn) {
        composeBtn.addEventListener('click', function () {
            openWin();
            frame.src = composeUrl;
            loaded = true;
        });
    }
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            frame.src = inboxUrl;
        });
    }

    document.addEventListener('click', function (e) {
        if (!win.classList.contains('open')) return;
        if (!win.contains(e.target) && e.target !== btn && !(btn && btn.contains(e.target))) {
            closeWin();
        }
    });
})();
</script>
@endonce
