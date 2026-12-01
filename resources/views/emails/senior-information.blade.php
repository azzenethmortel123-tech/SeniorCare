@extends('emails.layout')

@section('heading', $title)

@section('content')
    <p style="margin:0 0 12px;">Magandang araw, {{ $firstName }}. {{ $body }}</p>
    @php($details = collect($details ?? [])->filter(fn ($value) => filled($value)))
    @if($details->isNotEmpty())
        <table role="presentation" style="width:100%;border-collapse:collapse;font-size:14px;">
            @foreach($details as $label => $value)
                <tr>
                    <td style="padding:5px 10px;background:#f3f8f3;color:#64748b;width:30%;vertical-align:top;">{{ $label }}</td>
                    <td style="padding:5px 10px;background:#f3f8f3;font-weight:600;">{{ $value }}</td>
                </tr>
                <tr><td colspan="2" style="height:3px;"></td></tr>
            @endforeach
        </table>
    @endif
@endsection
