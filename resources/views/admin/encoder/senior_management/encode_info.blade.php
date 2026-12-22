@extends('admin.encoder.layout')

@section('title', 'Encode Senior Information')

@section('page_title', 'Encode Senior Information')

@section('page_subtitle', 'Encode the details of a senior record')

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
                        <i class="bi bi-people-fill me-2" class="text-secondary"></i> Seniors Masterlist
                    </h6>
                    <span class="badge rounded-pill px-3 py-2" style="background:var(--os-success-soft, #ecfccb);color:var(--os-success, #3f6212);font-weight:600;">
                        {{ $seniors->count() ?? 0 }} records
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">ID</th>
                                <th>Full Name</th>
                                <th>Age</th>
                                <th>PWD</th>
                                <th>Barangay</th>
                                <th>Contact Details</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($seniors as $senior)
                                <tr>
                                    <td class="ps-4 fw-bold text-muted">#{{ $senior->id }}</td>
                                    <td>
                                        <div class="fw-bold">{{ $senior->last_name }}, {{ $senior->first_name }} {{ $senior->middle_name }}</div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">{{ $senior->age }} yrs</span>
                                    </td>
                                    <td><span class="badge {{ $senior->is_pwd ? 'bg-success-subtle text-success' : 'bg-light text-muted border' }}">{{ $senior->is_pwd ? 'Yes' : 'No' }}</span></td>
                                    <td>
                                        <i class="bi bi-geo-alt-fill me-1" class="text-secondary"></i>
                                        {{ $senior->barangay->name ?? 'N/A' }}
                                    </td>
                                    <td>
                                        <div class="small"><i class="bi bi-envelope me-1 text-muted"></i>{{ $senior->email ?? '—' }}</div>
                                        <div class="small"><i class="bi bi-telephone me-1 text-muted"></i>{{ $senior->phone ?? '—' }}</div>
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('admin.encoder.senior_management.edit.pending.form', $senior->id) }}" class="btn btn-edit btn-sm">
                                            <i class="bi bi-pencil-square me-1"></i> Edit
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                                        No registered seniors yet.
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
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
</script>
@endsection
