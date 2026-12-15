<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Senior Details - OSCA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --primary-green: var(--os-forest-2, #225026);
            --primary-soft: var(--os-forest-soft, #edf7ee);
            --sidebar-green: var(--os-forest, #18371b);
            --hover-green: var(--os-forest-2, #295b2e);
            --light-bg: var(--os-ivory, #f4f6f9);
            --text-dark: var(--os-text, #0f172a);
            --text-muted: var(--os-text-2, #64748b);
            --card-border: #dfe7ec;
            --success-soft: var(--os-forest-soft, #ecfdf5);
            --warning-soft: var(--os-warning-soft, #fff7ed);
            --info-soft: var(--os-info-soft, #eff6ff);
        }

        /* Leave room for the fixed sidebar on desktop (phones: the sidebar slides over instead). */
        .main-workspace { margin-left: 260px; min-height: 100vh; }
        @media (max-width: 991.98px) { .main-workspace { margin-left: 0; } }
        .workspace-banner { display: flex; justify-content: space-between; align-items: center; gap: 12px; position: sticky; top: 0; z-index: 1020; padding: 14px 28px; }
        @media (max-width: 575.98px) { .workspace-banner { padding: 12px 15px; } }

        body {
            background: var(--light-bg);
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text-dark);
            font-size: 0.9rem;
        }

        .profile-shell {
            max-width: 1200px;
            margin: 8px auto;
            padding: 0 8px 16px;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 8px;
        }

        .page-title {
            display: flex;
            align-items: center;
            gap: 7px;
            margin: 0;
            font-weight: 700;
            color: var(--primary-green);
            font-size: clamp(1.15rem, 1.7vw, 1.55rem);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 9px;
            border-radius: 2px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.03em;
        }

        .panel-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 2px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }

        .panel-card .card-header {
            padding: 8px 12px;
            border-bottom: 1px solid var(--card-border);
            background: linear-gradient(180deg, #ffffff 0%, var(--os-ivory-2, #f8fafc) 100%);
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--text-dark);
        }

        .panel-card .card-body {
            padding: 10px 12px 12px;
        }

        .field-label {
            display: block;
            font-size: .78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--text-muted);
            margin-bottom: 3px;
        }

        .read-only-field {
            width: 100%;
            border: 1px solid #dfe7ec;
            background: var(--os-ivory-2, #f8fafc);
            border-radius: 1px;
            padding: 5px 8px;
            font-size: 0.82rem;
            color: var(--text-dark);
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: 9px 12px;
        }

        .span-3 { grid-column: span 3; }
        .span-4 { grid-column: span 4; }
        .span-6 { grid-column: span 6; }
        .span-12 { grid-column: span 12; }

        .sub-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px 12px;
        }

        .soft-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 8px;
            border-radius: 2px;
            font-size: .78rem;
            font-weight: 700;
            background: var(--os-beige, #e2e8f0);
            color: var(--os-text-soft, #334155);
        }

        .soft-badge.success {
            background: var(--success-soft);
            color: var(--os-success, #15803d);
        }

        .soft-badge.warning {
            background: var(--warning-soft);
            color: var(--os-warning, #b45309);
        }

        .history-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-top: 10px;
        }

        .timeline {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .timeline-item {
            position: relative;
            padding: 0 0 10px 16px;
            border-left: 2px solid #dfe7ec;
        }

        .timeline-item:last-child {
            padding-bottom: 0;
            border-left-color: transparent;
        }

        .timeline-item::before {
            content: "";
            position: absolute;
            left: -6px;
            top: 2px;
            width: 9px;
            height: 9px;
            border-radius: 1px;
            background: var(--os-text-3, #94a3b8);
        }

        .timeline-item.success::before {
            background: #22c55e;
        }

        .timeline-item.warning::before {
            background: var(--os-warning, #f59e0b);
        }

        .timeline-item.info::before {
            background: #3b82f6;
        }

        .btn,
        .form-control,
        .form-select {
            border-radius: 2px;
        }

        .timeline-title {
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 4px;
        }

        .timeline-date {
            font-size: .78rem;
            color: var(--text-muted);
            margin-bottom: 5px;
        }

        .timeline-text {
            font-size: 0.82rem;
            color: var(--os-text-soft, #475569);
            line-height: 1.5;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table.table-custom {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
        }

        table.table-custom th {
            background: var(--os-ivory-2, #f8fafc);
            color: var(--os-text-soft, #334155);
            padding: 7px 9px;
            text-align: left;
            border-bottom: 1px solid var(--card-border);
            font-size: .78rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            font-weight: 700;
        }

        table.table-custom td {
            padding: 7px 9px;
            border-bottom: 1px solid #edf2f7;
            color: var(--text-dark);
            vertical-align: top;
        }

        .status-pill {
            display: inline-block;
            padding: 4px 7px;
            border-radius: 2px;
            font-size: .78rem;
            font-weight: 700;
        }

        .status-pill.approved {
            background: var(--os-success-soft, #dcfce7);
            color: #166534;
        }

        .status-pill.pending {
            background: var(--os-warning-soft, #fef3c7);
            color: var(--os-warning-ink, #92400e);
        }

        .status-pill.rejected {
            background: var(--os-danger-soft, #fee2e2);
            color: var(--os-danger-ink, #991b1b);
        }

        .muted-empty {
            color: var(--text-muted);
            font-style: italic;
        }

        .identity-banner {
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 9px 12px;
            margin-bottom: 8px;
            border: 1px solid #cce5d1;
            border-radius: 2px;
            background: linear-gradient(115deg, var(--os-forest-soft, #edf7ee) 0%, #ffffff 68%);
        }

        .identity-banner::after {
            content: "";
            position: absolute;
            right: 0;
            top: 0;
            width: 8px;
            height: 100%;
            background: rgba(34, 80, 38, 0.12);
        }

        .identity-main {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 9px;
            min-width: 0;
        }

        .identity-avatar {
            width: 42px;
            height: 42px;
            display: grid;
            place-items: center;
            flex: 0 0 auto;
            border-radius: 2px;
            background: var(--primary-green);
            color: #fff;
            font-size: 1.25rem;
            box-shadow: 0 5px 12px rgba(34, 80, 38, 0.18);
        }

        .identity-name {
            margin: 0;
            color: var(--primary-green);
            font-size: 1rem;
            font-weight: 800;
        }

        .identity-meta {
            margin-top: 2px;
            color: var(--text-muted);
            font-size: .78rem;
        }

        .identity-meta strong {
            color: inherit;
        }

        .identity-stats {
            position: relative;
            z-index: 1;
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .identity-stat {
            min-width: 66px;
            padding: 4px 6px;
            border: 1px solid #d8e8db;
            border-radius: 2px;
            background: rgba(255, 255, 255, 0.82);
            text-align: center;
        }

        .identity-stat-value {
            display: block;
            color: var(--primary-green);
            font-size: 0.88rem;
            font-weight: 800;
            line-height: 1.1;
        }

        .identity-stat-label {
            display: block;
            margin-top: 3px;
            color: var(--text-muted);
            font-size: .78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        @media (max-width: 700px) {
            .span-3, .span-4, .span-6 { grid-column: span 12; }
            .history-grid, .sub-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 620px) {
            .profile-shell { margin-top: 16px; }
            .topbar { align-items: flex-start; }
            .topbar .status-badge { margin-top: 34px; }
            .identity-banner { align-items: flex-start; flex-direction: column; }
            .identity-stats { width: 100%; justify-content: flex-start; }
            .identity-stat { flex: 1 1 0; }
            .identity-name { font-size: 1rem; }
        }
    </style>
    {{-- Opened inside the Masterlist side panel (?preview=1): profile only, no sidebar or page header. --}}
    @php $isPreview = request()->boolean('preview'); @endphp
    @if($isPreview)
        {{-- The sidebar normally loads the shared admin styles; the preview needs them without the sidebar. --}}
        <link rel="stylesheet" href="{{ asset('assets/css/mobile-responsive.css') }}?v=20261216a">
        @if(session('role') === 'head_admin')
            <link rel="stylesheet" href="{{ asset('assets/css/head-admin-ui.css') }}?v=20261216a">
        @endif
        <link rel="stylesheet" href="{{ asset('assets/css/osca-theme.css') }}?v=20261216a">
        <style>
            html body .main-workspace { margin-left: 0 !important; }
            .dashboard-container { padding-top: 12px !important; }
            [data-preview-hide] { display: none !important; }
        </style>
    @endif
</head>
<body class="{{ $isPreview ? 'is-preview' : '' }}">

<div class="container-fluid p-0">
    @unless($isPreview)
    @include('admin.head.partials.sidebar')
    @endunless
    <main class="main-workspace">
        @unless($isPreview)
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle" type="button" aria-label="Open navigation">
                    <i class="bi bi-list"></i>
                </button>
                <div>
                    <h1>Senior Citizen Profile</h1>
                    <p>Review the senior record and activity history.</p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div id="headBellWrap">@include('partials.admin_notification_bell')</div>
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 0.85rem;">Head Administrator</span>
                    <small class="text-secondary"><i class="bi bi-circle-fill text-success me-1" style="font-size: .78rem;"></i> Online</small>
                </div>
                <div class="bg-secondary text-white rounded-1 d-none d-sm-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="bi bi-person-fill fs-5"></i>
                </div>
            </div>
        </header>
        @endunless
        <div class="dashboard-container">
<div class="profile-shell">
    <a href="{{ route('admin.head.seniors') }}" class="btn btn-sm btn-outline-secondary mb-3 fw-semibold" data-preview-hide>
        <i class="bi bi-arrow-left"></i> Back to List
    </a>
    @include('partials.senior_profile', ['frame' => $isPreview])
</div>
        </div>
    </main>
</div>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    if (sidebarToggle) sidebarToggle.addEventListener('click', function () {
        const sidebar = document.getElementById('sidebarPanel');
        const backdrop = document.getElementById('sidebarMobileBackdrop');
        if (sidebar) sidebar.classList.toggle('show');
        if (backdrop) backdrop.classList.toggle('show');
    });
</script>
</body>
</html>
