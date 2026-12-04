@extends('admin.health_referrals.shell')
@section('title', 'Health Referrals')
@section('heading', 'Health Referrals')
@section('subheading', 'Seniors referred for a check-up and what happened after')
@section('bar_actions')
    <a href="{{ route('admin.reports.health') }}" class="btn btn-sm btn-outline-light"><i class="bi bi-arrow-left"></i> Health Monitoring</a>
@endsection

@section('content')
    <div class="alert alert-light border small mb-3"><i class="bi bi-eye me-1"></i> View only. The Barangay posts the status and remarks, and the senior can upload their check-up summary or prescription.</div>
    @include('partials.health_referrals.list', ['indexRoute' => 'admin.health_referrals.index', 'showRoute' => 'admin.health_referrals.show'])
@endsection
