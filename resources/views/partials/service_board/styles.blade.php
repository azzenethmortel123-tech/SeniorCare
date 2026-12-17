{{-- Styles of the shared Service Applications layout (same look as the OSCA Head page). --}}
@once
<style>
    .sb-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    .sb-stats .stat-banner-card { display: flex; align-items: center; justify-content: space-between; min-height: 86px; padding: 14px 16px; border: 1px solid var(--os-border-strong, #cbd5e1); border-left: 4px solid var(--os-forest-2, #225026); border-radius: 4px; background: #fff; }
    .sb-stats .stat-banner-card.warning { border-left-color: var(--os-warning, #f59e0b); }
    .sb-stats .stat-banner-card.success { border-left-color: var(--os-success, #16a34a); }
    .sb-stats a.stat-banner-card { color: inherit; text-decoration: none; transition: box-shadow .15s ease, transform .15s ease; }
    .sb-stats a.stat-banner-card:hover { box-shadow: 0 6px 16px rgba(15, 23, 42, .1); transform: translateY(-1px); }
    .sb-stats .stat-banner-value { margin: 0; color: var(--os-text, #0f172a); font-size: 1.35rem; font-weight: 700; line-height: 1.1; }
    .sb-stats .stat-banner-label { margin: 4px 0 0; color: var(--os-text-2, #64748b); font-size: .78rem; font-weight: 700; letter-spacing: .5px; text-transform: uppercase; }
    .sb-stats .stat-banner-icon { display: flex; align-items: center; justify-content: center; width: 42px; height: 42px; border-radius: 8px; background: var(--os-forest-soft, #edf7ee); color: var(--os-forest-2, #225026); font-size: 1.2rem; }
    .sb-stats .warning .stat-banner-icon { background: var(--os-warning-soft, #fff7ed); color: var(--os-warning, #b45309); }
    .sb-stats .success .stat-banner-icon { background: var(--os-forest-soft, #ecfdf5); color: var(--os-success, #15803d); }
    .sb-card { background: #fff; border: 1px solid var(--os-border-strong, #cbd5e1); border-radius: 4px; padding: 16px; margin-bottom: 16px; }
    .sb-card-title { margin: 0; font-size: 1rem; font-weight: 700; }
    .sb-filter-label { display: block; margin-bottom: 4px; color: var(--os-text-2, #64748b); font-size: .78rem; font-weight: 700; letter-spacing: .5px; text-transform: uppercase; }
    .outcome-tabs { display: flex; flex-wrap: wrap; gap: 6px; }
    .outcome-tab { display: inline-flex; align-items: center; gap: 7px; padding: 6px 12px; border: 1px solid var(--os-beige, #dbe5dc); border-radius: 999px; background: #fff; color: var(--os-text-soft, #334155); font-size: .8rem; font-weight: 700; text-decoration: none; }
    .outcome-tab:hover { border-color: rgba(30, 77, 35, .4); background: var(--os-forest-soft, #eaf5ec); color: var(--os-forest-hover, #123015); }
    .outcome-tab .outcome-count { padding: 1px 7px; border-radius: 999px; background: #f1f5f2; font-size: .78rem; }
    .outcome-tab.active { border-color: var(--os-forest-2, #1e4d23); background: var(--os-forest-2, #1e4d23); color: #fff; }
    .outcome-tab.active .outcome-count { background: rgba(255, 255, 255, .2); }
    .outcome-tab--pending:not(.active) .outcome-count { color: var(--os-warning, #b45309); background: var(--os-warning-soft, #fef3c7); }
    .outcome-tab--completed:not(.active) .outcome-count { color: var(--os-success, #2f7d3a); background: var(--os-success-soft, #e7f4e9); }
    .outcome-tab--rejected:not(.active) .outcome-count { color: var(--os-danger, #b42318); background: var(--os-danger-soft, #fdecea); }
    .svc-cat-bar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; }
    .svc-cat-bar .outcome-tab { cursor: pointer; }
    .svc-search { max-width: 280px; }
    .svc-count { display: inline-block; min-width: 34px; padding: 2px 8px; border-radius: 999px; font-weight: 700; font-size: .8rem; background: var(--os-ivory, #f1f5f9); color: var(--os-text-soft, #475569); }
    .svc-count.is-warning { background: var(--os-warning-soft, #fef3c7); color: var(--os-warning-ink, #92400e); }
    .svc-count.is-success { background: var(--os-success-soft, #e7f4e9); color: var(--os-forest-2, #1f6b2a); }
    .svc-count.is-danger { background: var(--os-danger-soft, #fdecea); color: var(--os-danger, #b42318); }
    .svc-stage { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: .76rem; font-weight: 700; border: 1px solid transparent; }
    .svc-stage.is-processing { background: #fff7e0; color: #8a5a00; border-color: #f2d58a; }
    .svc-stage.is-claimed { background: var(--os-success-soft, #e7f4e9); color: var(--os-forest-2, #1f6b2a); border-color: #b7d8c0; }
    .svc-stage.is-rejected { background: var(--os-danger-soft, #fdecea); color: var(--os-danger, #b42318); border-color: #f1c1bb; }
    .sb-table { font-size: .85rem; width: 100%; }
    .sb-table th { background: var(--os-ivory-2, #f8fafc); color: var(--os-text-soft, #334155); font-size: .75rem; text-transform: uppercase; font-weight: 700; padding: 10px; white-space: nowrap; }
    .sb-table td { padding: 8px 10px; vertical-align: middle; }
    @media (max-width: 767.98px) {
        .svc-search { max-width: none; width: 100%; }
        .sb-stats { gap: 8px; }
        .sb-stats .stat-banner-card { padding: 10px; min-height: 0; }
        html body #svcStats.sb-stats .stat-banner-card .stat-banner-icon, html body #svcStats.sb-stats .stat-banner-card > div:last-child:not(:first-child) { display: none !important; }
        html body #svcStats.sb-stats .stat-banner-card { padding: 10px !important; min-height: 0 !important; }
        .sb-stats .stat-banner-value { font-size: 1.3rem; }
        .sb-stats .stat-banner-label { font-size: .78rem; }
        .sb-table thead { display: none; }
        .sb-table, .sb-table tbody, .sb-table tr, .sb-table td { display: block; width: 100%; }
        .sb-table tr { margin-bottom: 10px; padding: 8px 10px; border: 1px solid var(--os-border-strong, #cbd5e1); border-radius: 4px; }
        .sb-table td { padding: 3px 0 !important; border: 0 !important; text-align: left !important; }
        .sb-table td[data-label]::before { content: attr(data-label) ": "; color: var(--os-text-2, #64748b); font-size: .78rem; font-weight: 700; text-transform: uppercase; }
    }
</style>
@endonce
