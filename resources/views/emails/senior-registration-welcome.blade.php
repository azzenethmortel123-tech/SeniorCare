@extends('emails.layout')

@php($T = \App\Services\EmailTemplates::class)
@php($vars = ['name' => $senior->first_name])

@section('tpl', 'registration_welcome')
@section('heading', $T::text('registration_welcome', 'heading', $vars))

@section('content')
    {{ $T::html('registration_welcome', 'body', $vars) }}
@endsection
