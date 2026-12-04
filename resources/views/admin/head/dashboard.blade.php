<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Head Admin Dashboard - SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --primary-green: #225026;
            --sidebar-green: #18371b;
            --hover-green: #295b2e;
            --soft-green: #eaf7ee;
            --soft-green-2: #d9f2e2;
            --green-accent: #2e7d4f;
            --green-accent-2: #5cbf79;
            --gold-soft: #f8e7b9;
            --light-bg: #f4f6f9;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --card-border: #cbd5e1;
            --sidebar-width: 260px;
        }

        /* Direct, clean Arial / Helvetica font (Walang bilog na font) */
        body {
            background-color: var(--light-bg);
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text-dark);
            overflow-x: hidden;
            font-size: 0.9rem;
        }

        /* Sidebar Styling na tumutugma sa partial */
        .sidebar-panel {
            background-color: var(--sidebar-green);
            height: 100vh;
            width: var(--sidebar-width);
            position: fixed;
            top: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            z-index: 1040;
            box-shadow: 2px 0 8px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .sidebar-logo-area {
            padding: 18px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-brand-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: 0.5px;
            margin: 0;
        }

        .sidebar-nav {
            padding: 12px 10px;
        }

        .sidebar-nav .nav-link {
            color: rgba(255,255,255,0.8);
            font-weight: 600;
            padding: 10px 14px;
            border-radius: 4px;
            margin-bottom: 4px;
            font-size: 0.88rem;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: background 0.15s ease;
        }

        .sidebar-nav .nav-link:hover {
            color: #fff;
            background-color: var(--hover-green);
        }

        .sidebar-nav .nav-link.active {
            background-color: #ffffff;
            color: var(--sidebar-green) !important;
            font-weight: 700;
            border-radius: 4px;
        }

        .sidebar-footer {
            padding: 14px 16px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .btn-logout {
            color: #fca5a5;
            background: rgba(239,68,68,0.1);
            border: 1px solid rgba(239,68,68,0.3);
            padding: 8px 12px;
            border-radius: 4px;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-weight: 600;
            font-size: 0.85rem;
            text-decoration: none;
        }

        .btn-logout:hover {
            background: #ef4444;
            color: #fff;
        }

        #headBellWrap #adminBellBtn {
            color: var(--text-dark) !important;
            font-size: 1.2rem !important;
        }

        .main-workspace {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }

        .workspace-banner {
            background: linear-gradient(90deg, #ffffff 0%, #f0faf4 100%);
            min-height: 76px;
            padding: 12px 24px;
            border-bottom: 1px solid rgba(34, 80, 38, 0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .dashboard-heading {
            min-width: 0;
        }

        .dashboard-heading h1 {
            color: var(--text-dark);
            font-size: 1.15rem;
            line-height: 1.25;
        }

        .dashboard-heading p {
            margin: 3px 0 0;
            color: var(--text-muted);
            font-size: .82rem;
        }

        .dashboard-header-actions {
            display: flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 14px;
        }

        .dashboard-user {
            display: flex;
            align-items: center;
            gap: 10px;
            padding-left: 14px;
            border-left: 1px solid #dbe5dd;
        }

        .dashboard-user-avatar {
            display: grid;
            width: 38px;
            height: 38px;
            place-items: center;
            border-radius: 10px;
            background: #e7f2e9;
            color: var(--primary-green);
            font-size: 1.2rem;
        }

        .dashboard-user-name {
            display: block;
            color: var(--text-dark);
            font-size: .84rem;
            font-weight: 700;
        }

        .dashboard-user-role {
            color: var(--text-muted);
            font-size: .73rem;
        }

        .dashboard-header-actions #headBellWrap {
            display: flex;
            align-items: center;
        }

        .dashboard-header-actions #headBellWrap #adminBellBtn {
            display: grid;
            width: 38px;
            height: 38px;
            place-items: center;
            border: 1px solid #dbe5dd !important;
            border-radius: 10px;
            background: #fff !important;
        }

        .dashboard-container { padding: 20px 28px; }

        .metric-card {
            background: linear-gradient(135deg, #ffffff 0%, #f3fbf5 100%);
            border: 1px solid rgba(34, 80, 38, 0.18);
            border-left: 5px solid var(--primary-green);
            border-radius: 8px;
            padding: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 100%;
            box-shadow: 0 2px 8px rgba(34, 80, 38, 0.05);
        }

        .metric-label {
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .metric-card h2 {
            font-size: 1.6rem;
            font-weight: 700;
            margin: 0;
            color: var(--text-dark);
            line-height: 1;
        }

        .metric-icon {
            width: 42px; height: 42px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            background: linear-gradient(135deg, var(--primary-green), var(--green-accent));
            color: #fff;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(34, 80, 38, 0.18);
        }

        /* Compact & Neutral Table Style */
        .table-card {
            background: #fff;
            border: 1px solid rgba(34, 80, 38, 0.14);
            border-radius: 8px;
            padding: 16px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        }

        .custom-table {
            font-size: 0.85rem;
            border-collapse: collapse;
            width: 100%;
        }

        .custom-table th {
            background: linear-gradient(180deg, #f6fbf7 0%, #edf8f0 100%);
            color: var(--primary-green);
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            padding: 8px 10px;
            border: 1px solid #dfeee2;
        }

        .custom-table td {
            padding: 6px 10px;
            vertical-align: middle;
            border: 1px solid #e2e8f0;
            color: #1e293b;
        }

        .custom-table tbody tr:nth-child(even) { background-color: #fafafa; }
        .custom-table tbody tr:hover { background-color: #f1f5f9; }

        .summary-badge {
            display: inline-block;
            padding: 3px 8px;
            border: 1px solid rgba(34, 80, 38, 0.18);
            background: linear-gradient(180deg, #f0faf3 0%, #e4f7ea 100%);
            color: var(--primary-green);
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.78rem;
        }

        .stat-val { font-weight: 700; color: #0f172a; }
        .stat-zero { color: #94a3b8; }
        .peak-num { font-weight: 700; text-decoration: underline; }
        .rank-num { font-weight: 700; color: #475569; display: inline-block; min-width: 18px; }

        .chart-container {
            position: relative;
            height: 220px;
            width: 100%;
        }

        @media (max-width: 991px) {
            .sidebar-panel { margin-left: calc(-1 * var(--sidebar-width)); }
            .sidebar-panel.show { margin-left: 0; }
            .main-workspace { margin-left: 0; }
            .dashboard-container { padding: 15px; }
            .workspace-banner { padding: 12px 16px; }
        }

        @media (max-width: 575.98px) {
            .workspace-banner {
                align-items: flex-start;
                gap: 10px;
                padding: 11px 12px;
            }

            .dashboard-heading h1 { font-size: 1rem; }
            .dashboard-heading p { max-width: 230px; font-size: .7rem; line-height: 1.3; }
            .dashboard-header-actions { gap: 8px; }
            .dashboard-user { gap: 0; padding-left: 8px; }
            .dashboard-user-avatar { width: 34px; height: 34px; }
            .dashboard-user-copy { display: none; }
            .dashboard-header-actions #headBellWrap #adminBellBtn { width: 34px; height: 34px; }
        }
    </style>
</head>
<body>

<div class="container-fluid p-0">
    {{-- Isinasama rito ang iyong Shared Head Admin Sidebar --}}
    @include('admin.head.partials.sidebar')

    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-light d-lg-none border" id="sidebarToggle" type="button" aria-label="Toggle navigation" aria-controls="sidebarPanel" aria-expanded="false">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="dashboard-heading">
                    <h1 class="fw-bold mb-0">Dashboard Overview</h1>
                    <p>Office of Senior Citizens Affairs <span class="d-none d-sm-inline">| Bansud, Oriental Mindoro</span></p>
                </div>
            </div>
            <div class="dashboard-header-actions">
                <div id="headBellWrap">
                    @include('partials.admin_notification_bell')
                </div>
                <div class="dashboard-user">
                    <div class="dashboard-user-avatar"><i class="bi bi-person-fill"></i></div>
                    <div class="dashboard-user-copy">
                        <span class="dashboard-user-name">{{ session('role') === 'federation_president' ? 'Federation President' : 'Head Administrator' }}</span>
                        <span class="dashboard-user-role"><i class="bi bi-circle-fill text-success me-1" style="font-size: .42rem;"></i>Online</span>
                    </div>
                </div>
            </div>
        </header>

        <div class="dashboard-container">
            @include('partials.admin_todo')
            @include('partials.calendar', ['calendarFor' => 'admin'])
            @include('partials.senior_dashboard_summary')
            <section class="table-card mt-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h2 class="h6 fw-bold mb-1">Recent Registration Activities</h2>
                        <p class="small text-muted mb-0">Barangay approval and rejection decisions with remarks.</p>
                    </div>
                    <a href="{{ route('admin.head.senior_id_issuance') }}" class="btn btn-sm btn-outline-success">ID Issuance Queue</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Date</th><th>Senior</th><th>Barangay</th><th>Decision</th><th>Remarks</th></tr></thead>
                        <tbody>
                            @forelse($recentRegistrationActivities as $activity)
                                <tr>
                                    <td>{{ $activity->created_at ? \Carbon\Carbon::parse($activity->created_at)->format('M d, Y g:i A') : '—' }}</td>
                                    <td class="fw-semibold">{{ $activity->last_name }}, {{ $activity->first_name }} {{ $activity->middle_name }}</td>
                                    <td>{{ $activity->barangay_name ?? '—' }}</td>
                                    <td><span class="badge {{ $activity->new_status === 'Approved' ? 'bg-success' : 'bg-danger' }}">{{ $activity->new_status }}</span></td>
                                    <td>{{ $activity->reason ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">No registration decisions recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>
</div>

<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle && sidebarPanel) {
        sidebarToggle.addEventListener('click', () => {
            const isOpen = sidebarPanel.classList.toggle('show');
            sidebarToggle.setAttribute('aria-expanded', String(isOpen));
        });
    }
</script>
</body>
</html>
