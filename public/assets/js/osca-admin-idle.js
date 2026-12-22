/*
 * Idle lock for the admin pages (App\Services\AdminPin).
 * After data-minutes without activity (typing, clicking, scrolling, moving the mouse) the page is covered and
 * the admin types the PIN to go on. A countdown shows during the last 30 seconds. Open tabs share the time and
 * the lock. The server keeps the same time (EnsureAdminRole), so a reload or a new tab is locked too.
 * A page inside a frame (Messages, previews) only reports activity: the main page shows the one lock screen.
 */
(function () {
    'use strict';

    const me = document.currentScript;
    if (!me) return;
    const cfg = me.dataset;
    const IDLE_MS = Math.max(1, Number(cfg.minutes || 5)) * 60 * 1000;
    const WARN_MS = 30 * 1000;
    const PING_MS = 60 * 1000;
    const KEY_ACTIVE = 'osca_admin_active';
    const KEY_LOCKED = 'osca_admin_locked';
    let framed = false;
    try { framed = window.self !== window.top; } catch (e) { framed = true; }

    const store = {
        get(key) { try { return localStorage.getItem(key); } catch (e) { return null; } },
        set(key, value) { try { localStorage.setItem(key, value); } catch (e) { /* private mode */ } },
    };

    let lastActive = Date.now();
    let lastPing = Date.now();
    let locked = false;
    let overlay = null;
    let warning = null;

    const sharedActive = () => Math.max(lastActive, Number(store.get(KEY_ACTIVE) || 0));

    function markActive() {
        if (locked) return;
        lastActive = Date.now();
        store.set(KEY_ACTIVE, String(lastActive));
        hideWarning();
        if (Date.now() - lastPing >= PING_MS) ping();
    }

    function post(url, body) {
        const data = new FormData();
        data.append('_token', cfg.token);
        Object.entries(body || {}).forEach(([key, value]) => data.append(key, value));
        return fetch(url, { method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
    }

    /** Tells the server the admin is working on this page. */
    function ping() {
        lastPing = Date.now();
        post(cfg.activity).then((response) => {
            if (response.status === 423) lock(true);
            if (response.status === 401) (framed ? window.top : window).location.href = cfg.login;
        }).catch(() => {});
    }

    function styles() {
        if (document.getElementById('osca-idle-css')) return;
        const css = document.createElement('style');
        css.id = 'osca-idle-css';
        css.textContent = `
            .osca-idle-warn { position: fixed; left: 50%; bottom: 22px; transform: translateX(-50%); z-index: 2147483000; display: flex; gap: 10px; align-items: center;
                padding: 10px 16px; border-radius: 12px; background: #1f3d24; color: #fff; font: 600 .92rem/1.3 system-ui, sans-serif; box-shadow: 0 10px 30px rgba(0,0,0,.25); }
            .osca-idle-warn button { border: 0; border-radius: 8px; padding: 6px 12px; background: #d4a72c; color: #1f3d24; font-weight: 800; cursor: pointer; }
            .osca-idle-lock { position: fixed; inset: 0; z-index: 2147483001; display: grid; place-items: center; padding: 16px;
                background: rgba(18, 38, 22, .72); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); }
            .osca-idle-box { width: min(380px, 100%); padding: 26px 24px; border-radius: 18px; background: #fffdf7; border-top: 5px solid #d4a72c;
                box-shadow: 0 20px 60px rgba(0,0,0,.35); font-family: system-ui, sans-serif; color: #1f2d22; text-align: center; }
            .osca-idle-box .bi-lock-fill { display: inline-grid; place-items: center; width: 56px; height: 56px; border-radius: 50%; background: #e7f1e8; color: #225026; font-size: 1.6rem; }
            .osca-idle-box h2 { margin: 12px 0 4px; font-size: 1.3rem; color: #225026; }
            .osca-idle-box p { margin: 0 0 16px; color: #5b6b5f; font-size: .92rem; }
            .osca-idle-box input { width: 100%; padding: 12px; border: 1.5px solid #cdd9cf; border-radius: 12px; text-align: center; font-size: 1.5rem; font-weight: 800; letter-spacing: .45em; }
            .osca-idle-box input:focus { outline: none; border-color: #225026; box-shadow: 0 0 0 3px rgba(34,80,38,.15); }
            .osca-idle-box .osca-idle-go { width: 100%; margin-top: 12px; padding: 12px; border: 0; border-radius: 12px; background: #225026; color: #fff; font-weight: 800; font-size: 1rem; cursor: pointer; }
            .osca-idle-box .osca-idle-go:disabled { opacity: .6; cursor: wait; }
            .osca-idle-msg { min-height: 1.2em; margin-top: 10px; color: #b91c1c; font-size: .88rem; }
            .osca-idle-out { margin-top: 8px; border: 0; background: none; color: #225026; font-weight: 700; text-decoration: underline; cursor: pointer; }
        `;
        document.head.appendChild(css);
    }

    function showWarning(seconds) {
        if (framed) return;
        styles();
        if (!warning) {
            warning = document.createElement('div');
            warning.className = 'osca-idle-warn';
            warning.setAttribute('role', 'status');
            warning.innerHTML = '<i class="bi bi-clock-history"></i><span data-idle-text></span><button type="button">I am here</button>';
            warning.querySelector('button').addEventListener('click', markActive);
            document.body.appendChild(warning);
        }
        warning.querySelector('[data-idle-text]').textContent = `No activity. The screen locks in ${seconds}s.`;
    }

    function hideWarning() {
        if (warning) { warning.remove(); warning = null; }
    }

    function lock(fromServer) {
        if (locked || framed) return;
        locked = true;
        hideWarning();
        store.set(KEY_LOCKED, '1');
        if (!fromServer) post(cfg.activity, { lock: '1' }).catch(() => {}); // the server locks too: a reload stays locked
        styles();
        overlay = document.createElement('div');
        overlay.className = 'osca-idle-lock';
        overlay.innerHTML = `
            <form class="osca-idle-box" autocomplete="off" role="dialog" aria-modal="true" aria-labelledby="oscaIdleTitle">
                <i class="bi bi-lock-fill" aria-hidden="true"></i>
                <h2 id="oscaIdleTitle">Screen locked</h2>
                <p>No activity for a while. Type your PIN to go on${cfg.name ? ', ' + cfg.name.replace(/[<>&"]/g, '') : ''}.</p>
                <input type="password" inputmode="numeric" maxlength="6" placeholder="••••" aria-label="PIN" required>
                <button type="submit" class="osca-idle-go"><i class="bi bi-unlock"></i> Unlock</button>
                <div class="osca-idle-msg" role="alert"></div>
                <button type="button" class="osca-idle-out">Sign out</button>
            </form>`;
        document.body.appendChild(overlay);
        document.documentElement.style.overflow = 'hidden';
        const form = overlay.querySelector('form');
        const input = form.querySelector('input');
        const button = form.querySelector('.osca-idle-go');
        const msg = form.querySelector('.osca-idle-msg');
        input.addEventListener('input', () => { input.value = input.value.replace(/\D+/g, '').slice(0, 6); });
        setTimeout(() => input.focus(), 50);

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            if (!input.value) return;
            button.disabled = true;
            msg.textContent = '';
            post(cfg.unlock, { pin: input.value }).then(async (response) => {
                const body = await response.json().catch(() => ({}));
                if (response.ok && body.ok) {
                    unlock();
                } else if (body.signedOut || response.status === 401 || response.status === 419) {
                    window.location.href = body.redirect || cfg.login;
                } else {
                    msg.textContent = body.message || 'Wrong PIN.';
                    input.value = '';
                    input.focus();
                }
            }).catch(() => { msg.textContent = 'No connection. Try again.'; })
              .finally(() => { button.disabled = false; });
        });
        overlay.querySelector('.osca-idle-out').addEventListener('click', () => {
            post(cfg.logout).finally(() => { window.location.href = cfg.login; });
        });
    }

    function unlock() {
        locked = false;
        store.set(KEY_LOCKED, '0');
        if (overlay) { overlay.remove(); overlay = null; }
        document.documentElement.style.overflow = '';
        lastPing = Date.now();
        markActive();
        reloadLockedFrames();
    }

    /** Frames that opened while the pages were locked show a short note; they load again after the PIN. */
    function reloadLockedFrames() {
        document.querySelectorAll('iframe').forEach((frame) => {
            try {
                if (frame.contentDocument && frame.contentDocument.querySelector('[data-osca-locked]')) frame.contentWindow.location.reload();
            } catch (e) { /* another site */ }
        });
    }

    ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'wheel'].forEach((name) => {
        let queued = false;
        window.addEventListener(name, () => {
            if (queued) return;
            queued = true;
            setTimeout(() => { queued = false; markActive(); }, 400);
        }, { passive: true, capture: true });
    });

    // Another tab locked or unlocked.
    window.addEventListener('storage', (event) => {
        if (event.key === KEY_LOCKED) {
            if (event.newValue === '1') lock(true);
            else if (event.newValue === '0' && locked) { locked = false; if (overlay) { overlay.remove(); overlay = null; } document.documentElement.style.overflow = ''; lastActive = Date.now(); reloadLockedFrames(); }
        }
    });

    setInterval(() => {
        if (locked || framed) return;
        const idle = Date.now() - sharedActive();
        if (idle >= IDLE_MS) {
            lock(false);
        } else if (idle >= IDLE_MS - WARN_MS) {
            showWarning(Math.ceil((IDLE_MS - idle) / 1000));
        } else {
            hideWarning();
        }
    }, 1000);

    store.set(KEY_ACTIVE, String(lastActive));
    if (!framed && store.get(KEY_LOCKED) === '1') store.set(KEY_LOCKED, '0'); // this page opened, so the server let it in
})();
