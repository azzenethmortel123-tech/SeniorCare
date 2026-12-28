{{-- Upload slots with the quality check (osca-document-check.js). --}}
<style>
        .sc-doc-slots { display: grid; gap: 10px; }
        .sc-doc-slot { padding: 12px; border: 1px solid var(--sc-line); border-radius: 6px; background: #fff; }
        .sc-doc-slot[data-doc-state="ok"] { border-color: #9fcca5; background: #f5fbf6; }
        .sc-doc-slot[data-doc-state="bad"] { border-color: #e8a3a3; background: #fff7f7; }
        .sc-doc-head { display: flex; flex-wrap: wrap; gap: 6px 10px; justify-content: space-between; align-items: flex-start; }
        .sc-doc-head label { font-weight: 600; line-height: 1.35; }
        .sc-doc-tag { padding: 2px 8px; border-radius: 6px; background: #eef2f7; color: var(--os-text-soft, #475569); font-size: .75rem; font-weight: 700; white-space: nowrap; }
        .sc-doc-tag.is-required { background: var(--os-warning-soft, #fdf3d0); color: var(--os-warning-ink, #7a5c00); }
        .sc-doc-original { margin: 6px 0 0; color: var(--os-warning-ink, #7a5c00); font-size: .85rem; }
        .sc-doc-pick, .sc-doc-saved { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 8px; }
        .sc-doc-saved span { flex: 1 1 220px; color: var(--sc-green-dark); font-size: .9rem; }
        .sc-doc-status { margin-top: 6px; font-size: .88rem; }
        .sc-doc-status.is-ok { color: var(--os-forest-2, #1f6b2a); } .sc-doc-status.is-bad { color: var(--os-danger, #b42318); font-weight: 600; } .sc-doc-status.is-busy { color: var(--os-warning-ink, #7a5c00); } .sc-doc-status.is-idle { color: var(--sc-muted); }
        .sc-doc-preview { display: block; max-width: 160px; max-height: 120px; margin-top: 8px; border: 1px solid var(--sc-line); border-radius: 4px; object-fit: contain; }
        /* Kind of ID first (full width), then the two smaller buttons side by side, then the ID number. */
        .sc-doc-pick > select, .sc-doc-pick > input.form-control { flex: 1 1 100%; }
        .sc-doc-buttons { display: flex; flex: 1 1 100%; flex-wrap: wrap; gap: 8px; }
        .sc-doc-buttons .sc-btn { flex: 0 1 auto; min-height: 36px; padding: 4px 12px; font-size: .88rem; }
        @media (max-width: 575px) { .sc-doc-buttons .sc-btn { flex: 1 1 0; justify-content: center; white-space: nowrap; } }
        .sc-doc-buttons[hidden], .sc-doc-pick > [hidden] { display: none !important; }
        .sc-doc-group { display: grid; gap: 8px; }
        .sc-doc-slot.is-back { margin-left: 14px; border-style: dashed; }
        .sc-doc-slot.is-back .sc-doc-head label { font-weight: 600; color: var(--os-text-soft, #475569); }
        .sc-doc-camera { width: min(720px, calc(100vw - 24px)); }
        .sc-doc-camera-frame { position: relative; overflow: hidden; border-radius: 6px; background: var(--os-text, #0f172a); aspect-ratio: 4 / 3; }
        .sc-doc-camera-frame video { width: 100%; height: 100%; object-fit: cover; }
        .sc-doc-camera-frame.is-page { aspect-ratio: 3 / 4; max-height: 62vh; margin: 0 auto; }
        .sc-doc-camera-frame.is-page .sc-doc-camera-guide { inset: 5% 12%; }
        .sc-doc-camera-guide { position: absolute; inset: 12% 8%; border: 3px dashed var(--os-amber, #f4d03f); border-radius: 10px; box-shadow: 0 0 0 999px rgba(0, 0, 0, .28); pointer-events: none; }
        .sc-doc-table { width: 100%; border-collapse: collapse; font-size: .95rem; }
        .sc-doc-table th { padding: 8px 10px; border-bottom: 2px solid var(--sc-line); background: var(--sc-green-tint); color: var(--sc-green-dark); font-size: .8rem; font-weight: 600; text-align: left; text-transform: uppercase; }
        .sc-doc-table td { padding: 9px 10px; border-bottom: 1px solid var(--sc-line); vertical-align: middle; }
        .sc-docs { list-style: none; margin: 0; padding: 0; display: grid; gap: 8px; }
        .sc-docs-item { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border: 1px solid var(--sc-line); border-radius: 10px; background: #fff; }
        .sc-docs-icon { flex: 0 0 40px; height: 40px; border-radius: 10px; display: grid; place-items: center; background: var(--sc-green-tint); color: var(--sc-green-dark); font-size: 1.2rem; }
        .sc-docs-main { flex: 1 1 auto; min-width: 0; }
        .sc-docs-name { display: block; line-height: 1.3; }
        .sc-docs-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-top: 4px; }
        .sc-docs-meta .sc-pill { margin: 0; }
        .sc-docs-date { color: var(--os-text-soft, #475569); font-size: .85rem; }
        .sc-docs-actions { display: flex; gap: 6px; flex: 0 0 auto; }
        @media (max-width: 575.98px) {
            .sc-docs-item { flex-wrap: wrap; }
            .sc-docs-main { flex-basis: calc(100% - 52px); }
            .sc-docs-actions { flex-basis: 100%; padding-left: 52px; }
        }
        .sc-doc-check { display: inline-block; padding: 2px 8px; border-radius: 6px; font-size: .78rem; font-weight: 700; white-space: nowrap; }
        .sc-doc-check.is-matched { background: var(--os-forest-soft, #e3f1e5); color: var(--os-forest-2, #1f6b2a); }
        .sc-doc-check.is-partial { background: var(--os-warning-soft, #fdf3d0); color: var(--os-warning-ink, #7a5c00); }
        .sc-doc-check.is-none { background: #eef2f7; color: var(--os-text-soft, #475569); }
        @media (max-width: 575px) {
            .sc-doc-slot.is-back { margin-left: 0; }
            .sc-doc-table thead { display: none; }
            .sc-doc-table, .sc-doc-table tbody, .sc-doc-table tr, .sc-doc-table td { display: block; width: 100%; }
            .sc-doc-table tr { margin-bottom: 10px; padding: 8px 10px; border: 1px solid var(--sc-line); border-radius: 6px; }
            .sc-doc-table td { padding: 3px 0; border: 0; }
            .sc-doc-table td[data-label]::before { content: attr(data-label); display: block; color: var(--sc-muted); font-size: .78rem; font-weight: 700; text-transform: uppercase; }
        }
        .sc-doc-summary { display: grid; gap: 6px; margin-bottom: 10px; }
        .sc-doc-summary-row { display: flex; gap: 8px; align-items: flex-start; padding: 8px 10px; border-radius: 4px; font-size: .9rem; }
        .sc-doc-summary-row.is-ok { border: 1px solid #b9d8bd; background: #eef7ef; color: #1f4d25; }
        .sc-doc-summary-row.is-need { border: 1px solid #e7d48f; background: #fdf8e6; color: #5e4700; }
        .sc-doc-tag.is-saved { background: var(--os-forest-soft, #e3f1e5); color: var(--os-forest-2, #1f6b2a); }
        .sc-doc-note { color: #1f4d25; font-size: .88rem; }
        .sc-doc-saved { display: block; }
        .sc-doc-options { display: grid; gap: 6px; }
        .sc-doc-option { display: flex; gap: 10px; align-items: center; padding: 8px 10px; border: 1px solid var(--sc-line); border-radius: 4px; background: #fff; cursor: pointer; }
        .sc-doc-option:has(input:checked) { border-color: #2e7d32; background: #f1f8f2; }
        .sc-doc-option span { flex: 1 1 auto; }
        .sc-doc-option small { display: block; color: var(--sc-muted); }
        .sc-doc-view { font-size: .85rem; white-space: nowrap; }
        .sc-doc-views { display: flex; flex: 0 0 auto !important; flex-direction: column; align-items: flex-end; gap: 2px; }
        /* hidden must win over the display rules above */
        .sc-doc-pick[hidden], .sc-doc-saved[hidden], .sc-doc-slot[hidden], .sc-doc-status[hidden], .sc-doc-preview[hidden] { display: none !important; }
</style>
