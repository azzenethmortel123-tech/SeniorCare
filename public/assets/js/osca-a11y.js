/*
 * Accessibility helpers for every page (added by InjectPageLoader).
 * - Form fields without a label get one: the nearby visible label, else the placeholder or the "All ..." option.
 * - Icon-only buttons and links get a spoken name from their title or icon.
 * Runs on load and again when parts of the page change (pop-ups, live filters).
 */
(function () {
    'use strict';

    var ICON_NAMES = {
        'bi-x': 'Close', 'bi-x-lg': 'Close', 'bi-x-circle': 'Close', 'bi-search': 'Search', 'bi-funnel': 'Filter',
        'bi-trash': 'Delete', 'bi-trash3': 'Delete', 'bi-pencil': 'Edit', 'bi-pencil-square': 'Edit', 'bi-eye': 'View',
        'bi-printer': 'Print', 'bi-download': 'Download', 'bi-upload': 'Upload', 'bi-plus': 'Add', 'bi-plus-lg': 'Add',
        'bi-arrow-left': 'Back', 'bi-chevron-left': 'Previous', 'bi-chevron-right': 'Next', 'bi-list': 'Menu',
        'bi-bell': 'Notifications', 'bi-bell-fill': 'Notifications', 'bi-three-dots': 'More options',
        'bi-three-dots-vertical': 'More options', 'bi-arrow-clockwise': 'Refresh', 'bi-send': 'Send',
        'bi-question-circle': 'Help', 'bi-chat-dots-fill': 'Help', 'bi-box-arrow-right': 'Sign out'
    };

    function text(el) { return (el && (el.innerText || el.textContent) || '').replace(/\s+/g, ' ').trim(); }

    function hasName(el) {
        return el.getAttribute('aria-label') || el.getAttribute('aria-labelledby') || el.getAttribute('title') ||
            (el.labels && el.labels.length);
    }

    var uid = 0;
    function labelFields(root) {
        root.querySelectorAll('input:not([type=hidden]):not([type=submit]):not([type=button]):not([type=image]), select, textarea').forEach(function (field) {
            if (hasName(field)) return;
            // A label sitting next to the field without a "for".
            var box = field.parentElement;
            for (var depth = 0; box && depth < 3; depth++, box = box.parentElement) {
                var labels = Array.prototype.filter.call(box.querySelectorAll('label'), function (l) {
                    return !l.htmlFor && !l.querySelector('input, select, textarea') && text(l);
                });
                var fields = box.querySelectorAll('input:not([type=hidden]), select, textarea');
                if (labels.length === 1 && fields.length === 1) {
                    if (!field.id) field.id = 'osca-f' + (++uid);
                    labels[0].htmlFor = field.id;
                    return;
                }
                if (fields.length > 1) break;
            }
            var name = field.getAttribute('placeholder');
            if (!name && field.tagName === 'SELECT' && field.options.length && field.options[0].value === '') name = field.options[0].text;
            if (!name && field.name) name = field.name.replace(/[_\[\]]+/g, ' ').trim().replace(/^\w/, function (c) { return c.toUpperCase(); });
            if (name) field.setAttribute('aria-label', name.replace(/\.\.\.$|…$/, '').trim());
        });
    }

    function nameIconControls(root) {
        root.querySelectorAll('button, a[href], [role=button]').forEach(function (el) {
            if (text(el) || el.getAttribute('aria-label') || el.getAttribute('aria-labelledby')) return;
            var name = el.getAttribute('title') || el.getAttribute('data-bs-original-title');
            if (!name) {
                var img = el.querySelector('img[alt]');
                if (img && img.alt) return;
                var icon = el.querySelector('i[class*="bi-"], span[class*="bi-"]');
                if (icon) {
                    for (var i = 0; i < icon.classList.length && !name; i++) name = ICON_NAMES[icon.classList[i]];
                }
            }
            if (name) el.setAttribute('aria-label', name);
        });
    }

    function run(root) {
        try { labelFields(root || document); nameIconControls(root || document); } catch (e) { /* never break the page */ }
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { run(); });
    else run();

    var pending = null;
    new MutationObserver(function () {
        if (pending) return;
        pending = setTimeout(function () { pending = null; run(); }, 250);
    }).observe(document.documentElement, { childList: true, subtree: true });
})();
