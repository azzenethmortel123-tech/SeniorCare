@extends('admin.encoder.layout')

@section('title', 'Archives')

@section('page_title', 'Archives')

@section('page_subtitle', 'Archive / Restore Requests: Barangay reports about deceased, transferred or restored seniors. You implement them in the system.')

@section('styles')
<style>
        body { margin: 0; }
        .main-workspace { margin-left: 260px; min-height: 100vh; }
        .workspace-banner { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 26px; top: 0; z-index: 1020; }
        @media (max-width: 991.98px) { .main-workspace { margin-left: 0; } }
    </style>
@endsection

@section('content')
@include('partials.archive_tabs', ['active' => 'requests'])
        @if($errors->any())
            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}</div>
        @endif

        @include('partials.archive_requests_table', [
            'requests' => $requests,
            'canDecide' => true,
            'approveRoute' => 'admin.encoder.archive_requests.approve',
            'rejectRoute' => 'admin.encoder.archive_requests.reject',
        ])
@endsection
