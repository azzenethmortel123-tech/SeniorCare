@extends('emails.layout')

@php($T = \App\Services\EmailTemplates::class)
@php($templateKey = match ($newStatus) { 'Interview' => 'status_interview', 'Approved' => 'status_approved', 'Returned' => 'status_returned', default => 'status_rejected' })
@php($vars = ['name' => $senior->first_name, 'status' => $newStatus])

@section('tpl', $templateKey)
@section('heading', $T::text($templateKey, 'heading', $vars))

@section('content')
    {{ $T::html($templateKey, 'body', $vars) }}
    @if($reason)
        @php($reasonLabel = in_array('reason_label', $T::fieldsOf($templateKey), true) ? $T::text($templateKey, 'reason_label', $vars) : 'Dahilan:')
        <p style="margin:12px 0 0;padding:12px 14px;background:#f3e7c6;border-left:4px solid #c9a24a;border-radius:10px;color:#1e2b22;"><strong style="color:#183324;">{{ $reasonLabel }}</strong> {{ $reason }}</p>
    @endif
@endsection
