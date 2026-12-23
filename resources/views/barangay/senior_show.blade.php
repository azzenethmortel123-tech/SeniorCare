@extends('layouts.barangay')

@section('title', 'Senior Profile')

@section('page_title', 'Senior Profile')
@section('page_subtitle', 'Barangay senior record')

@section('content')
<a href="{{ route('barangay.seniors') }}" class="btn btn-sm btn-outline-secondary mb-3">
    <i class="bi bi-arrow-left me-1"></i> Back to Masterlist
</a>

@include('partials.senior_profile')

@include('partials.senior_document_upload', ['uploadAction' => route('barangay.seniors.documents.upload', $senior->id)])
@endsection
