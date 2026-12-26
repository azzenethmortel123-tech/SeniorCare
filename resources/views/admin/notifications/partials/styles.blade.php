<style>
        .notif-row { display: flex; gap: 12px; align-items: flex-start; padding: 14px 16px; border: 1px solid var(--osca-border); border-radius: 12px; background: #fff; }
        .notif-row + .notif-row { margin-top: 8px; }
        .notif-row.is-unread { border-left: 4px solid var(--osca-gold); background: #fffdf8; }
        .notif-row:hover { border-color: rgba(30, 77, 35, .35); }
        .notif-check { margin-top: 10px; }
        .notif-icon { display: grid; flex: 0 0 42px; width: 42px; height: 42px; place-items: center; border-radius: 12px; font-size: 1.05rem; }
        .notif-icon.tone-green { background: var(--os-success-soft, #e7f4e9); color: var(--os-success, #2f7d3a); }
        .notif-icon.tone-gold { background: var(--os-warning-soft, #fef3c7); color: var(--os-warning, #b45309); }
        .notif-icon.tone-teal { background: var(--os-info-soft, #e0f2f5); color: var(--os-info, #0e7490); }
        .notif-icon.tone-red { background: var(--os-danger-soft, #fdecea); color: var(--os-danger, #b42318); }
        .notif-icon.tone-slate { background: #eef2f0; color: var(--os-text-soft, #475569); }
        .notif-body { flex: 1 1 auto; min-width: 0; }
        .notif-title { color: var(--osca-green-dark); font-weight: 700; }
        .notif-row.is-unread .notif-title { font-weight: 800; }
        .notif-message { margin-top: 2px; color: var(--os-text-soft, #475569); font-size: .88rem; }
        .notif-meta { display: flex; flex-wrap: wrap; gap: 4px 12px; margin-top: 6px; color: var(--osca-muted); font-size: .76rem; }
        .notif-actions { display: flex; flex: 0 0 auto; flex-direction: column; gap: 6px; align-items: flex-end; }
        .notif-bulkbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; margin-bottom: 10px; }
        @media (max-width: 575.98px) { .notif-row { flex-wrap: wrap; } .notif-actions { flex-direction: row; width: 100%; justify-content: flex-end; } }
        .notif-push.is-on { background: var(--os-forest-soft, #eaf5ec); border-color: var(--os-forest-soft, #eaf5ec); color: var(--os-forest-2, #1e4d23); }
        .notif-push:disabled { opacity: .85; }
</style>
