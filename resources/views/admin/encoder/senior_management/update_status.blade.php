<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Applications Management - Encoder | OSCA SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --primary-green: var(--os-success, #3f6212);
            --hover-green: var(--os-success, #4d7c0f);
            --accent-lime: var(--os-amber, #a3e635);
            --light-bg: var(--os-ivory, #f4f6f9);
            --text-dark: var(--os-text, #0f172a);
            --text-muted: var(--os-text-2, #64748b);
            --card-border: var(--os-border-strong, #cbd5e1);
            --sidebar-width: 260px;
        }

        body {
            background-color: var(--light-bg);
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text-dark);
            overflow-x: hidden;
            font-size: 0.9rem;
        }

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

        .table-card, .content-card, .filter-container {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: 0;
            overflow: hidden;
        }

        .stat-mini-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: 14px 16px;
            height: 100%;
        }
        .status-card-link { display:block; color:inherit; text-decoration:none; transition:transform .15s, box-shadow .15s; }
        .status-card-link:hover { color:inherit; transform:translateY(-1px); box-shadow:0 4px 12px rgba(15,23,42,.08); }

        .custom-table {
            font-size: 0.8rem;
            border-collapse: collapse;
            width: 100%;
            margin: 0;
        }

        .custom-table th {
            background-color: var(--os-ivory-2, #f8fafc);
            color: var(--os-text-soft, #334155);
            font-size: .78rem;
            text-transform: uppercase;
            font-weight: 700;
            padding: 8px 8px;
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

        .col-no { min-width: 40px; }
        .col-oscaid { min-width: 90px; }
        .col-surname { min-width: 110px; }
        .col-bday { min-width: 48px; }
        .col-age { min-width: 40px; }
        .col-sex { min-width: 36px; }
        .col-barangay { min-width: 100px; }
        .col-ip { min-width: 50px; }
        .col-social { min-width: 70px; }
        .col-sss { min-width: 70px; }
        .col-remarks { min-width: 140px; }
        .col-status { min-width: 90px; }
        .col-action { min-width: 150px; }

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

        .btn-search {
            background: var(--primary-green);
            color: #fff;
            border: none;
            border-radius: 4px;
            padding: 4px 12px;
            font-weight: 600;
        }
        .btn-search:hover {
            background: var(--hover-green);
            color: #fff;
        }

        .btn-action-view {
            background: #fff;
            border: 1px solid var(--card-border);
            color: var(--text-dark);
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 5px 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            transition: border-color 0.15s ease, color 0.15s ease;
        }
        .btn-action-view:hover {
            border-color: var(--primary-green);
            color: var(--primary-green);
        }

        .form-control, .form-select {
            border-radius: 4px;
            font-size: 0.875rem;
            border-color: var(--os-border-strong, #cbd5e1);
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 0.2rem rgba(63, 98, 18, 0.15);
        }

        .nav-tabs {
            border-bottom: 2px solid var(--card-border);
        }
        .nav-tabs .nav-link {
            border: none;
            border-radius: 0;
            color: var(--text-muted);
            font-weight: 600;
            font-size: 0.88rem;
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
            .main-workspace { margin-left: 0; }
            .dashboard-container { padding: 15px; }
            .workspace-banner { padding: 12px 15px; }
        }

        @include('admin.encoder.partials.sidebar-styles')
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
                    <h5 class="fw-bold mb-0 text-dark">Senior Applications</h5>
                    <small class="text-muted">Encoder Portal | OSCA SeniorCare System</small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 0.85rem;">
                        {{ session('admin_name') ?? 'Data Encoder' }}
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

            @if (session('status'))
                <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <!-- Status Count Cards -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <a href="#tab-pending" data-bs-toggle="tab" class="stat-mini-card status-card-link" style="border-left: 4px solid var(--os-warning, #d97706);">
                        <div class="text-muted small fw-bold text-uppercase" style="font-size: .78rem; letter-spacing:0.5px;">Pending</div>
                        <div class="fs-3 fw-bold text-dark mt-1">{{ $counts['Pending'] ?? 0 }}</div>
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="#tab-interview" data-bs-toggle="tab" class="stat-mini-card status-card-link" style="border-left: 4px solid #0284c7;">
                        <div class="text-muted small fw-bold text-uppercase" style="font-size: .78rem; letter-spacing:0.5px;">Interview</div>
                        <div class="fs-3 fw-bold text-dark mt-1">{{ $counts['Interview'] ?? 0 }}</div>
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="#tab-rejected" data-bs-toggle="tab" class="stat-mini-card status-card-link" style="border-left: 4px solid var(--os-danger, #dc2626);">
                        <div class="text-muted small fw-bold text-uppercase" style="font-size: .78rem; letter-spacing:0.5px;">Rejected</div>
                        <div class="fs-3 fw-bold text-dark mt-1">{{ $counts['Rejected'] ?? 0 }}</div>
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="#tab-approved" data-bs-toggle="tab" class="stat-mini-card status-card-link" style="border-left: 4px solid var(--os-success, #16a34a);">
                        <div class="text-muted small fw-bold text-uppercase" style="font-size: .78rem; letter-spacing:0.5px;">Approved</div>
                        <div class="fs-3 fw-bold text-dark mt-1">{{ $counts['Approved'] ?? 0 }}</div>
                    </a>
                </div>
            </div>

            <!-- Applications Master List -->
            <div class="content-card">
                <div class="d-flex justify-content-between align-items-center px-3 py-3 border-bottom flex-wrap gap-3">
                    <h6 class="fw-bold m-0 text-dark">
                        <i class="bi bi-journal-text me-2 text-primary"></i> Registration Records
                    </h6>
                    <form method="GET" action="{{ route('admin.encoder.senior_management.update.status') }}" class="d-flex gap-2" style="max-width:320px; width:100%;">
                        <input type="text" name="q" value="{{ $query ?? '' }}" placeholder="Search name, email, or contact..."
                               class="form-control form-control-sm">
                        <button type="submit" class="btn btn-search"><i class="bi bi-search"></i></button>
                    </form>
                </div>

                <ul class="nav nav-tabs px-3 pt-2" id="appTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-pending" type="button">
                            Pending <span class="badge bg-warning-subtle text-warning-emphasis border ms-1 rounded-pill">{{ $counts['Pending'] ?? 0 }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-interview" type="button">
                            Interview <span class="badge bg-info-subtle text-info-emphasis border ms-1 rounded-pill">{{ $counts['Interview'] ?? 0 }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-rejected" type="button">
                            Rejected <span class="badge bg-danger-subtle text-danger-emphasis border ms-1 rounded-pill">{{ $counts['Rejected'] ?? 0 }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-approved" type="button">
                            Approved <span class="badge bg-success-subtle text-success-emphasis border ms-1 rounded-pill">{{ $counts['Approved'] ?? 0 }}</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    @foreach(['Pending' => 'tab-pending', 'Interview' => 'tab-interview', 'Rejected' => 'tab-rejected', 'Approved' => 'tab-approved'] as $statusKey => $tabId)
                        <div class="tab-pane fade {{ $statusKey === 'Pending' ? 'show active' : '' }}" id="{{ $tabId }}">
                            <div class="table-scroll-area">
                                <table class="table custom-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th rowspan="2" class="col-no">No.</th>
                                            <th rowspan="2" class="col-oscaid">OSCA ID</th>
                                            <th rowspan="2" class="col-surname text-start">Surname</th>
                                            <th rowspan="2" class="text-start">First Name</th>
                                            <th rowspan="2" class="text-start">Middle Name</th>
                                            <th colspan="3">Birthdate</th>
                                            <th rowspan="2" class="col-age">Age</th>
                                            <th rowspan="2" class="col-sex">Sex</th>
                                            <th rowspan="2" class="col-pwd">PWD</th>
                                            <th rowspan="2" class="col-barangay">Barangay</th>
                                            <th rowspan="2" class="col-ip" title="Indigenous Person">IP</th>
                                            <th rowspan="2" class="col-social">Soc. Pension</th>
                                            <th rowspan="2" class="col-sss" title="SSS, GSIS, or PVAO">Pension OS</th>
                                            <th rowspan="2" class="col-remarks text-start">Remarks</th>
                                            <th rowspan="2" class="col-status">Status</th>
                                            <th rowspan="2" class="col-action">Action</th>
                                        </tr>
                                        <tr>
                                            <th class="col-bday">Month</th>
                                            <th class="col-bday">Day</th>
                                            <th class="col-bday">Year</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($grouped[$statusKey] ?? [] as $i => $senior)
                                            @php $bd = $senior->birthdate ? \Carbon\Carbon::parse($senior->birthdate) : null; @endphp
                                            <tr>
                                                <td class="col-no text-muted fw-semibold">{{ $i + 1 }}</td>
                                                <td class="col-oscaid fw-bold text-dark">{{ $senior->osca_id_no ?? '—' }}</td>
                                                <td class="col-surname text-start fw-bold text-dark">{{ $senior->last_name }}</td>
                                                <td class="text-start">{{ $senior->first_name }}</td>
                                                <td class="text-start">{{ $senior->middle_name ?? '—' }}</td>
                                                <td class="col-bday">{{ $bd?->format('M') ?: '—' }}</td>
                                                <td class="col-bday">{{ $bd?->format('d') ?: '—' }}</td>
                                                <td class="col-bday">{{ $bd?->format('Y') ?: '—' }}</td>
                                                <td class="col-age fw-semibold">{{ $senior->age ?? '—' }}</td>
                                                <td class="col-sex">{{ $senior->gender === 'Babae' ? 'F' : ($senior->gender === 'Lalaki' ? 'M' : ($senior->gender ?? '—')) }}</td>
                                                <td class="col-pwd"><span class="badge {{ $senior->is_pwd ? 'bg-success-subtle text-success' : 'bg-light text-muted border' }}">{{ $senior->is_pwd ? 'Yes' : 'No' }}</span></td>
                                                <td class="col-barangay fw-semibold text-secondary">{{ $senior->barangay->name ?? '—' }}</td>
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
                                                    @if($statusKey === 'Rejected' && $senior->reject_reason)
                                                        <span class="small text-danger fw-semibold d-block text-truncate" style="max-width: 180px;">{{ $senior->reject_reason }}</span>
                                                    @endif
                                                    @if($senior->is_deceased)
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle mt-1">Deceased</span>
                                                    @endif
                                                    @if(!$senior->is_validated)
                                                        <span class="badge bg-light text-muted border mt-1">Not Validated</span>
                                                    @endif
                                                </td>
                                                <td class="col-status">
                                                    @if($statusKey === 'Approved')
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Approved</span>
                                                    @elseif($statusKey === 'Rejected')
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">Rejected</span>
                                                    @elseif($statusKey === 'Interview')
                                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-1">Interview</span>
                                                    @else
                                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">Pending</span>
                                                    @endif
                                                </td>
                                                <td class="col-action">
                                                    <div class="d-flex gap-2 justify-content-center flex-wrap">
                                                        @if($statusKey === 'Rejected')
                                                            <form action="{{ route('admin.encoder.senior_management.update.status.submit', $senior->id) }}" method="POST"
                                                                  data-confirm="Move the application back to Pending?">
                                                                @csrf
                                                                <input type="hidden" name="status" value="Pending">
                                                                <button type="submit" class="btn btn-sm btn-warning fw-semibold">
                                                                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reapply
                                                                </button>
                                                            </form>
                                                        @endif
                                                        <a href="{{ route('admin.encoder.senior_management.application.show', $senior->id) }}" class="btn-action-view">
                                                            <i class="bi bi-eye me-1"></i> View
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="17" class="text-center py-5 text-muted">
                                                    <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                                                    No {{ strtolower($statusKey) }} applications available.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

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
@include('partials.confirm-modal')
</body>
</html>
