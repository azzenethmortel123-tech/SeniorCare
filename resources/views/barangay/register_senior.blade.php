@extends('layouts.barangay')
@section('title', 'Register Senior')
@section('page_title', 'Register Senior')
@section('page_subtitle', 'Barangay ' . ($lockedBarangayName ?? $barangayName ?? ''))


@section('page_actions')
    <a href="{{ route('barangay.seniors') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back
    </a>
@endsection

@section('content')

@if(!$registrationType)
    @include('partials.admin_registration_choice', ['chooseRoute' => 'barangay.seniors.register'])
@else
    @include('partials.senior_registration_form', [
        'formAction' => route('barangay.seniors.register.submit'),
        'formId' => 'brgyRegForm',
        'lockedBarangayName' => $lockedBarangayName ?? $barangayName ?? '—',
        'lockedSitioZones' => $sitioZonesForLocked,
        'cancelUrl' => route('barangay.seniors'),
        'registrationType' => $registrationType,
        'chooseUrl' => route('barangay.seniors.register'),
    ])
@endif
@endsection
