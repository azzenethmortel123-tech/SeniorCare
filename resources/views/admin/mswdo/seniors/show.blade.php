@extends('admin.mswdo.layout')

@section('title', 'Senior Record')

@section('content')
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('admin.mswdo.seniors') }}" class="btn btn-outline-success btn-sm mb-3"><i class="bi bi-arrow-left"></i> Back to Senior Records</a>
    <div class="alert alert-light border small"><i class="bi bi-eye me-1"></i> View only. Changes are made by the Encoder or the Barangay.</div>
    @include('partials.senior_registration_details', ['senior' => $senior])
@endsection
