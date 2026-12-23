{{-- Cards, tables and print rules shared by the DSS pages (Budget Projection, Data Completeness, Home Visits). --}}
@push('styles')
<style>
    .bp-card { margin-bottom: 14px; border: 1px solid var(--osca-border, #dfe5dc); border-radius: var(--osca-radius, 12px); background: #fff; box-shadow: var(--osca-shadow, none); }
    .bp-card > h2 { margin: 0; padding: 12px 16px; border-bottom: 1px solid var(--osca-border, #dfe5dc); font-size: 1rem; font-weight: 700; }
    .bp-card > h2 small { margin-left: 6px; color: var(--os-text-2, #64748b); font-weight: 400; font-size: .85rem; }
    .bp-card .table { margin: 0; }
    .bp-card .table th { font-size: .8rem; white-space: nowrap; }
    .bp-card .table td.num, .bp-card .table th.num { text-align: right; white-space: nowrap; }
    .bp-card .table tfoot td { font-weight: 700; }
    .bp-note { color: var(--os-text-2, #64748b); font-size: .85rem; }
    .bp-print-title { display: none; }
    .bp-pct { display: inline-block; min-width: 3.2em; padding: 1px 6px; border-radius: 6px; font-weight: 700; text-align: center; }
    .bp-pct.is-low { background: #fde2e1; color: #9b1c1c; }
    .bp-pct.is-mid { background: #fdf1d6; color: #8a5a00; }
    .bp-pct.is-high { background: #e3f1e5; color: #1f5f2c; }
    .bp-tag { display: inline-block; margin: 1px 3px 1px 0; padding: 1px 7px; border-radius: 999px; background: #f1efe8; font-size: .78rem; }
    @media print {
        .bp-noprint, .sidebar-panel, .osca-module-tabs, nav { display: none !important; }
        .bp-print-title { display: block; margin-bottom: 8px; font-size: 1.1rem; font-weight: 700; }
        .bp-card { box-shadow: none; break-inside: avoid; }
    }
</style>
@endpush
