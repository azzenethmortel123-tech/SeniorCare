{{-- Shows the page's result message (saved, sent, error…) as a centered pop-up instead of a bar at the top.
     Inline alerts with the same text are hidden so the message is not shown twice. --}}
@once
@php
    $flashItems = collect([
        ['success', session('success')],
        ['success', is_string(session('status')) ? session('status') : null],
        ['warning', session('warning')],
        ['error', session('error')],
        ['error', isset($errors) && $errors->any() ? $errors->first() : null],
    ])->filter(fn ($item) => filled($item[1]))->unique(fn ($item) => $item[1])->values();
    // Senior portal follows the chosen language (Tagalog by default); admin pages use English.
    $flashTagalog = !session()->has('role') && app()->getLocale() === 'tl';
    $flashTone = $flashItems->contains(fn ($item) => $item[0] === 'error') ? 'error'
        : ($flashItems->contains(fn ($item) => $item[0] === 'warning') ? 'warning' : 'success');
    // Senior sign-in: only the welcome line, with the OSCA logo, no "Tapos na!".
    $flashWelcome = $flashItems->isEmpty() && is_string(session('welcome')) ? session('welcome') : null;
@endphp
@if($flashWelcome)
    <dialog class="osca-flash-dialog tone-success" id="oscaFlashDialog" aria-labelledby="oscaFlashTitle">
        <div class="osca-flash-box is-welcome">
            <button type="button" class="osca-flash-x" data-flash-close aria-label="{{ $flashTagalog ? 'Isara' : 'Close' }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            <img src="{{ osca_logo() }}" alt="" class="osca-flash-logo" width="72" height="72">
            <h2 id="oscaFlashTitle">{{ $flashWelcome }}</h2>
        </div>
    </dialog>
@elseif($flashItems->isNotEmpty())
    <dialog class="osca-flash-dialog tone-{{ $flashTone }}" id="oscaFlashDialog" aria-labelledby="oscaFlashTitle">
        <div class="osca-flash-box">
            <div class="osca-flash-badge">
                <i class="bi {{ ['success' => 'bi-check-lg', 'warning' => 'bi-exclamation-lg', 'error' => 'bi-x-lg'][$flashTone] }}"></i>
            </div>
            <h2 id="oscaFlashTitle">{{ ($flashTagalog ? ['success' => 'Tapos na!', 'warning' => 'Paalala', 'error' => 'May problema'] : ['success' => 'Done!', 'warning' => 'Heads up', 'error' => 'Something went wrong'])[$flashTone] }}</h2>
            @foreach($flashItems as [$kind, $text])
                <p class="osca-flash-text {{ $kind }}" data-flash-text>{{ $text }}</p>
            @endforeach
            <button type="button" class="btn {{ $flashTone === 'error' ? 'btn-danger' : 'btn-success' }} osca-flash-ok" data-flash-close autofocus>{{ $flashTagalog ? 'Sige' : 'OK' }}</button>
        </div>
    </dialog>
@endif
@if($flashWelcome || $flashItems->isNotEmpty())
    <style>
        .osca-flash-dialog { width: min(420px, calc(100vw - 32px)); padding: 0; border: 0; border-radius: 18px; background: transparent; }
        .osca-flash-dialog::backdrop { background: rgba(13, 36, 15, .45); backdrop-filter: blur(2px); }
        .osca-flash-dialog[open] { animation: osca-flash-in .2s ease-out; }
        .osca-flash-box { padding: 26px 24px 20px; border: 1px solid var(--os-beige, #dbe5dc); border-top: 5px solid var(--flash-accent); border-radius: 18px; background: #fff; box-shadow: 0 24px 60px rgba(13, 36, 15, .3); text-align: center; }
        .osca-flash-dialog.tone-success { --flash-accent: var(--os-success, #2f7d3a); --flash-soft: var(--os-success-soft, #e7f4e9); }
        .osca-flash-dialog.tone-warning { --flash-accent: var(--os-warning, #d97706); --flash-soft: var(--os-warning-soft, #fef3c7); }
        .osca-flash-dialog.tone-error { --flash-accent: var(--os-danger, #b42318); --flash-soft: var(--os-danger-soft, #fdecea); }
        .osca-flash-badge { display: grid; width: 60px; height: 60px; margin: 0 auto 12px; place-items: center; border-radius: 50%; background: var(--flash-soft); color: var(--flash-accent); font-size: 1.8rem; }
        .osca-flash-box.is-welcome { position: relative; padding: 30px 28px 26px; }
        .osca-flash-x { position: absolute; top: 8px; right: 8px; display: grid; width: 32px; height: 32px; place-items: center; padding: 0; border: 0; border-radius: 50%; background: transparent; color: var(--os-text-2, #64748b); font-size: .95rem; cursor: pointer; }
        .osca-flash-x:hover { background: var(--os-ivory, #f1f5f9); color: var(--os-forest-hover, #123015); }
        .osca-flash-logo { display: block; width: 72px; height: 72px; margin: 0 auto 12px; border-radius: 50%; object-fit: cover; box-shadow: 0 0 0 4px var(--os-success-soft, #e7f4e9); }
        .osca-flash-box h2 { margin: 0 0 6px; color: var(--os-forest-hover, #123015); font-size: 1.15rem; font-weight: 800; }
        .osca-flash-text { margin: 0 0 6px; color: var(--os-text-soft, #334155); font-size: .93rem; line-height: 1.5; white-space: pre-line; }
        .osca-flash-text.error { color: var(--os-danger, #b42318); }
        .osca-flash-ok { min-width: 120px; min-height: 40px; margin-top: 10px; border-radius: 10px; font-weight: 700; }
        @keyframes osca-flash-in { from { opacity: 0; transform: translateY(8px) scale(.97); } to { opacity: 1; transform: none; } }
        @media (prefers-reduced-motion: reduce) { .osca-flash-dialog[open] { animation: none; } }
    </style>
    <script>
        (() => {
            const dialog = document.getElementById('oscaFlashDialog');
            if (!dialog || typeof dialog.showModal !== 'function') return;
            const show = () => {
                document.body.appendChild(dialog);
                // Hide the same message where the page printed it inline (alert bars at the top).
                const texts = Array.from(dialog.querySelectorAll('[data-flash-text]')).map((el) => el.textContent.trim().replace(/\s+/g, ' '));
                document.querySelectorAll('.alert, .osca-flash').forEach((alert) => {
                    if (dialog.contains(alert)) return;
                    const content = alert.textContent.trim().replace(/\s+/g, ' ');
                    if (texts.some((text) => text && content.includes(text))) alert.style.display = 'none';
                });
                dialog.showModal();
            };
            dialog.querySelector('[data-flash-close]').addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', show); else show();
        })();
    </script>
@endif
@endonce
