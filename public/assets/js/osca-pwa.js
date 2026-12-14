/*
 * OSCA SeniorCare as an app (PWA). Added to every page by InjectPageLoader.
 * - Registers the service worker (sw.js): installable app + "no internet" page.
 * - [data-pwa-install] buttons appear when the browser can install the site as an app
 *   (Android / PC Chrome or Edge), or show the Add to Home Screen steps on iPhone.
 * - [data-pwa-apk] links appear on Android phones when the APK file is on the server.
 * Nothing shows when the site is already opened as the installed app.
 * - [data-push-toggle] buttons turn push notifications on/off for the signed-in account
 *   (only when the page carries data-push-key, i.e. someone is signed in).
 */
(() => {
    const me = document.currentScript;
    if (!me) return;
    const swUrl = me.dataset.sw;
    const apkUrl = me.dataset.apk || '';
    const tl = (me.dataset.lang || 'tl') === 'tl';
    const t = (tagalog, english) => (tl ? tagalog : english);

    const registered = ('serviceWorker' in navigator && swUrl)
        ? new Promise((resolve) => window.addEventListener('load', () => {
            navigator.serviceWorker.register(swUrl, { scope: me.dataset.scope || undefined }).then(resolve, () => resolve(null));
        }))
        : Promise.resolve(null);

    const ua = navigator.userAgent || '';
    const standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true
        || document.referrer.startsWith('android-app://');
    const isAndroid = /Android/i.test(ua);
    const isIOS = /iPhone|iPad|iPod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    let deferred = null;

    const show = (selector, on) => document.querySelectorAll(selector).forEach((el) => { el.hidden = !on; });

    function dialog(title, steps) {
        let box = document.getElementById('oscaPwaDialog');
        if (!box) {
            box = document.createElement('dialog');
            box.id = 'oscaPwaDialog';
            box.setAttribute('aria-labelledby', 'oscaPwaTitle');
            box.style.cssText = 'width:min(440px,calc(100vw - 32px));padding:0;border:0;border-radius:16px;background:transparent';
            box.innerHTML = '<form method="dialog" style="margin:0;padding:26px 24px 20px;background:#fff;border:1px solid #dbe5dc;border-top:5px solid #c9a227;border-radius:16px;box-shadow:0 24px 60px rgba(13,36,15,.3);color:#183324;font-family:inherit">'
                + '<h2 id="oscaPwaTitle" style="margin:0 0 12px;font-size:1.2rem;font-weight:800"></h2>'
                + '<ol style="margin:0;padding-left:1.3em;font-size:1.02rem;line-height:1.6"></ol>'
                + '<button style="margin-top:18px;width:100%;min-height:46px;border:0;border-radius:10px;background:#1f4d33;color:#fff;font-weight:700;font-size:1rem">' + t('Sige', 'OK') + '</button></form>';
            document.body.appendChild(box);
        }
        box.querySelector('h2').textContent = title;
        const list = box.querySelector('ol');
        list.innerHTML = '';
        steps.forEach((step) => { const li = document.createElement('li'); li.textContent = step; list.appendChild(li); });
        if (typeof box.showModal === 'function') box.showModal();
    }

    function refresh() {
        // One way to install per phone: Android gets the APK (when it is on the server), others the browser install.
        const apk = !standalone && isAndroid && apkUrl !== '';
        show('[data-pwa-apk]', apk);
        show('[data-pwa-install]', !standalone && !apk && (deferred !== null || isIOS));
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferred = event;
        refresh();
    });
    window.addEventListener('appinstalled', () => { deferred = null; show('[data-pwa-install]', false); });

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-pwa-apk]').forEach((link) => {
            if (apkUrl) link.setAttribute('href', apkUrl);
            link.setAttribute('download', '');
            link.addEventListener('click', () => setTimeout(() => dialog(t('Pag-install ng Android app', 'Installing the Android app'), [
                t('Hintaying matapos ang download.', 'Wait for the download to finish.'),
                t('Buksan ang na-download na file (OSCA SeniorCare).', 'Open the downloaded file (OSCA SeniorCare).'),
                t('Kung magtanong ang phone, pindutin ang "Settings" at payagan ang "Install unknown apps" para sa browser.', 'If the phone asks, tap "Settings" and allow "Install unknown apps" for the browser.'),
                t('Pindutin ang "Install", tapos "Open".', 'Tap "Install", then "Open".'),
            ]), 300));
        });
        document.querySelectorAll('[data-pwa-install]').forEach((button) => button.addEventListener('click', async () => {
            if (deferred) {
                deferred.prompt();
                await deferred.userChoice.catch(() => null);
                deferred = null;
                refresh();
                return;
            }
            if (isIOS) {
                dialog(t('Ilagay sa Home Screen (iPhone)', 'Add to Home Screen (iPhone)'), [
                    t('Buksan ang site na ito sa Safari.', 'Open this site in Safari.'),
                    t('Pindutin ang Share (kahon na may arrow pataas) sa ibaba.', 'Tap Share (the box with an arrow up) at the bottom.'),
                    t('Piliin ang "Add to Home Screen", tapos "Add".', 'Choose "Add to Home Screen", then "Add".'),
                ]);
            }
        }));
        refresh();
        setUpPush();
    });

    // ---- Push notifications ----
    const pushKey = me.dataset.pushKey || '';
    const pushSupported = pushKey !== '' && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

    function keyBytes(base64url) {
        const raw = atob((base64url + '='.repeat((4 - (base64url.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from(raw, (c) => c.charCodeAt(0));
    }

    function post(url, subscription) {
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': me.dataset.pushToken || '' },
            body: JSON.stringify({ endpoint: subscription.endpoint }),
        });
    }

    async function currentSubscription() {
        const registration = await registered;
        return registration ? registration.pushManager.getSubscription() : null;
    }

    function paint(state) {
        document.querySelectorAll('[data-push-toggle]').forEach((button) => {
            button.hidden = state === 'unsupported';
            button.disabled = state === 'blocked' || state === 'busy';
            button.setAttribute('aria-pressed', state === 'on' ? 'true' : 'false');
            button.classList.toggle('is-on', state === 'on');
            const label = button.querySelector('[data-push-label]') || button;
            label.textContent = {
                on: t('Naka-on ang notifications', 'Notifications are on'),
                off: t('I-on ang notifications', 'Turn on notifications'),
                blocked: t('Naka-block ang notifications sa browser', 'Notifications are blocked in this browser'),
                busy: t('Sandali lang...', 'Please wait...'),
            }[state] || '';
            button.title = state === 'on' ? t('Pindutin para i-off', 'Click to turn off') : '';
        });
    }

    async function setUpPush() {
        if (!document.querySelector('[data-push-toggle]') && !pushSupported) return;
        if (!pushSupported) { paint('unsupported'); return; }
        if (Notification.permission === 'denied') { paint('blocked'); return; }
        const subscription = await currentSubscription().catch(() => null);
        paint(subscription && Notification.permission === 'granted' ? 'on' : 'off');
        // Keeps this device linked to whoever is signed in now (once per visit).
        if (subscription && Notification.permission === 'granted' && sessionStorage.getItem('oscaPush') !== me.dataset.pushOwner) {
            post(me.dataset.pushSubscribe, subscription).then((r) => { if (r.ok) sessionStorage.setItem('oscaPush', me.dataset.pushOwner || ''); }).catch(() => {});
        }
        document.querySelectorAll('[data-push-toggle]').forEach((button) => button.addEventListener('click', async () => {
            const existing = await currentSubscription().catch(() => null);
            paint('busy');
            try {
                if (existing && Notification.permission === 'granted') {
                    await post(me.dataset.pushUnsubscribe, existing).catch(() => {});
                    await existing.unsubscribe();
                    sessionStorage.removeItem('oscaPush');
                    paint('off');
                    return;
                }
                const permission = await Notification.requestPermission();
                if (permission !== 'granted') { paint(permission === 'denied' ? 'blocked' : 'off'); return; }
                // Subscribing needs a service worker that is already running (on the first visit it may still be starting).
                if (!(await registered)) throw new Error('no service worker');
                const registration = await Promise.race([
                    navigator.serviceWorker.ready,
                    new Promise((resolve, reject) => setTimeout(() => reject(new Error('service worker not ready')), 15000)),
                ]);
                const options = { userVisibleOnly: true, applicationServerKey: keyBytes(pushKey) };
                let subscription = existing;
                if (!subscription) {
                    try {
                        subscription = await registration.pushManager.subscribe(options);
                    } catch (first) {
                        // A half-made or old subscription can block a new one: clear it and try once more.
                        const stale = await registration.pushManager.getSubscription().catch(() => null);
                        if (stale) await stale.unsubscribe().catch(() => {});
                        await new Promise((resolve) => setTimeout(resolve, 1500));
                        subscription = await registration.pushManager.subscribe(options);
                    }
                }
                const saved = await post(me.dataset.pushSubscribe, subscription);
                if (!saved.ok) throw new Error('save failed (' + saved.status + ')');
                sessionStorage.setItem('oscaPush', me.dataset.pushOwner || '');
                paint('on');
            } catch (error) {
                paint('off');
                dialog(t('Hindi na-on ang notifications', 'Could not turn on notifications'), [
                    t('Siguraduhing may internet, tapos subukan ulit.', 'Check the internet connection, then try again.'),
                    isIOS ? t('Sa iPhone, gumagana lang ito kapag naka-install sa Home Screen ang app.', 'On iPhone this only works when the app is added to the Home Screen.') : t('Payagan ang notifications para sa site na ito sa browser settings.', 'Allow notifications for this site in the browser settings.'),
                    t('Detalye', 'Details') + ': ' + ((error && (error.name + ' ' + error.message)) || error),
                ]);
            }
        }));
    }
})();
