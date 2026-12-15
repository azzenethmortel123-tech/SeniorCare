{{--
    Centered pop-up that shows a senior's profile, the same for every admin.
    Any button or link with data-senior-view="{{ route('admin.seniors.profile', $id) }}"
    opens it. Edit and document actions inside open as full pages.
--}}
@once
<style>
    /* Above the floating menu and chat buttons. */
    .senior-view-modal { z-index: 10010 !important; }
    body.svm-open .modal-backdrop { z-index: 10005 !important; }
    .senior-view-modal .modal-dialog { max-width: min(1100px, 94vw); }
    .senior-view-modal .modal-content {
        border: 0; border-radius: 18px; overflow: hidden;
        background: var(--os-ivory, #F7F3E9);
        box-shadow: 0 24px 60px rgba(18, 59, 42, .28);
        border-top: 5px solid var(--os-amber, #D49A3A);
    }
    .senior-view-modal .svm-close {
        position: absolute; top: 10px; right: 12px; z-index: 3;
        width: 34px; height: 34px; border-radius: 50%; border: 1px solid var(--os-border, #E4DED0);
        background: #fff; color: var(--os-text, #26372D); display: inline-flex; align-items: center; justify-content: center;
        font-size: 1rem; box-shadow: 0 4px 12px rgba(0,0,0,.12);
    }
    .senior-view-modal .svm-close:hover { background: var(--os-beige, #EAE6DC); }
    .senior-view-modal .svm-frame { display: block; width: 100%; height: min(82vh, 860px); border: 0; background: var(--os-ivory, #F7F3E9); }
    .senior-view-modal .svm-loading {
        position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; gap: 10px;
        color: var(--os-text-2, #68756C); font-weight: 700; background: var(--os-ivory, #F7F3E9);
    }
    .senior-view-modal.is-loaded .svm-loading { display: none; }
    @media (max-width: 576px) {
        .senior-view-modal .modal-dialog { max-width: none; margin: 8px; }
        .senior-view-modal .svm-frame { height: calc(100vh - 32px); }
    }
</style>

<div class="modal fade senior-view-modal" id="seniorViewModal" tabindex="-1" aria-label="Senior profile" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content position-relative">
            <button type="button" class="svm-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            <div class="svm-loading"><span class="spinner-border spinner-border-sm"></span> Loading profile…</div>
            <iframe class="svm-frame" title="Senior profile"></iframe>
        </div>
    </div>
</div>

<script>
(function () {
    var profileUrl = @json(route('admin.seniors.profile', ['id' => '__ID__'], false));
    function setup() {
        var el = document.getElementById('seniorViewModal');
        if (!el || !window.bootstrap) return;
        // Keep the pop-up at the end of <body> so no page container clips it.
        if (el.parentElement !== document.body) document.body.appendChild(el);
        var frame = el.querySelector('.svm-frame');
        var modal = bootstrap.Modal.getOrCreateInstance(el);

        frame.addEventListener('load', function () {
            if (frame.getAttribute('src')) el.classList.add('is-loaded');
        });
        el.addEventListener('show.bs.modal', function () { document.body.classList.add('svm-open'); });
        el.addEventListener('hidden.bs.modal', function () {
            document.body.classList.remove('svm-open');
            el.classList.remove('is-loaded');
            frame.removeAttribute('src');
        });

        document.addEventListener('click', function (event) {
            var trigger = event.target.closest('[data-senior-view]');
            if (!trigger) return;
            // Ctrl/Cmd-click still opens the full profile page in a new tab.
            if (trigger.tagName === 'A' && (event.ctrlKey || event.metaKey || event.shiftKey)) return;
            event.preventDefault();
            el.classList.remove('is-loaded');
            frame.setAttribute('src', trigger.getAttribute('data-senior-view'));
            modal.show();
        });

        // ?view=ID (coming back from a document or edit page) reopens that senior's pop-up.
        var params = new URLSearchParams(window.location.search);
        var viewId = params.get('view');
        if (viewId && /^\d+$/.test(viewId)) {
            frame.setAttribute('src', profileUrl.replace('__ID__', viewId));
            modal.show();
            params.delete('view');
            var rest = params.toString();
            history.replaceState(null, '', window.location.pathname + (rest ? '?' + rest : '') + window.location.hash);
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', setup);
    else setup();
})();
</script>
@endonce
