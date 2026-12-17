@extends('layouts.barangay')
@section('title', 'Health Referrals')
@section('page_title', 'Health Monitoring')
@section('page_subtitle', 'Follow up the seniors referred for a check-up')

@section('content')
    @include('partials.health_tabs', ['active' => 'referrals', 'checkupsUrl' => route('barangay.health_flags'), 'referralsUrl' => route('barangay.health_referrals.index'), 'forBarangay' => true])
    <div class="alert alert-light border small mb-3"><i class="bi bi-info-circle me-1"></i> When the OSCA Head gives a senior of {{ $barangayName }} a check-up referral, it appears here. Open the history to post what happened: status, remarks, the check-up summary or the prescription.</div>
    @include('partials.health_referrals.list', ['indexRoute' => 'barangay.health_referrals.index', 'showRoute' => 'barangay.health_referrals.show'])
@endsection
