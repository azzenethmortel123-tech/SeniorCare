@extends('emails.layout')

@php($T = \App\Services\EmailTemplates::class)
@php($templateKey = match ($newStatus) { 'Interview' => 'status_interview', 'Approved' => 'status_approved', 'Returned' => 'status_returned', default => 'status_rejected' })
@php($vars = ['name' => $senior->first_name, 'status' => $newStatus])

@section('heading', $T::text($templateKey, 'heading', $vars))

@section('content')
    {{ $T::html($templateKey, 'body', $vars) }}
    @if($reason)
        <p style="margin:12px 0 0;padding:10px 12px;background:#fff7ed;border-left:4px solid #d97706;border-radius:6px;"><strong>Dahilan:</strong> {{ $reason }}</p>
    @endif
@endsection
