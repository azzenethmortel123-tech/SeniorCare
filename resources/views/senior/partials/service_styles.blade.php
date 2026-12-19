{{-- Look of the Services and Financial Incentives pages of the senior. --}}
    <style>
        .sc-row-actions .sc-btn { white-space: nowrap; }
        .sc-ladder { width: 100%; border-collapse: collapse; font-size: .95rem; }
        .sc-ladder th { padding: 8px 10px; border-bottom: 2px solid var(--sc-line); background: var(--sc-green-tint); color: var(--sc-green-dark); font-size: .8rem; font-weight: 600; text-transform: uppercase; }
        .sc-ladder td { padding: 8px 10px; border-bottom: 1px solid var(--sc-line); }
        .sc-ladder tbody tr:last-child td { border-bottom: 0; }
        .sc-ladder-title { margin: 14px 0 6px; color: var(--sc-green-dark); font-size: .95rem; font-weight: 600; }
        .sc-ladder-title small { color: var(--sc-muted); font-weight: 500; }
        .sc-svc-tabs { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; margin-bottom: 14px; padding: 4px; border: 1px solid var(--sc-line); border-radius: 999px; background: #fff; }
        .sc-svc-tab { display: flex; gap: 6px; align-items: center; justify-content: center; min-height: 44px; padding: 8px 10px; border: 0; border-radius: 999px; background: transparent; color: var(--sc-muted); font-weight: 700; font-size: .98rem; white-space: nowrap; }
        @media (max-width: 420px) { .sc-svc-tab { gap: 5px; padding: 8px 6px; font-size: .92rem; } .sc-svc-tab > .bi { display: none; } }
        .sc-svc-tab.is-active { background: var(--sc-green); color: #fff; }
        .sc-svc-tab .sc-svc-count { min-width: 22px; padding: 0 7px; border-radius: 999px; background: var(--sc-green-soft); color: var(--sc-green-dark); font-size: .8rem; line-height: 22px; }
        .sc-svc-tab.is-active .sc-svc-count { background: rgba(255,255,255,.22); color: #fff; }
        .sc-svc-pane[hidden] { display: none !important; }
        .sc-svc-cats { overflow: hidden; margin-bottom: 16px; border: 1px solid var(--sc-line); border-radius: var(--sc-radius); background: #fff; box-shadow: var(--sc-shadow); }
        .sc-svc-cat { display: flex; gap: 12px; align-items: center; width: 100%; padding: 14px 16px; border: 0; border-bottom: 1px solid var(--sc-line); background: #fff; color: var(--sc-text); text-align: left; cursor: pointer; }
        .sc-svc-cat:last-child { border-bottom: 0; }
        .sc-svc-cat:hover { background: var(--sc-green-tint); }
        .sc-svc-cat-icon { display: grid; flex: 0 0 42px; width: 42px; height: 42px; place-items: center; border-radius: 10px; background: var(--sc-green-soft); color: var(--sc-green); font-size: 1.2rem; }
        .sc-svc-cat-body { flex: 1 1 auto; min-width: 0; }
        .sc-svc-cat-body strong { display: block; font-size: 1rem; line-height: 1.25; }
        .sc-svc-cat-body small { color: var(--sc-muted); }
        .sc-svc-open { margin-left: 4px; padding: 1px 8px; border-radius: 999px; background: var(--sc-green-soft); color: var(--sc-green-dark); font-size: .78rem; font-weight: 700; white-space: nowrap; }
        .sc-svc-cat-arrow { color: var(--sc-muted); }
        .sc-apps-summary { margin: -4px 0 10px; color: var(--sc-muted); font-size: .9rem; }
        .sc-svc-sub { margin: 14px 0 6px; color: var(--sc-green-dark); font-size: .82rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .sc-svc-sub:first-child { margin-top: 0; }
        .sc-svc-sub small { color: var(--sc-muted); font-weight: 600; text-transform: none; letter-spacing: 0; }
        .sc-incentive { margin-bottom: 10px; padding: 12px 14px; border: 1px solid var(--sc-line); border-radius: 10px; background: #fff; }
        .sc-incentive-head { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; margin-bottom: 4px; }
        .sc-incentive-head strong { color: var(--sc-green-dark); }
        .sc-svc-list { display: grid; gap: 6px; margin: 0; padding: 0; list-style: none; }
        .sc-svc-item { display: flex; gap: 10px; align-items: center; width: 100%; padding: 12px 14px; border: 1px solid var(--sc-line); border-radius: 8px; background: #fff; color: var(--sc-text); text-align: left; cursor: pointer; }
        .sc-svc-item:hover { border-color: var(--sc-green); background: var(--sc-green-tint); }
        .sc-svc-item-body { flex: 1 1 auto; min-width: 0; }
        .sc-svc-item-body strong { display: block; }
        .sc-svc-item-body small { display: block; color: var(--sc-muted); }
        .sc-svc-item > .bi-chevron-right { color: var(--sc-muted); }
        .sc-svc-form { color: var(--sc-green); }
        .sc-svc-download { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 14px; padding: 12px 14px; border: 1px dashed var(--sc-green); border-radius: 8px; background: var(--sc-green-tint); }
        .sc-svc-download > i { color: var(--sc-green); font-size: 1.4rem; }
        .sc-svc-download > div { flex: 1 1 200px; }
        .sc-svc-download strong { display: block; }
        .sc-svc-download small { color: var(--sc-muted); }
        @media (max-width: 575px) { .sc-ladder { font-size: .86rem; } .sc-ladder th, .sc-ladder td { padding: 7px 6px; } .sc-ladder .sc-pill { white-space: normal; } }
    </style>
