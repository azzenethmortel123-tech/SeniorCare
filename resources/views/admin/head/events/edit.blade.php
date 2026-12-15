<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Event - OSCA</title>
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

        @media (max-width: 991px) {
            .sidebar-panel { margin-left: calc(-1 * var(--sidebar-width)); }
            .sidebar-panel.show { margin-left: 0; }
            .main-workspace { margin-left: 0; }
            .dashboard-container { padding: 15px; }
            .workspace-banner { padding: 12px 15px; }
        }

        @if(request('embed'))
            body { background: #fff; }
            .sidebar-panel, .workspace-banner { display: none !important; }
            .main-workspace { margin-left: 0; min-height: 0; }
            .workspace-container { padding: 0 !important; }
            .form-card { display: none !important; }
            .event-preview { display: block !important; }
            .float-chat-btn, .float-chat-window { display: none !important; }
        @endif

        .event-preview { display: none; }
        .event-preview-hero {
            border-left: 5px solid var(--primary-green);
            padding: 13px 16px;
            background: #f3f8f1;
        }
        .event-preview-title { margin: 2px 0 0; color: var(--primary-green); font-size: 1.15rem; font-weight: 800; }
        .event-preview-kicker { color: var(--text-muted); font-size: .78rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        .event-preview-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); border: 1px solid var(--card-border); border-top: 0; }
        .event-preview-meta { padding: 9px 12px; background: #fff; border-right: 1px solid var(--card-border); }
        .event-preview-meta:last-child { border-right: 0; }
        .event-preview-label { display: block; color: var(--text-muted); font-size: .78rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; }
        .event-preview-value { display: block; margin-top: 2px; color: var(--text-dark); font-size: .82rem; font-weight: 700; }
        .event-preview-section { margin-top: 8px; border: 1px solid var(--card-border); background: #fff; }
        .event-preview-section-title { padding: 7px 10px; border-bottom: 1px solid var(--card-border); background: var(--os-ivory-2, #f8fafc); color: var(--text-dark); font-size: .76rem; font-weight: 800; }
        .event-preview-section-body { padding: 9px 10px; color: var(--os-text-soft, #475569); font-size: .82rem; line-height: 1.45; }
        .event-preview-tag { display: inline-block; margin: 1px 3px 1px 0; padding: 3px 6px; border: 1px solid var(--os-border-strong, #cbd5e1); background: var(--os-ivory-2, #f8fafc); color: var(--os-text-soft, #334155); font-size: .78rem; font-weight: 700; }
        .event-preview-coverage { display: flex; flex-wrap: wrap; gap: 5px; }
        @media (max-width: 600px) { .event-preview-grid { grid-template-columns: 1fr; } .event-preview-meta { border-right: 0; border-bottom: 1px solid var(--card-border); } }
    </style>
</head>
<body>
<div class="container-fluid p-0">
    <!-- Elegant Left Sidebar Panel -->
    @include('admin.head.partials.sidebar')
    <!-- Main Content Workspace Panel -->
    <div class="main-workspace">
        <div class="workspace-banner">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div>
                    <h3><i class="bi bi-eye text-success me-2"></i>View Event Details</h3>
                    <small class="text-secondary fw-semibold">Office of the Senior Citizens Affair | Bansud, Oriental Mindoro</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 text-secondary fw-bold" style="font-size: 0.9rem;">
                <i class="bi bi-person-circle fs-5 text-success"></i> Head Administrator
            </div>
        </div>
        <div class="workspace-container">
            @if(request('embed'))
                @php
                    $previewAudiences = array_filter(array_map('trim', explode(',', $event->target_audience ?? '')));
                @endphp
                <div class="event-preview">
                    <div class="event-preview-hero">
                        <span class="event-preview-kicker">Event Details</span>
                        <h1 class="event-preview-title">{{ $event->title }}</h1>
                    </div>
                    <div class="event-preview-grid">
                        <div class="event-preview-meta">
                            <span class="event-preview-label">Event Type</span>
                            <span class="event-preview-value">{{ config('portal_content.event_categories.' . ($event->category ?? ''), 'Other') }}</span>
                        </div>
                        <div class="event-preview-meta">
                            <span class="event-preview-label">Scheduled Date</span>
                            <span class="event-preview-value"><i class="bi bi-calendar3 text-success me-1"></i>{{ \Carbon\Carbon::parse($event->date)->format('M d, Y') }}</span>
                        </div>
                        <div class="event-preview-meta">
                            <span class="event-preview-label">Audience</span>
                            <span class="event-preview-value">{{ count($previewAudiences) }} group(s)</span>
                        </div>
                        <div class="event-preview-meta">
                            <span class="event-preview-label">Barangay Coverage</span>
                            <span class="event-preview-value">{{ count($assignedIds ?? []) }} barangay(s)</span>
                        </div>
                    </div>
                    <div class="event-preview-section">
                        <div class="event-preview-section-title"><i class="bi bi-card-text me-1 text-success"></i> Description</div>
                        <div class="event-preview-section-body">{{ $event->description ?: 'No description provided.' }}</div>
                    </div>
                    <div class="event-preview-section">
                        <div class="event-preview-section-title"><i class="bi bi-people me-1 text-success"></i> Target Audience</div>
                        <div class="event-preview-section-body">
                            @forelse($previewAudiences as $audience)
                                <span class="event-preview-tag">{{ $audience }}</span>
                            @empty
                                <span class="text-muted">No audience specified.</span>
                            @endforelse
                        </div>
                    </div>
                    <div class="event-preview-section">
                        <div class="event-preview-section-title"><i class="bi bi-geo-alt me-1 text-success"></i> Barangay Coverage</div>
                        <div class="event-preview-section-body event-preview-coverage">
                            @forelse($barangays->whereIn('id', $assignedIds ?? []) as $barangay)
                                <span class="event-preview-tag">{{ $barangay->name }}</span>
                            @empty
                                <span class="text-muted">No barangay coverage assigned.</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endif
            <!-- Centralized Form Entry Block -->
            <div class="card form-card">
                <div class="card-body p-4 p-md-5">
                    <div>
                        <div class="mb-4">
                        <label class="form-label">Event Type</label>
                        <input type="text" value="{{ config('portal_content.event_categories.' . ($event->category ?? ''), 'Other') }}" class="form-control bg-light" readonly>
                    </div>
                    <div class="mb-4">
                            <label class="form-label">Event Title</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-type"></i></span>
                                <input type="text" value="{{ old('title', $event->title) }}" class="form-control bg-light border-start-0 ps-0" readonly>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Scheduled Date</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-calendar-event"></i></span>
                                <input type="date" value="{{ old('date', $event->date) }}" class="form-control bg-light border-start-0 ps-0" readonly>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Description / Details</label>
                            <textarea class="form-control bg-light" rows="4" readonly>{{ old('description', $event->description) }}</textarea>
                        </div>

                        <!-- Target Audience Checklist (multi-select) -->
                        @php
                            $currentAudience = old('target_audience', explode(',', $event->target_audience ?? ''));
                        @endphp
                        <div class="mb-4">
                            <label class="form-label">Target Audience</label>
                            <small class="d-block text-muted mb-2" style="font-size: 0.82rem; text-transform:none; letter-spacing:normal; font-weight:500;">You can choose more than one.</small>
                            <div class="d-flex flex-wrap gap-2">
                                <label class="check-pill flex-fill">
                                    <input type="checkbox" class="form-check-input m-0" value="Officers" disabled
                                        {{ in_array('Officers', $currentAudience) ? 'checked' : '' }}>
                                    <span><i class="bi bi-person-badge-fill me-1 text-primary"></i>Officers</span>
                                </label>
                                <label class="check-pill flex-fill">
                                    <input type="checkbox" class="form-check-input m-0" value="Seniors" disabled
                                        {{ in_array('Seniors', $currentAudience) ? 'checked' : '' }}>
                                    <span><i class="bi bi-heart-fill me-1 text-info"></i>Seniors</span>
                                </label>
                                <label class="check-pill flex-fill">
                                    <input type="checkbox" class="form-check-input m-0" value="Panglahatan" disabled
                                        {{ in_array('Panglahatan', $currentAudience) ? 'checked' : '' }}>
                                    <span><i class="bi bi-people-fill me-1 text-secondary"></i>All barangays</span>
                                </label>
                            </div>
                        </div>

                        <!-- Barangay Coverage Checklist -->
                        <div class="mb-4">
                            <label class="form-label">Barangay Coverage</label>
                            <small class="d-block text-muted mb-2" style="font-size: 0.82rem; text-transform:none; letter-spacing:normal; font-weight:500;">Choose which barangay(s) this event covers.</small>

                            <div class="barangay-scroll">
                                <div class="barangay-toolbar">
                                    <span class="text-muted small fw-semibold">{{ $barangays->count() }} barangay(s) covered</span>
                                </div>
                                <div class="row g-2">
                                    @php $currentBrgy = old('barangay_ids', $assignedIds ?? []); @endphp
                                    @foreach($barangays as $b)
                                        <div class="col-md-6">
                                            <label class="check-pill">
                                                <input type="checkbox" class="form-check-input m-0 brgy-check" value="{{ $b->id }}" disabled
                                                    {{ in_array($b->id, $currentBrgy) ? 'checked' : '' }}>
                                                <span>{{ $b->name }}</span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-end gap-2 pt-2">
                            <a href="{{ route('admin.head.events') }}" class="btn btn-light border fw-semibold px-4 py-2" style="border-radius: 4px;">
                                <i class="bi bi-arrow-left me-1"></i> Back to Events
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));

    document.getElementById('selectAllBrgy')?.addEventListener('click', () => {
        document.querySelectorAll('.brgy-check').forEach(cb => cb.checked = true);
    });
    document.getElementById('clearAllBrgy')?.addEventListener('click', () => {
        document.querySelectorAll('.brgy-check').forEach(cb => cb.checked = false);
    });
</script>
</body>
</html>
