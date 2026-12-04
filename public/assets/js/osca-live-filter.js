/*
 * Live filtering without reloading the page. A filter form marked data-live-filter refreshes only the
 * part marked data-live-results (the table and its page links) while typing or choosing a filter, so the
 * page does not blink and the cursor stays in the search box. Page links inside the results work the
 * same way. If anything fails, the form is sent the normal way.
 * Added to admin pages by the InjectPageLoader middleware; does nothing on pages without such a form.
 */
(function () {
    'use strict';

    const form = document.querySelector('form[data-live-filter]');
    if (!form || !window.fetch || !window.DOMParser) return;

    const region = () => document.querySelector('[data-live-results]');
    let controller = null;
    let typingTimer = null;
    let busyTimer = null;

    if (!document.getElementById('osca-live-filter-style')) {
        const css = document.createElement('style');
        css.id = 'osca-live-filter-style';
        css.textContent = '[data-live-results]{transition:opacity .15s ease}[data-live-results].osca-live-busy{opacity:.55;pointer-events:none}';
        document.head.appendChild(css);
    }

    function formUrl() {
        const url = new URL(form.getAttribute('action') || window.location.href, window.location.href);
        const params = new URLSearchParams();
        new FormData(form).forEach((value, key) => {
            if (typeof value === 'string' && value !== '') params.append(key, value);
        });
        url.search = params.toString();
        return url;
    }

    function refresh(url) {
        const current = region();
        if (!current) { form.submit(); return; }
        if (controller) controller.abort();
        controller = new AbortController();
        // Dim the old results only if the answer takes a moment, so quick answers never flash.
        clearTimeout(busyTimer);
        busyTimer = setTimeout(() => region()?.classList.add('osca-live-busy'), 250);

        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
            credentials: 'same-origin',
            signal: controller.signal,
        })
            .then((response) => {
                if (!response.ok || response.redirected && new URL(response.url).pathname !== url.pathname) throw new Error('reload');
                return response.text();
            })
            .then((html) => {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const fresh = doc.querySelector('[data-live-results]');
                if (!fresh) throw new Error('reload');
                region().replaceWith(document.importNode(fresh, true));
                // Other parts the page wants kept in step (counts, badges).
                doc.querySelectorAll('[data-live-part]').forEach((node) => {
                    const old = document.querySelector('[data-live-part="' + node.getAttribute('data-live-part') + '"]');
                    if (old) old.replaceWith(document.importNode(node, true));
                });
                window.history.replaceState(null, '', url);
                document.dispatchEvent(new CustomEvent('osca:live-updated'));
            })
            .catch((error) => {
                if (error && error.name === 'AbortError') return;
                window.location.href = url.toString();
            })
            .finally(() => {
                clearTimeout(busyTimer);
                region()?.classList.remove('osca-live-busy');
            });
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(typingTimer);
        refresh(formUrl());
    });

    form.querySelectorAll('input[type="search"], input[type="text"], input:not([type])').forEach((input) => {
        input.addEventListener('input', () => {
            clearTimeout(typingTimer);
            typingTimer = setTimeout(() => refresh(formUrl()), 350);
        });
    });
    form.querySelectorAll('select, input[type="date"], input[type="checkbox"], input[type="radio"]').forEach((input) => {
        input.addEventListener('change', () => refresh(formUrl()));
    });

    // Page links inside the results.
    document.addEventListener('click', (event) => {
        const link = event.target.closest('[data-live-results] .pagination a, [data-live-results] nav[role="navigation"] a');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault();
        refresh(new URL(link.href, window.location.href));
        region()?.scrollIntoView({ block: 'start', behavior: 'smooth' });
    });
})();
