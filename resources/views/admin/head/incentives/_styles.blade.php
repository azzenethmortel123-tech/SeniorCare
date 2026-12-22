<style>
    .ib-head { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; margin-bottom: 10px; }
    .ib-head h2, .ib-panel h2 { margin: 0; color: #225026; font-size: 1.1rem; font-weight: 700; }
    .ib-budget { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; margin: 10px 0 12px; }
    .ib-budget > div { padding: 10px 12px; border: 1px solid var(--os-beige, #e2e8f0); border-radius: 10px; background: #fbfaf5; }
    .ib-budget span, .ib-budget small { display: block; color: #64748b; font-size: .82rem; }
    .ib-budget strong { display: block; color: #225026; font-size: 1.15rem; }
    .ib-card, .ib-panel { margin-bottom: 12px; padding: 16px 18px; border: 1px solid var(--os-beige, #e2e8f0); border-radius: 14px; background: #fff; }
    .ib-card { display: flex; flex-wrap: wrap; gap: 12px 24px; align-items: center; }
    .ib-card-main { flex: 1 1 260px; min-width: 0; }
    .ib-card h3 { margin: 0 0 2px; font-size: 1.05rem; font-weight: 700; }
    .ib-card p { margin: 0 0 2px; color: var(--os-text-2, #64748b); }
    .ib-card .ib-deadline { color: #7a5c00; font-weight: 700; }
    .ib-counts { display: flex; flex-wrap: wrap; gap: 8px 22px; margin: 0; }
    .ib-counts div { display: flex; flex-direction: column-reverse; }
    .ib-counts dt { color: var(--os-text-2, #64748b); font-size: .8rem; font-weight: 600; }
    .ib-counts dd { margin: 0; font-size: 1.3rem; font-weight: 800; line-height: 1.2; }
    .ib-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .ib-state { display: inline-block; margin-right: 4px; padding: 2px 10px; border-radius: 999px; background: #e2e8f0; color: #334155; font-size: .8rem; white-space: nowrap; }
    .ib-state.is-open { background: #225026; color: #fff; }
    .ib-state.is-pending { background: #fff3cd; color: #664d03; }
    .ib-state.is-returned, .ib-state.is-rejected { background: #fde8e6; color: #912018; }
    .ib-state.is-verified, .ib-state.is-endorsed, .ib-state.is-scheduled, .ib-state.is-claimed { background: #dcefdd; color: #1b5e20; }
    .ib-state.is-to_verify { background: #fff3cd; color: #664d03; }
    .ib-state.is-submitted { background: #e0ecfb; color: #1f4f8a; }
    .ib-state.is-approved, .ib-state.is-received { background: #225026; color: #fff; }
    .ib-panel h2 { margin-bottom: 10px; }
    .ib-filter { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
    .ib-filter .form-control, .ib-filter .form-select { flex: 1 1 170px; width: auto; max-width: 280px; }
    .ib-table small { display: block; color: var(--os-text-2, #64748b); }
    .ib-table small.ib-deadline { color: #7a5c00; font-weight: 700; }
    .ib-file { display: inline-flex; gap: 4px; margin: 0 10px 2px 0; color: #225026; }
    .ib-more summary { color: #225026; font-weight: 700; cursor: pointer; }
    .ib-more ul { margin: 6px 0 0; padding-left: 18px; text-align: left; }
    .ib-upload { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }
    .ib-upload .form-control { flex: 1 1 180px; width: auto; min-width: 0; }
    .ib-bulk { display: flex; flex-wrap: wrap; gap: 14px; align-items: center; margin-bottom: 10px; }
    .ib-slot { margin: 0 0 12px; padding: 12px 14px; border: 1px solid var(--os-beige, #e2e8f0); border-radius: 12px; }
    .ib-slot legend { float: left; width: 100%; margin: 0 0 4px; padding: 0; font-size: 1rem; font-weight: 700; }
    .ib-slot legend + * { clear: both; }
    .ib-slot legend small { color: var(--os-text-2, #64748b); font-weight: 600; }
    .ib-slot p { margin: 0; color: var(--os-text-2, #64748b); }
    .ib-slot-fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 0 14px; }
    .ib-apply .form-label { margin: 8px 0 4px; font-size: .88rem; font-weight: 700; }
    .ib-pick { display: inline-flex; gap: 8px; align-items: center; min-height: 32px; margin: 0; cursor: pointer; }
    .ib-pick .form-check-input { width: 20px; height: 20px; margin: 0; }
    .ib-pick-name { display: none; }
    .ib-off { opacity: .65; }
    .ib-consent .form-check-input { flex: 0 0 auto; }
    .ib-consent { display: flex; gap: 10px; align-items: flex-start; margin: 6px 0; font-weight: 600; }
    .ib-steps { display: flex; gap: 4px; margin: 0 0 12px; padding: 0; list-style: none; }
    .ib-steps li { flex: 1 1 0; padding-top: 8px; border-top: 5px solid #dfe6dc; color: var(--os-text-2, #64748b); font-size: .85rem; font-weight: 700; }
    .ib-steps li.is-done { border-color: #2b6536; color: #225026; }
    .ib-steps li.is-now { border-color: #e0a800; color: #172b1a; }
    .ib-bar { display: flex; gap: 8px; align-items: center; white-space: nowrap; }
    .ib-bar span { width: 110px; height: 8px; border-radius: 999px; background: #e7ece6; overflow: hidden; }
    .ib-bar i { display: block; height: 100%; border-radius: 999px; background: #2b6536; }
    .ib-empty { padding: 22px 14px; border: 1px dashed var(--os-border-strong, #cbd5e1); border-radius: 14px; color: var(--os-text-2, #64748b); text-align: center; }
    .ib-note { margin: 12px 0 0; color: var(--os-text-2, #64748b); font-size: .85rem; }
    .ib-dialog { width: min(500px, calc(100% - 24px)); max-height: calc(100dvh - 32px); margin: auto !important; padding: 0; border: 0; border-radius: 16px; box-shadow: 0 18px 50px rgba(13, 36, 15, .3); }
    .ib-dialog::backdrop { background: rgba(13, 36, 15, .55); }
    .ib-dialog form { padding: 20px 22px; }
    .ib-dialog h2 { margin: 0 0 8px; color: #225026; font-size: 1.15rem; font-weight: 700; }
    .ib-dialog .form-label { margin: 10px 0 4px; font-size: .88rem; font-weight: 700; }
    .ib-brackets:not([hidden]) { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 6px; }
    .ib-brackets label { display: flex; gap: 8px; align-items: center; padding: 7px 10px; border: 1px solid var(--os-beige, #e2e8f0); border-radius: 10px; }
    .ib-foot { display: flex; gap: 8px; justify-content: flex-end; margin-top: 16px; }
    @media (max-width: 575.98px) {
        .ib-counts { width: 100%; justify-content: space-between; }
        .ib-card > .btn, .ib-actions, .ib-card > form, .ib-card .ib-actions form, .ib-actions .btn { width: 100%; }
        .ib-foot .btn { flex: 1 1 0; }
        .ib-steps li:not(.is-now) span { display: none; }
        .ib-steps li.is-now { flex: 2 1 0; white-space: nowrap; }
        .ib-filter .form-control, .ib-filter .form-select, .ib-filter .btn { flex-basis: 100%; max-width: none; }
    }
    @media (max-width: 767.98px) {
        .ib-table thead { display: none; }
        .ib-table, .ib-table tbody { display: block; }
        .ib-table tr { display: block; margin-bottom: 10px; padding: 10px 12px; border: 1px solid var(--os-beige, #e2e8f0); border-radius: 12px; }
        .ib-table td { display: flex; gap: 12px; justify-content: space-between; padding: 4px 0; border: 0; text-align: right; }
        .ib-table td::before { content: attr(data-label); flex: 0 0 auto; color: var(--os-text-2, #64748b); font-size: .82rem; font-weight: 700; text-align: left; }
        .ib-table td:first-child, .ib-table td[data-label="To correct"] { display: block; text-align: left; }
        .ib-table td:first-child::before, .ib-table td[data-label="Action"]::before { content: none; }
        .ib-pick-name { display: inline; font-weight: 700; }
        .ib-table td:has(.ib-pick) ~ td[data-label="Senior"] strong, .ib-table td:has(.ib-pick) ~ td[data-label="Rank"] { display: none; }
        .ib-table .ib-actions > * { flex: 1 1 40%; width: auto; }
        .ib-table .ib-actions form .btn { width: 100%; }
        .ib-file { display: flex; justify-content: flex-end; margin: 0 0 4px; }
    }
</style>
