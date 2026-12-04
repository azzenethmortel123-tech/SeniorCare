@extends('layouts.barangay')
@section('title', 'Dashboard')
@section('page_title', 'Dashboard Overview')
@section('page_subtitle', 'OSCA Senior Citizens Affairs | ' . ($barangayName ?? 'Barangay Portal'))

@section('content')
@include('partials.admin_todo')
@include('partials.calendar', ['calendarFor' => 'admin'])
@include('partials.senior_dashboard_summary')
@endsection
