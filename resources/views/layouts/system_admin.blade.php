<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'System Admin') | OSCA SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/mobile-responsive.css') }}?v=20261216a">
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard-summary-cards.css') }}?v=20261216a">
    <style>
        :root {
            --sa-navy: #0a1f2e;
            --sa-teal: #123a3a;
            --sa-sidebar-grad: linear-gradient(180deg, #0a1f2e 0%, #123a3a 100%);
            --sa-accent: #1f6f5c;
            --sa-accent-hover: #17594a;
            --sa-text-light: #dfeeec;
            --sa-text-muted-light: #9db8b5;
            --sa-border: #d5dedd;
            --sa-content-bg: #f4f7f7;
            --sa-text-dark: #16232a;
            --sidebar-width: 260px;
            --radius-sm: 3px;
            --radius-md: 5px;
        }

        * { box-sizing: border-box; }

        body {
            background: var(--sa-content-bg);
            font-family: 'Atkinson Hyperlegible', Arial, sans-serif;
            color: var(--sa-text-dark);
            margin: 0;
            overflow-x: hidden;
        }

        /* ── Sidebar ─────────────────────────────────────────────────── */
        .sa-sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            height: 100dvh;
            background: var(--sa-sidebar-grad);
            position: fixed;
            top: 0; left: 0;
            display: flex;
            flex-direction: column;
            z-index: 1040;
            border-right: 1px solid rgba(255,255,255,0.06);
            overflow: hidden;
        }
        .sa-brand {
            padding: 22px 22px 18px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            color: #fff;
        }
        .sa-brand .tag { color: var(--sa-text-muted-light); font-size: .78rem; letter-spacing: 0.6px; text-transform: uppercase; }
        .sa-brand .name { font-weight: 700; font-size: 1.02rem; }

        .sa-nav {
            padding: 14px 12px;
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
        }
        .sa-nav a {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 14px;
            color: var(--sa-text-light);
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 600;
            border-radius: var(--radius-sm);
            margin-bottom: 3px;
            border-left: 3px solid transparent;
        }
        .sa-nav a:hover { background: #1f6f5c; color: #fff; }
        .sa-nav a.active {
            background: #25836d;
            color: #fff;
            border-left-color: #8fd3bf;
        }
        .sa-nav a i { font-size: 1rem; width: 18px; text-align: center; }

        .sa-nav-group { margin: 0 0 5px; }
        .sa-nav-group > summary {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            color: var(--sa-text-muted-light);
            cursor: pointer;
            font-size: .78rem;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            font-weight: 700;
            list-style: none;
        }
        .sa-nav-group > summary::-webkit-details-marker { display: none; }
        .sa-nav-group > summary::marker { content: ""; }
        .sa-nav-group > summary:hover,
        .sa-nav-group[open] > summary { color: #fff; background: #123a3a; }
        .sa-nav-group > summary .sa-group-chevron { margin-left: auto; font-size: .78rem; transition: transform .15s ease; }
        .sa-nav-group[open] > summary .sa-group-chevron { transform: rotate(180deg); }
        .sa-nav-group-links { padding-left: 7px; }
        .sa-nav-group-links a { border-left: 3px solid transparent; }
        .sa-nav-group-links a.active { border-left-color: var(--sa-accent); }

        .sa-nav-section-label {
            color: var(--sa-text-muted-light);
            font-size: .78rem;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            padding: 14px 14px 6px;
            font-weight: 700;
        }

        .sa-sidebar-footer { padding: 14px; border-top: 1px solid rgba(255,255,255,0.08); }
        .sa-sidebar-footer form button {
            width: 100%;
            background: var(--os-danger, #c62828);
            border: 1px solid var(--os-danger, #b71c1c);
            color: #fff;
            padding: 8px 12px;
            border-radius: var(--radius-sm);
            font-size: 0.82rem;
            font-weight: 600;
        }
        .sa-sidebar-footer form button:hover { background: #a91f1f; color: #fff; }

        /* ── Main area ───────────────────────────────────────────────── */
        .sa-main { margin-left: var(--sidebar-width); min-height: 100vh; }

        .sa-topbar {
            background: #fff;
            border-bottom: 1px solid var(--sa-border);
            padding: 16px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky; top: 0; z-index: 1020;
        }
        .sa-topbar h4 { margin: 0; font-size: 1.15rem; font-weight: 700; color: var(--sa-navy); }
        .sa-topbar small { color: var(--os-text-2, #64748b); }

        .sa-body { padding: 26px 32px; max-width: 1180px; }
        .sa-main, .sa-body, .sa-card { min-width: 0; max-width: 100%; }

        /* ── Cards / summary tiles ───────────────────────────────────── */
        .sa-card {
            background: #fff;
            border: 1px solid var(--sa-border);
            border-radius: var(--radius-md);
        }
        .sa-card-header {
            background: var(--sa-teal);
            color: #fff;
            padding: 12px 18px;
            font-weight: 700;
            font-size: 0.82rem;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-radius: var(--radius-md) var(--radius-md) 0 0;
        }

        .sa-tile {
            background: #fff;
            border: 1px solid var(--sa-border);
            border-radius: var(--radius-md);
            padding: 16px 18px;
        }
        .sa-tile .num { font-size: 1.5rem; font-weight: 800; color: var(--sa-navy); }
        .sa-tile .label { font-size: 0.75rem; color: var(--os-text-2, #64748b); text-transform: uppercase; letter-spacing: 0.4px; font-weight: 700; }

        /* ── Formal tables — minimal rounding, clean borders ────────── */
        .sa-table-wrap { overflow-x: auto; max-width: 100%; -webkit-overflow-scrolling: touch; scrollbar-width: thin; }
        table.sa-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.87rem;
            background: #fff;
        }
        table.sa-table thead th {
            background: var(--sa-teal);
            color: #fff;
            font-weight: 700;
            font-size: .78rem;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 10px 14px;
            text-align: left;
            border: 1px solid #0e2e2e;
        }
        table.sa-table tbody td {
            padding: 10px 14px;
            border: 1px solid var(--sa-border);
            vertical-align: middle;
        }
        table.sa-table tbody tr:nth-child(even) { background: #fafbfb; }
        table.sa-table tbody tr:hover { background: #f0f5f4; }

        /* ── Standard buttons (no pill shapes) ──────────────────────── */
        .btn-sa-primary {
            background: var(--sa-accent);
            border: 1px solid var(--sa-accent);
            color: #fff;
            font-weight: 600;
            font-size: 0.85rem;
            padding: 7px 16px;
            border-radius: var(--radius-sm);
        }
        .btn-sa-primary:hover { background: var(--sa-accent-hover); color: #fff; }
        .btn-sa-outline {
            background: #fff;
            border: 1px solid var(--os-text-3, #94a3b8);
            color: var(--os-text-soft, #334155);
            font-weight: 600;
            font-size: 0.85rem;
            padding: 6px 14px;
            border-radius: var(--radius-sm);
        }
        .btn-sa-outline:hover { background: var(--os-ivory, #f1f5f9); }
        .btn-sa-danger {
            background: #fff;
            border: 1px solid var(--os-danger, #dc2626);
            color: var(--os-danger, #dc2626);
            font-weight: 600;
            font-size: 0.82rem;
            padding: 6px 14px;
            border-radius: var(--radius-sm);
        }
        .btn-sa-danger:hover { background: var(--os-danger, #dc2626); color: #fff; }
        .btn-sa-success {
            background: #fff;
            border: 1px solid var(--os-success, #15803d);
            color: var(--os-success, #15803d);
            font-weight: 600;
            font-size: 0.82rem;
            padding: 6px 14px;
            border-radius: var(--radius-sm);
        }
        .btn-sa-success:hover { background: var(--os-success, #15803d); color: #fff; }

        .sa-badge {
            display: inline-block;
            font-size: .78rem;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: var(--radius-sm);
            border: 1px solid transparent;
        }
        .sa-badge-active { background: var(--os-forest-soft, #ecfdf5); color: var(--os-success, #15803d); border-color: #bbf7d0; }
        .sa-badge-inactive { background: var(--os-danger-soft, #fef2f2); color: var(--os-danger, #b91c1c); border-color: #fecaca; }
        .sa-badge-role { background: #eef2ff; color: #3730a3; border-color: #c7d2fe; }

        .form-control, .form-select {
            border-radius: var(--radius-sm);
            border: 1px solid var(--os-border-strong, #cbd5e1);
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--sa-accent);
            box-shadow: 0 0 0 3px rgba(31,111,92,0.12);
        }

        @media (max-width: 991px) {
            .sa-sidebar { margin-left: 0; }
            .sa-sidebar.show { margin-left: 0; }
            .sa-main { margin-left: 0; }
            .sa-body { padding: 16px; }
            .sa-topbar {
                padding: 12px 14px;
                gap: 10px;
                flex-wrap: wrap;
            }
            .sa-topbar > * { min-width: 0; }
            .sa-table { min-width: 640px; }
        }
    </style>
    @yield('extra_style')
    <link rel="stylesheet" href="{{ asset('assets/css/osca-theme.css') }}?v=20261216a">
    <link rel="stylesheet" href="{{ asset('assets/css/sa-uniform.css') }}?v=20261216a">
    <style>
        /* Flat SeniorCare sidebar: section labels, plain links, gold edge on the active page. */
        html body #saSidebar.sa-flat { background: var(--os-forest) !important; background-image: none !important; box-shadow: none !important; }
        html body #saSidebar.sa-flat .sa-brand { display: flex; gap: 12px; align-items: center; padding: 20px 20px 18px; border-bottom: 1px solid rgba(247, 241, 227, .1) !important; }
        html body #saSidebar.sa-flat .sa-brand-logo { width: 40px; height: 40px; flex: none; border-radius: 50%; background: #fff; box-shadow: 0 0 0 2px rgba(212, 154, 58, .6); }
        html body #saSidebar.sa-flat .sa-brand .name { color: #fff !important; font-family: var(--os-font); font-size: 1.05rem !important; font-weight: 700 !important; letter-spacing: .05em !important; line-height: 1.15; text-transform: uppercase; }
        html body #saSidebar.sa-flat .sa-brand .tag { margin-top: 3px; color: var(--os-amber) !important; font-size: .78rem !important; font-weight: 700 !important; letter-spacing: .09em !important; }
        html body #saSidebar.sa-flat .sa-nav { padding: 4px 12px 14px; scrollbar-width: thin; scrollbar-color: rgba(247, 241, 227, .18) transparent; }
        html body #saSidebar.sa-flat .sa-nav::-webkit-scrollbar { width: 6px; }
        html body #saSidebar.sa-flat .sa-nav::-webkit-scrollbar-track { background: transparent !important; }
        html body #saSidebar.sa-flat .sa-nav-section-label { padding: 16px 12px 5px; color: rgba(233, 225, 204, .55) !important; font-size: .78rem; font-weight: 500 !important; letter-spacing: .2em; text-transform: uppercase; }
        html body #saSidebar.sa-flat .sa-nav a { min-height: 0 !important; margin: 0 0 1px; padding: 7px 12px !important; line-height: 1.35; border-radius: 10px !important; color: rgba(247, 241, 227, .82) !important; font-size: .9rem; font-weight: 600 !important; }
        html body #saSidebar.sa-flat .sa-nav a i { width: 18px; color: var(--os-amber) !important; }
        html body #saSidebar.sa-flat .sa-nav a:hover { background: rgba(247, 241, 227, .07) !important; color: #fff !important; }
        html body #saSidebar.sa-flat .sa-nav a.active { background: rgba(247, 241, 227, .1) !important; color: #fff !important; font-weight: 700 !important; box-shadow: inset 4px 0 0 var(--os-amber) !important; }
        html body #saSidebar.sa-flat .sa-nav a.active i { color: var(--os-amber) !important; }
        html body #saSidebar.sa-flat .sa-sidebar-footer { padding: 14px 16px 16px; border-top: 1px solid rgba(247, 241, 227, .1) !important; }
        html body #saSidebar.sa-flat .sa-user { display: flex; gap: 10px; align-items: center; margin-bottom: 12px; }
        html body #saSidebar.sa-flat .sa-user-avatar { display: grid; width: 38px; height: 38px; flex: none; place-items: center; border-radius: 50%; background: var(--os-amber); color: var(--os-forest); font-weight: 600 !important; }
        html body #saSidebar.sa-flat .sa-user-text { min-width: 0; }
        html body #saSidebar.sa-flat .sa-user-text strong { display: block; overflow: hidden; color: var(--os-ivory, #f7f1e3); font-size: .9rem; text-overflow: ellipsis; white-space: nowrap; }
        html body #saSidebar.sa-flat .sa-user-text small { color: rgba(233, 225, 204, .65); font-size: .76rem; }
        html body #saSidebar.sa-flat .sa-sidebar-footer form button { padding: 8px 12px; border: 1px solid rgba(247, 241, 227, .22) !important; border-radius: 10px !important; background: transparent !important; color: var(--os-ivory, #f7f1e3) !important; font-size: .84rem; font-weight: 500 !important; }
        html body #saSidebar.sa-flat .sa-sidebar-footer form button:hover { border-color: var(--os-danger) !important; background: var(--os-danger) !important; color: #fff !important; }
    </style>
</head>
<body>

<aside class="sa-sidebar sa-flat" id="saSidebar">
    <div class="sa-brand">
        <img src="{{ asset('assets/img/osca-logo.png') }}" alt="" class="sa-brand-logo">
        <div>
            <div class="name">SeniorCare</div>
            <div class="tag">System Admin</div>
        </div>
    </div>

    <nav class="sa-nav">
        @php
            $settingsSection = request('section', 'general');
            $saLink = fn (string $pattern) => request()->routeIs($pattern) ? 'active' : '';
            $saSetting = fn (string $section) => request()->routeIs('admin.system.settings*') && $settingsSection === $section ? 'active' : '';
        @endphp
        <div class="sa-nav-section-label">Main</div>
        <a href="{{ route('admin.system.dashboard') }}" class="{{ $saLink('admin.system.dashboard') }}"><i class="bi bi-grid-1x2"></i> Dashboard</a>

        <div class="sa-nav-section-label">Accounts</div>
        <a href="{{ route('admin.system.accounts') }}" class="{{ $saLink('admin.system.accounts*') }}"><i class="bi bi-people"></i> Manage Accounts</a>
        <a href="{{ route('admin.system.osca_members') }}" class="{{ $saLink('admin.system.osca_members*') }}"><i class="bi bi-person-vcard"></i> About OSCA Members</a>
        <a href="{{ route('admin.system.reset_password') }}" class="{{ $saLink('admin.system.reset_password*') }}"><i class="bi bi-key"></i> Reset Password</a>
        <a href="{{ route('admin.system.devices') }}" class="{{ $saLink('admin.system.devices*') }}"><i class="bi bi-laptop"></i> Signed-in Devices</a>
        <a href="{{ route('admin.system.unlock_requests') }}" class="{{ $saLink('admin.system.unlock_requests*') }}"><i class="bi bi-unlock"></i> Unlock Requests</a>
        @if(\Illuminate\Support\Facades\Route::has('admin.system.support.index'))
            <a href="{{ route('admin.system.support.index') }}" class="{{ $saLink('admin.system.support*') }}"><i class="bi bi-headset"></i> Help Desk Tickets</a>
        @endif

        <div class="sa-nav-section-label">Monitoring</div>
        <a href="{{ route('admin.system.health') }}" class="{{ $saLink('admin.system.health') }}"><i class="bi bi-heart-pulse"></i> System Health</a>
        <a href="{{ route('admin.system.errors') }}" class="{{ $saLink('admin.system.errors') }}"><i class="bi bi-bug"></i> Error Log</a>
        <a href="{{ route('admin.system.activity') }}" class="{{ $saLink('admin.system.activity*') }}"><i class="bi bi-clipboard-data"></i> Monitoring &amp; Audit</a>
        <a href="{{ route('admin.system.document_access') }}" class="{{ $saLink('admin.system.document_access') }}"><i class="bi bi-file-earmark-lock"></i> Document Access Log</a>
        <a href="{{ route('admin.system.forms') }}" class="{{ $saLink('admin.system.forms*') }}"><i class="bi bi-printer"></i> Printable Forms</a>

        <div class="sa-nav-section-label">Settings</div>
        <a href="{{ route('admin.system.settings', ['section' => 'general']) }}" class="{{ $saSetting('general') }}"><i class="bi bi-gear"></i> General Settings</a>
        <a href="{{ route('admin.system.settings', ['section' => 'smtp']) }}" class="{{ $saSetting('smtp') }}"><i class="bi bi-envelope"></i> Email (SMTP)</a>
        <a href="{{ route('admin.system.settings', ['section' => 'sms']) }}" class="{{ $saSetting('sms') }}"><i class="bi bi-phone"></i> SMS (IPROG)</a>
        <a href="{{ route('admin.system.settings', ['section' => 'messages']) }}" class="{{ $saSetting('messages') ?: $saSetting('emails') }}"><i class="bi bi-chat-square-text"></i> Messages (Email &amp; SMS)</a>
        <a href="{{ route('admin.system.settings', ['section' => 'links']) }}" class="{{ $saSetting('links') }}"><i class="bi bi-link-45deg"></i> Helpful Links</a>
        <a href="{{ route('admin.system.settings', ['section' => 'notifications']) }}" class="{{ $saSetting('notifications') }}"><i class="bi bi-bell"></i> Notification Settings</a>
        <a href="{{ route('admin.system.settings', ['section' => 'security']) }}" class="{{ $saSetting('security') }}"><i class="bi bi-shield-lock"></i> Security</a>
        <a href="{{ route('admin.system.settings', ['section' => 'backup']) }}" class="{{ $saSetting('backup') }}"><i class="bi bi-database-down"></i> Backup</a>
    </nav>

    <div class="sa-sidebar-footer">
        @php $saName = session('full_name') ?: (session('admin') ?: 'System Admin'); @endphp
        <div class="sa-user">
            <span class="sa-user-avatar">{{ strtoupper(mb_substr($saName, 0, 1)) }}</span>
            <span class="sa-user-text"><strong>{{ $saName }}</strong><small>System Admin</small></span>
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit"><i class="bi bi-box-arrow-right me-1"></i> Sign Out</button>
        </form>
    </div>
</aside>

<main class="sa-main">
    <div class="sa-topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-light d-lg-none border" id="saSidebarToggle"><i class="bi bi-list fs-5"></i></button>
            <div>
                <h4>@yield('page_title', 'System Admin')</h4>
                <small>@yield('page_subtitle', 'System Admin Panel')</small>
            </div>
        </div>
        {{-- Page buttons and the profile avatar, together on the right. --}}
        <div class="sa-topbar-right">
            <div class="sa-topbar-actions">@yield('topbar_actions')</div>
            <span data-profile-slot></span>
        </div>
    </div>

    <div class="sa-body">
        @include('components.flash-messages')

        @yield('content')
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const t = document.getElementById('saSidebarToggle');
    const s = document.getElementById('saSidebar');
    if (t) t.addEventListener('click', () => s.classList.toggle('show'));
</script>
@yield('extra_script')
@include('partials.admin_floating_chat')
@include('partials.admin_mobile_nav')
@include('partials.confirm-modal')
</body>
</html>
