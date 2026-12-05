@extends('emails.layout')

@php($T = \App\Services\EmailTemplates::class)
@php($vars = ['name' => $senior->first_name])

@section('tpl', 'temporary_password')
@section('heading', $T::text('temporary_password', 'heading', $vars))

@section('content')
    {{ $T::html('temporary_password', 'body', $vars) }}
    <p style="margin:4px 0 8px;font-weight:700;color:#183324;">{{ $T::text('temporary_password', 'code_label', $vars) }}</p>
    <p style="display:inline-block;margin:0 0 16px;padding:12px 18px;background:#f3e7c6;border:1px solid #d8cba9;border-radius:12px;color:#183324;font-size:20px;font-weight:800;letter-spacing:.08em;">{{ $temporaryPassword }}</p>
    {{ $T::html('temporary_password', 'after', $vars) }}
@endsection
