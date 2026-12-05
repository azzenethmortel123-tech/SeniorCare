@extends('emails.layout')

@php($T = \App\Services\EmailTemplates::class)
@php($vars = ['name' => $senior->first_name])

@section('tpl', 'claim_code')
@section('heading', $T::text('claim_code', 'heading', $vars))

@section('content')
    {{ $T::html('claim_code', 'body', $vars) }}
    <p style="margin:4px 0 8px;font-weight:700;color:#183324;">{{ $T::text('claim_code', 'code_label', $vars) }}</p>
    <p style="display:inline-block;margin:0 0 16px;padding:12px 20px;background:#f3e7c6;border:1px solid #d8cba9;border-radius:12px;color:#183324;font-size:26px;font-weight:800;letter-spacing:.3em;">{{ $code }}</p>
    {{ $T::html('claim_code', 'after', $vars) }}
@endsection
