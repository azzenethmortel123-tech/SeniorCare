@extends('layouts.barangay')

@section('title', 'Edit Senior Information')

@section('page_title', 'Edit Senior Information')
@section('page_subtitle', 'Every change is recorded')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-0" style="color: var(--os-forest, #123B2A);"><i class="bi bi-pencil-square me-1"></i> Edit Senior Information</h5>
        <small class="text-muted">{{ $senior->last_name }}, {{ $senior->first_name }} {{ $senior->middle_name }} · Barangay {{ data_get($senior, 'barangay.name') }}</small>
    </div>
    <a href="{{ route('barangay.seniors.show', $senior->id) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back to Profile
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-3 p-md-4">
        @include('partials.senior_info_form', [
            'action' => route('barangay.seniors.update', $senior->id),
            'cancelUrl' => route('barangay.seniors.show', $senior->id),
        ])
    </div>
</div>
@endsection
