{{-- Shared look of the Head and Encoder dashboards (cards, stat tiles, lists), from the SeniorCare design. --}}
@once
<style>
    .dh-kicker { display: block; color: var(--os-gold); font-size: 12px; font-weight: 600; letter-spacing: 3px; text-transform: uppercase; }
    .dh-hello { margin-bottom: 20px; }
    .dh-hello h1 { margin: 6px 0 0 !important; color: var(--os-forest) !important; font-size: clamp(1.6rem, 1.3rem + 1vw, 2rem) !important; font-weight: 700 !important; line-height: 1.15; }
    .dh-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    .dh-stats.is-three { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .dh-stats.is-five { grid-template-columns: repeat(5, minmax(0, 1fr)); }
    .dh-stat { display: flex; min-height: 88px; flex-direction: column; gap: 4px; padding: 12px 16px; border: 1px solid var(--os-beige); border-radius: 16px; background: #fff; color: var(--os-text); text-decoration: none; }
    .dh-stat:hover { color: var(--os-text); box-shadow: 0 16px 30px -24px rgba(18, 59, 42, .6); }
    a.dh-stat:focus-visible, a.dh-action:focus-visible { outline: 3px solid var(--os-amber); outline-offset: 2px; }
    .dh-stat span { color: var(--os-text-2); font-size: .92rem; }
    .dh-stat strong { color: var(--os-forest); font-size: 1.6rem; font-weight: 700; line-height: 1; }
    .dh-stat small { color: var(--os-text-2); font-size: .8rem; }
    .dh-stat.is-dark { border-color: var(--os-forest); background: var(--os-forest); }
    .dh-stat.is-dark span, .dh-stat.is-dark small { color: #e9e1cc; }
    .dh-stat.is-dark strong { color: var(--os-amber); }
    .dh-grid { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); gap: 20px; align-items: start; margin-bottom: 20px; }
    .dh-grid.is-even { grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr); }
    .dh-grid.is-single { grid-template-columns: minmax(0, 1fr); }
    .dh-card { padding: 26px 28px; border: 1px solid var(--os-beige); border-radius: 24px; background: #fff; }
    .dh-card + .dh-card { margin-top: 20px; }
    .dh-grid > .dh-card, .dh-grid > .dh-dark { margin-top: 0; }
    .dh-stat strong, .dh-rank b, .dh-today b, .dh-action strong { font-variant-numeric: lining-nums; font-feature-settings: 'lnum' 1; }
    .dh-card-head { display: flex; flex-wrap: wrap; gap: 10px; align-items: baseline; justify-content: space-between; margin-bottom: 14px; }
    .dh-card-head h2 { margin: 0 !important; color: var(--os-forest) !important; font-size: 1.2rem !important; font-weight: 700 !important; }
    .dh-card-head p { width: 100%; margin: -6px 0 0; color: var(--os-text-2); font-size: .92rem; }
    .dh-link { color: var(--os-gold); font-weight: 600; text-decoration: underline; text-underline-offset: 4px; white-space: nowrap; }
    .dh-link:hover { color: var(--os-forest); }
    .dh-table { width: 100%; border-collapse: collapse; font-size: .95rem; }
    .dh-table th { padding: 10px 12px; border-bottom: 1px solid var(--os-beige); color: var(--os-text-2); font-size: .82rem; font-weight: 600; text-align: left; white-space: nowrap; }
    .dh-table td { padding: 13px 12px; border-bottom: 1px solid var(--os-beige); vertical-align: middle; }
    .dh-table tr:last-child td { border-bottom: 0; }
    .dh-pill { display: inline-block; padding: 4px 12px; border-radius: 999px; background: var(--os-warning-soft); color: var(--os-warning-ink); font-size: .82rem; font-weight: 600; white-space: nowrap; }
    .dh-pill.is-green { background: var(--os-success-soft); color: var(--os-success-ink); }
    .dh-pill.is-red { background: var(--os-danger-soft); color: var(--os-danger-ink); }
    .dh-pill.is-grey { background: var(--os-neutral-soft); color: var(--os-neutral-ink); }
    .dh-pill.is-blue { background: var(--os-info-soft); color: var(--os-info-ink); }
    .dh-dark { padding: 26px 26px; border-radius: 24px; background: var(--os-forest); color: var(--os-ivory); }
    .dh-dark .dh-kicker { color: var(--os-amber); }
    .dh-dark h2 { margin: 8px 0 6px !important; color: var(--os-ivory) !important; font-size: 1.2rem !important; font-weight: 700 !important; }
    .dh-dark p { color: #E2DCCB; font-size: .95rem; }
    .dh-rank { display: flex; gap: 14px; align-items: center; margin-bottom: 10px; padding: 12px 14px; border: 1px solid rgba(247, 241, 227, .12); border-radius: 16px; background: rgba(247, 241, 227, .06); }
    .dh-rank b { color: var(--os-amber); font-size: 1.35rem; font-weight: 700; }
    .dh-rank span { flex: 1; min-width: 0; }
    .dh-rank strong { display: block; color: var(--os-ivory); }
    .dh-rank small { color: #c8c0a8; }
    .dh-band { padding: 3px 10px; border-radius: 999px; background: var(--os-beige); color: var(--os-forest); font-size: .78rem; font-weight: 600; }
    .dh-band.is-high { background: var(--os-amber); }
    .dh-btn { display: inline-flex; gap: 8px; align-items: center; justify-content: center; padding: 12px 20px; border: 0; border-radius: 14px; background: var(--os-forest); color: var(--os-ivory); font-weight: 600; text-decoration: none; }
    .dh-btn:hover { background: var(--os-forest-hover); color: var(--os-ivory); }
    .dh-btn.is-gold { width: 100%; background: var(--os-ivory); color: var(--os-forest); }
    .dh-btn.is-gold:hover { background: #fff; color: var(--os-forest); }
    .dh-btn.is-light { border: 1px solid #D6CFBE; background: #fff; color: var(--os-forest); }
    .dh-row { display: flex; gap: 12px; align-items: center; justify-content: space-between; padding: 14px 0; border-bottom: 1px solid var(--os-beige); }
    .dh-row:last-child { border-bottom: 0; }
    .dh-row strong { display: block; color: var(--os-text); }
    .dh-row small { color: var(--os-text-2); }
    .dh-row .dh-actions { display: flex; flex: none; gap: 8px; }
    .dh-row .dh-actions .dh-btn { padding: 9px 16px; font-size: .9rem; }
    .dh-bar { margin-bottom: 14px; }
    .dh-bar-top { display: flex; justify-content: space-between; margin-bottom: 6px; color: var(--os-text); font-size: .95rem; }
    .dh-bar-track { height: 8px; overflow: hidden; border-radius: 999px; background: var(--os-beige); }
    .dh-bar-track i { display: block; height: 100%; border-radius: 999px; background: var(--os-forest-2); }
    .dh-empty { color: var(--os-text-2); }
    .dh-action-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; margin-bottom: 16px; }
    .dh-action { display: grid; grid-template-columns: auto 1fr; align-items: center; column-gap: 12px; row-gap: 2px; padding: 12px 16px; border: 1px solid var(--os-beige); border-radius: 16px; background: #fff; color: var(--os-forest); text-decoration: none; }
    .dh-action:hover { color: var(--os-forest); box-shadow: 0 16px 30px -22px rgba(18, 59, 42, .6); }
    .dh-action-icon { display: grid; grid-row: span 2; width: 40px; height: 40px; place-items: center; border-radius: 10px; background: var(--os-beige); font-size: 1.15rem; }
    .dh-action strong { font-size: 1.02rem; font-weight: 700; line-height: 1.2; }
    .dh-action small { color: var(--os-text-2); font-size: .84rem; line-height: 1.35; }
    .dh-action.is-dark { border-color: var(--os-forest); background: var(--os-forest); color: var(--os-ivory); }
    .dh-action.is-dark .dh-action-icon { background: var(--os-amber); color: var(--os-forest); }
    .dh-action.is-dark small { color: #e9e1cc; }
    .dh-filter { display: inline-flex; padding: 4px; border: 1px solid var(--os-beige); border-radius: 14px; background: var(--os-ivory); }
    .dh-filter a { padding: 7px 14px; border-radius: 10px; color: var(--os-text); text-decoration: none; }
    .dh-filter a.is-active { background: var(--os-forest); color: var(--os-ivory); }
    .dh-note { padding: 14px 16px; border: 1px solid #f0d6cf; border-radius: 16px; background: #fff; margin-bottom: 12px; }
    .dh-note strong { display: block; color: var(--os-text); }
    .dh-note span { color: var(--os-danger-ink); }
    .dh-today { display: flex; gap: 26px; margin-top: 14px; }
    .dh-today b { display: block; color: var(--os-amber); font-size: 2rem; font-weight: 700; line-height: 1; }
    .dh-today small { color: #e9e1cc; }
    @media (max-width: 1199.98px) {
        .dh-stats, .dh-action-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dh-stats.is-three { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dh-stats.is-five { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .dh-grid, .dh-grid.is-even { grid-template-columns: 1fr; }
    }
    @media (max-width: 575.98px) {
        .dh-stats, .dh-action-grid { grid-template-columns: 1fr 1fr; gap: 10px; }
        .dh-stats.is-three, .dh-stats.is-five { grid-template-columns: 1fr 1fr; }
        .dh-stats.is-three > :first-child, .dh-stats.is-five > :first-child { grid-column: 1 / -1; }
        .dh-stat { min-height: 0; padding: 13px 14px; }
        .dh-stat strong { font-size: 1.9rem; }
        .dh-card, .dh-dark { padding: 20px; }
        .dh-action { padding: 10px 12px; }
        .dh-action strong { font-size: 1rem; }
        .dh-row { flex-wrap: wrap; }
    }
</style>
@endonce
