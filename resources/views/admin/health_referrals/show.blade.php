@extends('layouts.admin_sidebar')
@section('title', 'Health Referral ' . $referral->reference_no)
@section('page_title', 'Health Referral')
@section('page_subtitle', $referral->reference_no)
@section('topbar_actions')
    <a href="{{ route('admin.health_referrals.index') }}" class="btn btn-sm btn-outline-success"><i class="bi bi-arrow-left"></i> Back to Referrals</a>
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-lg-8">
            @include('partials.health_referrals.summary')
            <h2 class="h6 fw-bold text-success mt-4 mb-3"><i class="bi bi-clock-history"></i> History</h2>
            @include('partials.health_referrals.timeline')
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-grid gap-2">
                    <a href="{{ route('admin.reports.health.letter', $referral->senior_id) }}" class="btn btn-outline-success" target="_blank" rel="noopener"><i class="bi bi-file-earmark-text"></i> Referral letter</a>
                    <a href="{{ route('admin.seniors.show', $referral->senior_id) }}" class="btn btn-outline-success"><i class="bi bi-person-vcard"></i> Senior record</a>
                    <a href="{{ route('admin.health-profile.show', $referral->senior_id) }}" class="btn btn-outline-success"><i class="bi bi-clipboard2-pulse"></i> Health profile</a>
                    <small class="text-muted mt-2"><i class="bi bi-info-circle"></i> The Barangay keeps this referral updated. You can only view it here.</small>
                </div>
            </div>
        </div>
    </div>
@endsection
