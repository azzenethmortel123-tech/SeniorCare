@extends('layouts.admin_sidebar')
@section('title', 'Health Referrals')
@section('page_title', 'Health Referrals')
@section('page_subtitle', 'Seniors referred for a check-up and what happened after')
@section('topbar_actions')
    <a href="{{ route('admin.reports.health') }}" class="btn btn-sm btn-outline-success"><i class="bi bi-arrow-left"></i> Health Monitoring</a>
@endsection

@section('content')
    <div class="alert alert-light border small mb-3"><i class="bi bi-eye me-1"></i> View only. The Barangay posts the status and remarks, and the senior can upload their check-up summary or prescription.</div>
    @include('partials.health_referrals.list', ['indexRoute' => 'admin.health_referrals.index', 'showRoute' => 'admin.health_referrals.show'])
@endsection
