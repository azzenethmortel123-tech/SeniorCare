@extends('admin.encoder.layout')

@section('title', 'Upload Required Documents')

@section('page_title', 'Upload Required Documents')

@section('page_subtitle', 'Attach the required documents to a record')

@section('styles')
<style>
</style>
<link rel="stylesheet" href="{{ asset('assets/css/pages/shared-2.css') }}?v=1">
<style>
    </style>
@endsection

@section('content')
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
@endsection

@section('scripts')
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
@endsection
