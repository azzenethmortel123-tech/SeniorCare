<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Documents - Encoder | OSCA SeniorCare</title>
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

        .metric-card h2, .metric-value {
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

        .table-card, .content-card, .filter-container {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: 16px;
        }

        .filter-container { margin-bottom: 16px; }

        .filter-label {
            font-weight: 700;
            font-size: .78rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            margin-bottom: 4px;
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
            padding: 8px 10px;
            border: 1px solid var(--os-beige, #e2e8f0);
            white-space: nowrap;
        }

        .custom-table td {
            padding: 6px 10px;
            vertical-align: middle;
            border: 1px solid var(--os-beige, #e2e8f0);
            color: var(--os-text, #1e293b);
        }

        .custom-table tbody tr:nth-child(even) { background-color: var(--os-ivory-2, #fafafa); }
        .custom-table tbody tr:hover { background-color: var(--os-ivory, #f1f5f9); }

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

        /* Report tabs (encoder reports) */
        .report-tab {
            display: inline-flex;
            align-items: center;
            padding: 8px 16px;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            background: #fff;
            color: var(--text-muted);
            font-weight: 600;
            font-size: 0.85rem;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .report-tab:hover {
            border-color: var(--primary-green);
            color: var(--primary-green);
        }
        .report-tab.active {
            background: var(--primary-green);
            border-color: var(--primary-green);
            color: #fff !important;
        }

        .btn-print {
            background: var(--primary-green);
            color: #fff;
            border: none;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 4px;
            font-size: 0.85rem;
        }
        .btn-print:hover {
            background: var(--hover-green);
            color: #fff;
        }

        /* Formal print styles */
        .print-header { display: none; }
        .print-footer { display: none; }

        .print-header .republic {
            font-size: 11pt; font-weight: 700; text-transform: uppercase;
            margin: 0 0 2px 0; letter-spacing: 0.5px;
        }
        .print-header .address { font-size: 10pt; margin: 0 0 1px 0; }
        .print-header .office {
            font-size: 12pt; font-weight: 700; margin: 4px 0 2px 0; text-transform: uppercase;
        }
        .print-header .print-title {
            text-align: center; font-size: 13pt; font-weight: 700;
            text-transform: uppercase; margin: 14px 0 6px 0; letter-spacing: 0.3px;
        }
        .print-header .print-subtitle {
            text-align: center; font-size: 10pt; margin-bottom: 8px;
        }
        .print-header .print-meta {
            display: flex; justify-content: space-between; font-size: 9pt;
            margin-top: 10px; border-top: 1px solid #999; border-bottom: 1px solid #999;
            padding: 6px 0;
        }
        .print-footer { margin-top: 40px; page-break-inside: avoid; }
        .print-footer .sig-row { display: flex; justify-content: space-between; margin-top: 20px; }
        .print-footer .sig-box { width: 40%; text-align: center; }
        .print-footer .sig-line {
            border-top: 1px solid #000; margin-top: 50px; padding-top: 6px;
            font-size: 10pt; font-weight: 600;
        }
        .print-footer .sig-role { font-size: 9pt; color: #333; margin-top: 2px; }
        .print-footer .generated-note {
            text-align: center; font-size: 8pt; color: #666; margin-top: 24px; font-style: italic;
        }

        @media print {
            body { background: #fff !important; color: #000 !important; font-size: 10pt; }
            .enc-sidebar, .sidebar-panel, .workspace-banner, .d-print-none,
            .report-tab, .btn, #sidebarToggle { display: none !important; }
            .main-workspace { margin-left: 0 !important; }
            .dashboard-container { padding: 0 !important; }
            .content-card, .table-card { border: none !important; box-shadow: none !important; padding: 0 !important; }
            .print-header { display: block !important; text-align: center; margin-bottom: 16px; border-bottom: 2px solid #000; padding-bottom: 10px; }
            .print-footer { display: block !important; }
            .custom-table th { background: var(--os-beige, #e8e8e8) !important; color: #000 !important; border: 1px solid #000 !important; font-size: 8.5pt !important; }
            .custom-table td { border: 1px solid #555 !important; color: #000 !important; font-size: 9pt !important; }
            .badge { border: 1px solid #333 !important; color: #000 !important; background: transparent !important; }
            a { text-decoration: none; color: #000; }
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
    <!-- Sidebar -->
    @include('admin.encoder.partials.sidebar')

    <!-- Main Content -->
    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div>
                    <h4 class="fw-bold mb-0" style="font-size: 1.3rem;">Upload Required Documents</h4>
                    <small class="text-secondary fw-semibold">Encoder Portal | OSCA SeniorCare</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 0.9rem;">Encoder</span>
                    <small class="fw-semibold" class="text-secondary">
                        <i class="bi bi-circle-fill me-1" style="font-size:.78rem;"></i> Online
                    </small>
                </div>
                <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm text-white"
                     style="width:42px;height:42px;background:var(--os-forest-2, #65a30d);">
                    <i class="bi bi-person-fill fs-5"></i>
                </div>
            </div>
        </header>

        <div class="dashboard-container">

            @if (session('status'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <div class="content-card">
                <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom">
                    <h6 class="fw-bold m-0">
                        <i class="bi bi-file-earmark-arrow-up-fill me-2" class="text-secondary"></i> Pending Document Uploads
                    </h6>
                    <span class="badge rounded-pill px-3 py-2" style="background:var(--os-success-soft, #ecfccb);color:var(--os-success, #3f6212);font-weight:600;">
                        {{ $seniors->count() ?? 0 }} seniors
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">ID</th>
                                <th>Senior Name</th>
                                <th>Age</th>
                                <th>Uploaded</th>
                                <th class="text-end pe-4" style="min-width: 360px;">Upload Document</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($seniors as $senior)
                                <tr>
                                    <td class="ps-4 fw-bold text-muted">#{{ $senior->id }}</td>
                                    <td>
                                        <div class="fw-bold">{{ $senior->last_name }}, {{ $senior->first_name }}</div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">{{ $senior->age }} yrs</span>
                                    </td>
                                    <td>
                                        @if($senior->documents->count())
                                            <a href="{{ route('admin.encoder.senior_management.show', $senior->id) }}#docs-tab"
                                               class="badge bg-success-subtle text-success border border-success-subtle text-decoration-none">
                                                <i class="bi bi-file-earmark-check-fill me-1"></i>{{ $senior->documents->count() }} file(s)
                                            </a>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary border">
                                                <i class="bi bi-file-earmark-x me-1"></i>None yet
                                            </span>
                                        @endif
                                    </td>
                                    <td class="pe-4">
                                        <form action="{{ route('admin.encoder.senior_management.upload.documents.submit', $senior->id) }}"
                                              method="POST"
                                              enctype="multipart/form-data"
                                              class="d-flex align-items-center justify-content-end gap-2">
                                            @csrf
                                            <select name="document_category" class="form-select form-select-sm document-category" style="max-width: 150px;" required>
                                                <option value="registration">Registration</option>
                                                <option value="photocopy">Photocopy</option>
                                                <option value="service_requirement">Service submission</option>
                                                <option value="other">Other</option>
                                            </select>
                                            <select name="doc_type" class="form-select form-select-sm" style="max-width: 140px;" required>
                                                <option value="ID Photo">ID Photo</option>
                                                <option value="Valid ID">Valid ID</option>
                                                <option value="Barangay Certificate">Brgy. Certificate</option>
                                                <option value="Medical Certificate">Medical Cert.</option>
                                                <option value="Others">Iba pa</option>
                                            </select>
                                            <select name="service_slug" class="form-select form-select-sm service-select d-none" style="max-width: 180px;">
                                                <option value="">Select service</option>
                                                @foreach(\App\Services\ServiceCatalog::all(true) as $slug => $service)
                                                    <option value="{{ $slug }}">{{ $service['title'] }}</option>
                                                @endforeach
                                            </select>
                                            <input type="file" name="document" class="form-control form-control-sm" style="max-width: 170px;" required>
                                            <button type="submit" class="btn btn-upload btn-sm">
                                                <i class="bi bi-upload me-1"></i> Upload
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        <i class="bi bi-folder-x fs-1 d-block mb-2 opacity-50"></i>
                                        No registered seniors need documents yet.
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
    document.querySelectorAll('.document-category').forEach(function (category) {
        category.addEventListener('change', function () {
            const service = this.closest('form').querySelector('.service-select');
            const required = this.value === 'service_requirement';
            service.classList.toggle('d-none', !required);
            service.required = required;
            service.disabled = !required;
            if (!required) service.value = '';
        });
    });

    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
</script>
</body>
</html>
