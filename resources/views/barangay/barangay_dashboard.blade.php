@extends('layouts.barangay')
@section('title', 'Dashboard')
@section('page_title', 'Dashboard')
@section('page_subtitle', 'Barangay ' . ($barangayName ?? 'Portal') . ' at a glance')

@section('content')
@include('partials.dash_styles')
@include('partials.senior_dashboard_summary')
@include('partials.urgent_health_card', [
    'urgentHealth' => $urgentHealth,
    'urgentHealthUrl' => route('barangay.health_flags', ['level' => 'urgent']),
])
@if(session('barangay_id'))
    @include('partials.dashboard_analytics', ['analytics' => \App\Services\DashboardAnalytics::build((int) session('barangay_id'), ['health', 'ages', 'incentives', 'claims'])])
@endif
@include('partials.illness_trends', [
    'trends' => \App\Services\IllnessTrends::build(request(), (int) session('barangay_id') ?: null),
    'trendsLink' => route('barangay.health_flags'),
])
@include('partials.admin_todo')
@include('partials.calendar', ['calendarFor' => 'admin'])
@endsection
