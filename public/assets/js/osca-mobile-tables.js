/*
 * Admin tables on phones: each row becomes a card, every value with its column name beside it,
 * so nobody has to scroll a table sideways. Added to admin pages by InjectPageLoader.
 * Desktop is unchanged (the card look only applies below 768px wide).
 * A table keeps its usual look with class="no-stack" or data-no-stack.
 */
(() => {
    const css = `
@media screen and (max-width: 767.98px) {
  table.osca-stack, table.osca-stack > tbody { display: block; width: 100% !important; min-width: 0 !important; max-width: 100%; }
  table.osca-stack > thead { display: none; }
  table.osca-stack > tbody > tr { display: block; margin: 0 0 10px; padding: 10px 14px; border: 1px solid #e6dfcf; border-radius: 14px; background: #fff; box-shadow: 0 1px 2px rgba(13, 36, 15, .06); }
  table.osca-stack > tbody > tr > td { display: flex; gap: 12px; justify-content: space-between; align-items: flex-start; min-width: 0; padding: 6px 0 !important; border: 0 !important; background: transparent !important; box-shadow: none !important; text-align: right; white-space: normal !important; overflow-wrap: anywhere; }
  table.osca-stack > tbody > tr > td::before { content: attr(data-label); flex: 0 0 36%; color: #6b7466; font-size: .74rem; font-weight: 700; letter-spacing: .03em; text-align: left; text-transform: uppercase; }
  table.osca-stack > tbody > tr > td[data-label=""]::before, table.osca-stack > tbody > tr > td:not([data-label])::before { display: none; }
  table.osca-stack > tbody > tr > td[data-label=""], table.osca-stack > tbody > tr > td:not([data-label]) { justify-content: flex-end; }
  table.osca-stack > tbody > tr > td.osca-stack-title { justify-content: flex-start; margin-bottom: 4px; padding-bottom: 8px !important; border-bottom: 1px solid #f0eadc !important; font-size: 1rem; font-weight: 700; text-align: left; }
  table.osca-stack > tbody > tr > td.osca-stack-title::before { display: none; }
  table.osca-stack > tbody > tr > td[colspan] { display: block; text-align: center; }
  table.osca-stack > tbody > tr > td[colspan]::before { display: none; }
  table.osca-stack > tbody > tr > td > :is(.btn-group, .d-flex, form) { justify-content: flex-end; }
  /* A cell holding several things (a name with badges, a stage with notes) keeps them together as one value. */
  table.osca-stack > tbody > tr > td > .osca-stack-value { flex: 1 1 auto; min-width: 0; overflow-wrap: break-word; word-break: normal; }
  table.osca-stack > tbody > tr > td > .osca-stack-value > :is(.btn-group, .d-flex, form) { justify-content: flex-end; }
  table.osca-stack > tbody > tr > td.osca-stack-title > .osca-stack-value > :is(.btn-group, .d-flex, form) { justify-content: flex-start; }
  table.osca-stack > tbody > tr > td > .osca-stack-value .badge { white-space: normal; }
  .table-responsive:has(> table.osca-stack) { overflow: visible !important; border: 0 !important; background: transparent !important; box-shadow: none !important; }
  /* One scroll for the whole page: no small scrolling box around the cards. */
  :has(> table.osca-stack) { max-height: none !important; overflow: visible !important; }
  /* One clear font on phones: bold sans headings instead of the decorative serif. */
  html:root body :is(h1, h2, h3, h4, h5, .card-title, .page-title, .page-header-title, .workspace-title) { font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif !important; font-weight: 700 !important; letter-spacing: -.01em; }
  /* A search box inside a card does not look like a second card sticking out. */
  .content-card > .filter-container, .table-card > .filter-container { margin-left: 0; margin-right: 0; border: 1px solid #ece5d4; box-shadow: none !important; background: #faf7ef !important; }
}`;
    const style = document.createElement('style');
    style.textContent = css;
    // At the end of the page, after every page style, so these phone rules win.
    const place = () => document.body.appendChild(style);
    if (document.body) place(); else document.addEventListener('DOMContentLoaded', place);

    const skip = (table) => table.classList.contains('no-stack') || table.hasAttribute('data-no-stack')
        || table.closest('[data-no-stack], .calendar, .osca-calendar, .fc, [class*="calendar"]') !== null;

    function label(table) {
        if (skip(table)) return;
        if (!table.tHead || !table.tHead.rows.length) return;
        // Column names by position. Headers may have two rows ("Birthdate" over "Day / Month / Year")
        // and cells spanning several rows or columns, so they are laid out on a grid first.
        const grid = [];
        Array.from(table.tHead.rows).forEach((row, r) => {
            grid[r] = grid[r] || [];
            let c = 0;
            Array.from(row.cells).forEach((cell) => {
                while (grid[r][c] !== undefined) c++;
                const text = (cell.innerText || cell.textContent || '').replace(/\s+/g, ' ').trim();
                for (let dr = 0; dr < (cell.rowSpan || 1); dr++) {
                    grid[r + dr] = grid[r + dr] || [];
                    for (let dc = 0; dc < (cell.colSpan || 1); dc++) grid[r + dr][c + dc] = text;
                }
                c += cell.colSpan || 1;
            });
        });
        const width = Math.max(...grid.map((row) => row.length));
        // Very wide registers (like the masterlist form) stay as a table that scrolls sideways.
        if (width > 12) return;
        const names = [];
        for (let c = 0; c < width; c++) {
            const parts = [];
            grid.forEach((row) => { const text = row[c] || ''; if (text && parts[parts.length - 1] !== text) parts.push(text); });
            names.push(parts.join(' · '));
        }
        if (names.filter(Boolean).length < 2) return; // not a real data table
        // The cell is a flex row on phones: several children would each get a thin column, letters stacking
        // down ("D / e / l / a"). They are put in one box so they read as one value.
        const wrap = (cell) => {
            if (cell.dataset.stackWrapped) return;
            const parts = Array.from(cell.childNodes).filter((node) => node.nodeType === 1 || (node.nodeType === 3 && node.textContent.trim() !== ''));
            if (parts.length < 2) return;
            const box = document.createElement('div');
            box.className = 'osca-stack-value';
            while (cell.firstChild) box.appendChild(cell.firstChild);
            cell.appendChild(box);
            cell.dataset.stackWrapped = '1';
        };
        Array.from(table.tBodies).forEach((body) => Array.from(body.rows).forEach((row) => {
            let column = 0;
            let titled = false;
            Array.from(row.cells).forEach((cell) => {
                if ((cell.colSpan || 1) === 1) {
                    cell.setAttribute('data-label', names[column] || '');
                    wrap(cell);
                    // The first cell with real text (usually the name) becomes the card title.
                    const plain = (cell.innerText || cell.textContent || '').trim();
                    if (!titled && plain !== '' && !cell.querySelector('input[type="checkbox"], input[type="radio"]')) {
                        cell.classList.add('osca-stack-title');
                        titled = true;
                    }
                }
                column += cell.colSpan || 1;
            });
        }));
        table.classList.add('osca-stack');
    }

    const run = () => document.querySelectorAll('table').forEach(label);
    let timer = null;
    const later = () => { clearTimeout(timer); timer = setTimeout(run, 80); };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
    // Lists that refresh while typing (live filter) or open in pop-ups are labelled again.
    new MutationObserver((changes) => {
        if (changes.some((change) => Array.from(change.addedNodes).some((node) => node.nodeType === 1 && (node.tagName === 'TABLE' || node.tagName === 'TR' || node.querySelector?.('table, tr'))))) later();
    }).observe(document.documentElement, { childList: true, subtree: true });
})();
