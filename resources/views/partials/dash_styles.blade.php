{{-- Shared look of the Head and Encoder dashboards (cards, stat tiles, lists), from the SeniorCare design. --}}
@once
<style>
    .dh-kicker { display: block; color: #7a5c1c; font-size: 12px; font-weight: 600; letter-spacing: 3px; text-transform: uppercase; }
    .dh-hello { margin-bottom: 20px; }
    .dh-hello h1 { margin: 6px 0 0 !important; color: #183324 !important; font-family: 'Atkinson Hyperlegible', Arial, sans-serif !important; font-size: clamp(1.8rem, 1.4rem + 1.4vw, 2.5rem) !important; font-weight: 700 !important; line-height: 1.15; }
    .dh-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 20px; }
    .dh-stats.is-three { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .dh-stat { display: flex; min-height: 128px; flex-direction: column; gap: 6px; padding: 18px 24px; border: 1px solid #e8dec4; border-radius: 22px; background: #fffdf7; color: #1e2b22; text-decoration: none; }
    .dh-stat:hover { color: #1e2b22; box-shadow: 0 16px 30px -24px rgba(24, 51, 36, .6); }
    .dh-stat span { color: #55604f; font-size: .92rem; }
    .dh-stat strong { color: #183324; font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: 2.2rem; font-weight: 700; line-height: 1; }
    .dh-stat small { color: #55604f; font-size: .8rem; }
    .dh-stat.is-dark { border-color: #183324; background: #183324; }
    .dh-stat.is-dark span, .dh-stat.is-dark small { color: #e9e1cc; }
    .dh-stat.is-dark strong { color: #c9a24a; }
    .dh-grid { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); gap: 20px; align-items: start; margin-bottom: 20px; }
    .dh-grid.is-even { grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr); }
    .dh-grid.is-single { grid-template-columns: minmax(0, 1fr); }
    .dh-card { padding: 26px 28px; border: 1px solid #e8dec4; border-radius: 24px; background: #fffdf7; }
    .dh-card + .dh-card { margin-top: 20px; }
    .dh-grid > .dh-card, .dh-grid > .dh-dark { margin-top: 0; }
    .dh-stat strong, .dh-rank b, .dh-today b, .dh-action strong { font-variant-numeric: lining-nums; font-feature-settings: 'lnum' 1; }
    .dh-card-head { display: flex; flex-wrap: wrap; gap: 10px; align-items: baseline; justify-content: space-between; margin-bottom: 14px; }
    .dh-card-head h2 { margin: 0 !important; color: #183324 !important; font-family: 'Atkinson Hyperlegible', Arial, sans-serif !important; font-size: clamp(1.2rem, 1.05rem + .5vw, 1.5rem) !important; font-weight: 700 !important; }
    .dh-card-head p { width: 100%; margin: -6px 0 0; color: #55604f; font-size: .92rem; }
    .dh-link { color: #7a5c1c; font-weight: 600; text-decoration: underline; text-underline-offset: 4px; white-space: nowrap; }
    .dh-link:hover { color: #183324; }
    .dh-table { width: 100%; border-collapse: collapse; font-size: .95rem; }
    .dh-table th { padding: 10px 12px; border-bottom: 1px solid #e8dec4; color: #55604f; font-size: .82rem; font-weight: 600; text-align: left; white-space: nowrap; }
    .dh-table td { padding: 13px 12px; border-bottom: 1px solid #efe6d0; vertical-align: middle; }
    .dh-table tr:last-child td { border-bottom: 0; }
    .dh-pill { display: inline-block; padding: 4px 12px; border-radius: 999px; background: #f3e7c6; color: #7a5c1c; font-size: .82rem; font-weight: 600; white-space: nowrap; }
    .dh-pill.is-green { background: #e7f0e2; color: #1f4d33; }
    .dh-pill.is-red { background: #f8e1dc; color: #8a2c1f; }
    .dh-pill.is-grey { background: #efe9dc; color: #55604f; }
    .dh-dark { padding: 26px 26px; border-radius: 24px; background: #183324; color: #f7f1e3; }
    .dh-dark .dh-kicker { color: #c9a24a; }
    .dh-dark h2 { margin: 8px 0 6px !important; color: #f7f1e3 !important; font-family: 'Atkinson Hyperlegible', Arial, sans-serif !important; font-size: 1.5rem !important; font-weight: 700 !important; }
    .dh-dark p { color: #d9d2be; font-size: .95rem; }
    .dh-rank { display: flex; gap: 14px; align-items: center; margin-bottom: 10px; padding: 12px 14px; border: 1px solid rgba(247, 241, 227, .12); border-radius: 16px; background: rgba(247, 241, 227, .06); }
    .dh-rank b { color: #c9a24a; font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: 1.35rem; font-weight: 700; }
    .dh-rank span { flex: 1; min-width: 0; }
    .dh-rank strong { display: block; color: #f7f1e3; }
    .dh-rank small { color: #c8c0a8; }
    .dh-band { padding: 3px 10px; border-radius: 999px; background: #efe6d0; color: #183324; font-size: .78rem; font-weight: 600; }
    .dh-band.is-high { background: #c9a24a; }
    .dh-btn { display: inline-flex; gap: 8px; align-items: center; justify-content: center; padding: 12px 20px; border: 0; border-radius: 14px; background: #183324; color: #f7f1e3; font-weight: 600; text-decoration: none; }
    .dh-btn:hover { background: #12271b; color: #f7f1e3; }
    .dh-btn.is-gold { width: 100%; background: #c9a24a; color: #183324; }
    .dh-btn.is-light { border: 1px solid #d8cba9; background: #fffdf7; color: #183324; }
    .dh-row { display: flex; gap: 12px; align-items: center; justify-content: space-between; padding: 14px 0; border-bottom: 1px solid #efe6d0; }
    .dh-row:last-child { border-bottom: 0; }
    .dh-row strong { display: block; color: #1e2b22; }
    .dh-row small { color: #55604f; }
    .dh-row .dh-actions { display: flex; flex: none; gap: 8px; }
    .dh-row .dh-actions .dh-btn { padding: 9px 16px; font-size: .9rem; }
    .dh-bar { margin-bottom: 14px; }
    .dh-bar-top { display: flex; justify-content: space-between; margin-bottom: 6px; color: #1e2b22; font-size: .95rem; }
    .dh-bar-track { height: 8px; overflow: hidden; border-radius: 999px; background: #efe6d0; }
    .dh-bar-track i { display: block; height: 100%; border-radius: 999px; background: #1f4d33; }
    .dh-empty { color: #55604f; }
    .dh-action-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 20px; }
    .dh-action { display: flex; min-height: 190px; flex-direction: column; gap: 12px; padding: 24px; border: 1px solid #e8dec4; border-radius: 24px; background: #fffdf7; color: #183324; text-decoration: none; }
    .dh-action:hover { color: #183324; box-shadow: 0 16px 30px -22px rgba(24, 51, 36, .6); }
    .dh-action-icon { display: grid; width: 46px; height: 46px; place-items: center; margin-bottom: 18px; border-radius: 12px; background: #efe6d0; font-size: 1.3rem; }
    .dh-action strong { font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: 1.35rem; font-weight: 700; line-height: 1.2; }
    .dh-action small { color: #55604f; font-size: .92rem; }
    .dh-action.is-dark { border-color: #183324; background: #183324; color: #f7f1e3; }
    .dh-action.is-dark .dh-action-icon { background: #c9a24a; color: #183324; }
    .dh-action.is-dark small { color: #e9e1cc; }
    .dh-filter { display: inline-flex; padding: 4px; border: 1px solid #e8dec4; border-radius: 14px; background: #f7f1e3; }
    .dh-filter a { padding: 7px 14px; border-radius: 10px; color: #1e2b22; text-decoration: none; }
    .dh-filter a.is-active { background: #183324; color: #f7f1e3; }
    .dh-note { padding: 14px 16px; border: 1px solid #f0d6cf; border-radius: 16px; background: #fffdf7; margin-bottom: 12px; }
    .dh-note strong { display: block; color: #1e2b22; }
    .dh-note span { color: #8a2c1f; }
    .dh-today { display: flex; gap: 26px; margin-top: 14px; }
    .dh-today b { display: block; color: #c9a24a; font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: 2rem; font-weight: 700; line-height: 1; }
    .dh-today small { color: #e9e1cc; }
    @media (max-width: 1199.98px) {
        .dh-stats, .dh-action-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dh-stats.is-three { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dh-grid, .dh-grid.is-even { grid-template-columns: 1fr; }
    }
    @media (max-width: 575.98px) {
        .dh-stats, .dh-action-grid { grid-template-columns: 1fr 1fr; gap: 10px; }
        .dh-stats.is-three { grid-template-columns: 1fr; }
        .dh-stat { padding: 16px; }
        .dh-stat strong { font-size: 2.2rem; }
        .dh-card, .dh-dark { padding: 20px; }
        .dh-action { min-height: 150px; padding: 18px; }
        .dh-action strong { font-size: 1.2rem; }
        .dh-row { flex-wrap: wrap; }
    }
</style>
@endonce
