<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Event - SeniorCare</title>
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
    </style>
</head>
<body>
<div class="container-fluid p-0">
    <!-- Sidebar -->
    @include('admin.head.partials.sidebar')
    <!-- Main Workspace -->
    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div>
                    <h4 class="fw-bold mb-0" style="font-size: 1.35rem;">Create New Event</h4>
                    <small class="text-secondary fw-semibold">Office of Senior Citizens Affairs | Bansud, Oriental Mindoro</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 0.9rem;">Head Administrator</span>
                    <small class="text-success fw-semibold"><i class="bi bi-circle-fill me-1" style="font-size: .78rem;"></i> Online</small>
                </div>
                <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px;">
                    <i class="bi bi-person-fill fs-4"></i>
                </div>
            </div>
        </header>
        <div class="dashboard-container">
            <div class="content-card">
                <div class="d-flex align-items-center gap-2 mb-4">
                    <i class="bi bi-calendar-plus-fill text-success fs-4"></i>
                    <h5 class="fw-bold mb-0">Event Details</h5>
                </div>
                <form method="POST" action="{{ route('admin.head.events.store') }}">
                    @csrf
                    <div class="mb-4">
                        <label class="form-label" for="eventCategory">Event Type <span class="text-danger">*</span></label>
                        <select id="eventCategory" name="category" class="form-select" required>
                            <option value="">-- Select event type --</option>
                            @foreach(config('portal_content.event_categories') as $key => $label)
                                <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Event Title</label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. Barangay 1 General Assembly 2026" required value="{{ old('title') }}">
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Scheduled Date</label>
                        <input type="date" name="date" class="form-control" min="{{ today()->addDay()->toDateString() }}" required value="{{ old('date') }}">
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Description / Details</label>
                        <textarea name="description" class="form-control" rows="4" placeholder="Write the details, location, or important reminders about the event..." required>{{ old('description') }}</textarea>
                    </div>

                    <!-- Target Audience Checklist (multi-select) -->
                    <div class="mb-4">
                        <label class="form-label">Target Audience <span class="text-danger">*</span></label>
                        <small class="d-block text-muted mb-2" style="font-size: 0.82rem;">You can choose more than one (e.g. Seniors only, or Officers and Seniors together).</small>
                        <div class="check-group d-flex flex-wrap gap-2">
                            @php $oldAudience = old('target_audience', []); @endphp
                            <label class="check-pill flex-fill">
                                <input type="checkbox" class="form-check-input m-0" name="target_audience[]" value="Officers"
                                    {{ in_array('Officers', $oldAudience) ? 'checked' : '' }}>
                                <span><i class="bi bi-person-badge-fill me-1 text-primary"></i>Officers</span>
                            </label>
                            <label class="check-pill flex-fill">
                                <input type="checkbox" class="form-check-input m-0" name="target_audience[]" value="Seniors"
                                    {{ in_array('Seniors', $oldAudience) ? 'checked' : '' }}>
                                <span><i class="bi bi-heart-fill me-1 text-info"></i>Seniors</span>
                            </label>
                            <label class="check-pill flex-fill">
                                <input type="checkbox" class="form-check-input m-0" name="target_audience[]" value="Panglahatan"
                                    {{ in_array('Panglahatan', $oldAudience) ? 'checked' : '' }}>
                                <span><i class="bi bi-people-fill me-1 text-secondary"></i>All barangays</span>
                            </label>
                        </div>
                    </div>

                    <!-- Barangay Coverage Checklist -->
                    <div class="mb-4">
                        <label class="form-label">Barangay Coverage <span class="text-danger">*</span></label>
                        <small class="d-block text-muted mb-2" style="font-size: 0.82rem;">Choose which barangay(s) this event covers. Seniors in the chosen barangays are registered as participants automatically.</small>

                        <div class="barangay-scroll">
                            <div class="barangay-toolbar">
                                <span class="text-muted small fw-semibold">{{ $barangays->count() }} barangay(s) available</span>
                                <div class="d-flex gap-3">
                                    <button type="button" id="selectAllBrgy">Select All</button>
                                    <button type="button" id="clearAllBrgy">Clear All</button>
                                </div>
                            </div>
                            <div class="row g-2">
                                @php $oldBrgy = old('barangay_ids', []); @endphp
                                @foreach($barangays as $b)
                                    <div class="col-md-6">
                                        <label class="check-pill">
                                            <input type="checkbox" class="form-check-input m-0 brgy-check" name="barangay_ids[]" value="{{ $b->id }}"
                                                {{ in_array($b->id, $oldBrgy) ? 'checked' : '' }}>
                                            <span>{{ $b->name }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-end gap-2 pt-3 border-top">
                        <a href="{{ route('admin.head.events') }}" class="btn btn-light border fw-semibold px-4">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-success fw-bold px-4" style="background-color: var(--primary-green); border: none;">
                            <i class="bi bi-save-fill me-1"></i> Save Event
                        </button>
                    </div>
                </form>
            </div>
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
    document.getElementById('selectAllBrgy')?.addEventListener('click', () => {
        document.querySelectorAll('.brgy-check').forEach(cb => cb.checked = true);
    });
    document.getElementById('clearAllBrgy')?.addEventListener('click', () => {
        document.querySelectorAll('.brgy-check').forEach(cb => cb.checked = false);
    });
</script>
</body>
</html>
