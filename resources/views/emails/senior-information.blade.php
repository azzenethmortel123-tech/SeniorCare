@extends('emails.layout')

@php($T = \App\Services\EmailTemplates::class)

@section('tpl', 'information')
@section('heading', $title)

@section('content')
    <p style="margin:0 0 12px;">{{ trim($T::text('information', 'greeting', ['name' => $firstName]) . ' ' . $body) }}</p>
    @php($details = collect($details ?? [])->filter(fn ($value) => filled($value)))
    @if($details->isNotEmpty())
        <table role="presentation" style="width:100%;border-collapse:separate;border-spacing:0 4px;font-size:14px;">
            @foreach($details as $label => $value)
                <tr>
                    <td style="padding:7px 12px;background:#f3ecdd;border-radius:10px 0 0 10px;color:#55604f;width:32%;vertical-align:top;">{{ $label }}</td>
                    <td style="padding:7px 12px;background:#f3ecdd;border-radius:0 10px 10px 0;font-weight:600;color:#183324;">{{ $value }}</td>
                </tr>
            @endforeach
        </table>
    @endif
@endsection
