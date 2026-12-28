@extends('layouts.barangay')

@section('title', 'Senior Profile')

@section('page_title', 'Senior Profile')
@section('page_subtitle', 'Barangay senior record')

{{-- Apply for a service or an open incentive for this senior (useful when the senior has no online account). --}}
@if(($senior->status ?? null) === 'Approved' && ($senior->active ?? 1) && empty($senior->is_deceased))
    @section('page_actions')
        <a href="{{ route('barangay.seniors.apply', $senior->id) }}" class="btn btn-success btn-sm"><i class="bi bi-clipboard2-plus"></i> Apply for this senior</a>
    @endsection
@endif

@section('content')
<a href="{{ route('barangay.seniors') }}" class="btn btn-sm btn-outline-secondary mb-3">
    <i class="bi bi-arrow-left me-1"></i> Back to Masterlist
</a>

@include('partials.senior_profile')

@include('partials.senior_document_upload', ['uploadAction' => route('barangay.seniors.documents.upload', $senior->id)])
@endsection
