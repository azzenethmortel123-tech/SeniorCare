<style>
    .ib-head { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; margin-bottom: 10px; }
    .ib-head h2, .ib-panel h2 { margin: 0; color: #225026; font-size: 1.1rem; font-weight: 700; }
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
    .ib-state { display: inline-block; margin-right: 4px; padding: 2px 10px; border-radius: 999px; background: #e2e8f0; color: #334155; font-size: .8rem; }
    .ib-state.is-open { background: #225026; color: #fff; }
    .ib-panel h2 { margin-bottom: 10px; }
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
        .ib-card > .btn, .ib-actions, .ib-actions .btn { width: 100%; }
        .ib-foot .btn { flex: 1 1 0; }
    }
</style>
