/*
 * Search suggestions for admin pages (like Facebook): while typing in a search box, a list of matches
 * appears right under it and narrows down with every letter, until the typed text matches fully.
 *  - Boxes for seniors (name / OSCA ID) ask the server: /admin/search/seniors?q=...
 *    Picking one opens that senior's record when the role has a record page, else fills the box and searches.
 *  - Other boxes suggest from what is listed on the page (table rows, cards), then search on pick.
 * Arrow keys move, Enter picks, Esc closes. Added to admin pages by the InjectPageLoader middleware.
 */
(function () {
    'use strict';

    const ENDPOINT = (document.currentScript && document.currentScript.dataset.endpoint) || '/admin/search/seniors';
    const SELECTOR = 'input[type="search"], input[name="q"], input[name="search"], input[data-suggest]';
    const SENIOR_HINT = /senior|osca id|pangalan|full name|name or osca|name\.\.\.|name or/i;

    function style() {
        if (document.getElementById('osca-suggest-style')) return;
        const css = document.createElement('style');
        css.id = 'osca-suggest-style';
        css.textContent = `
            .osca-suggest { position: absolute; z-index: 2000; max-height: 320px; overflow-y: auto; margin: 4px 0 0; padding: 4px; list-style: none;
                border: 1px solid #cfe0d2; border-radius: 10px; background: #fff; box-shadow: 0 10px 28px rgba(20, 50, 24, .16); }
            .osca-suggest li { display: flex; gap: 10px; align-items: center; padding: 8px 10px; border-radius: 7px; cursor: pointer; color: #17381a; font-size: .92rem; line-height: 1.25; }
            .osca-suggest li i { color: #2d6a33; }
            .osca-suggest li small { display: block; color: #6b7a6e; font-size: .78rem; }
            .osca-suggest li.is-active, .osca-suggest li:hover { background: #e8f3ea; }
            .osca-suggest mark { padding: 0; background: #fbe7a1; color: inherit; border-radius: 2px; }
            .osca-suggest .osca-suggest-empty { color: #6b7a6e; cursor: default; }
            .osca-suggest .osca-suggest-empty:hover { background: none; }
        `;
        document.head.appendChild(css);
    }

    const escapeHtml = (text) => String(text).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    function highlight(text, term) {
        const safe = escapeHtml(text);
        if (!term) return safe;
        const at = text.toLowerCase().indexOf(term.toLowerCase());
        if (at < 0) return safe;
        return escapeHtml(text.slice(0, at)) + '<mark>' + escapeHtml(text.slice(at, at + term.length)) + '</mark>' + escapeHtml(text.slice(at + term.length));
    }

    /** Words listed on the page near the box: first cells of table rows, card titles. */
    function pageItems(input) {
        const root = input.closest('main, .main-content, .content, .container, .container-fluid') || document.body;
        const seen = new Set();
        const items = [];
        root.querySelectorAll('tbody tr td:first-child, tbody tr td:nth-child(2), [data-suggest-item], .card-title, .fw-semibold, strong').forEach((el) => {
            if (el.closest('form, nav, aside, .modal, .osca-suggest, thead')) return;
            const text = (el.dataset && el.dataset.suggestItem) || el.textContent.replace(/\s+/g, ' ').trim();
            if (!text || text.length < 2 || text.length > 80 || /^[\d\s#.,:-]+$/.test(text)) return;
            const key = text.toLowerCase();
            if (seen.has(key)) return;
            seen.add(key);
            items.push({ label: text, value: text });
        });
        return items;
    }

    function attach(input) {
        if (input.dataset.suggestReady || input.closest('.osca-suggest-off')) return;
        input.dataset.suggestReady = '1';
        input.setAttribute('autocomplete', 'off');
        const hint = [input.placeholder, input.getAttribute('aria-label'), input.id && document.querySelector(`label[for="${input.id}"]`)?.textContent,
            input.closest('[class*="col"], .filter-group, .mb-3')?.querySelector('label, .filter-label')?.textContent].join(' ');
        const source = input.dataset.suggest || (SENIOR_HINT.test(hint) ? 'seniors' : 'page');
        let localItems = null;

        const list = document.createElement('ul');
        list.className = 'osca-suggest';
        list.hidden = true;
        list.setAttribute('role', 'listbox');
        document.body.appendChild(list);
        input.setAttribute('aria-autocomplete', 'list');

        let items = [];
        let active = -1;
        let timer = null;
        let ticket = 0;

        function place() {
            const box = input.getBoundingClientRect();
            list.style.left = (box.left + window.scrollX) + 'px';
            list.style.top = (box.bottom + window.scrollY) + 'px';
            list.style.width = Math.max(box.width, 240) + 'px';
        }
        function close() { list.hidden = true; active = -1; }
        function render(term) {
            if (!items.length) {
                list.innerHTML = source === 'seniors' ? `<li class="osca-suggest-empty">No match for “${escapeHtml(term)}”</li>` : '';
                list.hidden = source !== 'seniors';
                if (!list.hidden) place();
                return;
            }
            list.innerHTML = items.map((item, i) => `<li role="option" data-i="${i}" class="${i === active ? 'is-active' : ''}">
                <i class="bi ${source === 'seniors' ? 'bi-person-circle' : 'bi-search'}"></i>
                <span>${highlight(item.label, term)}${item.sub ? `<small>${escapeHtml(item.sub)}</small>` : ''}</span></li>`).join('');
            place();
            list.hidden = false;
        }
        function pick(item) {
            if (!item) return;
            close();
            if (item.url) { window.location.href = item.url; return; }
            input.value = item.value;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            const form = input.form;
            if (form) { form.requestSubmit ? form.requestSubmit() : form.submit(); }
        }
        function suggest() {
            const term = input.value.trim();
            if (term.length < (source === 'seniors' ? 2 : 1)) { items = []; close(); return; }
            if (source === 'seniors') {
                const mine = ++ticket;
                fetch(ENDPOINT + '?q=' + encodeURIComponent(term), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                    .then((response) => (response.ok ? response.json() : []))
                    .then((rows) => {
                        if (mine !== ticket) return;
                        items = Array.isArray(rows) ? rows : [];
                        active = -1;
                        // Stop suggesting once the typed text matches one fully.
                        if (items.length === 1 && items[0].value.toLowerCase() === term.toLowerCase()) { close(); return; }
                        render(term);
                    })
                    .catch(close);
                return;
            }
            localItems = localItems || pageItems(input);
            const lower = term.toLowerCase();
            items = localItems
                .filter((item) => item.label.toLowerCase().includes(lower) && item.label.toLowerCase() !== lower)
                .sort((a, b) => (a.label.toLowerCase().startsWith(lower) ? 0 : 1) - (b.label.toLowerCase().startsWith(lower) ? 0 : 1))
                .slice(0, 8);
            active = -1;
            render(term);
        }

        input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(suggest, source === 'seniors' ? 180 : 60); });
        input.addEventListener('focus', () => { if (input.value.trim()) suggest(); });
        input.addEventListener('keydown', (event) => {
            if (list.hidden) return;
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                active = (active + (event.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
                render(input.value.trim());
            } else if (event.key === 'Enter' && active >= 0) {
                event.preventDefault();
                event.stopImmediatePropagation();
                pick(items[active]);
            } else if (event.key === 'Escape') {
                close();
            }
        }, true);
        list.addEventListener('mousedown', (event) => {
            const li = event.target.closest('li[data-i]');
            if (li) { event.preventDefault(); pick(items[+li.dataset.i]); }
        });
        input.addEventListener('blur', () => setTimeout(close, 150));
        window.addEventListener('resize', () => { if (!list.hidden) place(); });
        window.addEventListener('scroll', () => { if (!list.hidden) place(); }, true);
    }

    function init() {
        style();
        document.querySelectorAll(SELECTOR).forEach(attach);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
