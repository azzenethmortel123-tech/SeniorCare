{{-- Senior portal version of health/health_profile (same form and data, senior layout). --}}
@extends('layouts.senior')

@section('title', __('Health Profile'))
@section('page_title', __('Health Profile'))
@section('page_subtitle', __('Your health information, emergency contact and assistance'))

@section('content')
    <div class="sc-health">
        @if($hasSubmittedProfile && !$isEditing)
            <div class="d-flex justify-content-end mb-3 sc-inline">
                <a class="sc-btn small" href="{{ route('senior.health_profile', ['edit' => 1]) }}"><i class="bi bi-pencil-square"></i> {{ __('Edit Health Profile') }}</a>
            </div>
        @endif
        @include('senior.partials.health_referrals')
        @include('health.partials.health_profile_content')
    </div>
@endsection
