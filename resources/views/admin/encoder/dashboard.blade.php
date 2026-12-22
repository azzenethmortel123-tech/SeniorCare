<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Encoder Dashboard - OSCA SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --enc-primary: var(--os-forest-2, #1B4A35);
            --enc-primary-strong: var(--os-forest-2, #1B4A35);
            --enc-soft-bg: #f6faf4;
            --enc-panel: #ffffff;
            --enc-panel-2: #edf7ea;
            --enc-border: #e1ecdc;
            --enc-text: var(--os-text, #1f2937);
            --enc-muted: var(--os-text-2, #64748b);
            --enc-width: 260px;
        }

        body {
            background-color: var(--enc-soft-bg);
            font-family: Arial, Helvetica, sans-serif;
            color: var(--enc-text);
            overflow-x: hidden;
            font-size: 0.9rem;
        }

        .main-workspace {
            margin-left: var(--enc-width);
            min-height: 100vh;
        }

        .workspace-banner {
            background: #fff;
            padding: 16px 28px;
            border-bottom: 1px solid var(--enc-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .dashboard-container { padding: 22px 28px 28px; }

        .metric-card {
            background: #fff;
            border: 1px solid var(--enc-border);
            border-left: 4px solid var(--enc-primary);
            border-radius: 4px;
            padding: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 100%;
            box-shadow: 0 1px 0 rgba(15, 23, 42, 0.02);
        }

        .metric-label {
            font-size: .78rem;
            font-weight: 700;
            color: var(--enc-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .metric-card h2, .metric-value {
            font-size: 1.55rem;
            font-weight: 800;
            margin: 0;
            color: var(--enc-text);
            line-height: 1;
        }

        .metric-icon {
            width: 42px;
            height: 42px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            background: var(--enc-panel-2);
            color: var(--enc-primary-strong);
            flex-shrink: 0;
        }

        .bg-icon-green { background: #e6f8eb; color: var(--enc-primary-strong); }
        .bg-icon-amber { background: #fff7d6; color: #8a6b00; }
        .bg-icon-blue  { background: var(--os-forest-soft, #edf7ee); color: var(--enc-primary); }
        .bg-icon-red   { background: #fff1f2; color: var(--os-danger, #b91c1c); }
        .bg-icon-purple{ background: #eef4ff; color: #4f46e5; }

        .table-card, .content-card, .filter-container {
            background: #fff;
            border: 1px solid var(--enc-border);
            border-radius: 4px;
            padding: 16px;
        }

        .filter-container { margin-bottom: 16px; }

        .filter-label {
            font-weight: 700;
            font-size: .78rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--enc-muted);
            margin-bottom: 4px;
        }

        .custom-table {
            font-size: 0.85rem;
            border-collapse: collapse;
            width: 100%;
        }

        .custom-table th {
            background-color: var(--os-ivory-2, #f8faf9);
            color: var(--os-text-soft, #334155);
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            padding: 8px 10px;
            border: 1px solid var(--os-forest-soft, #e5efe7);
            white-space: nowrap;
        }

        .custom-table td {
            padding: 7px 10px;
            vertical-align: middle;
            border: 1px solid var(--os-forest-soft, #e5efe7);
            color: var(--os-text, #1e293b);
        }

        .custom-table tbody tr:nth-child(even) { background-color: var(--os-ivory-2, #fafdfb); }
        .custom-table tbody tr:hover { background-color: var(--os-forest-soft, #f3faf4); }

        .summary-badge {
            display: inline-block;
            padding: 3px 8px;
            border: 1px solid var(--enc-border);
            background: var(--os-ivory-2, #f8faf9);
            color: var(--os-text-soft, #334155);
            border-radius: 3px;
            font-weight: 600;
            font-size: 0.78rem;
        }

        .badge-id {
            background-color: var(--os-beige, #e2e8f0);
            color: var(--enc-primary-strong);
            font-family: monospace;
            font-weight: 700;
            font-size: 0.8rem;
            padding: 2px 6px;
            border-radius: 3px;
            display: inline-block;
        }

        .action-btn {
            font-size: 0.78rem;
            padding: 4px 8px;
            font-weight: 600;
            border-radius: 3px;
        }

        .quick-action-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 12px;
            border: 1px solid var(--enc-border);
            border-radius: 4px;
            background: #fff;
            color: var(--enc-text);
            font-weight: 600;
            font-size: 0.88rem;
            text-decoration: none;
            transition: border-color 0.15s ease, background 0.15s ease, transform 0.15s ease;
        }
        .quick-action-btn:hover {
            border-color: var(--enc-primary);
            background: #f7fbf8;
            color: var(--enc-primary-strong);
            transform: translateY(-1px);
        }
        .quick-action-icon {
            width: 36px;
            height: 36px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .btn-primary, .btn-success {
            border-radius: 4px;
            font-weight: 700;
            font-size: 0.85rem;
            box-shadow: none;
        }
        .btn-outline-secondary, .btn-outline-primary {
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .form-control, .form-select {
            border-radius: 4px;
            font-size: 0.875rem;
            border-color: var(--enc-border);
            background: var(--os-ivory-2, #fbfdfb);
        }
        .form-control:focus, .form-select:focus {
            border-color: rgba(139, 176, 145, 0.6);
            box-shadow: 0 0 0 0.18rem rgba(139, 176, 145, 0.12);
        }

        .nav-tabs {
            border-bottom: 2px solid var(--enc-border);
        }
        .nav-tabs .nav-link {
            border: none;
            border-radius: 0;
            color: var(--enc-muted);
            font-weight: 600;
            font-size: 0.9rem;
            padding: 10px 16px;
        }
        .nav-tabs .nav-link.active {
            color: var(--enc-primary-strong) !important;
            border-bottom: 3px solid var(--enc-primary);
            background: transparent;
            font-weight: 700;
        }

        .alert {
            border-radius: 4px;
            font-size: 0.875rem;
        }

        .badge {
            border-radius: 3px;
            font-weight: 600;
        }

        .report-tab {
            display: inline-flex;
            align-items: center;
            padding: 8px 16px;
            border: 1px solid var(--enc-border);
            border-radius: 4px;
            background: #fff;
            color: var(--enc-muted);
            font-weight: 600;
            font-size: 0.85rem;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .report-tab:hover {
            border-color: var(--enc-primary);
            color: var(--enc-primary-strong);
        }
        .report-tab.active {
            background: var(--enc-primary);
            border-color: var(--enc-primary);
            color: #fff !important;
        }

        .btn-print {
            background: var(--enc-primary);
            color: #fff;
            border: none;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 4px;
            font-size: 0.85rem;
        }
        .btn-print:hover {
            background: var(--enc-primary-strong);
            color: #fff;
        }

        @media (max-width: 991px) {
            .main-workspace { margin-left: 0; }
            .dashboard-container { padding: 15px; }
            .workspace-banner { padding: 12px 15px; }
        }

        @include('admin.encoder.partials.sidebar-styles')
        .dh-title { margin: 2px 0 0; color: var(--os-forest, #183324); font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: 1.9rem; font-weight: 600; line-height: 1; }
    </style>
</head>
<body>

<div class="container-fluid p-0">
    @include('admin.encoder.partials.sidebar')

    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div>
                    <span class="dh-kicker">Magandang araw</span>
                    <h1 class="dh-title mb-0">Dashboard</h1>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 0.85rem;">
                        {{ session('full_name') ?: 'Data Encoder' }}
                    </span>
                    <small class="text-secondary">
                        <i class="bi bi-circle-fill text-success me-1" style="font-size: .78rem;"></i> Online
                    </small>
                </div>
                <div class="bg-secondary text-white rounded-1 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="bi bi-person-fill fs-5"></i>
                </div>
            </div>
        </header>

        <div class="dashboard-container">
            @include('admin.encoder.partials.dashboard_overview', ['enc' => \App\Services\EncoderDashboardData::build(session('admin_id'))])
            @include('partials.dashboard_analytics', ['analytics' => \App\Services\DashboardAnalytics::build(null, ['health', 'barangays', 'ages', 'incentives', 'claims'])])
            @include('partials.calendar', ['calendarFor' => 'admin'])
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle && sidebarPanel) {
        sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
    }
</script>
</body>
</html>
