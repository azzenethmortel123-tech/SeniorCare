@extends('admin.encoder.layout')

@section('title', 'Edit Senior Information')

@section('page_title', 'Edit Senior Information')

@section('page_subtitle', 'Correct the details of a pending record')

@section('styles')
<style>
</style>
<link rel="stylesheet" href="{{ asset('assets/css/pages/shared-2.css') }}?v=1">
<style>
    </style>
@endsection

@section('content')
@if (session('status'))
                <div class="alert alert-success d-flex align-items-center mb-3" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('status') }}
                </div>
            @endif

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="mb-0"><i class="bi bi-pencil-square text-warning"></i> Edit Senior Information</h3>
                <a href="{{ route('admin.encoder.senior_management.show', $senior->id) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left"></i> Back to Profile
                </a>
            </div>

            <div class="content-card">
            @include('partials.senior_info_form', [
                'action' => route('admin.encoder.senior_management.edit.pending.submit', $senior->id),
                'cancelUrl' => route('admin.encoder.senior_management.show', $senior->id),
                'barangays' => $barangays,
            ])
            </div>
@endsection

@section('scripts')
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
</script>
@endsection
