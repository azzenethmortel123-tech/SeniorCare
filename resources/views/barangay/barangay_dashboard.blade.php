@extends('layouts.barangay')
@section('title', 'Dashboard')
@section('page_title', 'Dashboard')
@section('page_subtitle', 'OSCA Senior Citizens Affairs | ' . ($barangayName ?? 'Barangay Portal'))

@section('content')
@include('partials.dash_styles')
<div class="dh-hello">
    <span class="dh-kicker">Magandang araw</span>
    <h1>Barangay {{ $barangayName ?? '' }}</h1>
</div>
@include('partials.senior_dashboard_summary')
@include('partials.urgent_health_card', [
    'urgentHealth' => $urgentHealth,
    'urgentHealthUrl' => route('barangay.health_flags', ['level' => 'urgent']),
])
@include('partials.admin_todo')
@include('partials.calendar', ['calendarFor' => 'admin'])
@endsection
