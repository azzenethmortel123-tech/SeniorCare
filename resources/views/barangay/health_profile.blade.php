@extends('layouts.barangay')

@section('title', 'Health Profile')
@section('page_title', 'Health Profile')
@section('page_subtitle', $senior->first_name . ' ' . $senior->last_name)

@push('styles')
<style>
        .profile-card { background: #fff; border: 1px solid #dbe4dd; border-radius: 10px; padding: 22px; margin-bottom: 18px; box-shadow: 0 5px 18px rgba(15, 23, 42, .04); }
        .profile-card h2 { font-size: 1.08rem; color: var(--os-forest-2, #225026); font-weight: 700; margin-bottom: 16px; }
        .illness-row { display: grid; grid-template-columns: minmax(220px, 1.3fr) minmax(145px, .7fr) minmax(260px, 1.4fr); gap: 14px; align-items: center; border-bottom: 1px solid var(--os-forest-soft, #edf1ee); padding: 12px 0; }
        .illness-row:last-child { border-bottom: 0; }
        .illness-note { color: var(--os-text-2, #64748b); font-size: .82rem; }
        .illness-note[data-level="yes"] { color: var(--os-danger, #b91c1c); }
        .illness-note[data-level="review"] { color: var(--os-warning-ink, #92400e); }
        .required-mark { color: var(--os-danger, #dc2626); }
        .form-label { font-weight: 600; }
        .assistance-table th, .assistance-table td { vertical-align: middle; text-align: center; }
        .assistance-table th:first-child, .assistance-table td:first-child { text-align: left; }
        .section-note { color: var(--os-text-2, #64748b); font-size: .9rem; }
        @media (max-width: 680px) {
            .illness-row { grid-template-columns: 1fr; gap: 8px; }
            .assistance-table { min-width: 700px; }
        }
</style>
@endpush

@section('content')
<a href="{{ route('barangay.seniors.show', $senior->id) }}" class="btn btn-sm btn-outline-secondary mb-3">
    <i class="bi bi-arrow-left me-1"></i> Back to Profile
</a>
<div style="max-width: 1100px;">
    @include('health.partials.health_profile_content')
</div>
@endsection
