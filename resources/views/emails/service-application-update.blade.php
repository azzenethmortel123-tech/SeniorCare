@extends('emails.layout')

@php
    $T = \App\Services\EmailTemplates::class;
    $vars = ['name' => $firstName, 'service' => $serviceName, 'status' => $status, 'office' => $office];
@endphp

@section('tpl', 'service_update')
@section('heading', $T::text('service_update', 'heading', $vars))

@section('content')
    @php
        // Each requirement once, even if the service list repeats an item.
        $uniqueRequirements = collect($requirements)->map(fn ($item) => trim((string) $item))->filter()
            ->unique(fn ($item) => mb_strtolower($item))->values();
        $closingField = match ($status) {
            'Pending' => $uniqueRequirements->isNotEmpty() ? 'close_requirements' : 'close_waiting',
            'Ready for Pickup' => 'close_ready',
            'Claimed' => 'close_claimed',
            'Rejected' => 'close_rejected',
            default => 'close_other',
        };
        $closing = $T::text('service_update', $closingField, $vars);
        $isRejected = $status === 'Rejected';
    @endphp
    <p style="margin:0 0 14px;">{{ trim($T::text('service_update', 'greeting', $vars) . ' ' . $body) }}</p>

    <table role="presentation" style="width:100%;border-collapse:separate;border-spacing:0 4px;margin:0 0 14px;font-size:14px;">
        <tr>
            <td style="padding:8px 12px;background:#f3ecdd;border-radius:10px 0 0 10px;color:#55604f;width:32%;">{{ $T::text('service_update', 'service_label', $vars) }}</td>
            <td style="padding:8px 12px;background:#f3ecdd;border-radius:0 10px 10px 0;font-weight:700;color:#183324;">{{ $serviceName }}</td>
        </tr>
        <tr>
            <td style="padding:8px 12px;background:#f3ecdd;border-radius:10px 0 0 10px;color:#55604f;">{{ $T::text('service_update', 'status_label', $vars) }}</td>
            <td style="padding:8px 12px;background:#f3ecdd;border-radius:0 10px 10px 0;">
                <span style="display:inline-block;padding:2px 12px;border-radius:999px;font-weight:700;font-size:13px;background:{{ $isRejected ? '#f8e1dc' : '#e7f0e2' }};color:{{ $isRejected ? '#8a2c1f' : '#1f4d33' }};">{{ $status }}</span>
            </td>
        </tr>
    </table>

    @if($closing !== '')
        <p style="margin:0 0 6px;">{{ $closing }}</p>
    @endif
    @if($status === 'Pending' && $uniqueRequirements->isNotEmpty())
        <ul style="margin:0;padding-left:20px;">
            @foreach($uniqueRequirements as $requirement)
                <li>{{ $requirement }}</li>
            @endforeach
        </ul>
    @endif
@endsection
