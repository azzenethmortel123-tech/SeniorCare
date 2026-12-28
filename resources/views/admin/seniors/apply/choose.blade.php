{{-- Barangay or Encoder: the services this senior can be applied for, and the senior's latest applications. --}}
@extends($layout)

@section('title', 'Apply for a Senior')
@section('page_title', 'Apply for a Senior')
@section('page_subtitle', $senior->last_name . ', ' . $senior->first_name . ' · Age ' . \App\Services\SeniorIncentives::ageOf($senior))

@section('content')
    @include('admin.head.incentives._styles')
    @include('admin.seniors.apply._styles')

    @php
        $incentives = collect($catalog)->filter(fn ($service) => !empty($service['program']));
        $services = collect($catalog)->filter(fn ($service) => empty($service['program']));
        $maskedPhone = $phone ? substr($phone, 0, 4) . str_repeat('•', max(0, strlen($phone) - 7)) . substr($phone, -3) : null;
    @endphp

    @if(session('success'))
        <div class="alert alert-success d-flex flex-wrap gap-2 align-items-center justify-content-between">
            <span><i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}</span>
            @if(session('slip_url'))
                <a href="{{ session('slip_url') }}" target="_blank" rel="noopener" class="btn btn-success btn-sm"><i class="bi bi-printer"></i> Print the slip for the senior</a>
            @endif
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-warning"><i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}</div>
    @endif

    <section class="ib-panel sa-senior">
        <div class="sa-senior-main">
            <h2>{{ $senior->last_name }}, {{ $senior->first_name }} {{ $senior->middle_name }}</h2>
            <p>{{ $senior->osca_id_no ?: 'No OSCA ID yet' }} · Barangay {{ $barangayName ?: '—' }}</p>
        </div>
        @if($hasAccount)
            <span class="sa-account is-online"><i class="bi bi-person-check-fill"></i> Has an online account. The senior also sees the application in the portal.</span>
        @elseif($phone)
            <span class="sa-account is-sms"><i class="bi bi-chat-dots-fill"></i> No online account. Updates go by SMS to {{ $maskedPhone }}.</span>
        @else
            <span class="sa-account is-none"><i class="bi bi-exclamation-triangle-fill"></i> No online account and no phone number. Tell the senior about each update in person.</span>
        @endif
    </section>

    @foreach([['Open financial incentives', $incentives, 'bi-gift'], ['Services', $services, 'bi-clipboard2-check']] as [$heading, $items, $icon])
        @continue($items->isEmpty() && $heading !== 'Services')
        <section class="ib-panel">
            <h2><i class="bi {{ $icon }} me-1"></i> {{ $heading }}</h2>
            @forelse($items as $slug => $service)
                @php $current = $active[$slug] ?? null; @endphp
                <div class="sa-service {{ $service['eligible'] && !$current ? '' : 'is-off' }}">
                    <div class="sa-service-main">
                        <strong>{{ $service['title'] }}</strong>
                        <small>{{ $service['office'] ?? 'OSCA Office' }} · {{ count($service['requirements'] ?? []) }} requirement(s)</small>
                        @if($current)
                            <small class="sa-service-note">Active application: {{ \App\Services\ApplicationTracking::number($current) }} · {{ $current->step_status }}</small>
                        @elseif(!$service['eligible'])
                            <small class="sa-service-note">{{ $service['ineligible_reason'] }}</small>
                        @endif
                    </div>
                    @if($service['eligible'] && !$current)
                        <a href="{{ route($routes['form'], [$senior->id, $slug]) }}" class="btn btn-success btn-sm">Apply</a>
                    @endif
                </div>
            @empty
                <p class="text-muted mb-0">No services are set up yet.</p>
            @endforelse
        </section>
    @endforeach

    <section class="ib-panel">
        <h2><i class="bi bi-clock-history me-1"></i> Latest applications of this senior</h2>
        @if($recent->isEmpty())
            <p class="text-muted mb-0">No applications yet.</p>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0 ib-table">
                    <thead><tr><th>Tracking no.</th><th>Service</th><th>Step</th><th>Applied</th><th>Sent by</th><th class="text-end">Slip</th></tr></thead>
                    <tbody>
                        @foreach($recent as $row)
                            <tr>
                                <td class="text-nowrap fw-semibold">{{ $row->tracking_no }}</td>
                                <td>{{ $row->service_name }}</td>
                                <td class="text-nowrap">{{ $row->step_status }}</td>
                                <td class="text-nowrap">{{ $row->applied_at ? \Carbon\Carbon::parse($row->applied_at)->format('M j, Y') : '—' }}</td>
                                <td>{{ $row->submitted_by ?? 'The senior' }}</td>
                                <td class="text-end"><a href="{{ route('admin.applications.slip', $row->id) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm" title="Print the slip for the senior"><i class="bi bi-printer"></i><span class="visually-hidden">Print slip</span></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <a href="{{ $backUrl }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back to the masterlist</a>
@endsection
