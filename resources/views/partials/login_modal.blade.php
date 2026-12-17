{{--
    Log In and Register as a pop-up on the public pages: the same pages (login choice, Senior, Admin, OTP, PIN,
    registration choice) load inside it, so nothing new to keep in step. Once signed in, or once a registration
    form is chosen, the whole page goes there.
--}}
<dialog class="osca-login-modal" id="oscaLoginModal" aria-label="Log In">
    <button type="button" class="olm-close" data-olm-close aria-label="Close"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    <div class="olm-box">
        <div class="olm-loading" aria-hidden="true"><span></span></div>
        <iframe title="Log In" id="oscaLoginFrame"></iframe>
    </div>
</dialog>

<style>
    .osca-login-modal { width: min(560px, calc(100vw - 24px)); max-width: none; max-height: none; margin: auto; padding: 0; overflow: visible; border: 0; background: transparent; }
    .osca-login-modal::backdrop { background: rgba(18, 39, 27, .62); backdrop-filter: blur(3px); }
    .osca-login-modal[open] { animation: olm-in .22s ease-out; }
    @keyframes olm-in { from { opacity: 0; transform: translateY(14px) scale(.98); } to { opacity: 1; transform: none; } }
    .olm-box { position: relative; overflow: hidden; border: 1px solid var(--os-beige, #e8dec4); border-radius: 32px; background: var(--os-ivory, #f7f1e3); box-shadow: 0 40px 80px -30px rgba(0, 0, 0, .6); }
    .olm-box iframe { display: block; width: 100%; height: 560px; max-height: calc(100dvh - 40px); border: 0; background: transparent; transition: opacity .15s; }
    .olm-box.is-loading iframe { opacity: 0; }
    .olm-loading { position: absolute; inset: 0; display: none; place-items: center; }
    .olm-box.is-loading .olm-loading { display: grid; }
    .olm-loading span { width: 38px; height: 38px; border: 4px solid #e2d6b8; border-top-color: #1E4D2B; border-radius: 50%; animation: olm-spin .8s linear infinite; }
    @keyframes olm-spin { to { transform: rotate(360deg); } }
    .olm-close { position: absolute; top: -14px; right: -14px; z-index: 2; display: grid; width: 38px; height: 38px; place-items: center; border: 0; border-radius: 50%; background: #fff; color: #1E4D2B; font-size: 1rem; box-shadow: 0 6px 18px rgba(0, 0, 0, .3); cursor: pointer; }
    .olm-close:hover { background: #f6efdd; }
    @media (max-width: 560px) {
        .osca-login-modal { width: calc(100vw - 20px); }
        .olm-box { border-radius: 24px; }
        .olm-close { top: -12px; right: -6px; }
    }
</style>

<script>
    (function () {
        var modal = document.getElementById('oscaLoginModal');
        var frame = document.getElementById('oscaLoginFrame');
        var box = modal.querySelector('.olm-box');
        if (!modal || typeof modal.showModal !== 'function') return; // old browsers keep the normal pages
        var popupPaths = ['/login', '/senior/login', '/admin/login', '/senior/register'];
        var observer = null;

        function fit() {
            try {
                var doc = frame.contentDocument;
                frame.style.height = Math.ceil(doc.documentElement.scrollHeight) + 'px';
            } catch (e) {}
        }

        frame.addEventListener('load', function () {
            var win, doc;
            try { win = frame.contentWindow; doc = frame.contentDocument; } catch (e) { return; }
            if (!doc || !win || win.location.href === 'about:blank') return;
            // Signed in, or a page that is not part of logging in: the whole page goes there.
            if (!doc.documentElement.classList.contains('in-modal')) {
                window.location.href = win.location.href;
                return;
            }
            box.classList.remove('is-loading');
            fit();
            if (observer) observer.disconnect();
            if (window.ResizeObserver) { observer = new ResizeObserver(fit); observer.observe(doc.body); }
            // A form sent or a link followed: show the spinner until the next page is ready.
            win.addEventListener('beforeunload', function () { box.classList.add('is-loading'); });
        });

        function open(url) {
            box.classList.add('is-loading');
            frame.src = url;
            modal.showModal();
        }
        function close() {
            modal.close();
        }
        modal.addEventListener('close', function () { frame.src = 'about:blank'; if (observer) observer.disconnect(); });
        modal.querySelector('[data-olm-close]').addEventListener('click', close);
        modal.addEventListener('click', function (event) { if (event.target === modal) close(); });

        // Every "Log In" link on the page (header, hero, footer) opens the pop-up.
        document.addEventListener('click', function (event) {
            var link = event.target.closest && event.target.closest('a[href]');
            if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || link.target === '_blank') return;
            var url;
            try { url = new URL(link.href, location.href); } catch (e) { return; }
            var path = url.pathname.replace(/\/$/, '');
            if (url.origin !== location.origin || popupPaths.indexOf(path) === -1) return;
            // "Register" opens the choice; a chosen kind (?type=new) is the form itself, a page of its own.
            if (path === '/senior/register' && url.searchParams.has('type')) return;
            event.preventDefault();
            open(url.href);
        });
        window.OscaLogin = { open: open, close: close };
    })();
</script>
