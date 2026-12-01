<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Staff Portal') - OSCA SeniorCare</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --primary: #0f766e;
            --sidebar: #134e4a;
            --hover: #14b8a6;
            --accent: #2dd4bf;
            --light-bg: #f0fdfa;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --card-border: #e2e8f0;
            --sidebar-width: 280px;
        }

        body {
            background-color: var(--light-bg);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: var(--text-dark);
            overflow-x: hidden;
            margin: 0;
        }

        .sidebar-panel {
            background-color: var(--sidebar);
            height: 100vh;
            width: var(--sidebar-width);
            position: fixed;
            top: 0; left: 0;
            display: flex;
            flex-direction: column;
            z-index: 1040;
            box-shadow: 4px 0 15px rgba(0,0,0,0.08);
        }

        .sidebar-logo-area {
            padding: 24px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            flex-shrink: 0;
        }

        .sidebar-brand-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: #fff;
            margin: 0;
            letter-spacing: 0.8px;
        }

        .sidebar-nav {
            padding: 16px 12px;
            overflow-y: auto;
            flex: 1 1 auto;
            min-height: 0;
        }

        .sidebar-nav::-webkit-scrollbar { width: 5px; }
        .sidebar-nav::-webkit-scrollbar-track { background: transparent; }
        .sidebar-nav::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.2);
            border-radius: 10px;
        }
        .sidebar-nav::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.35);
        }

        .nav-section-title {
            color: rgba(255,255,255,0.45);
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 12px 14px 6px;
        }

        .nav-link {
            color: rgba(255,255,255,0.8);
            font-weight: 600;
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 3px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.88rem;
            transition: all 0.2s ease;
            text-decoration: none;
            border: none;
            background: transparent;
            width: 100%;
            text-align: left;
            cursor: pointer;
        }

        .nav-link:hover {
            color: #fff;
            background-color: var(--hover);
            transform: translateX(3px);
        }

        .nav-link.active {
            background: linear-gradient(135deg, #2dd4bf 0%, #14b8a6 100%);
            color: #042f2e !important;
            font-weight: 700;
            box-shadow: 0 3px 8px rgba(45, 212, 191, 0.3);
        }

        .sidebar-footer {
            padding: 16px;
            border-top: 1px solid rgba(255,255,255,0.1);
            flex-shrink: 0;
        }

        .btn-logout {
            color: #fca5a5;
            background: rgba(239,68,68,0.12);
            border: 1px solid rgba(239,68,68,0.25);
            padding: 10px 14px;
            border-radius: 8px;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-weight: 600;
            text-decoration: none;
            font-size: 0.9rem;
            cursor: pointer;
        }

        .btn-logout:hover { background: #ef4444; color: #fff; }

        .main-workspace {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }

        .workspace-banner {
            background: #fff;
            padding: 16px 36px;
            border-bottom: 1px solid var(--card-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1020;
            box-shadow: 0 1px 4px rgba(0,0,0,0.03);
        }

        .dashboard-container {
            padding: 28px 36px;
        }

        /* Shared card styles for child pages */
        .stat-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 14px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.03);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.06);
        }

        .content-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 14px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.03);
            overflow: hidden;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .bg-icon-teal { background: #ccfbf1; color: #0f766e; }
        .bg-icon-amber { background: #fef3c7; color: #d97706; }
        .bg-icon-green { background: #dcfce7; color: #16a34a; }
        .bg-icon-sky { background: #e0f2fe; color: #0284c7; }

        .custom-table th {
            background: #f0fdfa;
            color: var(--primary);
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.4px;
            padding: 14px 16px;
            border-bottom: 1px solid var(--card-border);
        }

        .custom-table td {
            padding: 14px 16px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.9rem;
        }

        .custom-table tbody tr:hover { background: #fafafa; }

        .btn-teal {
            background: linear-gradient(135deg, #14b8a6 0%, #0f766e 100%);
            color: #fff;
            border: none;
            font-weight: 600;
            border-radius: 8px;
        }

        .btn-teal:hover {
            background: linear-gradient(135deg, #0f766e 0%, #134e4a 100%);
            color: #fff;
        }

        @media (max-width: 991px) {
            .sidebar-panel { margin-left: calc(-1 * var(--sidebar-width)); }
            .sidebar-panel.show { margin-left: 0; }
            .main-workspace { margin-left: 0; }
            .dashboard-container { padding: 20px; }
            .workspace-banner { padding: 14px 20px; }
        }
    </style>
    @stack('styles')
</head>
<body>

<div class="container-fluid p-0">
    <aside class="sidebar-panel" id="sidebarPanel">
        <div class="sidebar-logo-area d-flex align-items-center gap-3">
            <i class="bi bi-person-badge text-info fs-2"></i>
            <div>
                <h5 class="sidebar-brand-title">SENIORCARE</h5>
                <span class="text-white-50 d-block" style="font-size: 0.7rem; font-weight: 600;">STAFF PORTAL</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section-title">Main</div>
            <a href="{{ route('staff.dashboard') }}"
               class="nav-link {{ request()->routeIs('staff.dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2-fill"></i> Dashboard
            </a>
            <a href="{{ route('staff.announcements') }}"
               class="nav-link {{ request()->routeIs('staff.announcements*') ? 'active' : '' }}">
                <i class="bi bi-megaphone-fill"></i> Announcements
            </a>
            <a href="{{ route('admin.chat.inbox') }}"
               class="nav-link {{ request()->routeIs('admin.chat.*') ? 'active' : '' }}">
                <i class="bi bi-chat-dots-fill"></i> Messages
            </a>

            <div class="nav-section-title mt-2">Event Management</div>
            <a href="{{ route('staff.events') }}"
               class="nav-link {{ request()->routeIs('staff.events*') ? 'active' : '' }}">
                <i class="bi bi-calendar-event-fill"></i> View Events
            </a>

            <div class="nav-section-title mt-2">Attendance</div>
            <a href="{{ route('staff.attendance') }}"
               class="nav-link {{ request()->routeIs('staff.attendance*') ? 'active' : '' }}">
                <i class="bi bi-clipboard-check-fill"></i> Mark Attendance
            </a>

            <div class="nav-section-title mt-2">Allowance Release</div>
            <a href="{{ route('staff.allowances') }}"
               class="nav-link {{ request()->routeIs('staff.allowances*') ? 'active' : '' }}">
                <i class="bi bi-cash-coin"></i> Beneficiary List
            </a>

            <div class="nav-section-title mt-2">Reports</div>
            <a href="{{ route('staff.reports') }}"
               class="nav-link {{ request()->routeIs('staff.reports*') ? 'active' : '' }}">
                <i class="bi bi-bar-chart-fill"></i> Reports
            </a>
        </nav>

        <div class="sidebar-footer">
            <form action="{{ route('staff.logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn-logout">
                    <i class="bi bi-box-arrow-right"></i> Sign Out
                </button>
            </form>
        </div>
    </aside>

    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div>
                    <h4 class="fw-bold mb-0" style="font-size: 1.3rem;">@yield('page_title', 'Staff Portal')</h4>
                    <small class="text-secondary fw-semibold">Staff Portal | OSCA SeniorCare</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 0.9rem;">{{ session('admin') ?? 'Staff' }}</span>
                    <small class="fw-semibold" style="color:#14b8a6;">
                        <i class="bi bi-circle-fill me-1" style="font-size:0.5rem;"></i> Online
                    </small>
                </div>
                <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm text-white"
                     style="width:42px;height:42px;background:#14b8a6;">
                    <i class="bi bi-person-fill fs-5"></i>
                </div>
            </div>
        </header>

        <div class="dashboard-container">
            @if(session('status'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
    }
</script>
@stack('scripts')
</body>
</html>
