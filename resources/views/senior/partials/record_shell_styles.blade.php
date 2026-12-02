{{-- Shared look of the "May record na ako sa OSCA" pages: same card as the registration choice page. --}}
<style>
    :root { --green:#225026; --deep:#17381a; --ink:#0f172a; --muted:#6b8570; --line:#cfe4d2; }
    * { box-sizing:border-box; }
    body { min-height:100vh; margin:0; display:flex; align-items:center; justify-content:center; padding:24px 16px; color:var(--ink); font-family:'Segoe UI',Arial,sans-serif; background:#f4f6f9 url('/assets/img/osca_office.jpg') center/cover fixed; }
    .rc-shell { width:min(440px,100%); background:#edf7ef; border:1px solid rgba(255,255,255,.4); border-radius:8px; box-shadow:0 22px 40px rgba(15,23,42,.2); overflow:hidden; }
    .rc-shell.is-wide { width:min(620px,100%); }
    .rc-brand { display:flex; flex-direction:column; align-items:center; gap:12px; padding:26px 28px 18px; }
    .rc-badge { padding:6px 12px; border-radius:999px; background:#fff; color:#4b8056; border:1px solid var(--line); font-size:.68rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
    .rc-brand-header { display:flex; align-items:center; gap:12px; }
    .rc-mark { width:48px; height:48px; border:1px solid var(--line); border-radius:50%; background:#fff; overflow:hidden; }
    .rc-mark img { width:100%; height:100%; object-fit:contain; }
    .rc-eyebrow { color:#5d8967; font-size:.68rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
    .rc-brand h1 { margin:0; font-size:1.45rem; font-weight:800; color:var(--green); }
    .rc-panel { padding:0 28px 28px; }
    .rc-topbar { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
    .rc-topbar a { color:#64816a; font-size:.78rem; font-weight:600; text-decoration:none; }
    .rc-topbar a:hover { color:var(--green); }
    .rc-panel h2 { margin:0; font-size:1.3rem; font-weight:700; color:#295f35; }
    .rc-intro { margin:6px 0 18px; color:var(--muted); font-size:.85rem; }
    .rc-box { padding:16px; border:1px solid var(--line); border-radius:6px; background:#fff; }
    .rc-box + .rc-box { margin-top:12px; }
    .rc-box h3 { margin:0 0 10px; font-size:.95rem; font-weight:700; color:#295f35; }
    .rc-panel label { display:block; margin-bottom:4px; color:#334155; font-size:.82rem; font-weight:600; }
    .rc-panel .form-control, .rc-panel .form-select { min-height:44px; border-color:#c9d8cb; border-radius:6px; }
    .rc-panel .form-control:focus, .rc-panel .form-select:focus { border-color:var(--green); box-shadow:0 0 0 .2rem rgba(34,80,38,.15); }
    .rc-panel .form-control[readonly] { background:#f1f5f9; }
    .rc-field { margin-bottom:12px; }
    .rc-grid { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:0 12px; }
    .rc-grid-3 { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:0 12px; }
    .rc-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; width:100%; min-height:46px; border:0; border-radius:6px; background:var(--green); color:#fff; font-weight:700; }
    .rc-btn:hover { background:var(--deep); color:#fff; }
    .rc-error { margin-top:4px; color:#b42318; font-size:.8rem; }
    .rc-alert { margin-bottom:14px; padding:10px 12px; border:1px solid #f3c2bd; border-radius:6px; background:#fef3f2; color:#912018; font-size:.85rem; }
    .rc-note { margin:14px 0 0; color:var(--muted); font-size:.78rem; text-align:center; }
    .rc-note a { color:#295f35; font-weight:700; }
    .rc-check { display:flex; gap:8px; align-items:flex-start; margin-top:10px; font-size:.82rem; font-weight:400 !important; }
    .rc-check input { margin-top:3px; }
    .rc-hint { color:var(--muted); font-size:.76rem; }
    @media (max-width:560px) { .rc-panel { padding:0 18px 20px; } .rc-brand { padding:22px 18px 14px; } .rc-grid, .rc-grid-3 { grid-template-columns:1fr; } }
</style>
