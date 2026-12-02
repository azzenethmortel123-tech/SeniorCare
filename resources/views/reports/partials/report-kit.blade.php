{{--
    One look for every report table, and a "Columns" button to choose what to show and print.
    The choices come from each table's own headers, so they fit the kind of report, and are kept per page.
    A table can opt out with data-report-columns="off". Include once per report page.
--}}
<style>
    table.osca-report-table { width: 100%; border-collapse: collapse; font-size: .88rem; }
    table.osca-report-table > thead > tr > th { padding: 8px 10px !important; border-bottom: 2px solid #b9d8bd !important; background: #eef5ef !important; color: #17381a !important; font-size: .76rem !important; font-weight: 700 !important; letter-spacing: .02em; text-transform: uppercase; vertical-align: bottom; }
    table.osca-report-table > tbody > tr > td { padding: 7px 10px !important; border-bottom: 1px solid #e2e8f0 !important; vertical-align: top; }
    table.osca-report-table > tbody > tr:nth-child(even) > td { background: #fbfdfb; }
    table.osca-report-table > tfoot td, table.osca-report-table > tfoot th { padding: 7px 10px !important; border-top: 2px solid #b9d8bd !important; font-weight: 700; }
    .osca-col-bar { display: flex; flex-wrap: wrap; gap: 6px; justify-content: flex-end; align-items: center; margin: 0 0 6px; }
    .osca-col-btn { display: inline-flex; gap: 5px; align-items: center; padding: 5px 10px; border: 1px solid #b9d8bd; border-radius: 4px; background: #fff; color: #17381a; font-size: .8rem; font-weight: 700; cursor: pointer; }
    .osca-col-btn:hover { background: #eef5ef; }
    .osca-col-menu { position: relative; }
    .osca-col-panel { position: absolute; right: 0; top: calc(100% + 4px); z-index: 1050; min-width: 230px; max-height: 340px; overflow-y: auto; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; box-shadow: 0 10px 24px rgba(15, 23, 42, .15); }
    .osca-col-panel[hidden] { display: none; }
    .osca-col-panel label { display: flex; gap: 8px; align-items: center; padding: 4px 2px; font-size: .85rem; cursor: pointer; }
    .osca-col-panel .osca-col-foot { display: flex; justify-content: space-between; gap: 6px; margin-top: 6px; padding-top: 6px; border-top: 1px solid #e2e8f0; }
    .osca-col-panel .osca-col-foot button { border: 0; background: transparent; color: #225026; font-size: .8rem; font-weight: 700; cursor: pointer; }
    .osca-col-hidden { display: none !important; }
    @media print {
        .osca-col-bar { display: none !important; }
        table.osca-report-table > thead > tr > th { background: #eef5ef !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
<script>
(function () {
    if (window.__oscaReportKit) return;
    window.__oscaReportKit = true;

    function headerCells(table) {
        const row = table.tHead && table.tHead.rows[table.tHead.rows.length - 1];
        return row ? Array.from(row.cells) : [];
    }

    // Column position of each cell, counting colspans, so hiding works on every row.
    function columnStart(cell) {
        let index = 0;
        for (const sibling of cell.parentElement.cells) {
            if (sibling === cell) return index;
            index += sibling.colSpan || 1;
        }
        return index;
    }

    function apply(table, hidden) {
        table.querySelectorAll('tr').forEach(row => {
            Array.from(row.cells).forEach(cell => {
                const start = columnStart(cell);
                // A cell that spans several columns (totals, empty rows) stays visible.
                const hide = (cell.colSpan || 1) === 1 && hidden.includes(start);
                cell.classList.toggle('osca-col-hidden', hide);
            });
        });
    }

    function setup(table, tableIndex) {
        if (table.dataset.reportColumns === 'off' || table.dataset.reportKit) return;
        const headers = headerCells(table);
        const choices = headers
            .map((cell, i) => ({ index: columnStart(cell), label: cell.textContent.trim(), span: cell.colSpan || 1 }))
            .filter(column => column.label !== '' && column.span === 1);
        table.dataset.reportKit = '1';
        table.classList.add('osca-report-table');
        if (choices.length < 3) return;

        const key = 'osca-report-columns:' + location.pathname + ':' + tableIndex;
        let hidden = [];
        try { hidden = JSON.parse(localStorage.getItem(key) || '[]'); } catch (error) { hidden = []; }
        hidden = hidden.filter(index => choices.some(column => column.index === index));

        const bar = document.createElement('div');
        bar.className = 'osca-col-bar';
        bar.innerHTML = '<div class="osca-col-menu"><button type="button" class="osca-col-btn" aria-expanded="false"><i class="bi bi-layout-three-columns"></i> Columns</button><div class="osca-col-panel" hidden></div></div>';
        const button = bar.querySelector('.osca-col-btn');
        const panel = bar.querySelector('.osca-col-panel');

        function save() {
            try { localStorage.setItem(key, JSON.stringify(hidden)); } catch (error) { /* private mode */ }
            apply(table, hidden);
            button.innerHTML = '<i class="bi bi-layout-three-columns"></i> Columns' + (hidden.length ? ' (' + (choices.length - hidden.length) + '/' + choices.length + ')' : '');
        }

        choices.forEach(column => {
            const label = document.createElement('label');
            const box = document.createElement('input');
            box.type = 'checkbox';
            box.checked = !hidden.includes(column.index);
            box.addEventListener('change', () => {
                const visible = choices.length - hidden.length;
                if (!box.checked && visible <= 1) { box.checked = true; return; }
                hidden = box.checked ? hidden.filter(i => i !== column.index) : hidden.concat(column.index);
                save();
            });
            label.appendChild(box);
            label.appendChild(document.createTextNode(column.label));
            panel.appendChild(label);
        });
        const foot = document.createElement('div');
        foot.className = 'osca-col-foot';
        foot.innerHTML = '<button type="button" data-all>Show all</button><button type="button" data-close>Done</button>';
        foot.querySelector('[data-all]').addEventListener('click', () => {
            hidden = [];
            panel.querySelectorAll('input').forEach(box => { box.checked = true; });
            save();
        });
        foot.querySelector('[data-close]').addEventListener('click', () => { panel.hidden = true; button.setAttribute('aria-expanded', 'false'); });
        panel.appendChild(foot);

        button.addEventListener('click', () => {
            panel.hidden = !panel.hidden;
            button.setAttribute('aria-expanded', String(!panel.hidden));
        });
        document.addEventListener('click', event => {
            if (!bar.contains(event.target)) { panel.hidden = true; button.setAttribute('aria-expanded', 'false'); }
        });

        const anchor = table.closest('.table-responsive, .sa-table-wrap') || table;
        anchor.parentElement.insertBefore(bar, anchor);
        save();
    }

    function run() {
        document.querySelectorAll('table').forEach((table, index) => {
            if (table.tHead && !table.closest('.modal, dialog, nav, .osca-col-panel')) setup(table, index);
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
})();
</script>
{{-- Every printed report gets a cover page; pages that did not add one get it here, titled from the page. --}}
@unless(app()->bound('osca.report_cover'))
    @include('reports.partials.cover', ['title' => null])
@endunless
