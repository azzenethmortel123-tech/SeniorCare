@extends('emails.layout')

@php($T = \App\Services\EmailTemplates::class)
@php($vars = ['name' => $senior->first_name])

@section('heading', $T::text('claim_code', 'heading', $vars))

@section('content')
    {{ $T::html('claim_code', 'body', $vars) }}
    <p style="margin:4px 0 8px;font-weight:700;">Ang iyong verification code:</p>
    <p style="display:inline-block;margin:0 0 16px;padding:12px 18px;background:#edf4ee;border:1px solid #cfe0d0;border-radius:6px;color:#17381a;font-size:26px;font-weight:800;letter-spacing:.3em;">{{ $code }}</p>
    {{ $T::html('claim_code', 'after', $vars) }}
@endsection
