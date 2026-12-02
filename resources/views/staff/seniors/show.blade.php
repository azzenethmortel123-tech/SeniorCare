@extends('layouts.staff')

@section('title', 'Senior Record')
@section('page_title', 'Senior Record')

@section('content')
<style>
    .rec-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px 18px; margin: 0; }
    .rec-grid div { padding: 8px 0; border-bottom: 1px solid #e2e8f0; }
    .rec-grid dt { color: #64748b; font-size: .74rem; font-weight: 700; text-transform: uppercase; }
    .rec-grid dd { margin: 2px 0 0; font-weight: 600; }
    .rec-locked { padding: 12px 14px; border: 1px dashed #cbd5e1; border-radius: 4px; color: #64748b; font-size: .88rem; }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">{{ $senior->last_name }}, {{ $senior->first_name }} {{ $senior->middle_name }}</h4>
        <small class="text-muted">View only · OSCA ID {{ $senior->osca_id_no ?: 'not issued yet' }}</small>
    </div>
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('staff.seniors') }}" class="btn btn-sm btn-outline-secondary" style="width:auto;"><i class="bi bi-arrow-left"></i> Back</a>
</div>

@php
    $yesNo = fn ($value) => match (strtolower((string) $value)) { 'yes', 'oo', '1' => 'Yes', 'no', 'hindi', '0' => 'No', default => '—' };
    $age = $senior->birthdate ? \Carbon\Carbon::parse($senior->birthdate)->age : $senior->age;
@endphp

<div class="content-card mb-3">
    <h5 class="fw-bold mb-2">Personal</h5>
    <dl class="rec-grid">
        <div><dt>Status</dt><dd>{{ $senior->status }}{{ ($senior->registration_type ?? null) === 'transfer' ? ' · Transfer from ' . ($senior->transferred_from ?: 'another town') : '' }}</dd></div>
        <div><dt>Birthdate</dt><dd>{{ $senior->birthdate ? \Carbon\Carbon::parse($senior->birthdate)->format('F d, Y') : '—' }} ({{ $age ?? '—' }} yrs)</dd></div>
        <div><dt>Sex</dt><dd>{{ $senior->gender ?: '—' }}</dd></div>
        <div><dt>Civil status</dt><dd>{{ $senior->civil_status ?: '—' }}</dd></div>
        <div><dt>Barangay</dt><dd>{{ $senior->barangay_name ?: '—' }}{{ $senior->sitio_name ? ' · ' . $senior->sitio_name : '' }}</dd></div>
        <div><dt>Address</dt><dd>{{ $senior->address_line ?? null ?: '—' }}</dd></div>
        <div><dt>Phone</dt><dd>{{ $senior->phone ?: '—' }}</dd></div>
        <div><dt>Email</dt><dd>{{ $senior->email ?: '—' }}</dd></div>
    </dl>
</div>

<div class="content-card mb-3">
    <h5 class="fw-bold mb-2">Benefits and status</h5>
    <dl class="rec-grid">
        <div><dt>Indigenous People</dt><dd>{{ $yesNo($senior->ip_status ?? null) }}{{ ($senior->ip_status ?? null) === 'Yes' ? (!empty($senior->ip_verified_at) ? ' · verified' : ' · not verified') : '' }}</dd></div>
        <div><dt>PWD</dt><dd>{{ $yesNo($senior->is_pwd ?? null) }}</dd></div>
        <div><dt>Receives a pension</dt><dd>{{ $yesNo($senior->receives_pension ?? null) }}</dd></div>
        <div><dt>Social pensioner</dt><dd>{{ $yesNo($senior->social_pensioner ?? null) }}</dd></div>
        <div><dt>SSS / GSIS / PVAO</dt><dd>{{ $yesNo($senior->sss_gsis_pvao ?? null) }}</dd></div>
        <div><dt>Mobility</dt><dd>{{ $senior->mobility_status ?? null ?: '—' }}</dd></div>
    </dl>
</div>

<div class="content-card mb-3">
    <h5 class="fw-bold mb-2">Health</h5>
    @if($canHealth)
        @if($illnesses->isEmpty())
            <p class="text-muted mb-0">{{ ($senior->has_illnesses ?? null) === 'No' ? 'No illness recorded.' : 'No illness information yet.' }}</p>
        @else
            <ul class="mb-0">
                @foreach($illnesses as $illness)
                    <li>{{ $illness->illness_name }} · {{ ($illness->treatment_status ?? null) === 'Oo' ? 'Being treated' : 'Not treated' }}</li>
                @endforeach
            </ul>
        @endif
    @else
        <div class="rec-locked"><i class="bi bi-lock me-1"></i> Health information is hidden. The Head Admin can allow it for this account.</div>
    @endif
</div>

<div class="content-card mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h5 class="fw-bold mb-0">Documents</h5>
        @if($canDocuments)<a href="{{ route('admin.seniors.documents', $senior->id) }}" class="btn btn-sm btn-success"><i class="bi bi-printer me-1"></i> Arrange &amp; print documents</a>@endif
    </div>
    @if($canDocuments)
        @forelse($documents as $document)
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <span>{{ $document->doc_type ?? 'Document' }}</span>
                @if(!empty($document->file_path))
                    <a href="{{ \App\Services\SeniorFiles::url($document->file_path) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" style="width:auto;"><i class="bi bi-file-earmark"></i> Open</a>
                @endif
            </div>
        @empty
            <p class="text-muted mb-0">No documents uploaded.</p>
        @endforelse
    @else
        <div class="rec-locked"><i class="bi bi-lock me-1"></i> Documents are hidden. The Head Admin can allow them for this account.</div>
    @endif
</div>

<div class="content-card">
    <h5 class="fw-bold mb-2">Applications</h5>
    @forelse($applications as $application)
        <div class="d-flex flex-wrap justify-content-between gap-2 py-2 border-bottom">
            <span>{{ $application->service_name }}</span>
            <span class="text-muted small">{{ $application->step_status }} · {{ \Carbon\Carbon::parse($application->applied_at)->format('M d, Y') }}</span>
        </div>
    @empty
        <p class="text-muted mb-0">No applications.</p>
    @endforelse
</div>
@endsection
