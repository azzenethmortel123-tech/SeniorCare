<!DOCTYPE html>
<html lang="fil">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Senior Registration - OSCA Bansud</title>
    <link rel="icon" type="image/png" href="{{ osca_logo() }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --green:#225026; --deep:#17381a; --gold:#f4d03f; --ink:#0f172a; --muted:#64748b; --border:#dfe7e3; }
        * { box-sizing:border-box; }
        body { min-height:100vh; margin:0; display:flex; align-items:center; justify-content:center; padding:24px; color:var(--ink); font-family:'Segoe UI',Arial,sans-serif; background:#f4f6f9 url('{{ asset('assets/img/osca_office.jpg') }}') center/cover fixed; }
        .choice-shell { width:min(400px,100%); min-height:0; display:block; overflow:hidden; background:#edf7ef; border:1px solid rgba(255,255,255,.4); border-radius:8px; box-shadow:0 22px 40px rgba(15,23,42,.2); }
        .choice-brand { display:block; padding:26px 28px 18px; color:var(--green); background:#edf7ef; border-right:0; }.choice-brand-top { display:flex; flex-direction:column; align-items:center; gap:12px; }.choice-badge { width:max-content; padding:6px 12px; border-radius:999px; background:#fff; color:#4b8056; border:1px solid #cfe4d2; font-size:.68rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }.choice-brand-header { display:flex; align-items:center; gap:12px; text-align:center; }.choice-mark { width:48px; height:48px; display:grid; place-items:center; border:1px solid #cfe4d2; border-radius:50%; background:#fff; color:#4b965c; font-size:1.25rem; }.choice-brand h1 { margin:0; font-size:1.45rem; font-weight:800; }.choice-eyebrow { color:#5d8967; font-size:.68rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }.choice-brand-copy { display:none; }.choice-footer { display:none; }
        .choice-panel { padding:0 28px 28px; background:#edf7ef; }.choice-topbar { display:flex; justify-content:space-between; align-items:center; margin-bottom:22px; }.choice-tag { padding:6px 10px; border:1px solid #cfe4d2; border-radius:999px; background:#fff; color:#4b8056; font-size:.68rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }.choice-home { color:#64816a; font-size:.78rem; font-weight:600; text-decoration:none; }.choice-home:hover { color:var(--green); }.choice-panel h2 { margin:0; font-size:1.35rem; font-weight:700; color:#295f35; }.choice-panel-intro { margin:6px 0 18px; color:#6b8570; font-size:.82rem; }.choice-grid { display:grid; gap:10px; }.choice-card { display:flex; align-items:center; gap:11px; padding:13px; border:1px solid #cfe4d2; border-radius:6px; background:#fff; color:inherit; text-decoration:none; transition:border-color .15s,box-shadow .15s,transform .15s; }.choice-card:hover { color:inherit; border-color:#4b965c; box-shadow:0 6px 16px rgba(34,80,38,.1); transform:translateY(-1px); }.choice-icon { width:38px; height:38px; flex:0 0 38px; display:grid; place-items:center; border-radius:6px; background:#edf7ef; color:#4b965c; font-size:1rem; }.choice-card h3 { margin:0 0 3px; font-size:.9rem; font-weight:700; color:#295f35; }.choice-card p { margin:0; color:#6b8570; font-size:.74rem; line-height:1.35; }.choice-arrow { margin-left:auto; color:#4b965c; }
        .choice-shell { width:min(440px,100%); }
        .choice-note { margin:16px 0 0; color:#6b8570; font-size:.78rem; text-align:center; }.choice-note a { color:#295f35; font-weight:700; }
        .choice-card-split { cursor:default; }.choice-card-split:hover { transform:none; }
        .choice-ways { display:flex; flex-wrap:wrap; gap:6px; margin-top:9px; }.choice-way { display:inline-flex; gap:5px; align-items:center; padding:6px 11px; border:1px solid var(--green); border-radius:6px; background:var(--green); color:#fff; font-size:.76rem; font-weight:700; text-decoration:none; }.choice-way:hover { background:var(--deep); color:#fff; }.choice-way.outline { background:#fff; color:var(--green); }.choice-way.outline:hover { background:#edf7ef; color:var(--green); }
        .choice-mark img { width:100%; height:100%; object-fit:contain; border-radius:inherit; }
        @media(max-width:720px) { .choice-shell { display:block; min-height:0; }.choice-brand { min-height:0; padding:22px 24px 14px; }.choice-panel { padding:0 24px 24px; }.choice-topbar { margin-bottom:20px; } }
    </style>
</head>
<body>
    {{-- First step of senior registration: pick the kind of registration. Same look as the login choice page. --}}
    <main class="choice-shell">
        <aside class="choice-brand">
            <div class="choice-brand-top">
                <span class="choice-badge">Official Portal</span>
                <div class="choice-brand-header"><span class="choice-mark"><img src="{{ osca_logo() }}" alt="OSCA SeniorCare logo"></span><div><div class="choice-eyebrow">OSCA Bansud</div><h1>SeniorCare</h1></div></div>
            </div>
        </aside>
        <main class="choice-panel">
            <div class="choice-topbar"><span class="choice-tag">Senior Registration</span><a href="{{ route('senior.login.form', [], false) }}" class="choice-home"><i class="bi bi-box-arrow-in-right me-1"></i>Sign in</a></div>
            <h2>Registration Type</h2>
            <p class="choice-panel-intro">Piliin ang tumutugma sa iyo.</p>
            <div class="choice-grid">
                {{-- A new member chooses: fill in the form online, or print the form and bring it. --}}
                <div class="choice-card choice-card-split">
                    <span class="choice-icon"><i class="bi bi-person-plus-fill"></i></span>
                    <span class="flex-grow-1">
                        <h3>New OSCA member</h3><p>Wala ka pang OSCA ID. Magpaparehistro ka sa unang pagkakataon.</p>
                        <span class="choice-ways">
                            <a href="{{ route('senior.register', ['type' => 'new'], false) }}" class="choice-way"><i class="bi bi-laptop"></i> Online</a>
                            <a href="{{ route('senior.register.printed', [], false) }}" class="choice-way outline"><i class="bi bi-printer"></i> Printed form</a>
                        </span>
                    </span>
                </div>
                <a href="{{ route('senior.register', ['type' => 'transfer'], false) }}" class="choice-card">
                    <span class="choice-icon"><i class="bi bi-arrow-left-right"></i></span>
                    <span><h3>Transfer</h3><p>Lumipat ka sa Bansud mula sa ibang bayan o lungsod. Bibigyan ka ng bagong OSCA ID.</p></span>
                    <i class="bi bi-arrow-right choice-arrow"></i>
                </a>
                <a href="{{ route('senior.register.record', [], false) }}" class="choice-card">
                    <span class="choice-icon"><i class="bi bi-person-vcard-fill"></i></span>
                    <span><h3>Existing OSCA record</h3><p>Nakatala ka na sa OSCA Bansud pero wala ka pang online account.</p></span>
                    <i class="bi bi-arrow-right choice-arrow"></i>
                </a>
            </div>
            <p class="choice-note">May account ka na? <a href="{{ route('senior.login.form', [], false) }}">Mag-sign in</a></p>
        </main>
    </main>
</body>
</html>
