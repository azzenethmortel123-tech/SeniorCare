/*
 * Paper view for the Reports viewer. A report page opened with ?paper=1 (inside the viewer's frame)
 * shows its printed look on screen: the same sheet of bond paper that comes out of the printer.
 * Its own filter boxes stay above the paper and refresh it as soon as a choice is made.
 * Added by the InjectPageLoader middleware only for ?paper=1 pages.
 */
(function () {
    'use strict';

    // Wait until the page's own start-up scripts (cover page, columns) have placed everything.
    if (document.readyState === 'complete') run();
    else document.addEventListener('DOMContentLoaded', () => setTimeout(run, 0));

    function run() {
    const root = document.documentElement;
    root.classList.add('osca-paper');

    // 1. Use the page's print rules on screen too, so what shows here is what prints.
    const printRules = [];
    let pageSize = '';
    let pageMargin = '';
    function collect(rules) {
        for (const rule of rules) {
            if (window.CSSMediaRule && rule instanceof CSSMediaRule) {
                if (/\bprint\b/i.test(rule.media.mediaText)) {
                    for (const inner of rule.cssRules) printRules.push(inner.cssText);
                }
            } else if (window.CSSPageRule && rule instanceof CSSPageRule) {
                pageSize = rule.style.getPropertyValue('size') || pageSize;
                pageMargin = rule.style.getPropertyValue('margin') || pageMargin;
            }
        }
    }
    for (const sheet of document.styleSheets) {
        try {
            const media = sheet.media ? sheet.media.mediaText : '';
            // A style sheet only for printing (media="print"): all of it counts.
            if (/\bprint\b/i.test(media) && !/\b(screen|all)\b/i.test(media)) {
                for (const rule of sheet.cssRules) {
                    if (window.CSSPageRule && rule instanceof CSSPageRule) collect([rule]);
                    else printRules.push(rule.cssText);
                }
            } else {
                collect(sheet.cssRules);
            }
        } catch (error) { /* a style sheet from another site */ }
    }

    // Paper size from the page's @page rule (inches at 96px each).
    const size = pageSize.toLowerCase();
    const landscape = size.includes('landscape');
    let width = 8.5;
    if (size.includes('a4')) width = landscape ? 11.69 : 8.27;
    else if (size.includes('legal')) width = landscape ? 14 : 8.5;
    else if (landscape) width = 11;
    const paperWidth = Math.round(width * 96);
    const padding = pageMargin && !/^0(px|mm|in)?$/.test(pageMargin.trim()) ? pageMargin : '0.5in';

    const style = document.createElement('style');
    style.id = 'osca-paper-style';
    style.textContent = printRules.join('\n') + `
        .d-print-none { display: none !important; }
        .d-print-block { display: block !important; }
        .d-print-inline-block { display: inline-block !important; }
        .d-print-table { display: table !important; }
        html.osca-paper, html.osca-paper body { background: #dfe3e0 !important; }
        html.osca-paper, html.osca-paper body { height: auto !important; min-height: 0 !important; overflow: visible !important; }
        .osca-paper-sheet :is(aside, .enc-sidebar, .sidebar-panel, .sa-sidebar, .fed-sidebar, .osca-nav-side, .workspace-banner, .fed-topbar, .sa-topbar) { display: none !important; }
        html.osca-paper body { margin: 0 !important; padding: 0 0 28px !important; min-width: 0 !important; overflow-x: hidden !important; }
        .osca-paper-sheet { box-sizing: border-box; width: ${paperWidth}px; min-height: ${Math.round(paperWidth * (landscape ? 0.707 : 1.29))}px; margin: 0 auto; padding: ${padding}; background: #fff !important; color: #000; box-shadow: 0 6px 22px rgba(13, 36, 15, .18); transform-origin: top left; }
.osca-paper-sheet :is(.main-workspace, .sa-main, .fed-main, main) { margin-left: 0 !important; height: auto !important; min-height: 0 !important; max-height: none !important; overflow: visible !important; }
        .osca-paper-bar { position: sticky; top: 0; z-index: 30; display: block !important; margin: 0 0 18px; padding: 10px 14px; background: #fff !important; border-bottom: 1px solid #d5ddd6; box-shadow: 0 2px 8px rgba(13, 36, 15, .06); font-family: Arial, Helvetica, sans-serif; }
        .osca-paper-bar form { display: flex !important; flex-wrap: wrap; gap: 8px 12px; align-items: flex-end; margin: 0 !important; }
        .osca-paper-bar form > *, .osca-paper-bar form .row > * { display: block !important; flex: 0 1 auto !important; width: auto !important; max-width: 100% !important; margin: 0 !important; padding: 0 !important; }
        .osca-paper-bar form .row { display: contents !important; }
        .osca-paper-bar label { display: block !important; margin: 0 0 3px !important; color: #5b6b5e !important; font-size: 11px !important; font-weight: 700 !important; letter-spacing: .04em; text-transform: uppercase; }
        .osca-paper-bar select, .osca-paper-bar input:not([type=hidden]):not([type=checkbox]):not([type=radio]) { display: block !important; min-width: 150px; height: 34px; padding: 4px 8px !important; border: 1px solid #c9d3ca !important; border-radius: 8px !important; background-color: #fff !important; color: #17381a !important; font-size: 13px !important; }
        .osca-paper-bar :is(button, .btn, a.btn, [type=submit]) { display: none !important; }
        .osca-paper-bar form > .osca-paper-busy { display: none !important; align-self: center; color: #5b6b5e; font-size: 12px; }
        .osca-paper-bar, .osca-paper-bar * { font-family: Arial, Helvetica, sans-serif !important; font-style: normal !important; }
        html.osca-paper-loading .osca-paper-bar form > .osca-paper-busy { display: inline !important; }
        html.osca-paper-loading .osca-paper-sheet { opacity: .55; }
.osca-paper-break-before { margin-top: 28px !important; padding-top: 28px !important; border-top: 2px dashed #b8c2ba !important; }
        .osca-paper-break-after { margin-bottom: 28px !important; padding-bottom: 28px !important; border-bottom: 2px dashed #b8c2ba !important; }
        .osca-paper-break-after + .osca-paper-break-before { margin-top: 0 !important; padding-top: 0 !important; border-top: 0 !important; }
                .osca-paper-sheet a { color: inherit; text-decoration: none; pointer-events: none; }
        .osca-paper-sheet .osca-col-bar, .osca-paper-sheet [data-bell-float], .osca-paper-sheet .osca-cover-open { display: none !important; }
    `;
    document.head.appendChild(style);

    // Folded on-screen tables open on the paper, the way they print.
    document.querySelectorAll('details[data-rv-more]').forEach((more) => { more.open = true; });

    // 2. Put everything on one sheet of paper.
    const sheet = document.createElement('div');
    sheet.className = 'osca-paper-sheet';
    Array.from(document.body.childNodes).forEach((node) => {
        if (node.nodeName !== 'SCRIPT') sheet.appendChild(node);
    });
    document.body.appendChild(sheet);
    // Set on the elements themselves, so no page style can turn the gray desk or the white paper off.
    [root, document.body].forEach((element) => element.style.setProperty('background', '#dfe3e0', 'important'));
    sheet.style.setProperty('background', '#fff', 'important');

    // 3. The report's own filters, above the paper. A choice refreshes the paper right away.
    const form = Array.from(sheet.querySelectorAll('form')).find((candidate) =>
        (candidate.getAttribute('method') || 'get').toLowerCase() === 'get'
        && !candidate.closest('.print-only, .osca-print-cover, dialog')
        && candidate.querySelector('select, input[type=date], input[type=month], input[type=number], input[type=text], input[type=search]')
    );
    if (form) {
        const bar = document.createElement('div');
        bar.className = 'osca-paper-bar';
        document.body.insertBefore(bar, sheet);
        bar.appendChild(form);
        bar.style.setProperty('background', '#fff', 'important');
        form.querySelectorAll('select, input').forEach((field) => field.style.setProperty('background-color', '#fff', 'important'));
        form.removeAttribute('data-live-filter');
        form.querySelectorAll('[class]').forEach((element) => element.classList.remove('no-print', 'd-none', 'd-print-none'));
        const keep = document.createElement('input');
        keep.type = 'hidden';
        keep.name = 'paper';
        keep.value = '1';
        form.appendChild(keep);
        const busy = document.createElement('span');
        busy.className = 'osca-paper-busy';
        busy.textContent = 'Loading…';
        form.appendChild(busy);
        let timer = null;
        const send = () => {
            clearTimeout(timer);
            root.classList.add('osca-paper-loading');
            form.requestSubmit ? form.requestSubmit() : form.submit();
        };
        form.addEventListener('change', (event) => {
            if (event.target.matches('input[type=text], input[type=search]')) return;
            send();
        });
        form.addEventListener('input', (event) => {
            if (!event.target.matches('input[type=text], input[type=search]')) return;
            clearTimeout(timer);
            timer = setTimeout(send, 700);
        });
    }

    // A new printed page starts here: show a dashed line so the pages can be told apart.
    sheet.querySelectorAll('body *:not(tr):not(td):not(th):not(span):not(a):not(i):not(b):not(strong)').forEach((element) => {
        const css = getComputedStyle(element);
        if (css.display === 'none') return;
        if (/^(page|always|left|right)$/.test(css.breakBefore || css.pageBreakBefore)) element.classList.add('osca-paper-break-before');
        if (/^(page|always|left|right)$/.test(css.breakAfter || css.pageBreakAfter)) element.classList.add('osca-paper-break-after');
    });

    // 4. Fit the paper to narrow screens and tell the viewer how tall the page is.
    function fit() {
        const room = document.documentElement.clientWidth - 24;
        const scale = Math.min(1, room / paperWidth);
        sheet.style.zoom = scale < 1 ? String(scale) : '';
        if (window.parent !== window) {
            const bottom = sheet.getBoundingClientRect().bottom + window.scrollY;
            window.parent.postMessage({ oscaPaper: true, height: Math.ceil(bottom + 30), title: document.title }, window.location.origin);
        }
    }
    window.addEventListener('resize', fit);
    window.addEventListener('load', fit);
    if (window.ResizeObserver) new ResizeObserver(fit).observe(sheet);
    fit();
    }
})();
