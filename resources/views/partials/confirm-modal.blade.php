{{-- Centered confirmation pop-up for every admin page (replaces the browser's confirm() box).
     Works without Bootstrap JS. Usage:
       <form data-confirm="Send this to all barangays?"> ... </form>
       <button type="submit" data-confirm="...">  or  <a href="..." data-confirm="...">
     Optional: data-confirm-title, data-confirm-ok (button text), data-confirm-tone="danger|success|warning". --}}
@once
<dialog class="osca-confirm" id="oscaConfirmDialog" aria-labelledby="oscaConfirmTitle" aria-describedby="oscaConfirmMessage">
    <form method="dialog" class="osca-confirm-box">
        <div class="osca-confirm-icon" id="oscaConfirmIcon"><i class="bi bi-question-lg"></i></div>
        <h2 id="oscaConfirmTitle">Are you sure?</h2>
        <p id="oscaConfirmMessage"></p>
        <div class="osca-confirm-actions">
            <button type="submit" value="cancel" class="btn btn-outline-secondary" id="oscaConfirmCancel">Cancel</button>
            <button type="submit" value="ok" class="btn btn-success" id="oscaConfirmOk">Yes, continue</button>
        </div>
    </form>
</dialog>

<style>
    .osca-confirm { width: min(440px, calc(100vw - 32px)); max-width: none; padding: 0; border: 0; border-radius: 16px; background: transparent; overflow: visible; }
    .osca-confirm::backdrop { background: rgba(13, 36, 15, .55); backdrop-filter: blur(2px); }
    .osca-confirm[open] { animation: osca-confirm-in .18s ease-out; }
    .osca-confirm-box { margin: 0; padding: 28px 26px 22px; border: 1px solid var(--os-beige, #dbe5dc); border-top: 5px solid var(--osca-confirm-accent, var(--os-warning, #d97706)); border-radius: 16px; background: #fff; box-shadow: 0 24px 60px rgba(13, 36, 15, .3); text-align: center; }
    .osca-confirm-icon { display: grid; width: 58px; height: 58px; margin: 0 auto 14px; place-items: center; border-radius: 50%; background: var(--osca-confirm-soft, var(--os-warning-soft, #fef3c7)); color: var(--osca-confirm-accent, var(--os-warning, #b45309)); font-size: 1.6rem; }
    .osca-confirm-box h2 { margin: 0 0 6px; color: var(--os-forest-hover, #123015); font-size: 1.15rem; font-weight: 800; }
    .osca-confirm-box p { margin: 0; color: var(--os-text-soft, #475569); font-size: .94rem; line-height: 1.5; white-space: pre-line; }
    .osca-confirm-actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-top: 22px; }
    .osca-confirm-actions .btn { min-width: 130px; min-height: 42px; border-radius: 10px; font-weight: 700; }
    .osca-confirm.tone-danger { --osca-confirm-accent: var(--os-danger, #b42318); --osca-confirm-soft: var(--os-danger-soft, #fdecea); }
    .osca-confirm.tone-success { --osca-confirm-accent: var(--os-success, #2f7d3a); --osca-confirm-soft: var(--os-success-soft, #e7f4e9); }
    .osca-confirm.tone-warning { --osca-confirm-accent: var(--os-warning, #d97706); --osca-confirm-soft: var(--os-warning-soft, #fef3c7); }
    @keyframes osca-confirm-in { from { opacity: 0; transform: translateY(8px) scale(.97); } to { opacity: 1; transform: none; } }
    @media (max-width: 575.98px) { .osca-confirm-actions .btn { flex: 1 1 0; min-width: 0; } }
    @media (prefers-reduced-motion: reduce) { .osca-confirm[open] { animation: none; } }
</style>

<script>
(() => {
    const dialog = document.getElementById('oscaConfirmDialog');
    if (!dialog || typeof dialog.showModal !== 'function') return; // very old browser: forms submit without the pop-up
    document.body.appendChild(dialog);

    const titleEl = document.getElementById('oscaConfirmTitle');
    const messageEl = document.getElementById('oscaConfirmMessage');
    const okButton = document.getElementById('oscaConfirmOk');
    const iconEl = document.getElementById('oscaConfirmIcon');
    const ICONS = { danger: 'bi-exclamation-triangle-fill', success: 'bi-check2-circle', warning: 'bi-question-lg' };
    let onConfirm = null;

    const guessTone = (text) => /(delete|burahin|archive|i-archive|reject|tanggihan|alisin|remove|deactivate|ibalik)/i.test(text) ? 'danger' : 'warning';

    const ask = (source, proceed) => {
        const message = source.dataset.confirm || 'Continue with this action?';
        const tone = source.dataset.confirmTone || guessTone(message + ' ' + (source.textContent || ''));
        dialog.className = 'osca-confirm tone-' + tone;
        titleEl.textContent = source.dataset.confirmTitle || 'Are you sure?';
        messageEl.textContent = message;
        okButton.textContent = source.dataset.confirmOk || 'Yes, continue';
        okButton.className = 'btn ' + (tone === 'danger' ? 'btn-danger' : 'btn-success');
        iconEl.innerHTML = '<i class="bi ' + (ICONS[tone] || ICONS.warning) + '"></i>';
        onConfirm = proceed;
        dialog.returnValue = '';
        dialog.showModal();
        okButton.focus();
    };

    dialog.addEventListener('close', () => {
        const proceed = onConfirm;
        onConfirm = null;
        if (dialog.returnValue === 'ok' && proceed) proceed();
    });
    dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close('cancel'); });

    const submitConfirmed = (form, submitter) => {
        form.dataset.oscaConfirmed = 'true';
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit(submitter && submitter.form === form ? submitter : undefined);
        } else {
            form.submit();
        }
    };

    // Buttons and links that ask before acting.
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('button[data-confirm], a[data-confirm], input[type="submit"][data-confirm]');
        if (!trigger || trigger.disabled) return;
        event.preventDefault();
        event.stopPropagation();
        ask(trigger, () => {
            if (trigger.tagName === 'A') {
                window.location.href = trigger.href;
            } else if (trigger.form) {
                submitConfirmed(trigger.form, trigger);
            }
        });
    }, true);

    // Forms that ask before submitting.
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.dataset.oscaConfirmed === 'true') {
            delete form.dataset.oscaConfirmed;
            return;
        }
        if (!form.hasAttribute('data-confirm')) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        ask(form, () => submitConfirmed(form, event.submitter));
    }, true);
})();
</script>
@endonce
@include('partials.flash_popup')
