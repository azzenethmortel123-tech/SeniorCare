{{-- Shared look of the "May record na ako sa OSCA" and printed-form pages: cream card over the Municipal Hall photo, like the login pages. --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
<style>
    :root { --green:var(--os-forest, #183324); --deep:var(--os-forest-hover, #12271b); --gold:var(--os-amber, #c9a24a); --gold-text:var(--os-gold, #7a5c1c); --cream:var(--os-ivory, #f7f1e3); --card:#fff; --ink:var(--os-text, #1e2b22); --muted:var(--os-text-2, #55604f); --line:var(--os-beige, #e8dec4); --serif:'Atkinson Hyperlegible', Arial, sans-serif; }
    * { box-sizing:border-box; }
    html { font-variant-numeric:lining-nums; }
    body { min-height:100vh; margin:0; display:flex; align-items:center; justify-content:center; padding:24px 16px; color:var(--ink); font-family:'Atkinson Hyperlegible', Arial, sans-serif; background:linear-gradient(rgba(18,39,27,.55), rgba(18,39,27,.55)), var(--os-forest, #183324) url('{{ \App\Services\SystemSettingsService::landingHeroUrl() }}') center/cover fixed; }
    .rc-shell { width:min(560px,100%); padding:36px 40px 40px; background:var(--cream); border:1px solid var(--line); border-radius:32px; box-shadow:0 40px 80px -40px rgba(0,0,0,.55); }
    .rc-shell.is-wide { width:min(720px,100%); }
    .rc-brand { display:flex; flex-direction:row-reverse; align-items:center; justify-content:space-between; gap:12px; padding-bottom:22px; border-bottom:1px solid #e2d6b8; }
    .rc-badge { color:var(--gold-text); font-size:12px; font-weight:600; letter-spacing:3px; text-transform:uppercase; }
    .rc-brand-header { display:flex; align-items:center; gap:14px; }
    .rc-mark { width:56px; height:56px; flex:none; border:2px solid var(--gold); border-radius:14px; background:var(--card); overflow:hidden; }
    .rc-mark img { width:100%; height:100%; object-fit:contain; }
    .rc-eyebrow { color:var(--gold-text); font-size:12px; font-weight:600; letter-spacing:3px; text-transform:uppercase; }
    .rc-brand h1 { margin:0; font-family:var(--serif); font-size:30px; font-weight:600; line-height:1.1; color:var(--green); }
    .rc-panel { padding:0; }
    .rc-topbar { display:flex; justify-content:space-between; align-items:center; margin:18px 0 22px; }
    .rc-topbar a { color:var(--gold-text); font-size:15px; font-weight:600; text-decoration:none; }
    .rc-topbar a:hover { color:var(--green); }
    .rc-panel h2 { margin:0; font-family:var(--serif); font-size:clamp(2.1rem, 1.6rem + 2vw, 3rem); font-weight:600; line-height:1.05; color:var(--green); }
    .rc-intro { margin:8px 0 20px; color:var(--muted); font-size:16px; }
    .rc-box { padding:22px; border:1px solid var(--line); border-radius:22px; background:var(--card); }
    .rc-box + .rc-box { margin-top:14px; }
    .rc-box h3 { margin:0 0 12px; font-family:var(--serif); font-size:24px; font-weight:600; color:var(--green); }
    .rc-panel label { display:block; margin-bottom:6px; color:var(--ink); font-size:15px; font-weight:500; }
    .rc-panel .form-control, .rc-panel .form-select { min-height:50px; border-color:var(--os-border-strong, #d8cba9); border-radius:14px; background-color:var(--card); font-size:16px; }
    .rc-panel .form-control:focus, .rc-panel .form-select:focus { border-color:var(--gold); box-shadow:0 0 0 3px rgba(201,162,74,.25); }
    .rc-panel .form-control[readonly] { background:#efe9dc; }
    .rc-field { margin-bottom:16px; }
    .rc-grid { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:0 14px; }
    .rc-grid-3 { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:0 14px; }
    .rc-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; width:100%; min-height:52px; border:0; border-radius:999px; background:var(--green); color:var(--cream); font-size:16px; font-weight:600; text-decoration:none; }
    .rc-btn i { color:var(--gold); }
    .rc-btn:hover { background:var(--deep); color:var(--cream); }
    .rc-error { margin-top:6px; color:var(--os-danger-ink, #8a2c1f); font-size:.88rem; }
    .rc-alert { margin-bottom:16px; padding:14px 16px; border:1px solid #f0c9c4; border-radius:14px; background:var(--os-danger-soft, #fdf1ef); color:var(--os-danger-ink, #8a2c1f); font-size:15px; }
    .rc-note { margin:16px 0 0; color:var(--muted); font-size:14px; text-align:center; }
    .rc-note a, .rc-alert a, .rc-shell a:not([class]) { color:var(--gold-text); font-weight:600; text-underline-offset:3px; }
    .rc-check { display:flex; gap:10px; align-items:flex-start; margin-top:12px; font-size:15px; font-weight:400 !important; }
    .rc-check input { margin-top:4px; accent-color:var(--green); }
    .rc-hint { color:var(--muted); font-size:.85rem; }
    @media (max-width:560px) {
        .rc-shell { padding:24px 20px 26px; border-radius:24px; }
        .rc-brand > .rc-badge { display:none; }
        .rc-mark { width:46px; height:46px; }
        .rc-brand h1 { font-size:24px; }
        .rc-grid, .rc-grid-3 { grid-template-columns:1fr; }
    }
</style>
