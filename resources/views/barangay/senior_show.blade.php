@extends('layouts.barangay')

@section('title', 'Senior Profile')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <a href="{{ route('barangay.seniors') }}" class="btn btn-sm btn-outline-secondary mb-2">
            <i class="bi bi-arrow-left me-1"></i> Back to Masterlist
        </a>
        <div class="d-flex align-items-center gap-3">
        @include('partials.senior_avatar', ['seniorId' => $senior->id, 'name' => $senior->first_name . ' ' . $senior->last_name, 'size' => 56])
        <div>
        <h5 class="fw-bold mb-0" style="color: var(--osca-green-dark, #123015);">{{ $senior->last_name }}, {{ $senior->first_name }} {{ $senior->middle_name }}</h5>
        <small class="text-muted">Impormasyong inilagay noong registration · Barangay {{ $barangayName }}</small>
        </div>
        </div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
    <a href="{{ route('barangay.seniors.print', $senior->id) }}" class="btn btn-sm btn-outline-success">
        <i class="bi bi-file-earmark-text me-1"></i> Print registration form
    </a>
    <a href="{{ route('admin.seniors.documents', $senior->id) }}" class="btn btn-sm btn-success"><i class="bi bi-printer me-1"></i> Arrange &amp; print documents</a>
    <span class="badge fs-6 {{ match ($senior->status) {
        'Approved' => 'text-bg-success',
        'Rejected' => 'text-bg-danger',
        'Interview' => 'text-bg-info',
        default => 'text-bg-warning',
    } }}">{{ $senior->status ?? 'Pending' }}</span>
    </div>
</div>

@include('partials.senior_transfer_flag', ['senior' => $senior])
@include('partials.senior_possible_duplicate_flag', ['senior' => $senior])
@include('partials.senior_ip_status', ['senior' => $senior, 'showActions' => false])
@include('partials.senior_philhealth', ['senior' => $senior])
@include('partials.senior_registration_details', ['senior' => $senior])
@endsection
