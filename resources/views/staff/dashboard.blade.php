@extends('layouts.staff')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@section('content')
@include('partials.admin_todo')
@include('partials.calendar', ['calendarFor' => 'admin'])
@include('partials.senior_dashboard_summary')
@endsection


