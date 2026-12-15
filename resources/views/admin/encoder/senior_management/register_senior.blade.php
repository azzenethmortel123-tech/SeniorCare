<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Senior - Encoder | OSCA SeniorCare</title>
    <link rel="icon" type="image/png" href="{{ osca_logo() }}">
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

        .dashboard-container { max-width: 1280px; }
        .form-card { padding: 14px; margin-bottom: 12px; }
        .form-card .row.g-3 { --bs-gutter-x: 0.85rem; --bs-gutter-y: 0.65rem; }
        .form-card .row.g-3.mb-3 { margin-bottom: 0.65rem !important; }
        .section-title { margin-bottom: 10px; padding-bottom: 8px; }
        .table-responsive { max-height: 420px; overflow-y: auto; }

        .table-card, .content-card, .filter-container, .form-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: 16px;
            margin-bottom: 16px;
        }

        .section-title {
            font-weight: 700;
            font-size: 0.95rem;
            color: var(--text-dark);
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--card-border);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .section-title i {
            color: var(--primary-green);
            font-size: 1.1rem;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.82rem;
            color: var(--text-dark);
            margin-bottom: 4px;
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

        .btn-primary, .btn-success, .btn-save {
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.9rem;
            padding: 10px 20px;
        }
        .btn-primary:hover, .btn-success:hover, .btn-save:hover {
        }
        .btn-outline-secondary, .btn-outline-primary {
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .alert {
            border-radius: 4px;
            font-size: 0.875rem;
        }

        .badge {
            border-radius: 3px;
            font-weight: 600;
        }

        /* Illness table rows */
        .disabled-row {
            opacity: 0.55;
            background: var(--os-ivory-2, #f8fafc);
        }
        .disabled-row:not(.disabled-row) {
            opacity: 1;
        }

        table.table-bordered th {
            background: var(--os-ivory-2, #f8fafc);
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            color: var(--os-text-soft, #334155);
            padding: 8px 10px;
        }
        table.table-bordered td {
            padding: 8px 10px;
            font-size: 0.85rem;
            vertical-align: middle;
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
                    <h5 class="fw-bold mb-0">Register New Senior</h5>
                    <small class="text-secondary">Encoder Portal | OSCA SeniorCare</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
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

            @if (session('status'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(!$registrationType)
                @include('partials.admin_registration_choice', [
                    'chooseRoute' => 'admin.encoder.senior_management.register',
                    'bulkImportUrl' => route('admin.encoder.senior_management.bulk.import'),
                ])
            @else
                @include('partials.senior_registration_form', [
                    'formAction' => route('admin.encoder.senior_management.register.submit'),
                    'formId' => 'encRegForm',
                    'barangays' => $barangays,
                    'cancelUrl' => route('admin.encoder.senior_management.search.records'),
                    'registrationType' => $registrationType,
                    'chooseUrl' => route('admin.encoder.senior_management.register'),
                ])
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
