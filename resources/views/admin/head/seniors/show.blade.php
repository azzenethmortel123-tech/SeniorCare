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
            --primary-green: #225026;
            --primary-soft: #edf7ee;
            --sidebar-green: #18371b;
            --hover-green: #295b2e;
            --light-bg: #f4f6f9;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --card-border: #dfe7ec;
            --success-soft: #ecfdf5;
            --warning-soft: #fff7ed;
            --info-soft: #eff6ff;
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
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--text-dark);
        }

        .panel-card .card-body {
            padding: 10px 12px 12px;
        }

        .field-label {
            display: block;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--text-muted);
            margin-bottom: 3px;
        }

        .read-only-field {
            width: 100%;
            border: 1px solid #dfe7ec;
            background: #f8fafc;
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
            font-size: 0.73rem;
            font-weight: 700;
            background: #e2e8f0;
            color: #334155;
        }

        .soft-badge.success {
            background: var(--success-soft);
            color: #15803d;
        }

        .soft-badge.warning {
            background: var(--warning-soft);
            color: #b45309;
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
            background: #94a3b8;
        }

        .timeline-item.success::before {
            background: #22c55e;
        }

        .timeline-item.warning::before {
            background: #f59e0b;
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
            font-size: 0.72rem;
            color: var(--text-muted);
            margin-bottom: 5px;
        }

        .timeline-text {
            font-size: 0.82rem;
            color: #475569;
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
            background: #f8fafc;
            color: #334155;
            padding: 7px 9px;
            text-align: left;
            border-bottom: 1px solid var(--card-border);
            font-size: 0.72rem;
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
            font-size: 0.72rem;
            font-weight: 700;
        }

        .status-pill.approved {
            background: #dcfce7;
            color: #166534;
        }

        .status-pill.pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-pill.rejected {
            background: #fee2e2;
            color: #991b1b;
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
            background: linear-gradient(115deg, #edf7ee 0%, #ffffff 68%);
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
            font-size: 0.72rem;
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
            font-size: 0.65rem;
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
        <link rel="stylesheet" href="{{ asset('assets/css/mobile-responsive.css') }}">
        @if(session('role') === 'head_admin')
            <link rel="stylesheet" href="{{ asset('assets/css/head-admin-ui.css') }}">
        @endif
        <link rel="stylesheet" href="{{ asset('assets/css/osca-theme.css') }}?v=20261215c">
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
                    <small class="text-secondary"><i class="bi bi-circle-fill text-success me-1" style="font-size: 0.45rem;"></i> Online</small>
                </div>
                <div class="bg-secondary text-white rounded-1 d-none d-sm-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="bi bi-person-fill fs-5"></i>
                </div>
            </div>
        </header>
        @endunless
        <div class="dashboard-container">
<div class="profile-shell">
    <div class="topbar">
        <div>
            <a href="{{ route('admin.head.seniors') }}" class="btn btn-sm btn-outline-secondary mb-2 fw-semibold" data-preview-hide>
                <i class="bi bi-arrow-left"></i> Back to List
            </a>
            <h1 class="page-title">
                <i class="bi bi-person-badge-fill"></i>
                Senior Citizen Profile Details
            </h1>
            <a href="{{ route('admin.health-profile.show', $senior->id) }}" class="btn btn-sm btn-outline-success">
                <i class="bi bi-clipboard2-pulse-fill me-1"></i> Health Profile
            </a>
        </div>

        <div class="status-badge
            @if($senior->status == 'Pending') bg-warning text-dark
            @elseif($senior->status == 'Approved') bg-success text-white
            @else bg-danger text-white @endif">
            <i class="bi bi-info-circle-fill"></i> {{ $senior->status }}
        </div>
    </div>

    <div class="identity-banner">
        <div class="identity-main">
            @include('partials.senior_avatar', ['seniorId' => $senior->id, 'name' => $senior->first_name . ' ' . $senior->last_name, 'size' => 64, 'class' => 'osca-avatar-on-dark'])
            <div>
                <h2 class="identity-name">{{ $senior->last_name }}, {{ $senior->first_name }} {{ $senior->middle_name ?? '' }}</h2>
                <div class="identity-meta">
                    OSCA ID: <strong>{{ $senior->osca_id_no ?? 'Not yet assigned' }}</strong>
                    <span class="mx-1">•</span>
                    {{ $barangay->name ?? 'Barangay not specified' }}
                </div>
            </div>
        </div>
        <div class="identity-stats">
            <div class="identity-stat">
                <span class="identity-stat-value">{{ $serviceHistory->count() }}</span>
                <span class="identity-stat-label">Services</span>
            </div>
            <div class="identity-stat">
                <span class="identity-stat-value">{{ $illnesses->count() }}</span>
                <span class="identity-stat-label">Conditions</span>
            </div>
            <div class="identity-stat">
                <span class="identity-stat-value">{{ $assistances->count() }}</span>
                <span class="identity-stat-label">Assistance</span>
            </div>
        </div>
    </div>

    @include('partials.senior_philhealth', ['senior' => $senior])
    <div class="mb-4">
        @include('partials.senior_registration_details', ['senior' => $senior])
    </div>

    <div class="sub-grid mb-4">
        <div class="panel-card">
            <div class="card-header">
                <i class="bi bi-heart-pulse-fill me-2"></i> Health Information
            </div>
            <div class="card-body p-0">
                <div class="table-wrap">
                    <table class="table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Illness / Condition</th>
                                <th class="text-center" style="width:150px;">Under Treatment</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($illnesses as $illness)
                                <tr>
                                    <td class="fw-semibold">{{ $illness->illness_name }}</td>
                                    <td class="text-center">
                                        @if($illness->treatment_status == 'Oo')
                                            <span class="soft-badge success"><i class="bi bi-check-circle-fill"></i> Yes</span>
                                        @else
                                            <span class="soft-badge warning"><i class="bi bi-dash-circle"></i> No</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="text-center muted-empty py-4">No health conditions recorded.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="panel-card">
            <div class="card-header">
                <i class="bi bi-handbag-fill me-2"></i> Assistance Records
            </div>
            <div class="card-body p-0">
                <div class="table-wrap">
                    <table class="table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Assistance Type</th>
                                <th class="text-center" style="width:120px;">Gov't</th>
                                <th class="text-center" style="width:120px;">NGO</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($assistances as $assist)
                                <tr>
                                    <td class="fw-semibold">{{ $assist->assistance_type }}</td>
                                    <td class="text-center">
                                        @if($assist->received_gov)
                                            <i class="bi bi-check-circle-fill text-success fs-5"></i>
                                        @else
                                            <i class="bi bi-dash-circle text-muted fs-5"></i>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($assist->received_ngo)
                                            <i class="bi bi-check-circle-fill text-success fs-5"></i>
                                        @else
                                            <i class="bi bi-dash-circle text-muted fs-5"></i>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center muted-empty py-4">No assistance records found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="history-grid">
        <div class="panel-card">
            <div class="card-header">
                <i class="bi bi-file-earmark-image me-2"></i> Documents
                <a href="{{ route('admin.seniors.documents', $senior->id) }}" class="btn btn-sm btn-success float-end"><i class="bi bi-printer me-1"></i> Arrange &amp; print documents</a>
            </div>
            <div class="card-body">
                @if($documents->isNotEmpty())
                    <div class="table-wrap">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Document</th>
                                    <th>Uploaded</th>
                                </tr>
                            </thead>
                            <tbody>
                                {{-- An ID's front and back are one row and open together on one page. --}}
                                @foreach(\App\Services\RequirementDocuments::pairSides($documents) as $document)
                                    <tr>
                                        <td class="fw-semibold">
                                            @if($document->file_path)
                                                <a href="{{ $document->back ? route('admin.seniors.documents.view', ['id' => $senior->id, 'document' => $document->id]) : \App\Services\SeniorFiles::url($document->file_path) }}" target="_blank" rel="noopener">
                                                    {{ $document->doc_type ?? 'Uploaded document' }}
                                                </a>
                                                @if($document->back)<span class="badge text-bg-light border ms-1">Front &amp; back</span>@endif
                                            @else
                                                {{ $document->doc_type ?? 'Uploaded document' }}
                                            @endif
                                        </td>
                                        <td class="text-muted small">{{ $document->uploaded_at ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="muted-empty">No documents uploaded.</div>
                @endif
            </div>
        </div>

        <div class="panel-card">
            <div class="card-header">
                <i class="bi bi-clipboard2-check me-2"></i> Service Applications History
            </div>
            <div class="card-body">
                @if($serviceHistory->isNotEmpty())
                    <ul class="timeline">
                        @foreach($serviceHistory as $item)
                            <li class="timeline-item {{ $loop->first ? 'success' : 'info' }}">
                                <div class="timeline-title">{{ $item->service_name ?? 'Service Application' }}</div>
                                <div class="timeline-date">{{ \Carbon\Carbon::parse($item->created_at)->format('M d, Y g:i A') }}</div>
                                <div class="timeline-text">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="status-pill {{ strtolower($item->step_status ?? 'pending') }}">
                                            {{ $item->step_status ?? 'Pending' }}
                                        </span>
                                        <span>{{ $item->status ?? 'Submitted' }}</span>
                                    </div>
                                    @if(!empty($item->reject_reason))
                                        <div><strong>Reason:</strong> {{ $item->reject_reason }}</div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="muted-empty">No service applications recorded.</div>
                @endif
            </div>
        </div>

        <div class="panel-card">
            <div class="card-header">
                <i class="bi bi-clock-history me-2"></i> Account & Status History
            </div>
            <div class="card-body">
                @if($accountHistory->isNotEmpty())
                    <ul class="timeline">
                        @foreach($accountHistory as $item)
                            <li class="timeline-item {{ $item['tone'] === 'success' ? 'success' : ($item['tone'] === 'warning' ? 'warning' : 'info') }}">
                                <div class="timeline-title">{{ $item['title'] }}</div>
                                <div class="timeline-date">{{ \Carbon\Carbon::parse($item['date'])->format('M d, Y g:i A') }}</div>
                                <div class="timeline-text">{{ $item['description'] }}</div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="muted-empty">No account change history yet.</div>
                @endif
            </div>
        </div>
    </div>

    @if($senior->status == 'Pending')
        <div class="panel-card mt-4 border-warning-subtle">
            <div class="card-body d-flex align-items-center gap-3">
                <i class="bi bi-info-circle-fill text-warning fs-4"></i>
                <div>
                    <h6 class="fw-bold text-dark mb-1">Application Pending</h6>
                    <p class="text-muted small mb-0">
                        Approving, rejecting, or deactivating a senior account is done
                        in the Encoder Portal only, to avoid
                        conflicting changes. This page is for oversight and viewing only.
                    </p>
                </div>
            </div>
        </div>
    @endif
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
