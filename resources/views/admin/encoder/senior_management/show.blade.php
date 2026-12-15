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

        .profile-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            overflow: hidden;
        }

        .btn-primary, .btn-success {
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.85rem;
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
            background: var(--os-ivory-2, #f8fafc);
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
            border-bottom: 1px solid var(--os-ivory, #f1f5f9);
            border-right: 1px solid var(--os-ivory, #f1f5f9);
        }
        .info-label {
            display: block;
            font-size: .78rem;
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
            background: var(--os-ivory, #f1f5f9);
            border-radius: 4px;
            color: var(--text-muted);
            font-size: 0.78rem;
            font-weight: 600;
        }

        /* Tables in tabs */
        .tab-content .table thead {
            background: var(--os-ivory-2, #f8fafc) !important;
            color: var(--os-text-soft, #334155) !important;
        }
        .tab-content .table thead th {
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            border-bottom: 1px solid var(--os-beige, #e2e8f0);
            color: var(--os-text-soft, #334155) !important;
            background: var(--os-ivory-2, #f8fafc) !important;
        }
        .tab-content .table td {
            font-size: 0.85rem;
            border-bottom: 1px solid var(--os-beige, #e2e8f0);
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
                        <i class="bi bi-circle-fill text-success me-1" style="font-size: .78rem;"></i> Online
                    </small>
                </div>
                <div class="bg-secondary text-white rounded-1 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="bi bi-person-fill fs-5"></i>
                </div>
            </div>
        </header>

        <div class="dashboard-container">

            <a href="{{ url('/admin/encoder/senior_management/search-records') }}" class="btn btn-sm btn-outline-secondary mb-3 fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> Back to Masterlist
            </a>

            @include('partials.senior_profile')

            {{-- Encoder-only: add a document to the senior's record. --}}
            <div class="sp-card mt-3" id="docs-tab">
                <div class="sp-card-title"><i class="bi bi-upload"></i> Upload a Document</div>
                <div class="sp-card-body">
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
                        <button type="submit" class="btn btn-success w-100 btn-sm">
                            <i class="bi bi-upload me-1"></i> Upload
                        </button>
                    </div>
                </form>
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
        sessionStorage.removeItem('openTab');
        const target = wantedId ? document.getElementById(wantedId) : null;
        if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
</script>
</body>
</html>
