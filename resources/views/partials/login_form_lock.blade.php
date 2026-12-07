{{--
    Locks a login form for a few minutes after wrong credentials (System Admin > Settings > Security).
    Expects: $form (form element id), $seconds (seconds left), $message (text before the countdown).
--}}
@if(($seconds ?? 0) > 0)
    <div class="au-alert au-form-lock" role="status" aria-live="polite" data-form-lock="{{ $form }}" data-seconds="{{ $seconds }}">
        <i class="bi bi-hourglass-split" aria-hidden="true"></i>
        <span>{{ $message }} <strong data-form-lock-clock>{{ sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60) }}</strong></span>
    </div>
    <script>
        (() => {
            const notice = document.currentScript.previousElementSibling;
            const form = document.getElementById(notice.dataset.formLock);
            if (!form) return;
            const clock = notice.querySelector('[data-form-lock-clock]');
            const fields = form.querySelectorAll('input:not([type=hidden]), button, select, textarea');
            const end = Date.now() + Number(notice.dataset.seconds) * 1000;
            const setLocked = (locked) => {
                fields.forEach((field) => { field.disabled = locked; });
                form.classList.toggle('is-form-locked', locked);
            };
            const tick = () => {
                const left = Math.max(0, Math.round((end - Date.now()) / 1000));
                clock.textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
                if (left === 0) {
                    setLocked(false);
                    notice.remove();
                    return;
                }
                setTimeout(tick, 1000);
            };
            setLocked(true);
            tick();
        })();
    </script>
    <style>
        .is-form-locked { opacity: .55; pointer-events: none; user-select: none; }
    </style>
@endif
