<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Events Management - SeniorCare</title>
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
            padding: 16px;
            margin-bottom: 16px;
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
            padding: 16px;
        }

        .custom-table {
            font-size: 0.85rem;
            border-collapse: collapse;
            width: 100%;
        }

        .custom-table th {
            background-color: var(--os-ivory-2, #f8fafc);
            color: var(--os-text-soft, #334155);
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            padding: 10px;
            border: 1px solid var(--os-beige, #e2e8f0);
            white-space: nowrap;
        }

        .custom-table td {
            padding: 8px 10px;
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
            font-size: 0.78rem;
            padding: 4px 8px;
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
            font-size: 0.875rem;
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

        .preview-modal .modal-dialog { max-width: 800px; }
        .preview-modal .modal-content { border: 0; border-radius: 4px; overflow: hidden; }
        .preview-frame { display: block; width: 100%; height: min(72vh, 640px); border: 0; }

        .events-page .filter-container { padding: 12px; margin-bottom: 12px; }
        .events-page .table-card { padding: 12px; }
        .events-page .custom-table { font-size: 0.8rem; }
        .events-page .custom-table th { padding: 7px 8px; }
        .events-page .custom-table td { padding: 6px 8px; }
        .events-page .badge { border-radius: 2px; font-size: .78rem; font-weight: 600; }
        .events-page .action-btn { padding: 3px 7px; font-size: .78rem; }
        .events-page .stat-mini-card {
            display: flex;
            align-items: center;
            gap: 0;
            min-height: 68px;
            padding: 10px 12px;
            border: 1px solid var(--card-border);
            border-left: 4px solid var(--primary-green);
            border-radius: 2px;
            background: #fff;
            color: inherit;
            text-decoration: none;
            transition: box-shadow .15s ease, transform .15s ease;
        }
        .events-page a.stat-mini-card:hover {
            color: inherit;
            box-shadow: 0 4px 12px rgba(15, 23, 42, .12);
            transform: translateY(-1px);
        }
        .events-page a.stat-mini-card:focus-visible {
            outline: 3px solid rgba(37, 99, 235, .45);
            outline-offset: 2px;
        }
        .events-page .stat-mini-icon {
            display: grid;
            place-items: center;
            width: 34px;
            height: 34px;
            flex: 0 0 auto;
            border: 1px solid var(--os-border-strong, #cbd5e1);
            border-radius: 2px;
            background: var(--os-ivory, #f1f5f3) !important;
            color: var(--primary-green) !important;
            font-size: 1rem;
        }
        .events-page .stat-mini-value { color: var(--text-dark); font-size: 1.2rem; font-weight: 800; line-height: 1; }
        .events-page .stat-mini-label { margin-top: 4px; color: var(--text-muted); font-size: .78rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .events-page .audience-badge { border-color: var(--os-border-strong, #cbd5e1) !important; background: var(--os-ivory-2, #f8fafc) !important; color: var(--os-text-soft, #334155) !important; border-radius: 2px; }

        @media (max-width: 991px) {
            .sidebar-panel { margin-left: calc(-1 * var(--sidebar-width)); }
            .sidebar-panel.show { margin-left: 0; }
            .main-workspace { margin-left: 0; }
            .dashboard-container { padding: 15px; }
            .workspace-banner { padding: 12px 15px; }
        }
    </style>
    @include('partials.dash_styles')
</head>
<body class="events-page">
<div class="container-fluid p-0">
    @include('admin.head.partials.sidebar')
    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle" type="button">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div>
                    <h4 class="fw-bold mb-0" style="font-size: 1.35rem;">Events Management</h4>
                    <small class="text-secondary fw-semibold">Office of Senior Citizens Affairs | Bansud, Oriental Mindoro</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div id="headBellWrap">
                    @include('partials.admin_notification_bell')
                </div>
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 0.9rem;">Head Administrator</span>
                    <small class="text-success fw-semibold">
                        <i class="bi bi-circle-fill me-1" style="font-size: .78rem;"></i> Online
                    </small>
                </div>
                <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm"
                     style="width: 44px; height: 44px;">
                    <i class="bi bi-person-fill fs-4"></i>
                </div>
            </div>
        </header>
        <div class="dashboard-container">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-3">
                    <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger py-2 mb-3">{{ $errors->first() }}</div>
            @endif

            <!-- Stat Summary Strip -->
            <div class="dh-stats is-three">
                <a href="{{ route('admin.head.events', ['period' => 'incoming']) }}" class="dh-stat is-dark" aria-label="Show incoming events">
                    <span>Incoming</span>
                    <strong>{{ $stats['upcoming'] }}</strong>
                    <small>Approved events scheduled ahead</small>
                </a>
                <a href="{{ route('admin.head.events', ['period' => 'today']) }}" class="dh-stat" aria-label="Show today's events">
                    <span>Today</span>
                    <strong>{{ $stats['today'] }}</strong>
                    <small>Approved events scheduled today</small>
                </a>
                <a href="{{ route('admin.head.events', ['archived' => 1]) }}" class="dh-stat" aria-label="Show archived events">
                    <span>Archived</span>
                    <strong>{{ $stats['archived'] ?? 0 }}</strong>
                    <small>Archived events</small>
                </a>
            </div>

            {{-- Auto-filter --}}
            <div class="filter-container">
                <form method="GET" action="{{ route('admin.head.events') }}" id="filterForm" data-live-filter>
                    @if($showArchived ?? false)
                        <input type="hidden" name="archived" value="1">
                    @endif
                    @if(!empty($filters['period']))
                        <input type="hidden" name="period" value="{{ $filters['period'] }}">
                    @endif
                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="filter-label">Search Title</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                <input type="text" name="title" id="filterTitle" value="{{ request('title') }}"
                                       class="form-control bg-light border-start-0 ps-0"
                                       placeholder="Event title..." autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="filter-label">Target Audience</label>
                            <select name="target_audience" class="form-select bg-light auto-filter">
                                <option value="">All Audiences</option>
                                <option value="Officers" {{ request('target_audience') == 'Officers' ? 'selected' : '' }}>Officers</option>
                                <option value="Seniors" {{ request('target_audience') == 'Seniors' ? 'selected' : '' }}>Seniors</option>
                                <option value="Panglahatan" {{ request('target_audience') == 'Panglahatan' ? 'selected' : '' }}>Panglahatan</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="filter-label">Date of Event</label>
                            <input type="date" name="date" value="{{ request('date') }}"
                                   class="form-control bg-light auto-filter">
                        </div>
                        <div class="col-md-3">
                            @if(request()->hasAny(['title','target_audience','date','period']))
                                <a href="{{ route('admin.head.events') }}" class="btn btn-outline-secondary w-100 fw-semibold">
                                    <i class="bi bi-arrow-clockwise me-1"></i> Clear
                                </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
            <div class="table-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold m-0">
                            {{ ($showArchived ?? false) ? 'Archived Events' : (($filters['period'] ?? '') === 'incoming' ? 'Incoming Events' : (($filters['period'] ?? '') === 'today' ? "Today's Events" : 'Scheduled Events')) }}
                        </h6>
                        <small class="text-muted">{{ ($showArchived ?? false) ? 'Past events' : 'Scheduled events' }}</small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a href="{{ route('admin.head.events.create') }}" class="btn btn-success btn-sm fw-bold">
                            <i class="bi bi-calendar-plus me-1"></i> Add Program / Event
                        </a>
                        <span class="text-muted small">{{ method_exists($events, 'total') ? $events->total() : count($events) }} record(s)</span>
                    </div>
                </div>
                @include('partials.reject_reason_dialog')
                @include('partials.bulk_actions', [
                        'formId' => 'bulkEventsForm',
                        'action' => route('admin.head.content.bulk_review', 'events'),
                        'noun' => 'event',
                        'hint' => 'Only items awaiting review have a checkbox.',
                        'actions' => [
                            ['name' => 'decision', 'value' => 'approve', 'label' => 'Approve all', 'icon' => 'bi-check2-all', 'class' => 'btn-success', 'confirm' => 'Approve and publish all selected events. Covered seniors will receive an email.', 'tone' => 'success'],
                            ['name' => 'decision', 'value' => 'reject', 'label' => 'Reject all', 'icon' => 'bi-x-circle', 'class' => 'btn-outline-danger', 'reason' => true],
                        ],
                    ])
                <div data-live-results>
                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width:36px;"><input type="checkbox" class="form-check-input" data-bulk-all="bulkEventsForm" aria-label="Select all awaiting review"></th>
                                <th>ID</th>
                                <th>Type</th>
                                <th>Event Title</th>
                                <th>Date</th>
                                <th>Audience</th>
                                <th>Barangay Coverage</th>
                                <th>Review Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($events as $event)
                                <tr>
                                    <td>
                                        @if($event->approval_status === 'pending' && empty($event->archived))
                                            <input type="checkbox" class="form-check-input osca-bulk-check" name="ids[]" value="{{ $event->id }}" form="bulkEventsForm" aria-label="Select: {{ $event->title }}">
                                        @endif
                                    </td>
                                    <td class="fw-bold text-secondary">#{{ $event->id }}</td>
                                    <td><span class="badge bg-info-subtle text-info-emphasis border">{{ config('portal_content.event_categories.' . ($event->category ?? ''), 'Other') }}</span></td>
                                    <td>
                                        <div class="fw-bold text-success">{{ $event->title }}</div>
                                        <small class="text-muted text-wrap d-block" style="max-width: 260px;">
                                            {{ \Illuminate\Support\Str::limit($event->description ?? '', 60) }}
                                        </small>
                                    </td>
                                    <td>
                                        <i class="bi bi-calendar3 text-muted small me-1"></i>
                                        {{ $event->date }}
                                    </td>
                                    <td>
                                        @php
                                            $audiences = array_filter(explode(',', $event->target_audience ?? ''));
                                        @endphp
                                        @forelse($audiences as $aud)
                                            @if($aud == 'Officers')
                                                <span class="badge bg-primary-subtle text-primary-emphasis border audience-badge me-1 mb-1 d-inline-block">
                                                    <i class="bi bi-person-badge-fill me-1"></i> Officers
                                                </span>
                                            @elseif($aud == 'Seniors')
                                                <span class="badge bg-info-subtle text-info-emphasis border audience-badge me-1 mb-1 d-inline-block">
                                                    <i class="bi bi-heart-fill me-1"></i> Seniors
                                                </span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary-emphasis border audience-badge me-1 mb-1 d-inline-block">
                                                    <i class="bi bi-people-fill me-1"></i> {{ $aud }}
                                                </span>
                                            @endif
                                        @empty
                                            <span class="text-muted small">&mdash;</span>
                                        @endforelse
                                    </td>
                                    <td>
                                        @php $brgyCount = $event->barangay_count ?? null; @endphp
                                        @if(!is_null($brgyCount))
                                            <span class="badge bg-success-subtle text-success-emphasis border audience-badge">
                                                <i class="bi bi-geo-alt-fill me-1"></i>
                                                {{ $brgyCount == 0 ? 'None assigned' : $brgyCount.' barangay(s)' }}
                                            </span>
                                        @else
                                            <span class="text-muted small">&mdash;</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($event->approval_status === 'pending')
                                            <span class="badge bg-warning-subtle text-warning-emphasis border">Pending review</span>
                                        @elseif($event->approval_status === 'rejected')
                                            <span class="badge bg-danger-subtle text-danger-emphasis border">Rejected</span>
                                        @else
                                            <span class="badge bg-success-subtle text-success-emphasis border">Published</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-1 flex-wrap">
                                            <a href="{{ route('admin.events.view', $event->id) }}"
                                               class="btn btn-sm btn-outline-success action-btn">
                                                <i class="bi bi-eye"></i> View
                                            </a>
                                            <a href="{{ route('admin.events.participants', $event->id) }}"
                                               class="btn btn-sm btn-outline-secondary action-btn">
                                                <i class="bi bi-people"></i> Participants
                                            </a>
                                            @if($event->approval_status === 'pending')
                                                <form method="POST" action="{{ route('admin.head.events.approve', $event->id) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success">Approve &amp; Publish</button>
                                                </form>
                                                <button type="button" class="btn btn-sm btn-outline-danger" data-reject-url="{{ route('admin.head.events.reject', $event->id) }}" data-reject-heading="Reject event" data-reject-title="{{ $event->title }}">Reject</button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-5">
                                        <i class="bi bi-calendar-x fs-1 d-block mb-2 text-secondary" style="opacity: 0.5;"></i>
                                        No events found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if(method_exists($events, 'hasPages') && $events->hasPages())
                    <div class="mt-4 d-flex justify-content-end">
                        {{ $events->links() }}
                    </div>
                @endif
                </div>
            </div>
        </div>
    </main>
</div>
<div class="modal fade preview-modal" id="eventPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-header py-2">
                <div><h5 class="modal-title fw-bold" id="eventPreviewTitle">Event</h5><small class="text-muted">Read-only details</small></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0"><iframe class="preview-frame" id="eventPreviewFrame" title="Event details"></iframe></div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Delegated, so it still works after the list is refreshed while searching.
    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href*="/admin/events/"][href$="/view"]');
        if (!link) return;
        {
            event.preventDefault();
            document.getElementById('eventPreviewFrame').src = link.href + '?embed=1';
            document.getElementById('eventPreviewTitle').textContent = link.closest('tr')?.querySelector('td:nth-child(2)')?.textContent.trim() || 'Event';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('eventPreviewModal')).show();
        }
    });

    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
    }
    document.querySelectorAll('.auto-filter').forEach(function (el) {
        el.addEventListener('change', function () {
            /* handled by osca-live-filter.js */
        });
    });
    let searchTimer = null;
    const titleInput = document.getElementById('filterTitle');
    if (titleInput) {
        titleInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                /* handled by osca-live-filter.js */
            }, 500);
        });
    }
</script>
</body>
</html>
