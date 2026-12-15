{{-- Centered message pop-up for pages that used the browser's alert() box. Same look as partials/flash_popup.
     JS: oscaMessage('Text…')  or  oscaMessage('Text…', 'error')   (tone: warning | error | success) --}}
@once
<dialog class="osca-flash-dialog tone-warning" id="oscaMessageDialog" aria-labelledby="oscaMessageTitle">
    <div class="osca-flash-box">
        <div class="osca-flash-badge"><i class="bi bi-exclamation-lg" data-message-icon></i></div>
        <h2 id="oscaMessageTitle" data-message-title>Paalala</h2>
        <p class="osca-flash-text" data-message-text></p>
        <button type="button" class="btn btn-success osca-flash-ok" data-message-close>Sige</button>
    </div>
</dialog>
<style>
    .osca-flash-dialog { width: min(420px, calc(100vw - 32px)); padding: 0; border: 0; border-radius: 18px; background: transparent; }
    .osca-flash-dialog::backdrop { background: rgba(13, 36, 15, .45); backdrop-filter: blur(2px); }
    .osca-flash-dialog[open] { animation: osca-flash-in .2s ease-out; }
    .osca-flash-box { padding: 26px 24px 20px; border: 1px solid var(--os-beige, #dbe5dc); border-top: 5px solid var(--flash-accent); border-radius: 18px; background: #fff; box-shadow: 0 24px 60px rgba(13, 36, 15, .3); text-align: center; }
    .osca-flash-dialog.tone-success { --flash-accent: var(--os-success, #2f7d3a); --flash-soft: var(--os-success-soft, #e7f4e9); }
    .osca-flash-dialog.tone-warning { --flash-accent: var(--os-warning, #d97706); --flash-soft: var(--os-warning-soft, #fef3c7); }
    .osca-flash-dialog.tone-error { --flash-accent: var(--os-danger, #b42318); --flash-soft: var(--os-danger-soft, #fdecea); }
    .osca-flash-badge { display: grid; width: 60px; height: 60px; margin: 0 auto 12px; place-items: center; border-radius: 50%; background: var(--flash-soft); color: var(--flash-accent); font-size: 1.8rem; }
    .osca-flash-box h2 { margin: 0 0 6px; color: var(--os-forest-hover, #123015); font-size: 1.15rem; font-weight: 800; }
    .osca-flash-text { margin: 0 0 6px; color: var(--os-text-soft, #334155); font-size: .93rem; line-height: 1.5; white-space: pre-line; }
    .osca-flash-ok { min-width: 120px; min-height: 40px; margin-top: 10px; border-radius: 10px; font-weight: 700; }
    @keyframes osca-flash-in { from { opacity: 0; transform: translateY(8px) scale(.97); } to { opacity: 1; transform: none; } }
    @media (prefers-reduced-motion: reduce) { .osca-flash-dialog[open] { animation: none; } }
</style>
<script>
    (() => {
        const dialog = document.getElementById('oscaMessageDialog');
        const titles = { warning: 'Paalala', error: 'May problema', success: 'Tapos na!' };
        const icons = { warning: 'bi-exclamation-lg', error: 'bi-x-lg', success: 'bi-check-lg' };
        window.oscaMessage = (text, tone = 'warning') => {
            if (!dialog || typeof dialog.showModal !== 'function') { window.alert(text); return; }
            tone = titles[tone] ? tone : 'warning';
            dialog.className = 'osca-flash-dialog tone-' + tone;
            dialog.querySelector('[data-message-title]').textContent = titles[tone];
            dialog.querySelector('[data-message-icon]').className = 'bi ' + icons[tone];
            dialog.querySelector('[data-message-text]').textContent = text;
            if (!dialog.open) dialog.showModal();
            dialog.querySelector('[data-message-close]').focus();
        };
        dialog?.querySelector('[data-message-close]').addEventListener('click', () => dialog.close());
        dialog?.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
    })();
</script>
@endonce
