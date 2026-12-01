@extends('emails.layout')

@php($T = \App\Services\EmailTemplates::class)
@php($vars = ['name' => $senior->first_name])

@section('heading', $T::text('temporary_password', 'heading', $vars))

@section('content')
    {{ $T::html('temporary_password', 'body', $vars) }}
    <p style="margin:4px 0 8px;font-weight:700;">Temporary password:</p>
    <p style="display:inline-block;margin:0 0 16px;padding:12px 16px;background:#edf4ee;border:1px solid #cfe0d0;border-radius:6px;color:#17381a;font-size:20px;font-weight:800;letter-spacing:.08em;">{{ $temporaryPassword }}</p>
    {{ $T::html('temporary_password', 'after', $vars) }}
@endsection
