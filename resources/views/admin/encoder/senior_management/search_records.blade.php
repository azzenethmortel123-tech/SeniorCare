<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seniors Masterlist - Encoder | OSCA SeniorCare</title>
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
            overflow: hidden;
        }

        /* Compact status cards: one row, no empty space (the theme's cards are taller). */
        html body:not(:has(#seniorSidebar)) .row > [class*="col"] > .stat-mini-card.status-link { min-height: 0 !important; padding: 12px 16px !important; border-radius: 16px !important; }
        html body:not(:has(#seniorSidebar)) .row > [class*="col"] > .stat-mini-card.status-link .fs-3 { font-size: 1.6rem !important; }
        .stat-mini-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: 14px 16px;
            height: 100%;
        }
        .status-link { display:block; color:inherit; text-decoration:none; transition:transform .15s, box-shadow .15s; }
        .status-link:hover { color:inherit; transform:translateY(-1px); box-shadow:0 4px 12px rgba(15,23,42,.08); }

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

        .btn-primary, .btn-success {
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .btn-outline-secondary {
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .btn-print {
            background: var(--primary-green);
            color: #fff;
            border: none;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 4px;
            font-size: 0.85rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }
        .btn-print:hover {
            background: var(--hover-green);
            color: #fff;
        }

        .btn-search {
            background: var(--primary-green);
            color: #fff;
            border: none;
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.85rem;
            padding: 6px 14px;
        }
        .btn-search:hover {
            background: var(--hover-green);
            color: #fff;
        }

        .btn-view {
            background: #fff;
            border: 1px solid var(--card-border);
            color: var(--text-dark);
            border-radius: 3px;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 3px 10px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-view:hover {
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

        .alert {
            border-radius: 4px;
            font-size: 0.875rem;
        }

        .badge {
            border-radius: 3px;
            font-weight: 600;
        }

        /* Barangay filter tabs */
        .brgy-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            padding: 12px 16px;
            border-bottom: 1px solid var(--card-border);
            background: var(--os-ivory-2, #fafafa);
        }
        .brgy-tab {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            background: #fff;
            color: var(--text-muted);
            font-weight: 600;
            font-size: 0.78rem;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .brgy-tab:hover {
            border-color: var(--primary-green);
            color: var(--primary-green);
        }
        .brgy-tab.active {
            background: var(--primary-green);
            border-color: var(--primary-green);
            color: #fff !important;
        }
        .brgy-tab .badge-count {
            background: rgba(0,0,0,0.08);
            color: inherit;
            font-size: .78rem;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 10px;
        }
        .brgy-tab.active .badge-count {
            background: rgba(255,255,255,0.25);
        }

        /* Legend */
        .legend-strip {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            padding: 8px 16px;
            border-bottom: 1px solid var(--card-border);
            font-size: 0.75rem;
            color: var(--text-muted);
            font-weight: 600;
        }
        .legend-dot {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 5px;
            vertical-align: middle;
        }

        /* Table toolbar */
        .table-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 16px;
            border-bottom: 1px solid var(--card-border);
            font-size: 0.8rem;
            color: var(--text-dark);
            background: var(--os-ivory-2, #fafafa);
        }

        /* Scrollable table */
        .table-scroll-area {
            overflow-x: auto;
            overflow-y: auto;
            max-height: 60vh;
        }

        /* Sticky left columns */
        .sticky-left {
            position: sticky;
            background: #fff;
            z-index: 2;
        }
        thead .sticky-left {
            background: var(--os-ivory-2, #f8fafc);
            z-index: 3;
        }
        tbody tr:nth-child(even) .sticky-left {
            background: var(--os-ivory-2, #fafafa);
        }
        tbody tr:hover .sticky-left {
            background: var(--os-ivory, #f1f5f9);
        }
        .col-no { left: 0; min-width: 40px; }
        .col-oscaid { left: 40px; min-width: 90px; }
        .col-surname { left: 130px; min-width: 110px; box-shadow: 2px 0 4px rgba(0,0,0,0.04); }

        .col-bday { min-width: 48px; }
        .col-age { min-width: 40px; }
        .col-sex { min-width: 36px; }
        .col-barangay { min-width: 100px; }
        .col-ip { min-width: 50px; }
        .col-social { min-width: 70px; }
        .col-sss { min-width: 70px; }
        .col-remarks { min-width: 140px; }
        .col-status { min-width: 90px; }
        .col-action { min-width: 70px; }

        .section-divider {
            border-left: 2px solid var(--os-border-strong, #cbd5e1) !important;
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
                    <h5 class="fw-bold mb-0">Seniors Masterlist</h5>
                    <small class="text-secondary">Encoder Portal | OSCA SeniorCare</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('admin.encoder.senior_management.search.records.print', ['query' => request('query'), 'barangay' => $barangayTab]) }}"
                   target="_blank" class="btn-print">
                    <i class="bi bi-printer me-1"></i> Print Masterlist
                </a>
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 0.85rem;">Encoder</span>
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

            @if(request('issued') === 'check')
                <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center justify-content-between py-2 mb-3">
                    <span><i class="bi bi-calendar-check me-1"></i>Date Issued given by the senior. Open each senior, compare it with the uploaded OSCA ID, then <strong>Confirm</strong> or <strong>Correct</strong>.</span>
                    <a href="{{ route('admin.encoder.senior_management.search.records') }}" class="btn btn-sm btn-outline-secondary">Show all</a>
                </div>
            @endif
            <!-- Search Panel -->
            <div class="content-card mb-3">
                <div class="p-3">
                    <form action="{{ url('/admin/encoder/senior_management/search-records') }}" method="GET" class="row g-2 align-items-center">
                        <input type="hidden" name="barangay" value="{{ $barangayTab }}">
                        <div class="col-lg-4 col-md-12">
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0">
                                    <i class="bi bi-search text-muted"></i>
                                </span>
                                <input type="text"
                                       name="query"
                                       class="form-control border-start-0 ps-0"
                                       placeholder="Enter Name, OSCA ID, Email, or Phone Number..."
                                       value="{{ request('query') }}">
                            </div>
                        </div>
                        <div class="col-6 col-md col-lg">
                            <select name="status" class="form-select" aria-label="Status">
                                <option value="all" @selected($statusFilter === 'all')>All Statuses</option>
                                @foreach(['Pending', 'Interview', 'Rejected', 'Approved'] as $status)
                                    <option value="{{ $status }}" @selected($statusFilter === $status)>{{ $status }}</option>
                                @endforeach
                                <option value="Other" @selected($statusFilter === 'Other')>Other Statuses</option>
                            </select>
                        </div>
                        <div class="col-6 col-md col-lg">
                            <select name="gender" class="form-select" aria-label="Sex">
                                <option value="">All Sexes</option>
                                <option value="Male" @selected(request('gender') === 'Male')>Male</option>
                                <option value="Female" @selected(request('gender') === 'Female')>Female</option>
                            </select>
                        </div>
                        <div class="col-6 col-md col-lg">
                            <select name="age_group" class="form-select" aria-label="Age group">
                                <option value="">All Ages</option>
                                @foreach(['60-69', '70-79', '80-89', '90+'] as $ageGroup)
                                    <option value="{{ $ageGroup }}" @selected(request('age_group') === $ageGroup)>{{ $ageGroup }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md col-lg">
                            <select name="is_pwd" class="form-select" aria-label="PWD">
                                <option value="">PWD: All</option>
                                <option value="1" @selected(request('is_pwd') === '1')>PWD: Yes</option>
                                <option value="0" @selected(request('is_pwd') === '0')>PWD: No</option>
                            </select>
                        </div>
                        <div class="col-6 col-md col-lg">
                            <select name="social_pensioner" class="form-select" aria-label="Social pension">
                                <option value="">Soc. Pension: All</option>
                                <option value="Yes" @selected(request('social_pensioner') === 'Yes')>Soc. Pension: Yes</option>
                                <option value="No" @selected(request('social_pensioner') === 'No')>Soc. Pension: No</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-auto d-flex gap-2">
                            <button type="submit" class="btn btn-search w-100">
                                <i class="bi bi-search me-1"></i> Search
                            </button>
                            @if(request('query') || $statusFilter !== 'all' || collect(['gender', 'age_group', 'is_pwd', 'social_pensioner'])->contains(fn ($key) => request()->filled($key)))
                                <a href="{{ route('admin.encoder.senior_management.search.records', ['barangay' => $barangayTab]) }}" class="btn btn-outline-secondary" aria-label="Clear filters">
                                    <i class="bi bi-x-circle"></i>
                                </a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            <!-- Registration Status Summary (same breakdown as the head dashboard) -->
            @php
                $statusTotal = $statusCounts->sum();
                $bannerBase = request()->except(['status']);
                $statusBanners = [
                    ['label' => 'Total Seniors', 'value' => $statusTotal, 'status' => 'all', 'tone' => ''],
                    ['label' => 'Pending', 'value' => $statusCounts['Pending'] ?? 0, 'status' => 'Pending', 'tone' => 'pending'],
                    ['label' => 'For Interview', 'value' => $statusCounts['Interview'] ?? 0, 'status' => 'Interview', 'tone' => 'interview'],
                    ['label' => 'Approved', 'value' => $statusCounts['Approved'] ?? 0, 'status' => 'Approved', 'tone' => 'approved'],
                    ['label' => 'Rejected', 'value' => $statusCounts['Rejected'] ?? 0, 'status' => 'Rejected', 'tone' => 'rejected'],
                ];
            @endphp
            <div class="row g-3 mb-3">
                @foreach($statusBanners as $banner)
                    <div class="col-6 col-md-4 col-xl">
                        <a href="{{ route('admin.encoder.senior_management.search.records', array_merge($bannerBase, ['barangay' => $barangayTab, 'status' => $banner['status']])) }}" class="stat-mini-card status-link {{ $banner['tone'] }}">
                            <div class="text-muted small fw-bold text-uppercase" style="font-size: .78rem; letter-spacing:0.5px;">{{ $banner['label'] }}</div>
                            <div class="fs-3 fw-bold text-dark mt-1">{{ number_format($banner['value']) }}</div>
                        </a>
                    </div>
                @endforeach
            </div>

            <!-- Masterlist Table Card -->
            <div class="content-card">
                <div class="d-flex justify-content-between align-items-center px-3 py-3 border-bottom">
                    <h6 class="fw-bold m-0 text-dark">
                        <i class="bi bi-journal-check me-2 text-success"></i> Registered Senior Citizens
                    </h6>
                    @if(request('query'))
                        <span class="badge bg-light text-dark border">Query: "{{ request('query') }}"</span>
                    @endif
                </div>

                <!-- Barangay drop-down -->
                @php
                    $mlBarangays = [['label' => 'All barangays', 'count' => $allSeniorsCount, 'url' => route('admin.encoder.senior_management.search.records', ['barangay' => 'all', 'query' => request('query')]), 'active' => $barangayTab === 'all']];
                    foreach ($barangays as $b) {
                        $mlBarangays[] = ['label' => $b->name, 'count' => $barangayCounts[$b->id] ?? 0, 'url' => route('admin.encoder.senior_management.search.records', ['barangay' => $b->id, 'query' => request('query')]), 'active' => (string) $barangayTab === (string) $b->id];
                    }
                @endphp
                @include('partials.masterlist_barangay', ['mlBarangays' => $mlBarangays])

                <!-- Legend Strip -->
                <div class="legend-strip">
                    <span><span class="legend-dot" style="background:var(--os-danger, #ef4444);"></span>Deceased</span>
                    <span><span class="legend-dot" style="background:var(--os-amber, #f4d03f);"></span>SSS / GSIS / PVAO</span>
                    <span><span class="legend-dot" style="background:var(--os-forest-2, #225026);"></span>Social Pensioner</span>
                    <span><span class="legend-dot" style="background:var(--os-text-3, #94a3b8);"></span>Not Validated</span>
                </div>

                <div class="table-toolbar">
                    <span><i class="bi bi-list-ol me-1"></i> Total: <strong>{{ count($seniors) }}</strong> {{ count($seniors) === 1 ? 'record' : 'records' }}</span>
                    <span class="text-muted"><i class="bi bi-arrows-move me-1"></i> Scroll horizontally &amp; vertically to view full layout</span>
                </div>

                <!-- Table Wrapper -->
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
                                    <td class="section-divider col-barangay fw-semibold text-secondary">{{ $senior->barangay->name ?? '—' }}</td>
                                    <td class="col-ip">
                                        @php $ip = $senior->ip_status ?? 'No'; @endphp
                                        <span class="badge {{ $ip === 'Yes' ? 'bg-success-subtle text-success' : 'bg-light text-muted border' }}">
                                            {{ $ip }}
                                        </span>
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
                                        @php $regStatus = $senior->status ?? 'Pending'; @endphp
                                        @if($regStatus === 'Approved')
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Approved</span>
                                        @elseif($regStatus === 'Rejected')
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">Rejected</span>
                                        @elseif($regStatus === 'Interview')
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-1">Interview</span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">Pending</span>
                                        @endif
                                        @if(!$senior->active)
                                            <span class="badge bg-secondary-subtle text-secondary border d-block mt-1">Inactive</span>
                                        @endif
                                        @if(\App\Services\SeniorIdentityVerification::needsReview($senior->id_ocr_status ?? null, $senior->face_match_status ?? null))
                            <i class="bi bi-shield-exclamation ms-1" style="color:var(--os-warning, #b45309);" title="Verify the ID or face at the interview" aria-label="Verify the ID or face"></i>
                        @endif
                                    </td>
                                    <td class="col-action">
                                        <a href="{{ route('admin.encoder.senior_management.show', $senior->id) }}" class="btn-view" data-senior-view="{{ route('admin.seniors.profile', $senior->id, false) }}">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="17" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                        No senior records found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
</script>
@include('partials.senior_view_modal')
</body>
</html>
