<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seniors Management - SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --primary-green: var(--os-forest-2, #225026);
            --sidebar-green: var(--os-forest, #18371b);
            --hover-green: var(--os-forest-2, #295b2e);
            --light-bg: var(--os-ivory, #f4f6f9);
            --text-dark: var(--os-text, #0f172a);
            --text-muted: var(--os-text-2, #64748b);
            --card-border: var(--os-border-strong, #cbd5e1);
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

        /* Shared Sidebar Styling */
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
            color: var(--os-danger-soft, #fca5a5);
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
            background: var(--os-danger, #ef4444);
            color: #fff;
        }

        /* Workspace & Header Layout */
        .main-workspace {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }

        .workspace-banner {
            background: #fff;
            padding: 14px 28px;
            border-bottom: 1px solid var(--card-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .dashboard-container { padding: 20px 28px; }

        /* Filter Section Styling */
        .filter-container {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: 8px 10px;
            margin: 0 10px 10px;
        }

        .filter-container form {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
        }

        /* Only the main filters show; the rest open with "More filters". */
        .filter-more { display: none; }
        .filter-more.is-open { display: contents; }
        .filter-more-toggle[aria-expanded="true"] { background: #eef5ef; }
        .filter-container .filter-field {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .filter-container .filter-label {
            margin: 0;
            font-size: .78rem;
            white-space: nowrap;
        }

        .filter-container .form-control,
        .filter-container .form-select,
        .filter-container .input-group-text,
        .filter-container .btn {
            min-height: 30px;
            height: 30px;
            padding-top: 3px;
            padding-bottom: 3px;
            font-size: .78rem;
        }

        .filter-container .search-field {
            flex: 1 1 210px;
            min-width: 175px;
        }

        .filter-container .search-field .input-group {
            width: 100%;
        }

        .filter-container .filter-select {
            width: 106px;
        }

        .filter-container .filter-actions {
            display: flex;
            gap: 5px;
        }

        .filter-container .filter-actions .btn {
            padding-right: 9px;
            padding-left: 9px;
        }

        /* Compact status cards: one row, no empty space (the theme's cards are taller). */
        html body:not(:has(#seniorSidebar)) .stat-banner-grid { grid-template-columns: repeat(5, minmax(0, 1fr)) !important; gap: 12px !important; margin-bottom: 14px !important; }
        html body:not(:has(#seniorSidebar)) .stat-banner-grid > .stat-banner-card { min-height: 0 !important; padding: 12px 16px !important; border-radius: 16px !important; }
        html body:not(:has(#seniorSidebar)) .stat-banner-grid > .stat-banner-card .stat-banner-value { font-size: 1.6rem !important; }
        @media (max-width: 767.98px) {
            html body:not(:has(#seniorSidebar)) .stat-banner-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 8px !important; }
        }
        .stat-banner-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }

        @media (max-width: 1399.98px) {
            .stat-banner-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }

        .stat-banner-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-left: 4px solid var(--primary-green);
            border-radius: 4px;
            padding: 14px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 86px;
        }

        .stat-banner-card.warning {
            border-left-color: var(--os-warning, #f59e0b);
        }

        .stat-banner-card.info {
            border-left-color: #3b82f6;
        }

        .stat-banner-card.success {
            border-left-color: var(--os-success, #16a34a);
        }

        .stat-banner-card.danger { border-left-color: var(--os-danger, #dc2626); }
        .stat-banner-card.neutral { border-left-color: var(--os-text-2, #64748b); }

        .stat-banner-icon {
            width: 42px;
            height: 42px;
            border-radius: 8px;
            background: var(--os-forest-soft, #edf7ee);
            color: var(--primary-green);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .stat-banner-card.warning .stat-banner-icon {
            background: var(--os-warning-soft, #fff7ed);
            color: var(--os-warning, #b45309);
        }

        .stat-banner-card.info .stat-banner-icon {
            background: var(--os-info-soft, #eff6ff);
            color: var(--os-info, #1d4ed8);
        }

        .stat-banner-card.success .stat-banner-icon {
            background: var(--os-forest-soft, #ecfdf5);
            color: var(--os-success, #15803d);
        }

        .stat-banner-card.danger .stat-banner-icon { background: var(--os-danger-soft, #fef2f2); color: var(--os-danger, #b91c1c); }
        .stat-banner-card.neutral .stat-banner-icon { background: var(--os-ivory, #f1f5f9); color: var(--os-text-soft, #475569); }

        .stat-banner-value {
            font-size: 1.35rem;
            font-weight: 700;
            margin: 0;
            line-height: 1.1;
            color: var(--text-dark);
        }

        .stat-banner-label {
            font-size: .78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            margin: 0;
        }

        .filter-label {
            font-weight: 700;
            font-size: .78rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            margin-bottom: 4px;
        }

        /* Table Card & Structure */
        .table-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: 0;
            overflow: hidden;
        }

        .custom-table {
            font-size: 0.8rem;
            border-collapse: collapse;
            width: 100%;
            margin: 0;
        }

        .custom-table th {
            background-color: var(--os-ivory-2, #f8fafc);
            color: var(--os-text-soft, #334155);
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            padding: 8px;
            border: 1px solid var(--os-beige, #e2e8f0);
            white-space: nowrap;
            text-align: center;
            vertical-align: middle;
        }

        .custom-table td {
            padding: 6px 8px;
            vertical-align: middle;
            border: 1px solid var(--os-beige, #e2e8f0);
            color: var(--os-text, #1e293b);
            text-align: center;
        }

        .custom-table tbody tr:nth-child(even) { background-color: var(--os-ivory-2, #fafafa); }
        .custom-table tbody tr:hover { background-color: var(--os-ivory, #f1f5f9); }

        .table-scroll-area {
            overflow-x: auto;
            overflow-y: auto;
            max-height: 60vh;
        }

        .sticky-left {
            position: sticky;
            background: #fff;
            z-index: 2;
        }

        thead .sticky-left { background: var(--os-ivory-2, #f8fafc); z-index: 3; }
        tbody tr:nth-child(even) .sticky-left { background: var(--os-ivory-2, #fafafa); }
        tbody tr:hover .sticky-left { background: var(--os-ivory, #f1f5f9); }
        .col-no { left: 0; min-width: 40px; }
        .col-oscaid { left: 40px; min-width: 90px; }
        .col-surname { left: 130px; min-width: 110px; box-shadow: 2px 0 4px rgba(0,0,0,0.04); }
        .col-bday { min-width: 48px; }
        .col-age { min-width: 40px; }
        .col-sex { min-width: 36px; }
        .col-pwd { min-width: 48px; }
        .col-barangay { min-width: 100px; }
        .col-ip { min-width: 50px; }
        .col-social { min-width: 70px; }
        .col-sss { min-width: 70px; }
        .col-remarks { min-width: 140px; }
        .col-status { min-width: 90px; }
        .col-action { min-width: 70px; }
        .section-divider { border-left: 2px solid var(--os-border-strong, #cbd5e1) !important; }

        .btn-view {
            display: inline-block;
            padding: 3px 10px;
            border: 1px solid var(--card-border);
            border-radius: 3px;
            background: #fff;
            color: var(--text-dark);
            font-size: 0.75rem;
            font-weight: 600;
        }

        .btn-view:hover {
            border-color: var(--primary-green);
            color: var(--primary-green);
        }

        .masterlist-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 8px 12px;
            border-top: 1px solid var(--card-border);
            border-bottom: 1px solid var(--card-border);
            background: var(--os-ivory-2, #fafafa);
            color: var(--text-dark);
            font-size: 0.8rem;
        }

        .masterlist-toolbar .toolbar-note {
            color: var(--text-muted);
            font-size: .78rem;
        }

        .brgy-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            padding: 10px 12px;
            border-bottom: 1px solid var(--card-border);
            background: var(--os-ivory-2, #fafafa);
        }

        .brgy-tab {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 10px;
            border: 1px solid var(--card-border);
            border-radius: 3px;
            background: #fff;
            color: var(--text-muted);
            font-size: 0.75rem;
            font-weight: 600;
            text-decoration: none;
        }

        .brgy-tab:hover,
        .brgy-tab.active {
            border-color: var(--primary-green);
            background: var(--primary-green);
            color: #fff;
        }

        .badge-count {
            padding: 1px 5px;
            border-radius: 2px;
            background: rgba(0, 0, 0, 0.08);
            color: inherit;
            font-size: .78rem;
        }

        .brgy-tab.active .badge-count { background: rgba(255, 255, 255, 0.24); }

        .masterlist-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 16px 10px;
        }

        .masterlist-heading h6 {
            margin: 0;
            font-weight: 700;
        }

        .badge-id {
            background-color: var(--os-beige, #e2e8f0);
            color: var(--primary-green);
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

        @media (max-width: 991px) {
            .sidebar-panel { margin-left: calc(-1 * var(--sidebar-width)); }
            .sidebar-panel.show { margin-left: 0; }
            .main-workspace { margin-left: 0; }
            .dashboard-container { padding: 15px; }
            .workspace-banner { padding: 12px 15px; }
        }

        @media (max-width: 767.98px) {
            .workspace-banner {
                align-items: flex-start;
                gap: 10px;
            }

            .workspace-banner > div:last-child {
                min-width: 0;
                gap: 6px !important;
            }

            .dashboard-container {
                padding: 12px !important;
            }

            .stat-banner-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
            }

            .stat-banner-card {
                min-height: 76px;
                padding: 10px;
            }

            .stat-banner-value {
                font-size: 1.15rem;
            }

            .stat-banner-label {
                font-size: .78rem;
                letter-spacing: 0.25px;
            }

            .stat-banner-icon {
                width: 34px;
                height: 34px;
                font-size: 1rem;
            }

            .filter-container {
                padding: 8px;
            }

            .masterlist-toolbar {
                align-items: flex-start;
                flex-wrap: wrap;
                padding: 8px 10px;
            }

            .table-card {
                max-width: 100%;
            }

            .table-scroll-area {
                max-width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
        }
    </style>
</head>
<body>

<div class="container-fluid p-0">
    {{-- Shared Head Admin Sidebar --}}
    @include('admin.head.partials.sidebar')

    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-light d-lg-none border" id="sidebarToggle" type="button">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h5 class="fw-bold mb-0">Seniors Record Directory</h5>
                    <small class="text-secondary">Office of Senior Citizens Affairs | Bansud, Oriental Mindoro</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div id="headBellWrap">
                    @include('partials.admin_notification_bell')
                </div>
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 0.85rem;">Head Administrator</span>
                    <small class="text-secondary"><i class="bi bi-circle-fill text-success me-1" style="font-size: .78rem;"></i> Online</small>
                </div>
                <div class="bg-secondary text-white rounded-1 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="bi bi-person-fill fs-5"></i>
                </div>
            </div>
        </header>

        <div class="dashboard-container">

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
                    <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @php
                $bannerBase = request()->except(['page', 'status']);
                $statusBanners = [
                    ['label' => 'Total Seniors', 'key' => 'total', 'status' => null, 'tone' => '', 'icon' => 'bi-people-fill'],
                    ['label' => 'Pending', 'key' => 'pending', 'status' => 'Pending', 'tone' => 'warning', 'icon' => 'bi-hourglass-split'],
                    ['label' => 'For Interview', 'key' => 'interview', 'status' => 'Interview', 'tone' => 'info', 'icon' => 'bi-person-video2'],
                    ['label' => 'Approved', 'key' => 'approved', 'status' => 'Approved', 'tone' => 'success', 'icon' => 'bi-check-circle-fill'],
                    ['label' => 'Rejected', 'key' => 'rejected', 'status' => 'Rejected', 'tone' => 'danger', 'icon' => 'bi-x-circle-fill'],
                ];
            @endphp
            <div class="stat-banner-grid">
                @foreach($statusBanners as $banner)
                    <a href="{{ route('admin.head.seniors', $banner['status'] ? array_merge($bannerBase, ['status' => $banner['status']]) : $bannerBase) }}"
                       class="stat-banner-card {{ $banner['tone'] }} text-decoration-none text-dark">
                        <div>
                            <p class="stat-banner-value">{{ number_format($summary[$banner['key']] ?? 0) }}</p>
                            <p class="stat-banner-label">{{ $banner['label'] }}</p>
                        </div>
                        <div class="stat-banner-icon"><i class="bi {{ $banner['icon'] }}"></i></div>
                    </a>
                @endforeach
            </div>

            {{-- Table Card --}}
            <div class="table-card">
                <div class="masterlist-heading">
                    <h6>
                        <i class="bi bi-people-fill text-success me-1"></i> Senior Citizens List
                    </h6>
                    <span class="text-muted small">Kabuuan: <strong>{{ $seniors->total() }}</strong> record(s)</span>
                </div>

                <div class="masterlist-toolbar">
                    <span><i class="bi bi-journal-check me-1"></i> Registered Senior Citizens</span>
                    <span class="toolbar-note"><i class="bi bi-arrows-move me-1"></i> Scroll horizontally to view full layout</span>
                </div>

                @php
                    $brgyBase = request()->except(['page', 'barangay_id', 'barangay']);
                    $mlBarangays = [['label' => 'All barangays', 'count' => $allSeniorsCount ?? 0, 'url' => route('admin.head.seniors', $brgyBase + ['barangay' => 'all']), 'active' => ($barangayTab ?? 'all') === 'all']];
                    foreach (($barangays ?? []) as $b) {
                        $mlBarangays[] = ['label' => $b->name, 'count' => $barangayCounts[$b->id] ?? 0, 'url' => route('admin.head.seniors', $brgyBase + ['barangay' => $b->id]), 'active' => (string) ($barangayTab ?? 'all') === (string) $b->id];
                    }
                @endphp
                @include('partials.masterlist_barangay', ['mlBarangays' => $mlBarangays])

                @if(request('birthday') === 'today')
    <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center justify-content-between py-2 mb-3">
        <span><i class="bi bi-cake2-fill me-1"></i>Showing seniors with a birthday today.</span>
        <a href="{{ route('admin.head.seniors') }}" class="btn btn-sm btn-outline-secondary">Show all</a>
    </div>
@endif
<div class="filter-container">
                    <form method="GET" action="{{ route('admin.head.seniors') }}" id="filterForm" data-live-filter>
                        <input type="hidden" name="barangay" value="{{ $barangayTab ?? 'all' }}">
                        <label class="filter-label">Filter</label>
                        <div class="filter-field search-field">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-search"></i></span>
                                <input type="text" name="search" id="filterSearch"
                                       value="{{ request('search') }}"
                                       class="form-control form-control-sm bg-light border-start-0"
                                       placeholder="Name or OSCA ID..." autocomplete="off">
                            </div>
                        </div>
                        <div class="filter-field">
                            <label class="filter-label" for="filterStatus">Status</label>
                            <select id="filterStatus" name="status" class="form-select form-select-sm bg-light filter-select auto-filter">
                                <option value="">All</option>
                                <option value="Pending" @selected(request('status') === 'Pending')>Pending</option>
                                <option value="Approved" @selected(request('status') === 'Approved')>Approved</option>
                                <option value="Rejected" @selected(request('status') === 'Rejected')>Rejected</option>
                                <option value="Interview" @selected(request('status') === 'Interview')>Interview</option>
                                <option value="Other" @selected(request('status') === 'Other')>Other Statuses</option>
                            </select>
                        </div>
                        <div class="filter-field">
                            <label class="filter-label" for="filterGender">Sex</label>
                            <select id="filterGender" name="gender" class="form-select form-select-sm bg-light filter-select auto-filter">
                                <option value="">All</option>
                                <option value="Male" @selected(request('gender') === 'Male')>Lalaki</option>
                                <option value="Female" @selected(request('gender') === 'Female')>Babae</option>
                            </select>
                        </div>
                        <div class="filter-field">
                            <label class="filter-label" for="filterAgeGroup">Age</label>
                            <select id="filterAgeGroup" name="age_group" class="form-select form-select-sm bg-light filter-select auto-filter">
                                <option value="">All</option>
                                @foreach(['60-69', '70-79', '80-89', '90+'] as $ageGroup)
                                    <option value="{{ $ageGroup }}" @selected(request('age_group') === $ageGroup)>{{ $ageGroup }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="filter-field">
                            <label class="filter-label" for="filterSocialPension">Soc. Pension</label>
                            <select id="filterSocialPension" name="social_pensioner" class="form-select form-select-sm bg-light filter-select auto-filter">
                                <option value="">All</option>
                                <option value="Yes" @selected(request('social_pensioner') === 'Yes')>Yes</option>
                                <option value="No" @selected(request('social_pensioner') === 'No')>No</option>
                            </select>
                        </div>
                        <div class="filter-field">
                            <label class="filter-label" for="filterPwd">PWD</label>
                            <select id="filterPwd" name="is_pwd" class="form-select form-select-sm bg-light filter-select auto-filter">
                                <option value="">All</option>
                                <option value="1" @selected(request('is_pwd') === '1')>Yes</option>
                                <option value="0" @selected(request('is_pwd') === '0')>No</option>
                            </select>
                        </div>
                        @php $moreOpen = collect(['has_osca_id','sss_gsis_pvao','has_philhealth','ip_status','active','is_deceased'])->contains(fn ($key) => request()->filled($key)); @endphp
                        <button type="button" class="btn btn-sm btn-outline-secondary filter-more-toggle" data-filter-more-toggle aria-expanded="{{ $moreOpen ? 'true' : 'false' }}">
                            <i class="bi bi-sliders me-1"></i> More filters
                        </button>
                        <div class="filter-more {{ $moreOpen ? 'is-open' : '' }}" data-filter-more>
                        <div class="filter-field">
                            <label class="filter-label" for="filterOscaId">OSCA ID</label>
                            <select id="filterOscaId" name="has_osca_id" class="form-select form-select-sm bg-light filter-select auto-filter">
                                <option value="">All</option>
                                <option value="1" @selected(request('has_osca_id') === '1')>Has OSCA ID</option>
                                <option value="0" @selected(request('has_osca_id') === '0')>None yet</option>
                            </select>
                        </div>
                        <div class="filter-field">
                            <label class="filter-label" for="filterPensionOs">Pension OS</label>
                            <select id="filterPensionOs" name="sss_gsis_pvao" class="form-select form-select-sm bg-light filter-select auto-filter">
                                <option value="">All</option>
                                <option value="Yes" @selected(request('sss_gsis_pvao') === 'Yes')>Yes</option>
                                <option value="No" @selected(request('sss_gsis_pvao') === 'No')>No</option>
                            </select>
                        </div>
                        <div class="filter-field">
                            <label class="filter-label" for="filterIp">IP</label>
                            <select id="filterIp" name="ip_status" class="form-select form-select-sm bg-light filter-select auto-filter">
                                <option value="">All</option>
                                <option value="Yes" @selected(request('ip_status') === 'Yes')>Yes</option>
                                <option value="No" @selected(request('ip_status') === 'No')>No</option>
                            </select>
                        </div>
                        @if(\App\Services\PhilHealthAdvice::ready())
                        <div class="filter-field">
                            <label class="filter-label" for="filterPhilhealth">PhilHealth</label>
                            <select id="filterPhilhealth" name="has_philhealth" class="form-select form-select-sm bg-light filter-select auto-filter">
                                <option value="">All</option>
                                <option value="Yes" @selected(request('has_philhealth') === 'Yes')>Has PhilHealth</option>
                                <option value="No" @selected(request('has_philhealth') === 'No')>No PhilHealth yet</option>
                                <option value="none" @selected(request('has_philhealth') === 'none')>Not recorded</option>
                            </select>
                        </div>
                        @endif
                        <div class="filter-field">
                            <label class="filter-label" for="filterActive">Active</label>
                            <select id="filterActive" name="active" class="form-select form-select-sm bg-light filter-select auto-filter">
                                <option value="">All</option>
                                <option value="1" @selected(request('active') === '1')>Yes</option>
                                <option value="0" @selected(request('active') === '0')>No</option>
                            </select>
                        </div>
                        <div class="filter-field">
                            <label class="filter-label" for="filterDeceased">Deceased</label>
                            <select id="filterDeceased" name="is_deceased" class="form-select form-select-sm bg-light filter-select auto-filter">
                                <option value="">All</option>
                                <option value="1" @selected(request('is_deceased') === '1')>Yes</option>
                                <option value="0" @selected(request('is_deceased') === '0')>No</option>
                            </select>
                        </div>
                        </div>
                        <div class="filter-actions">
                            <button type="submit" class="btn btn-sm btn-success">Apply</button>
                            @if(collect(['search','status','gender','age_group','has_osca_id','social_pensioner','sss_gsis_pvao','has_philhealth','ip_status','is_pwd','active','is_deceased'])->contains(fn ($key) => request()->filled($key)))
                                <a href="{{ route('admin.head.seniors', ['barangay' => $barangayTab ?? 'all']) }}" class="btn btn-sm btn-outline-secondary">Clear</a>
                            @endif
                        </div>
                    </form>
                </div>

                <div data-live-results>
                <div class="table-scroll-area">
                    <table class="table custom-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th rowspan="2" class="sticky-left col-no">No.</th>
                                <th rowspan="2" class="sticky-left col-oscaid">OSCA ID</th>
                                <th rowspan="2" class="sticky-left col-surname text-start">Surname</th>
                                <th rowspan="2" class="text-start">First Name</th>
                                <th rowspan="2" class="text-start">Middle Name</th>
                                <th colspan="3">Birthdate</th>
                                <th rowspan="2" class="col-age">Age</th>
                                <th rowspan="2" class="col-sex">Sex</th>
                                <th rowspan="2" class="col-pwd">PWD</th>
                                <th rowspan="2" class="section-divider col-barangay">Barangay</th>
                                <th rowspan="2" class="col-ip" title="Indigenous Person">IP</th>
                                <th rowspan="2" class="col-social">Soc. Pension</th>
                                <th rowspan="2" class="col-sss" title="SSS, GSIS, or PVAO">Pension OS</th>
                                <th rowspan="2" class="col-remarks text-start">Remarks</th>
                                <th rowspan="2" class="section-divider col-status">Status</th>
                                <th rowspan="2" class="col-action">Action</th>
                            </tr>
                            <tr>
                                <th class="col-bday">Month</th>
                                <th class="col-bday">Day</th>
                                <th class="col-bday">Year</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($seniors as $i => $senior)
                                @php $bd = $senior->birthdate ? \Carbon\Carbon::parse($senior->birthdate) : null; @endphp
                                <tr>
                                    <td class="sticky-left col-no text-muted fw-semibold">{{ $i + 1 }}</td>
                                    <td class="sticky-left col-oscaid fw-bold text-dark">{{ $senior->osca_id_no ?? '—' }}</td>
                                    <td class="sticky-left col-surname text-start fw-bold text-dark">{{ $senior->last_name }}</td>
                                    <td class="text-start">{{ $senior->first_name }}</td>
                                    <td class="text-start">{{ $senior->middle_name ?? '—' }}</td>
                                    <td class="col-bday">{{ $bd?->format('M') ?: '—' }}</td>
                                    <td class="col-bday">{{ $bd?->format('d') ?: '—' }}</td>
                                    <td class="col-bday">{{ $bd?->format('Y') ?: '—' }}</td>
                                    <td class="col-age fw-semibold">{{ $senior->age ?? '—' }}</td>
                                    <td class="col-sex">{{ $senior->gender === 'Babae' ? 'F' : ($senior->gender === 'Lalaki' ? 'M' : ($senior->gender ?? '—')) }}</td>
                                    <td class="col-pwd"><span class="badge {{ $senior->is_pwd ? 'bg-success-subtle text-success' : 'bg-light text-muted border' }}">{{ $senior->is_pwd ? 'Yes' : 'No' }}</span></td>
                                    <td class="section-divider col-barangay fw-semibold text-secondary">{{ $senior->barangay_name ?? '—' }}</td>
                                    <td class="col-ip">
                                        @php $ip = $senior->ip_status ?? 'No'; @endphp
                                        <span class="badge {{ $ip === 'Yes' ? 'bg-success-subtle text-success' : 'bg-light text-muted border' }}">{{ $ip }}</span>
                                    </td>
                                    <td class="col-social">
                                        @if(($senior->social_pensioner ?? 'No') === 'Yes')
                                            <i class="bi bi-check-circle-fill" style="color:var(--os-forest-2, #225026);"></i>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                    <td class="col-sss">
                                        @if(($senior->sss_gsis_pvao ?? 'No') === 'Yes')
                                            <i class="bi bi-check-circle-fill text-warning"></i>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                    <td class="col-remarks text-start">
                                        <span class="small d-block text-truncate" style="max-width: 180px;">{{ $senior->remarks ?? '—' }}</span>
                                        @if($senior->is_deceased)
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle mt-1">Deceased</span>
                                        @endif
                                        @if(!$senior->is_validated)
                                            <span class="badge bg-light text-muted border mt-1">Not Validated</span>
                                        @endif
                                    </td>
                                    <td class="section-divider col-status">
                                        @if($senior->status === 'Approved')
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Approved</span>
                                        @elseif($senior->status === 'Rejected')
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">Rejected</span>
                                        @elseif($senior->status === 'Interview')
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-1">Interview</span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">Pending</span>
                                        @endif
                                        @if(!$senior->active)
                                            <span class="badge bg-secondary-subtle text-secondary border d-block mt-1">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="col-action">
                                        <button type="button"
                                                class="btn-view senior-view-btn"
                                                data-senior-view="{{ route('admin.seniors.profile', $senior->id, false) }}">
                                            View
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="17" class="text-center text-muted py-4">
                                        <i class="bi bi-people fs-2 d-block mb-1 text-secondary opacity-50"></i>
                                        No senior records found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if(method_exists($seniors, 'hasPages') && $seniors->hasPages())
                    <div class="mt-3 d-flex justify-content-end">
                        {{ $seniors->links() }}
                    </div>
                @endif
                </div>
            </div>

        </div>
    </main>
</div>

@include('partials.senior_view_modal')

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Sidebar toggle para sa mobile screen
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');

    if (sidebarToggle && sidebarPanel) {
        sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
    }

    // Auto-filter kapag pinalitan ang select dropdowns
    document.querySelectorAll('.auto-filter').forEach(function (el) {
        el.addEventListener('change', function () {
            /* handled by osca-live-filter.js */
        });
    });

    // Auto-filter sa search box pagkatapos mag-type
    let searchTimer = null;
    const searchInput = document.getElementById('filterSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                /* handled by osca-live-filter.js */
            }, 500);
        });
    }
    // "More filters": the less used filters stay folded until needed.
    document.querySelectorAll('[data-filter-more-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const more = button.parentElement.querySelector('[data-filter-more]');
            const open = !more.classList.contains('is-open');
            more.classList.toggle('is-open', open);
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });
</script>
</body>
</html>
