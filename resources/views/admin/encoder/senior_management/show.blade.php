<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Senior Profile - Encoder | OSCA SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --primary-green: #3f6212;
            --hover-green: #4d7c0f;
            --accent-lime: #a3e635;
            --light-bg: #f4f6f9;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --card-border: #cbd5e1;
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

        .profile-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            overflow: hidden;
        }

        .btn-primary, .btn-success {
            background-color: var(--primary-green) !important;
            border-color: var(--primary-green) !important;
            color: #fff !important;
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .btn-primary:hover, .btn-success:hover {
            background-color: var(--hover-green) !important;
            border-color: var(--hover-green) !important;
        }
        .btn-outline-secondary, .btn-outline-primary, .btn-outline-danger, .btn-outline-success {
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .btn-edit {
            background: var(--primary-green);
            color: #fff;
            border: none;
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .btn-edit:hover {
            background: var(--hover-green);
            color: #fff;
        }

        .form-control, .form-select {
            border-radius: 4px;
            font-size: 0.875rem;
            border-color: #cbd5e1;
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

        /* Info sections */
        .info-section-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            overflow: hidden;
        }
        .info-section-title {
            font-weight: 700;
            font-size: 0.88rem;
            padding: 12px 16px;
            border-bottom: 1px solid var(--card-border);
            background: #f8fafc;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .info-section-title i {
            color: var(--primary-green);
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 0;
        }
        .info-item {
            padding: 12px 16px;
            border-bottom: 1px solid #f1f5f9;
            border-right: 1px solid #f1f5f9;
        }
        .info-label {
            display: block;
            font-size: 0.7rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-bottom: 3px;
        }
        .info-value {
            display: block;
            font-size: 0.9rem;
            color: var(--text-dark);
        }

        /* Document cards */
        .doc-card {
            transition: border-color 0.15s ease;
        }
        .doc-card:hover {
            border-color: var(--primary-green) !important;
        }
        .doc-thumb-link {
            text-decoration: none;
            color: inherit;
        }
        .doc-thumb-img {
            border-radius: 4px;
        }
        .doc-thumb-fallback {
            height: 150px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            background: #f1f5f9;
            border-radius: 4px;
            color: var(--text-muted);
            font-size: 0.78rem;
            font-weight: 600;
        }

        /* Tables in tabs */
        .tab-content .table thead {
            background: #f8fafc !important;
            color: #334155 !important;
        }
        .tab-content .table thead th {
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            border-bottom: 1px solid #e2e8f0;
            color: #334155 !important;
            background: #f8fafc !important;
        }
        .tab-content .table td {
            font-size: 0.85rem;
            border-bottom: 1px solid #e2e8f0;
        }

        @media (max-width: 991px) {
            .main-workspace { margin-left: 0; }
            .dashboard-container { padding: 15px; }
            .workspace-banner { padding: 12px 15px; }
            .info-grid { grid-template-columns: 1fr; }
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
                    <h5 class="fw-bold mb-0">Senior Citizen Profile</h5>
                    <small class="text-secondary">Encoder Portal | OSCA SeniorCare</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 0.85rem;">Encoder</span>
                    <small class="text-secondary">
                        <i class="bi bi-circle-fill text-success me-1" style="font-size: 0.45rem;"></i> Online
                    </small>
                </div>
                <div class="bg-secondary text-white rounded-1 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="bi bi-person-fill fs-5"></i>
                </div>
            </div>
        </header>

        <div class="dashboard-container">

            @if (session('status'))
                <div class="alert alert-success d-flex align-items-center mb-3" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('status') }}
                </div>
            @endif

            <div class="profile-card mb-3">
                <!-- Profile Header -->
                <div class="d-flex justify-content-between align-items-center px-3 py-3 border-bottom flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-3">
                        @include('partials.senior_avatar', ['seniorId' => $senior->id, 'name' => $senior->first_name . ' ' . $senior->last_name, 'size' => 56])
                        <div>
                            <h5 class="fw-bold m-0 text-dark">{{ $senior->last_name }}, {{ $senior->first_name }} {{ $senior->middle_name }}</h5>
                            <small class="text-muted fw-semibold">
                                Senior ID: #{{ $senior->id }}
                                @if($senior->osca_id_no)
                                    &middot; OSCA ID: <span class="fw-bold text-dark">{{ $senior->osca_id_no }}</span>
                                @endif
                            </small>
                        </div>
                    </div>
                    <div class="text-end">
                        @php $status = $senior->status ?? 'Pending'; @endphp
                        @if($status === 'Approved')
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill">
                                <i class="bi bi-check-circle me-1"></i>Approved
                            </span>
                        @elseif($status === 'Rejected')
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 rounded-pill">
                                <i class="bi bi-x-circle me-1"></i>Rejected
                            </span>
                        @elseif($status === 'Interview')
                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-3 py-2 rounded-pill">
                                <i class="bi bi-people me-1"></i>Interview
                            </span>
                        @else
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2 rounded-pill">
                                <i class="bi bi-clock me-1"></i>Pending
                            </span>
                        @endif

                        @php $latestLog = $senior->statusLogs->first(); @endphp
                        @if($latestLog)
                            <div class="small text-muted mt-1">
                                Huling pagbabago ni:
                                <strong>{{ $latestLog->admin->display_name ?? 'Unknown' }}</strong>
                                &middot; {{ \Carbon\Carbon::parse($latestLog->created_at)->format('M d, Y g:i A') }}
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Status alerts + actions -->
                <div class="px-3 pt-3">
                    @if($status === 'Rejected')
                        <div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
                            <i class="bi bi-x-octagon-fill"></i>
                            <div class="small">Rejected. Reason: <strong>{{ $senior->reject_reason ?? 'Not specified' }}</strong></div>
                        </div>
                    @elseif($status === 'Pending' || $status === 'Interview')
                        <div class="alert alert-secondary d-flex align-items-center gap-2 mb-3">
                            <i class="bi bi-hourglass-split"></i>
                            <div class="small">
                                This application is still in process.
                                <a href="{{ route('admin.encoder.senior_management.application.show', $senior->id) }}">Open in Application Review</a>
                                para ipagpatuloy.
                            </div>
                        </div>
                    @endif

                    <div class="d-flex justify-content-end gap-2 mb-3">
                        <a href="{{ route('admin.encoder.senior_management.edit.pending.form', $senior->id) }}" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-pencil-square me-1"></i> Edit
                        </a>
                    </div>

                    @if(!$senior->active)
                        <div class="alert alert-light border small mb-3">
                            <i class="bi bi-person-x-fill me-1"></i>
                            This account is deactivated. Reason: <strong>{{ $senior->deactivation_reason ?? 'Not specified' }}</strong>
                            @if($senior->deactivated_at)
                                &middot; {{ \Carbon\Carbon::parse($senior->deactivated_at)->format('M d, Y') }}
                            @endif
                        </div>
                    @endif
                </div>

                <div class="px-3 pb-3">
                    <!-- Tabs -->
                    <ul class="nav nav-tabs mb-3" id="profileTabs" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button">
                                <i class="bi bi-person-vcard me-1"></i>Personal Info
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" id="illness-tab" data-bs-toggle="tab" data-bs-target="#illness" type="button">
                                <i class="bi bi-heart-pulse me-1"></i>Illnesses ({{ $senior->illnesses->count() ?? 0 }})
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" id="assist-tab" data-bs-toggle="tab" data-bs-target="#assist" type="button">
                                <i class="bi bi-hand-thumbs-up me-1"></i>Assistances ({{ $senior->assistances->count() ?? 0 }})
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" id="docs-tab" data-bs-toggle="tab" data-bs-target="#docs" type="button">
                                <i class="bi bi-file-earmark-image me-1"></i>Documents ({{ $senior->documents->count() ?? 0 }})
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" id="history-tab" data-bs-toggle="tab" data-bs-target="#history" type="button">
                                <i class="bi bi-clock-history me-1"></i>History ({{ $senior->statusLogs->count() ?? 0 }})
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- Personal Info -->
                        <div class="tab-pane fade show active" id="info">
                            <div class="mb-3">
                                @include('partials.senior_registration_details', ['senior' => $senior])
                            </div>

                            <div class="info-section-card mb-3">
                                <div class="info-section-title">
                                    <i class="bi bi-heart-pulse-fill"></i> Health at Emergency Contact
                                </div>
                                <div class="info-grid">
                                    <div class="info-item"><span class="info-label">Blood Type</span><span class="info-value">{{ $senior->healthProfile->blood_type ?? 'N/A' }}</span></div>
                                    <div class="info-item"><span class="info-label">Maintenance Medicines</span><span class="info-value">{{ $senior->healthProfile->maintenance_medicines ?? 'N/A' }}</span></div>
                                    <div class="info-item"><span class="info-label">Emergency Contact Name</span><span class="info-value">{{ $senior->healthProfile->emergency_contact_name ?? 'N/A' }}</span></div>
                                    <div class="info-item"><span class="info-label">Relationship</span><span class="info-value">{{ $senior->healthProfile->emergency_contact_relationship ?? 'N/A' }}</span></div>
                                    <div class="info-item"><span class="info-label">Emergency Contact Number</span><span class="info-value">{{ $senior->healthProfile->emergency_contact_phone ?? 'N/A' }}</span></div>
                                    <div class="info-item"><span class="info-label">Health Profile Verified</span><span class="info-value">{{ $senior->healthProfile?->verified_at ? $senior->healthProfile->verified_at->format('M d, Y g:i A') : 'Not yet verified' }}</span></div>
                                </div>
                            </div>

                            <div class="info-section-card mb-3">
                                <div class="info-section-title">
                                    <i class="bi bi-clipboard-check-fill"></i> OSCA Registration at Account Status
                                </div>
                                <div class="info-grid">
                                    <div class="info-item"><span class="info-label">Account Claim Status</span><span class="info-value">{{ $senior->account_claim_status ?? 'N/A' }}</span></div>
                                    <div class="info-item"><span class="info-label">Validated</span><span class="info-value">{{ $senior->is_validated === null ? 'N/A' : ($senior->is_validated ? 'Yes' : 'No') }}</span></div>
                                    <div class="info-item"><span class="info-label">Deceased</span><span class="info-value">{{ $senior->is_deceased === null ? 'N/A' : ($senior->is_deceased ? 'Yes' : 'No') }}</span></div>
                                    <div class="info-item"><span class="info-label">Active Account</span><span class="info-value">{{ $senior->active === null ? 'N/A' : ($senior->active ? 'Yes' : 'No') }}</span></div>
                                    <div class="info-item"><span class="info-label">Remarks</span><span class="info-value">{{ $senior->remarks ?? 'N/A' }}</span></div>
                                    <div class="info-item"><span class="info-label">Rejection Reason</span><span class="info-value">{{ $senior->reject_reason ?? 'N/A' }}</span></div>
                                    <div class="info-item"><span class="info-label">Deactivation Reason</span><span class="info-value">{{ $senior->deactivation_reason ?? 'N/A' }}</span></div>
                                    <div class="info-item"><span class="info-label">Interview Date</span><span class="info-value">{{ $senior->interview_at?->format('M d, Y g:i A') ?? 'N/A' }}</span></div>
                                    <div class="info-item"><span class="info-label">Nagrehistro</span><span class="info-value">{{ $senior->registered_by_type ?? 'N/A' }}{{ $senior->registered_by_id ? ' (#' . $senior->registered_by_id . ')' : '' }}</span></div>
                                    <div class="info-item"><span class="info-label">Certified</span><span class="info-value">{{ $senior->info_certified === null ? 'N/A' : ($senior->info_certified ? 'Yes' : 'No') }}</span></div>
                                    <div class="info-item"><span class="info-label">Certification Date</span><span class="info-value">{{ $senior->certified_at?->format('M d, Y') ?? 'N/A' }}</span></div>
                                    <div class="info-item"><span class="info-label">Registration Date</span><span class="info-value">{{ $senior->created_at?->format('M d, Y g:i A') ?? 'N/A' }}</span></div>
                                    <div class="info-item"><span class="info-label">Huling Update</span><span class="info-value">{{ $senior->updated_at?->format('M d, Y g:i A') ?? 'N/A' }}</span></div>
                                </div>
                            </div>
                        </div>

                        <!-- Illnesses -->
                        <div class="tab-pane fade" id="illness">
                            @if($senior->illnesses && $senior->illnesses->count())
                                <div class="table-responsive border rounded">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th class="py-2">Illness Name</th>
                                                <th class="py-2">Treatment Status</th>
                                                <th class="py-2">Created At</th>
                                                <th class="py-2">Updated At</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($senior->illnesses as $illness)
                                                <tr>
                                                    <td class="fw-bold"><i class="bi bi-activity text-danger me-2"></i>{{ $illness->illness_name }}</td>
                                                    <td><span class="badge bg-info-subtle text-info-emphasis border">{{ $illness->treatment_status }}</span></td>
                                                    <td class="small text-muted">{{ $illness->created_at }}</td>
                                                    <td class="small text-muted">{{ $illness->updated_at }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="text-center py-5 text-muted border rounded bg-light">
                                    <i class="bi bi-heartbreak fs-1 d-block mb-2 opacity-50"></i>
                                    No illnesses recorded for this senior citizen.
                                </div>
                            @endif
                        </div>

                        <!-- Assistances -->
                        <div class="tab-pane fade" id="assist">
                            @if($senior->assistances && $senior->assistances->count())
                                <div class="table-responsive border rounded">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th class="py-2">Assistance Type</th>
                                                <th class="py-2 text-center">Gov Received</th>
                                                <th class="py-2 text-center">NGO Received</th>
                                                <th class="py-2 text-center">Gov Needed</th>
                                                <th class="py-2 text-center">NGO Needed</th>
                                                <th class="py-2">Created At</th>
                                                <th class="py-2">Updated At</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($senior->assistances as $assist)
                                                <tr>
                                                    <td class="fw-bold"><i class="bi bi-hand-thumbs-up text-success me-2"></i>{{ $assist->assistance_type }}</td>
                                                    <td class="text-center">
                                                        {!! $assist->received_gov ? '<span class="badge bg-success-subtle text-success">Yes</span>' : '<span class="badge bg-light text-muted border">No</span>' !!}
                                                    </td>
                                                    <td class="text-center">
                                                        {!! $assist->received_ngo ? '<span class="badge bg-success-subtle text-success">Yes</span>' : '<span class="badge bg-light text-muted border">No</span>' !!}
                                                    </td>
                                                    <td class="text-center">
                                                        {!! $assist->needed_gov ? '<span class="badge bg-warning-subtle text-warning-emphasis">Yes</span>' : '<span class="badge bg-light text-muted border">No</span>' !!}
                                                    </td>
                                                    <td class="text-center">
                                                        {!! $assist->needed_ngo ? '<span class="badge bg-warning-subtle text-warning-emphasis">Yes</span>' : '<span class="badge bg-light text-muted border">No</span>' !!}
                                                    </td>
                                                    <td class="small text-muted">{{ $assist->created_at }}</td>
                                                    <td class="small text-muted">{{ $assist->updated_at }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="text-center py-5 text-muted border rounded bg-light">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                                    No assistance records found for this senior citizen.
                                </div>
                            @endif
                        </div>

                        <!-- Documents -->
                        <div class="tab-pane fade" id="docs">
                            <div class="p-3 mb-3 rounded border" style="background:#f8fafc;">
                                <form action="{{ route('admin.encoder.senior_management.upload.documents.submit', $senior->id) }}"
                                      method="POST" enctype="multipart/form-data"
                                      class="row g-2 align-items-end">
                                    @csrf
                                    <div class="col-12 col-md-3">
                                        <label class="small fw-bold text-muted d-block mb-1">Category</label>
                                        <select name="document_category" class="form-select form-select-sm document-category" required>
                                            <option value="registration">Registration</option>
                                            <option value="photocopy">Photocopy</option>
                                            <option value="service_requirement">Service submission</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label class="small fw-bold text-muted d-block mb-1">Document Type</label>
                                        <select name="doc_type" class="form-select form-select-sm" required>
                                            <option value="ID Photo">ID Photo</option>
                                            <option value="Valid ID">Valid ID</option>
                                            <option value="Barangay Certificate">Brgy. Certificate</option>
                                            <option value="Medical Certificate">Medical Cert.</option>
                                            <option value="Others">Iba pa</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label class="small fw-bold text-muted d-block mb-1">Submitted for Service</label>
                                        <select name="service_slug" class="form-select form-select-sm service-select" disabled>
                                            <option value="">Not service-related</option>
                                            @foreach(\App\Services\ServiceCatalog::all(true) as $slug => $service)
                                                <option value="{{ $slug }}">{{ $service['title'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label class="small fw-bold text-muted d-block mb-1">Choose File</label>
                                        <input type="file" name="document" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <button type="submit" class="btn btn-edit w-100 btn-sm">
                                            <i class="bi bi-upload me-1"></i> Upload
                                        </button>
                                    </div>
                                </form>
                            </div>

                            <div class="d-flex justify-content-end mb-3">
                                <a href="{{ route('admin.seniors.documents', $senior->id) }}" class="btn btn-sm btn-success"><i class="bi bi-printer me-1"></i> Arrange &amp; print documents</a>
                            </div>
                            @if($senior->documents && $senior->documents->count())
                                <div class="row g-3">
                                    {{-- An ID's front and back are one card and open together on one page. --}}
                                    @foreach(\App\Services\RequirementDocuments::pairSides($senior->documents) as $doc)
                                        <div class="col-6 col-md-4 col-lg-3">
                                            <div class="border rounded p-2 h-100 d-flex flex-column doc-card bg-white">
                                                @php
                                                    $ext = strtolower(pathinfo($doc->file_path, PATHINFO_EXTENSION));
                                                    $isImage = in_array($ext, ['jpg','jpeg','png','gif','webp']);
                                                @endphp
                                                <a href="{{ $doc->back ? route('admin.seniors.documents.view', ['id' => $senior->id, 'document' => $doc->id]) : \App\Services\SeniorFiles::url($doc->file_path) }}" target="_blank" rel="noopener" class="d-block mb-2 doc-thumb-link">
                                                    @if($isImage)
                                                        <img src="{{ \App\Services\SeniorFiles::url($doc->file_path) }}"
                                                             class="img-fluid doc-thumb-img"
                                                             style="height:150px;width:100%;object-fit:cover;"
                                                             alt="{{ $doc->doc_type }}"
                                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                        <div class="doc-thumb-fallback" style="display:none;">
                                                            <i class="bi bi-image-fill fs-1 text-secondary"></i>
                                                            <span>Preview could not be loaded</span>
                                                        </div>
                                                    @else
                                                        <div class="doc-thumb-fallback">
                                                            <i class="bi bi-file-earmark-pdf-fill fs-1 text-danger"></i>
                                                            <span>Open PDF</span>
                                                        </div>
                                                    @endif
                                                </a>
                                                <div class="small fw-bold text-truncate">{{ $doc->doc_type }}</div>
                                                @if($doc->back)<div class="small text-success fw-semibold"><i class="bi bi-layers"></i> Front &amp; back</div>@endif
                                                <div class="small text-primary">{{ $doc->document_category ? str_replace('_', ' ', ucfirst($doc->document_category)) : 'Legacy document' }}</div>
                                                @if($doc->service_name)
                                                    <div class="small text-muted text-truncate">Service: {{ $doc->service_name }}</div>
                                                @endif
                                                <div class="small text-muted">
                                                    {{ $doc->uploaded_at ? \Carbon\Carbon::parse($doc->uploaded_at)->format('M d, Y') : '—' }}
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-center py-5 text-muted border rounded bg-light">
                                    <i class="bi bi-file-earmark-x fs-1 d-block mb-2 opacity-50"></i>
                                    No documents uploaded for this senior yet.
                                </div>
                            @endif
                        </div>

                        <!-- History -->
                        <div class="tab-pane fade" id="history">
                            @if($senior->statusLogs && $senior->statusLogs->count())
                                <div class="table-responsive border rounded">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th class="py-2">Pagbabago</th>
                                                <th class="py-2">Reason</th>
                                                <th class="py-2">Done by</th>
                                                <th class="py-2">Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($senior->statusLogs as $log)
                                                <tr>
                                                    <td class="fw-bold">
                                                        {{ $log->old_status ?? 'New Registration' }}
                                                        <i class="bi bi-arrow-right mx-1 text-muted"></i>
                                                        {{ $log->new_status }}
                                                    </td>
                                                    <td>{{ $log->reason ?? '—' }}</td>
                                                    <td>{{ $log->admin->display_name ?? 'Unknown' }}</td>
                                                    <td class="small text-muted">{{ \Carbon\Carbon::parse($log->created_at)->format('M d, Y g:i A') }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="text-center py-5 text-muted border rounded bg-light">
                                    <i class="bi bi-clock-history fs-1 d-block mb-2 opacity-50"></i>
                                    No status changes recorded yet.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="d-flex justify-content-start align-items-center px-3 py-3 border-top bg-light">
                    <a href="{{ url('/admin/encoder/senior_management/search-records') }}" class="btn btn-outline-secondary btn-sm px-3">
                        <i class="bi bi-arrow-left me-1"></i> Back to Masterlist
                    </a>
                </div>
            </div>
        </div>
    </main>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.querySelectorAll('.document-category').forEach(function (category) {
        category.addEventListener('change', function () {
            const service = this.closest('form').querySelector('.service-select');
            const required = this.value === 'service_requirement';
            service.required = required;
            service.disabled = !required;
            if (!required) service.value = '';
        });
    });

    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));

    document.addEventListener('DOMContentLoaded', function () {
        const wantedId = sessionStorage.getItem('openTab') || window.location.hash.replace('#', '');
        if (wantedId) {
            const trigger = document.getElementById(wantedId);
            if (trigger) {
                new bootstrap.Tab(trigger).show();
            }
            sessionStorage.removeItem('openTab');
        }
    });
</script>
</body>
</html>
