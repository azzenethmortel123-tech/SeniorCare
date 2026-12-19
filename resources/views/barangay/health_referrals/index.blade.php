@extends('layouts.barangay')
@section('title', 'Health Referrals')
@section('page_title', 'Health Monitoring')
@section('page_subtitle', 'Follow up the seniors referred for a check-up')

@section('content')
    @include('partials.health_tabs', ['active' => 'referrals', 'checkupsUrl' => route('barangay.health_flags'), 'referralsUrl' => route('barangay.health_referrals.index'), 'forBarangay' => true])
    <div class="alert alert-light border small mb-3"><i class="bi bi-info-circle me-1"></i> Seniors of {{ $barangayName }} who were given a check-up referral. The letter is sent to the senior to print. Print it for them if they have no account or printer, then open the history to post what happened.</div>
    @include('partials.health_referrals.list', ['indexRoute' => 'barangay.health_referrals.index', 'showRoute' => 'barangay.health_referrals.show', 'letterRoute' => 'barangay.health_referrals.letter'])
@endsection
