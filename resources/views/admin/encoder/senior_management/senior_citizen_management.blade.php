@extends('admin.encoder.layout')

@section('title', 'Senior Citizen Management')

@section('page_title', 'Senior Citizen Management')

@section('page_subtitle', 'Choose an action to register and manage senior records')

@section('styles')
<style>
</style>
<link rel="stylesheet" href="{{ asset('assets/css/pages/shared-2.css') }}?v=1">
<style>
    </style>
@endsection

@section('content')
@include('partials.dash_styles')
<div class="dh-action-grid">
    <a href="{{ route('admin.encoder.senior_management.register') }}" class="dh-action">
        <span class="dh-action-icon"><i class="bi bi-person-plus-fill"></i></span>
        <strong>Register New Senior</strong>
        <small>Register a new senior citizen profile</small>
    </a>
    <a href="{{ route('admin.encoder.senior_management.upload.documents') }}" class="dh-action">
        <span class="dh-action-icon"><i class="bi bi-cloud-arrow-up-fill"></i></span>
        <strong>Upload Required Documents</strong>
        <small>Upload required documents/IDs</small>
    </a>
    <a href="{{ route('admin.encoder.senior_management.encode.info') }}" class="dh-action">
        <span class="dh-action-icon"><i class="bi bi-pencil-fill"></i></span>
        <strong>Edit Pending Records</strong>
        <small>Fix data that is not yet approved</small>
    </a>
    <a href="{{ route('admin.encoder.senior_management.search.records') }}" class="dh-action">
        <span class="dh-action-icon"><i class="bi bi-search"></i></span>
        <strong>Seniors Masterlist</strong>
        <small>View and search all registered seniors</small>
    </a>
</div>
@endsection
