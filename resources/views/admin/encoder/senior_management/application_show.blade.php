<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Review - Encoder | OSCA SeniorCare</title>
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

        .btn-primary, .btn-success {
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .btn-outline-secondary, .btn-outline-primary, .btn-outline-danger {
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
            font-size: 0.9rem;
            padding: 8px 18px;
        }
        .btn-edit:hover {
            background: var(--hover-green);
            color: #fff;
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

        .alert {
            border-radius: 4px;
            font-size: 0.875rem;
        }

        .badge {
            border-radius: 3px;
            font-weight: 600;
        }

        /* Stage Tracker */
        .stage-tracker {
            display: flex;
            align-items: flex-start;
            justify-content: center;
            gap: 0;
            margin-bottom: 24px;
            padding: 16px;
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
        }
        .stage-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1;
            position: relative;
            max-width: 180px;
        }
        .stage-step:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 18px;
            left: calc(50% + 20px);
            width: calc(100% - 40px);
            height: 2px;
            background: var(--os-beige, #e2e8f0);
        }
        .stage-step.done:not(:last-child)::after {
            background: var(--primary-green);
        }
        .stage-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: 2px solid var(--os-border-strong, #cbd5e1);
            background: #fff;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.85rem;
            z-index: 1;
            margin-bottom: 8px;
        }
        .stage-step.active .stage-circle {
            border-color: var(--primary-green);
            background: var(--primary-green);
            color: #fff;
        }
        .stage-step.done .stage-circle {
            border-color: var(--primary-green);
            background: var(--primary-green);
            color: #fff;
        }
        .stage-step.rejected .stage-circle {
            border-color: var(--os-danger, #dc2626);
            background: var(--os-danger, #dc2626);
            color: #fff;
        }
        .stage-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
            text-align: center;
            line-height: 1.3;
        }
        .stage-step.active .stage-label,
        .stage-step.done .stage-label {
            color: var(--text-dark);
        }
        .stage-step.rejected .stage-label {
            color: var(--os-danger, #dc2626);
        }

        /* Sheet cards */
        .sheet-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            overflow: hidden;
        }
        .sheet-title {
            font-weight: 700;
            font-size: 0.88rem;
            padding: 12px 16px;
            border-bottom: 1px solid var(--card-border);
            background: var(--os-ivory-2, #f8fafc);
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .sheet-title i {
            color: var(--primary-green);
        }
        .sheet-row {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 0;
            padding: 0 8px;
        }
        .sheet-field {
            padding: 10px 12px;
        }
        .sheet-label {
            display: block;
            font-size: .78rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-bottom: 2px;
        }
        .sheet-value {
            display: block;
            font-size: 0.9rem;
            color: var(--text-dark);
            font-weight: 500;
        }

        /* Document thumbs */
        .doc-thumb {
            width: 100%;
            height: 100px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid var(--card-border);
        }
        .doc-thumb-fallback {
            width: 100%;
            height: 100px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--os-ivory, #f1f5f9);
            border-radius: 4px;
            border: 1px solid var(--card-border);
            font-size: 1.5rem;
            color: var(--text-muted);
        }

        /* OSCA ID card */
        .osca-id-card {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 16px 20px;
            background: linear-gradient(135deg, var(--os-success, #3f6212) 0%, var(--os-success, #4d7c0f) 100%);
            color: #fff;
            border-radius: 4px;
        }
        .osca-id-icon {
            width: 48px;
            height: 48px;
            border-radius: 4px;
            background: rgba(255,255,255,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            flex-shrink: 0;
        }
        .osca-id-number {
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: 1px;
            font-family: monospace;
        }

        @media (max-width: 991px) {
            .main-workspace { margin-left: 0; }
            .dashboard-container { padding: 15px; }
            .workspace-banner { padding: 12px 15px; }
            .stage-tracker { flex-wrap: wrap; gap: 12px; }
            .stage-step:not(:last-child)::after { display: none; }
            .sheet-row { grid-template-columns: 1fr 1fr; }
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
                <button class="btn btn-light d-lg-none border" id="sidebarToggle"><i class="bi bi-list fs-4"></i></button>
                <div>
                    <h5 class="fw-bold mb-0">Application Review</h5>
                    <small class="text-secondary">Encoder Portal | OSCA SeniorCare</small>
                </div>
            </div>
            <a href="{{ route('admin.encoder.senior_management.update.status') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Applications
            </a>
        </header>

        <div class="dashboard-container">

            @if (session('status'))
                <div class="alert alert-success d-flex align-items-center mb-3">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('status') }}
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-warning d-flex align-items-center mb-3">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                </div>
            @endif

            @php $status = $senior->status ?? 'Pending'; @endphp

            @include('partials.senior_transfer_flag', ['senior' => $senior])
            @include('partials.senior_possible_duplicate_flag', ['senior' => $senior])
            @include('partials.senior_ip_status', ['senior' => $senior])
            @include('partials.senior_philhealth', ['senior' => $senior])

            <!-- Applicant name + status -->
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    @include('partials.senior_avatar', ['seniorId' => $senior->id, 'name' => $senior->first_name . ' ' . $senior->last_name, 'size' => 56])
                <div>
                    <h5 class="fw-bold m-0">{{ $senior->last_name }}, {{ $senior->first_name }} {{ $senior->middle_name }}</h5>
                    <small class="text-muted">Application #{{ $senior->id }} &middot; Filed {{ \Carbon\Carbon::parse($senior->created_at)->format('M d, Y') }}</small>
                </div>
                </div>
                @if($status === 'Rejected')
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 rounded-pill"><i class="bi bi-x-circle me-1"></i>Rejected</span>
                @elseif($status === 'Approved')
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill"><i class="bi bi-check-circle me-1"></i>Approved</span>
                @elseif($status === 'Interview')
                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-3 py-2 rounded-pill"><i class="bi bi-people me-1"></i>On Interview</span>
                @else
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2 rounded-pill"><i class="bi bi-clock me-1"></i>Pending Review</span>
                @endif
            </div>

            <!-- Stage Tracker -->
            <div class="stage-tracker">
                @php
                    $stage1Done = in_array($status, ['Interview', 'Approved', 'Rejected'], true);
                    $stage2Done = in_array($status, ['Approved', 'Rejected'], true);
                    $isRejected = $status === 'Rejected';
                @endphp
                <div class="stage-step {{ $stage1Done ? 'done' : 'active' }}">
                    <div class="stage-circle">
                        @if($stage1Done)<i class="bi bi-check-lg"></i>@else 1 @endif
                    </div>
                    <div class="stage-label">Review Info<br>&amp; Documents</div>
                </div>
                <div class="stage-step {{ $isRejected ? 'done' : ($stage2Done ? 'done' : ($status === 'Interview' ? 'active' : '')) }}">
                    <div class="stage-circle">
                        @if($stage2Done)<i class="bi bi-check-lg"></i>@else 2 @endif
                    </div>
                    <div class="stage-label">Interview</div>
                </div>
                <div class="stage-step {{ $isRejected ? 'rejected' : ($status === 'Approved' ? 'done' : ($status === 'Interview' ? 'active' : '')) }}">
                    <div class="stage-circle">
                        @if($status === 'Approved')<i class="bi bi-check-lg"></i>@elseif($isRejected)<i class="bi bi-x-lg"></i>@else 3 @endif
                    </div>
                    <div class="stage-label">Accept / Reject</div>
                </div>
            </div>

            <div class="d-flex justify-content-end mb-3">
                <a href="{{ route('admin.health-profile.show', $senior->id) }}" class="btn btn-outline-primary">
                    <i class="bi bi-clipboard2-pulse-fill me-1"></i> Review / Edit Health Profile
                </a>
            </div>

            <!-- Registration details: same sections as the senior registration form -->
            <div class="mb-3">
                @include('partials.senior_registration_details', ['senior' => $senior])
            </div>

            @if($senior->illnesses->count() || $senior->assistances->count())
            <div class="sheet-card mb-3">
                    <div class="sheet-title"><i class="bi bi-clipboard2-pulse-fill"></i> Karagdagang Impormasyon</div>
                    <div class="sheet-row py-2">
                        <div class="sheet-field">
                            <span class="sheet-label">Illnesses</span>
                            <span class="sheet-value">
                                @forelse($senior->illnesses as $illness)
                                    <span class="badge bg-light text-dark border me-1 mb-1">{{ $illness->illness_name }}</span>
                                @empty
                                    None
                                @endforelse
                            </span>
                        </div>
                        <div class="sheet-field">
                            <span class="sheet-label">Assistance Types</span>
                            <span class="sheet-value">
                                @forelse($senior->assistances as $assist)
                                    <span class="badge bg-light text-dark border me-1 mb-1">{{ $assist->assistance_type }}</span>
                                @empty
                                    None
                                @endforelse
                            </span>
                        </div>
                    </div>
            </div>
            @endif

            <!-- Documents -->
            <div class="sheet-card mb-3">
                <div class="sheet-title"><i class="bi bi-file-earmark-image"></i> Ipinasang Dokumento ({{ $senior->documents->count() }})</div>
                <div class="p-3">
                    @if($senior->documents->count())
                        <div class="row g-2">
                            @foreach($senior->documents as $doc)
                                @php
                                    $ext = strtolower(pathinfo($doc->file_path, PATHINFO_EXTENSION));
                                    $isImage = in_array($ext, ['jpg','jpeg','png','gif','webp']);
                                @endphp
                                <div class="col-6 col-md-3 col-lg-2">
                                    <a href="{{ \App\Services\SeniorFiles::url($doc->file_path) }}" target="_blank" class="d-block text-decoration-none">
                                        @if($isImage)
                                            <img src="{{ \App\Services\SeniorFiles::url($doc->file_path) }}" class="doc-thumb"
                                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                            <div class="doc-thumb-fallback" style="display:none;"><i class="bi bi-image-fill"></i></div>
                                        @else
                                            <div class="doc-thumb-fallback"><i class="bi bi-file-earmark-pdf-fill text-danger"></i></div>
                                        @endif
                                        <div class="small text-truncate text-dark mt-1">{{ $doc->doc_type }}</div>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-3 text-muted">
                            <i class="bi bi-file-earmark-x fs-3 d-block mb-1 opacity-50"></i>
                            No documents uploaded yet.
                        </div>
                    @endif
                </div>
            </div>

            <!-- Stage Action Panel -->
            @if(in_array($status, ['Pending', 'Interview'], true))
                <div class="alert alert-info border mb-3">
                    Barangay Admin is responsible for interviewing and validating this registration. Encoder access is limited to recording and program-related updates.
                </div>
            @endif
            @if(in_array($status, ['Approved', 'Rejected'], true))
            @if($status === 'Pending')
                <div class="card border mb-3" style="background:var(--os-ivory-2, #f8fafc); border-color: var(--card-border) !important;">
                    <div class="card-body">
                        <h6 class="fw-bold mb-2"><i class="bi bi-arrow-right-circle-fill me-2" style="color:var(--primary-green);"></i>Stage 2: Send to Interview</h6>
                        <p class="small text-muted mb-3">
                            The senior must go through an interview before being approved or rejected.
                            An application cannot go straight from Pending to Approved/Rejected.
                        </p>
                        <form action="{{ route('admin.encoder.senior_management.update.status.submit', $senior->id) }}" method="POST">
                            @csrf
                            <input type="hidden" name="status" value="Interview">
                            <button type="submit" class="btn btn-edit">
                                <i class="bi bi-people-fill me-1"></i> Send to Interview
                            </button>
                        </form>
                    </div>
                </div>
            @elseif($status === 'Interview')
                <div class="card border mb-3" style="background:var(--os-info-soft, #eff6ff); border-color: #bfdbfe !important;">
                    <div class="card-body">
                        <h6 class="fw-bold mb-2 text-primary"><i class="bi bi-clipboard2-check-fill me-2"></i>Stage 3: Interview Result</h6>
                        <p class="small text-muted mb-3">After the interview, choose the result.</p>
                        <button type="button" class="btn btn-success" data-bs-toggle="collapse" data-bs-target="#masterlistApprovalBox">
                            <i class="bi bi-check-circle-fill me-1"></i> Approve
                        </button>
                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#rejectReasonBox">
                                <i class="bi bi-x-circle-fill me-1"></i> Reject
                        </button>
                        <div class="collapse mt-3" id="masterlistApprovalBox">
                            <div class="border rounded p-3 bg-white">
                                <div class="fw-bold mb-3"><i class="bi bi-clipboard-data me-1"></i> Masterlist Information</div>
                                <form action="{{ route('admin.encoder.senior_management.update.status.submit', $senior->id) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="status" value="Approved">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold">OSCA ID No. <span class="text-muted">(automatic)</span></label>
                                            <input type="text" value="{{ 'OSCA-' . str_pad($senior->id, 6, '0', STR_PAD_LEFT) }}" class="form-control bg-light fw-bold" readonly>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-semibold">IP Status</label>
                                            <select name="ip_status" class="form-select" required>
                                                @foreach(['No', 'Yes'] as $value)
                                                    <option value="{{ $value }}" {{ old('ip_status', $senior->ip_status ?? 'No') === $value ? 'selected' : '' }}>{{ $value }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-semibold">Social Pensioner</label>
                                            <select name="social_pensioner" class="form-select" required>
                                                <option value="" @selected(old('social_pensioner', $senior->social_pensioner) === null)>Select / verify</option>
                                                <option value="No" {{ old('social_pensioner', $senior->social_pensioner) === 'No' ? 'selected' : '' }}>No</option>
                                                <option value="Yes" {{ old('social_pensioner', $senior->social_pensioner) === 'Yes' ? 'selected' : '' }}>Yes</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-semibold">SSS, GSIS, or PVAO</label>
                                            <select name="sss_gsis_pvao" class="form-select" required>
                                                <option value="" @selected(old('sss_gsis_pvao', $senior->sss_gsis_pvao) === null)>Select / verify</option>
                                                <option value="No" {{ old('sss_gsis_pvao', $senior->sss_gsis_pvao) === 'No' ? 'selected' : '' }}>No</option>
                                                <option value="Yes" {{ old('sss_gsis_pvao', $senior->sss_gsis_pvao) === 'Yes' ? 'selected' : '' }}>Yes</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-semibold d-block">PWD?</label>
                                            <div class="form-check form-switch mt-2">
                                                <input class="form-check-input" type="checkbox" name="is_pwd" value="1" {{ old('is_pwd', $senior->is_pwd) ? 'checked' : '' }}>
                                                <label class="form-check-label">Person with Disability</label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-semibold d-block">Validated?</label>
                                            <div class="form-check form-switch mt-2">
                                                <input class="form-check-input" type="checkbox" name="is_validated" value="1" {{ old('is_validated', $senior->is_validated) ? 'checked' : '' }}>
                                                <label class="form-check-label">Record validated</label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-semibold">Remarks</label>
                                            <input type="text" name="remarks" value="{{ old('remarks', $senior->remarks) }}" class="form-control">
                                        </div>
                                        <div class="col-12">
                                            <div class="alert alert-info mb-0">
                                                <strong>DSWD Social Pension assessment</strong>
                                                <div class="small">Answer based on the interview and verification. This does not automatically approve the Social Pension.</div>
                                            </div>
                                        </div>
                                        @foreach([
                                            'social_pension_frail_sickly_or_disabled' => 'Frail, sickly, o may disability?',
                                            'social_pension_no_permanent_income' => 'No permanent source of income?',
                                            'social_pension_no_regular_family_support' => 'No regular financial support from family/relatives?',
                                            'social_pension_no_other_pension' => 'No other pension from SSS/GSIS/PVAO/AFP-PNP mutual-benefit, PGMC, or a private pension provider?',
                                            'social_pension_roster_verified' => 'Included in the current official Social Pension beneficiary roster?',
                                        ] as $field => $label)
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold">{{ $label }} <span class="text-danger">*</span></label>
                                                <select name="{{ $field }}" class="form-select" required>
                                                    <option value="" @selected(old($field, $senior->{$field}) === null)>Select the verified answer</option>
                                                    <option value="1" @selected((string) old($field, $senior->{$field}) === '1')>Yes</option>
                                                    <option value="0" @selected((string) old($field, $senior->{$field}) === '0')>No</option>
                                                </select>
                                            </div>
                                        @endforeach
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-success"><i class="bi bi-check-circle-fill me-1"></i> Save Masterlist &amp; Approve</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <div class="collapse mt-3" id="rejectReasonBox">
                            <form action="{{ route('admin.encoder.senior_management.update.status.submit', $senior->id) }}" method="POST" class="row g-2">
                                @csrf
                                <input type="hidden" name="status" value="Rejected">
                                <div class="col-12 col-md-8">
                                    <input type="text" name="reject_reason" class="form-control" placeholder="Reason for rejection..." required>
                                </div>
                                <div class="col-12 col-md-4">
                                    <button type="submit" class="btn btn-danger w-100">
                                        <i class="bi bi-send-fill me-1"></i> Confirm
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @elseif($status === 'Approved')
                <div class="osca-id-card mb-3">
                    <div class="osca-id-icon"><i class="bi bi-card-checklist"></i></div>
                    <div>
                        <div class="small text-uppercase fw-bold" style="opacity:0.75; letter-spacing:0.5px;">Naaprubahan &mdash; OSCA ID Number</div>
                        <div class="osca-id-number">{{ $senior->osca_id_no ?? '—' }}</div>
                    </div>
                </div>
                <div class="alert alert-light border small mb-3">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    The application is approved. Update the Social Pension assessment here when there is a new verification. For other details, see the full profile in
                    <a href="{{ route('admin.encoder.senior_management.show', $senior->id) }}">Masterlist</a>.
                </div>
                <div class="card border mb-3">
                    <div class="card-body">
                        <h6 class="fw-bold mb-2">Update the DSWD Social Pension assessment</h6>
                        <p class="small text-muted">Eligibility is checked again at every release based on age, pension records, and answers verified by OSCA.</p>
                        <form action="{{ route('admin.encoder.senior_management.social_pension_assessment.update', $senior->id) }}" method="POST" class="row g-3">
                            @csrf
                            @foreach([
                                'social_pension_frail_sickly_or_disabled' => 'Frail, sickly, o may disability?',
                                'social_pension_no_permanent_income' => 'No permanent source of income?',
                                'social_pension_no_regular_family_support' => 'No regular financial support from family/relatives?',
                                'social_pension_no_other_pension' => 'No other pension from SSS/GSIS/PVAO/AFP-PNP mutual-benefit, PGMC, or a private pension provider?',
                                'social_pension_roster_verified' => 'Included in the current official Social Pension beneficiary roster?',
                            ] as $field => $label)
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">{{ $label }} <span class="text-danger">*</span></label>
                                    <select name="{{ $field }}" class="form-select" required>
                                        <option value="" @selected(old($field, $senior->{$field}) === null)>Select the verified answer</option>
                                        <option value="1" @selected((string) old($field, $senior->{$field}) === '1')>Yes</option>
                                        <option value="0" @selected((string) old($field, $senior->{$field}) === '0')>No</option>
                                    </select>
                                </div>
                            @endforeach
                            <div class="col-12">
                                <button type="submit" class="btn btn-outline-primary">Save verified assessment</button>
                                @if($senior->social_pension_verified_at)
                                    <span class="small text-muted ms-2">Huling beripikasyon: {{ \Carbon\Carbon::parse($senior->social_pension_verified_at)->format('M d, Y h:i A') }}</span>
                                @else
                                    <span class="small text-warning-emphasis ms-2">Not yet verified</span>
                                @endif
                            </div>
                        </form>
                    </div>
                </div>
            @elseif($status === 'Rejected')
                <div class="card border mb-3" style="background:var(--os-danger-soft, #fef2f2); border-color: #fecaca !important;">
                    <div class="card-body d-flex align-items-center gap-3">
                        <i class="bi bi-x-octagon-fill text-danger fs-3"></i>
                        <div>
                            <h6 class="fw-bold mb-1 text-danger">This Application Was Rejected</h6>
                            <p class="small text-muted mb-0">
                                Reason: <strong>{{ $senior->reject_reason ?? 'Not specified' }}</strong>.
                                To reapply, contact the Barangay Admin who handles the interview and validation.
                            </p>
                        </div>
                    </div>
                </div>
            @endif
            @endif

        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
</script>
</body>
</html>
