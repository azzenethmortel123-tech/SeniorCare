<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - SeniorCare</title>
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

        /* Base Typography & Background */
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
            transition: margin-left 0.25s ease-in-out;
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

        #headBellWrap #adminBellBtn {
            color: var(--text-dark) !important;
            font-size: 1.2rem !important;
        }

        /* Workspace & Header Layout */
        .main-workspace {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }

        .workspace-banner {
            background: #fff;
            min-height: 58px;
            padding: 8px 20px;
            border-bottom: 1px solid var(--card-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .workspace-banner h1 { margin: 0; color: var(--primary-green); font-size: 1rem; font-weight: 700; }
        .dashboard-container { padding: 14px 20px 20px; }

        .announcement-summary {
            display: grid;
            grid-template-columns: repeat(2, minmax(170px, 230px));
            gap: 10px;
            margin-bottom: 12px;
        }

        .announcement-summary-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            background: #fff;
            border: 1px solid var(--card-border);
            border-left: 3px solid var(--primary-green);
            border-radius: 4px;
        }

        .announcement-summary-item.today { border-left-color: var(--os-info, #2563eb); }
        .announcement-summary-item i { color: var(--text-muted); font-size: 1rem; }
        .announcement-summary-count { font-size: 1rem; font-weight: 700; line-height: 1.1; }
        .announcement-summary-label { color: var(--text-muted); font-size: .78rem; }

        /* Filter Section Styling */
        .filter-container {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: 10px;
            margin-bottom: 12px;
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
        .table-card, .content-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: 12px;
        }

        .announcement-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 12px;
        }

        .announcement-toolbar-actions,
        .announcement-filters {
            display: flex;
            align-items: center;
            flex: 0 0 auto;
            gap: 8px;
        }

        .announcement-filters {
            flex-wrap: nowrap;
            margin-left: auto;
        }

        .announcement-filters .announcement-period-filter { width: 125px; }
        .announcement-filters .announcement-category-filter { width: 190px; }
        .announcement-filters .announcement-search { width: 190px; }
        .announcement-filters .announcement-filter-submit { flex: 0 0 36px; }

        .custom-table {
            font-size: 0.78rem;
            border-collapse: collapse;
            width: 100%;
        }

        .custom-table th {
            background-color: var(--os-ivory-2, #f8fafc);
            color: var(--os-text-soft, #334155);
            font-size: .78rem;
            text-transform: uppercase;
            font-weight: 700;
            padding: 7px 8px;
            border: 1px solid var(--os-beige, #e2e8f0);
            white-space: nowrap;
        }

        .custom-table td {
            padding: 6px 8px;
            vertical-align: middle;
            border: 1px solid var(--os-beige, #e2e8f0);
            color: var(--os-text, #1e293b);
        }

        .custom-table tbody tr:nth-child(even) { background-color: var(--os-ivory-2, #fafafa); }
        .custom-table tbody tr:hover { background-color: var(--os-ivory, #f1f5f9); }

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
            font-size: .78rem;
            padding: 3px 6px;
            font-weight: 600;
            border-radius: 3px;
        }

        .summary-badge {
            display: inline-block;
            padding: 3px 8px;
            border: 1px solid var(--os-border-strong, #cbd5e1);
            background: var(--os-ivory-2, #f8fafc);
            color: var(--os-text-soft, #334155);
            border-radius: 3px;
            font-weight: 600;
            font-size: 0.78rem;
        }

        .metric-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 100%;
        }

        .metric-label {
            font-size: .78rem;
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
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            background: var(--os-ivory, #f1f5f9);
            color: var(--os-text-soft, #334155);
            flex-shrink: 0;
        }

        /* Buttons consistent with dashboard */
        .btn-primary, .btn-success {
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .btn-outline-secondary, .btn-outline-primary {
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .form-control, .form-select {
            border-radius: 4px;
            font-size: 0.8rem;
            border-color: var(--os-border-strong, #cbd5e1);
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 0.2rem rgba(34, 80, 38, 0.15);
        }

        .nav-tabs {
            border-bottom: 2px solid var(--card-border);
        }
        .nav-tabs .nav-link {
            border: none;
            border-radius: 0;
            color: var(--text-muted);
            font-weight: 600;
            font-size: 0.9rem;
            padding: 10px 16px;
        }
        .nav-tabs .nav-link.active {
            color: var(--primary-green) !important;
            border-bottom: 3px solid var(--primary-green);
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

        .preview-modal .modal-dialog { max-width: 900px; }
        .preview-modal .modal-content { border: 0; border-radius: 4px; overflow: hidden; }
        .preview-frame { display: block; width: 100%; height: min(76vh, 720px); border: 0; }

        @media (max-width: 991px) {
            .sidebar-panel { margin-left: calc(-1 * var(--sidebar-width)); }
            .sidebar-panel.show { margin-left: 0; }
            .main-workspace { margin-left: 0; }
            .dashboard-container { padding: 15px; }
            .workspace-banner { padding: 12px 15px; }

            .announcement-toolbar { flex-wrap: wrap; }
            .announcement-filters { margin-left: 0; }
        }

        @media (max-width: 575.98px) {
            .announcement-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .announcement-summary-item { padding: 8px; }
            .announcement-filters { flex-wrap: wrap; }
            .announcement-filters .announcement-period-filter { width: 120px; }
            .announcement-filters .announcement-category-filter { width: 170px; }
            .announcement-filters .announcement-search { width: 190px; }
        }
    </style>
</head>
<body>

<div class="container-fluid p-0">
    <!-- External Sidebar Callout -->
    @include('admin.head.partials.sidebar')

    <!-- Main Workspace -->
    <main class="main-workspace">
        <!-- Sticky Workspace Banner -->
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle" aria-label="Toggle Sidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h1>Announcements</h1>
                    <p>Review, publish, and track announcements for seniors and officers.</p>
                </div>
            </div>

            <div id="headBellWrap">
                @include('partials.admin_notification_bell')
            </div>
        </header>

        <div class="dashboard-container">

            @if (session('success'))
                <div class="alert alert-success py-2 px-3 small mb-3" role="alert">
                    <i class="bi bi-check-circle-fill me-1"></i>{{ session('success') }}
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger py-2 px-3 small mb-3" role="alert">{{ $errors->first() }}</div>
            @endif

            @php
                $archivedView = (bool) ($showArchived ?? false);
                $baseParams = request()->except(['page']);
                $link = fn (array $changes) => route('admin.head.announcements', array_filter(
                    array_merge($baseParams, $changes),
                    fn ($value) => $value !== null && $value !== ''
                ));
                $currentStatus = $filters['status'] ?? '';
                $currentPeriod = $filters['period'] ?? '';
                $hasFilters = collect(['q', 'period', 'category', 'status', 'audience'])->contains(fn ($key) => filled(request($key)));
            @endphp

            @unless($archivedView)
                <section class="osca-stat-grid" aria-label="Announcement summary">
                    <a href="{{ $link(['status' => 'pending', 'period' => null]) }}" class="osca-stat tone-gold {{ $currentStatus === 'pending' ? 'is-active' : '' }}">
                        <span class="osca-stat-icon"><i class="bi bi-hourglass-split"></i></span>
                        <span>
                            <span class="osca-stat-value d-block">{{ number_format($stats['pending'] ?? 0) }}</span>
                            <span class="osca-stat-label d-block">Pending Review</span>
                            @if(($stats['pending'] ?? 0) > 0)
                                <span class="osca-stat-hint">Needs review</span>
                            @endif
                        </span>
                    </a>
                    <a href="{{ $link(['status' => 'approved', 'period' => null]) }}" class="osca-stat tone-green {{ $currentStatus === 'approved' && ! $currentPeriod ? 'is-active' : '' }}">
                        <span class="osca-stat-icon"><i class="bi bi-megaphone-fill"></i></span>
                        <span>
                            <span class="osca-stat-value d-block">{{ number_format($stats['total'] ?? 0) }}</span>
                            <span class="osca-stat-label d-block">Published</span>
                        </span>
                    </a>
                    <a href="{{ $link(['period' => 'today', 'status' => 'approved']) }}" class="osca-stat tone-teal {{ $currentPeriod === 'today' ? 'is-active' : '' }}">
                        <span class="osca-stat-icon"><i class="bi bi-calendar-check-fill"></i></span>
                        <span>
                            <span class="osca-stat-value d-block">{{ number_format($stats['today'] ?? 0) }}</span>
                            <span class="osca-stat-label d-block">Today</span>
                        </span>
                    </a>
                    <a href="{{ $link(['period' => 'upcoming', 'status' => 'approved']) }}" class="osca-stat {{ $currentPeriod === 'upcoming' ? 'is-active' : '' }}">
                        <span class="osca-stat-icon"><i class="bi bi-calendar-event-fill"></i></span>
                        <span>
                            <span class="osca-stat-value d-block">{{ number_format($stats['upcoming'] ?? 0) }}</span>
                            <span class="osca-stat-label d-block">Paparating</span>
                        </span>
                    </a>
                    <a href="{{ route('admin.head.announcements', ['archived' => 1]) }}" class="osca-stat tone-slate">
                        <span class="osca-stat-icon"><i class="bi bi-archive-fill"></i></span>
                        <span>
                            <span class="osca-stat-value d-block">{{ number_format($stats['archived'] ?? 0) }}</span>
                            <span class="osca-stat-label d-block">Archived</span>
                        </span>
                    </a>
                </section>
            @endunless

            <section class="osca-panel">
                <div class="osca-panel-head">
                    <div class="osca-panel-title">
                        <span class="osca-panel-icon"><i class="bi {{ $archivedView ? 'bi-archive-fill' : 'bi-megaphone-fill' }}"></i></span>
                        <div>
                            <h2>{{ $archivedView ? 'Archived Announcements' : 'Announcements for Review' }}</h2>
                            <p>{{ $archivedView ? 'Past or archived announcements.' : 'Announcements posted by the OSCA Head and the Encoder. They go out right away; no approval.' }}</p>
                        </div>
                    </div>
                    <div class="osca-panel-actions">
                        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#postAnnouncementModal"><i class="bi bi-megaphone"></i> Post announcement</button>
                        @if($archivedView)
                            <a href="{{ route('admin.head.announcements') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back to Active</a>
                        @else
                            <a href="{{ route('admin.head.announcements', ['archived' => 1]) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-archive"></i> View Archived</a>
                        @endif
                    </div>
                </div>

                <nav class="osca-chips" aria-label="Filter by review status">
                    @foreach([
                        '' => ['All', $stats['all'] ?? 0, ''],
                        'pending' => ['Pending Review', $stats['pending'] ?? 0, 'tone-gold'],
                        'approved' => ['Published', $stats['approved'] ?? 0, 'tone-green'],
                        'rejected' => ['Rejected', $stats['rejected'] ?? 0, 'tone-red'],
                    ] as $statusKey => [$statusLabel, $statusCount, $statusTone])
                        <a href="{{ $link(['status' => $statusKey]) }}" class="osca-chip {{ $statusTone }} {{ $currentStatus === $statusKey ? 'active' : '' }}">
                            {{ $statusLabel }} <span class="count">{{ number_format($statusCount) }}</span>
                        </a>
                    @endforeach
                </nav>

                <form method="GET" class="osca-filterbar mt-3" role="search">
                    @if($archivedView)
                        <input type="hidden" name="archived" value="1">
                    @endif
                    @if($currentStatus)
                        <input type="hidden" name="status" value="{{ $currentStatus }}">
                    @endif
                    <div>
                        <label for="annSearch">Search</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="search" id="annSearch" name="q" value="{{ $query ?? '' }}" placeholder="Title, purpose, or place" class="form-control">
                        </div>
                    </div>
                    <div>
                        <label for="annPeriod">Schedule</label>
                        <select id="annPeriod" name="period" class="form-select">
                            <option value="">All dates</option>
                            <option value="today" @selected($currentPeriod === 'today')>Today</option>
                            <option value="upcoming" @selected($currentPeriod === 'upcoming')>Upcoming</option>
                            <option value="past" @selected($currentPeriod === 'past')>Past</option>
                        </select>
                    </div>
                    <div>
                        <label for="annCategory">Category</label>
                        <select id="annCategory" name="category" class="form-select">
                            <option value="">All categories</option>
                            @foreach(config('portal_content.announcement_categories', []) as $categoryKey => $categoryLabel)
                                <option value="{{ $categoryKey }}" @selected(($filters['category'] ?? '') === $categoryKey)>{{ $categoryLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="annAudience">Audience</label>
                        <select id="annAudience" name="audience" class="form-select">
                            <option value="">All audiences</option>
                            <option value="Seniors" @selected(($filters['audience'] ?? '') === 'Seniors')>Seniors</option>
                            <option value="Officers" @selected(($filters['audience'] ?? '') === 'Officers')>Officers</option>
                            <option value="General" @selected(($filters['audience'] ?? '') === 'General')>General Public</option>
                        </select>
                    </div>
                    <div class="osca-filter-actions">
                        <button type="submit" class="btn btn-success"><i class="bi bi-funnel"></i> Apply</button>
                        @if($hasFilters)
                            <a href="{{ route('admin.head.announcements', $archivedView ? ['archived' => 1] : []) }}" class="btn btn-outline-secondary" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                        @endif
                    </div>
                </form>

                <div class="osca-panel-body">
                    <div class="osca-result-meta">
                        <span>Showing <strong>{{ number_format($announcements->total()) }}</strong> announcement{{ $announcements->total() === 1 ? '' : 's' }}</span>
                        @if($hasFilters)
                            <span class="osca-active-filter"><i class="bi bi-funnel-fill"></i> Filter applied</span>
                        @endif
                    </div>

                    @include('partials.reject_reason_dialog')
                @include('partials.bulk_actions', [
                        'formId' => 'bulkAnnouncementsForm',
                        'action' => route('admin.head.content.bulk_review', 'announcements'),
                        'noun' => 'announcement',
                        'hint' => 'Only items awaiting review have a checkbox.',
                        'actions' => [
                            ['name' => 'decision', 'value' => 'approve', 'label' => 'Approve all', 'icon' => 'bi-check2-all', 'class' => 'btn-success', 'confirm' => 'Approve and publish all selected announcements. Covered seniors will receive an email.', 'tone' => 'success'],
                            ['name' => 'decision', 'value' => 'reject', 'label' => 'Reject all', 'icon' => 'bi-x-circle', 'class' => 'btn-outline-danger', 'reason' => true],
                        ],
                    ])
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width:36px;"><input type="checkbox" class="form-check-input" data-bulk-all="bulkAnnouncementsForm" aria-label="Select all awaiting review"></th>
                                    <th style="width:70px;">Date</th>
                                    <th>Announcement</th>
                                    <th>Type</th>
                                    <th>Place &amp; Time</th>
                                    <th>Audience</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($announcements as $a)
                                    @php
                                        $annDate = \Carbon\Carbon::parse($a->date);
                                        $audienceLabel = match ($a->audience) {
                                            'Officers' => ['Officers', 'bg-primary-subtle text-primary-emphasis'],
                                            'Seniors' => ['Seniors', 'bg-success-subtle text-success-emphasis'],
                                            default => ['General Public', 'bg-secondary-subtle text-secondary-emphasis'],
                                        };
                                    @endphp
                                    <tr>
                                        <td>
                                            @if($a->approval_status === 'pending' && empty($a->archived))
                                                <input type="checkbox" class="form-check-input osca-bulk-check" name="ids[]" value="{{ $a->id }}" form="bulkAnnouncementsForm" aria-label="Select: {{ $a->title }}">
                                            @endif
                                        </td>
                                        <td>
                                            <span class="osca-date-tile {{ $annDate->isToday() ? 'is-today' : ($annDate->isPast() ? 'is-past' : '') }}">
                                                <span class="m">{{ $annDate->format('M') }}</span>
                                                <span class="d">{{ $annDate->format('d') }}</span>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="osca-row-title">{{ $a->title }}</span>
                                            <span class="osca-row-sub" title="{{ $a->purpose }}">#{{ $a->id }} · {{ $a->purpose }}</span>
                                        </td>
                                        <td><span class="badge bg-warning-subtle text-warning-emphasis">{{ config('portal_content.announcement_categories.' . ($a->category ?? ''), 'General Advisory') }}</span></td>
                                        <td class="small">
                                            <div><i class="bi bi-geo-alt-fill me-1" style="color:var(--osca-gold);"></i>{{ $a->place }}</div>
                                            <div class="text-muted"><i class="bi bi-clock me-1"></i>{{ \Carbon\Carbon::parse($a->time)->format('g:i A') }} · {{ $annDate->format('Y') }}</div>
                                        </td>
                                        <td><span class="badge {{ $audienceLabel[1] }}">{{ $audienceLabel[0] }}</span></td>
                                        <td>
                                            @if($a->approval_status === 'pending')
                                                <span class="badge bg-warning-subtle text-warning-emphasis"><i class="bi bi-hourglass-split"></i> Pending review</span>
                                            @elseif($a->approval_status === 'rejected')
                                                <span class="badge bg-danger-subtle text-danger-emphasis"><i class="bi bi-x-circle"></i> Rejected</span>
                                            @else
                                                <span class="badge bg-success-subtle text-success-emphasis"><i class="bi bi-check-circle"></i> Published</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="osca-row-actions">
                                                <a href="{{ route('admin.announcements.view', $a->id) }}" class="btn btn-sm btn-outline-secondary" title="View details"><i class="bi bi-eye"></i></a>
                                                @if($a->approval_status === 'pending')
                                                    <form method="POST" action="{{ route('admin.head.announcements.approve', $a->id) }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check2"></i> Publish</button>
                                                    </form>
                                                    <button type="button" class="btn btn-sm btn-outline-danger" data-reject-url="{{ route('admin.head.announcements.reject', $a->id) }}" data-reject-heading="Reject announcement" data-reject-title="{{ $a->title }}"><i class="bi bi-x-lg"></i> Reject</button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center">
                                            <i class="bi bi-megaphone fs-1"></i>
                                            {{ $hasFilters ? 'No announcements match the filter.' : 'No announcements here yet.' }}
                                            @if($hasFilters)
                                                <div class="mt-2"><a href="{{ route('admin.head.announcements', $archivedView ? ['archived' => 1] : []) }}" class="btn btn-sm btn-outline-secondary">Clear filters</a></div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($announcements->hasPages())
                        <div class="mt-3 d-flex justify-content-end">
                            {{ $announcements->links() }}
                        </div>
                    @endif
                </div>
            </section>

        </div>
    </main>
</div>

<div class="modal fade preview-modal" id="announcementPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-header py-2">
                <div>
                    <h5 class="modal-title fw-bold" id="announcementPreviewTitle">Announcement</h5>
                    <small class="text-muted">Read-only details</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0"><iframe class="preview-frame" id="announcementPreviewFrame" title="Announcement details"></iframe></div>
        </div>
    </div>
</div>

@include('partials.confirm-modal')
<div class="modal fade" id="postAnnouncementModal" tabindex="-1" aria-labelledby="postAnnouncementTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-3">
                <h5 class="modal-title fw-bold" id="postAnnouncementTitle"><i class="bi bi-megaphone me-2 text-success"></i>Post Announcement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                @include('admin.partials.announcement_form', ['action' => route('admin.head.announcements.store'), 'barangays' => $barangays ?? collect()])
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    @if($errors->hasAny(['title', 'category', 'purpose', 'place', 'date', 'time', 'audience']))
        bootstrap.Modal.getOrCreateInstance(document.getElementById('postAnnouncementModal')).show();
    @endif
    document.querySelectorAll('a[href*="/admin/announcements/"][href$="/view"]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            document.getElementById('announcementPreviewFrame').src = link.href + '?embed=1';
            document.getElementById('announcementPreviewTitle').textContent = link.closest('tr')?.querySelector('td:nth-child(2)')?.textContent.trim() || 'Announcement';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('announcementPreviewModal')).show();
        });
    });

    document.addEventListener('DOMContentLoaded', () => {
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebarPanel = document.querySelector('.sidebar-panel');

        if (sidebarToggle && sidebarPanel) {
            sidebarToggle.addEventListener('click', (e) => {
                e.stopPropagation();
                sidebarPanel.classList.toggle('show');
            });

            // Close sidebar when clicking outside on mobile
            document.addEventListener('click', (e) => {
                if (window.innerWidth < 992 &&
                    sidebarPanel.classList.contains('show') &&
                    !sidebarPanel.contains(e.target) &&
                    !sidebarToggle.contains(e.target)) {
                    sidebarPanel.classList.remove('show');
                }
            });
        }
    });
</script>
</body>
</html>
