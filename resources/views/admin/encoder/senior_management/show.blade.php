@extends('admin.encoder.layout')

@section('title', 'Senior Citizen Profile')

@section('page_title', 'Senior Citizen Profile')

@section('page_subtitle', 'Senior record, documents and history')

@section('styles')
<style>
</style>
<link rel="stylesheet" href="{{ asset('assets/css/pages/shared-7.css') }}?v=1">
<style>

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
    </style>
@endsection

{{-- Apply for a service or an open incentive for this senior (useful when the senior has no online account). --}}
@if(($senior->status ?? null) === 'Approved' && ($senior->active ?? 1) && empty($senior->is_deceased))
    @section('page_actions')
        <a href="{{ route('admin.encoder.seniors.apply', $senior->id) }}" class="btn btn-success btn-sm"><i class="bi bi-clipboard2-plus"></i> Apply for this senior</a>
    @endsection
@endif

@section('content')
<a href="{{ url('/admin/encoder/senior_management/search-records') }}" class="btn btn-sm btn-outline-secondary mb-3 fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> Back to Masterlist
            </a>

            @include('partials.senior_profile')

            @include('partials.senior_document_upload', ['uploadAction' => route('admin.encoder.senior_management.upload.documents.submit', $senior->id)])
@endsection

@section('scripts')
<script>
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
@endsection
