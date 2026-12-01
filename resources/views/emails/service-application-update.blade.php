@extends('emails.layout')

@section('heading', \App\Services\EmailTemplates::text('service_update', 'heading', ['name' => $firstName, 'service' => $serviceName, 'status' => $status]))

@section('content')
    @php
        // Each requirement once, even if the service list repeats an item.
        $uniqueRequirements = collect($requirements)->map(fn ($item) => trim((string) $item))->filter()
            ->unique(fn ($item) => mb_strtolower($item))->values();
        $closing = match ($status) {
            'Pending' => $uniqueRequirements->isNotEmpty() ? "Dalhin ang mga ito sa {$office}:" : "Hintayin ang susunod na abiso mula sa {$office}.",
            'Ready for Pickup' => "Puwede mo na itong kunin sa {$office}.",
            'Claimed' => 'Kumpleto na ang iyong application. Salamat!',
            'Rejected' => 'May tanong? Makipag-ugnayan sa OSCA office.',
            default => 'Aabisuhan ka namin sa susunod na update.',
        };
    @endphp
    <p style="margin:0 0 12px;">Magandang araw, {{ $firstName }}. {{ $body }}</p>

    <table role="presentation" style="width:100%;border-collapse:collapse;margin:0 0 14px;font-size:14px;">
        <tr>
            <td style="padding:6px 10px;background:#f3f8f3;border-radius:6px 0 0 6px;color:#64748b;width:30%;">Serbisyo</td>
            <td style="padding:6px 10px;background:#f3f8f3;border-radius:0 6px 6px 0;font-weight:700;">{{ $serviceName }}</td>
        </tr>
        <tr><td colspan="2" style="height:4px;"></td></tr>
        <tr>
            <td style="padding:6px 10px;background:#f3f8f3;border-radius:6px 0 0 6px;color:#64748b;">Status</td>
            <td style="padding:6px 10px;background:#f3f8f3;border-radius:0 6px 6px 0;font-weight:700;color:{{ $status === 'Rejected' ? '#b42318' : '#1e4d23' }};">{{ $status }}</td>
        </tr>
    </table>

    <p style="margin:0 0 6px;">{{ $closing }}</p>
    @if($status === 'Pending' && $uniqueRequirements->isNotEmpty())
        <ul style="margin:0;padding-left:20px;">
            @foreach($uniqueRequirements as $requirement)
                <li>{{ $requirement }}</li>
            @endforeach
        </ul>
    @endif
@endsection
