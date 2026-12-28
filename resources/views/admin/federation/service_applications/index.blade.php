@extends($layout ?? 'admin.federation.layout')
@php
    // Shared by the Federation (every regular service; OSCA Office ones view only) and the Encoder (OSCA Office services).
    $rp = $rp ?? 'admin.federation.service_applications';
    $handlesOscaOffice = $handlesOscaOffice ?? false;
    $canAct = $canAct ?? fn ($app) => true;
@endphp

@section('title', $mode === 'applicants' ? ($service['title'] ?? 'All Applications') : 'Service Applications')
@section('page_title', $mode === 'applicants' ? ($service['title'] ?? 'All Applications') : 'Service Applications')

@if($handlesOscaOffice)
    @section('page_subtitle', 'Services of the OSCA Office itself. You receive, check, release and record the claim.')
    @section('styles')
        @include('partials.service_board.styles')
    @endsection
@else
    @section('page_subtitle', 'Service applications from the Barangays')
    @push('styles')
        @include('partials.service_board.styles')
    @endpush
@endif

@if(\App\Services\PickupSchedule::ready())
    @section('page_actions')
        <a class="btn btn-outline-secondary btn-sm" href="{{ route($rp . '.pickups') }}"><i class="bi bi-calendar-week me-1"></i> Pickup schedule</a>
    @endsection
@endif

@section('content')
    @unless($handlesOscaOffice)
        @if(\App\Services\ApplicationRouting::oscaOfficeSlugs())
            <div class="alert alert-light border small"><i class="bi bi-eye me-1"></i> Services of the OSCA Office itself (marked <span class="badge text-bg-secondary">OSCA Office · view only</span>) are processed by the Encoder. You can view and monitor them here.</div>
        @endif
    @endunless

    @include('partials.service_board.stats', ['totals' => $totals, 'stage' => $stage ?? null,
        'stageUrl' => fn ($key) => route($rp . '.service', ['service' => $serviceKey ?? 'all', 'stage' => $key])])

    @if($mode === 'list')
        @include('partials.service_board.list', [
            'rows' => $rows,
            'categories' => $categories,
            'allUrl' => route($rp . '.service', 'all'),
            'emptyText' => $handlesOscaOffice
                ? 'No OSCA Office services yet. In Services Offered, a service whose office is "OSCA Office" shows here.'
                : 'No services yet. The OSCA Head adds them under Services Offered by OSCA.',
        ])
    @else
        @php
            $federationSteps = $handlesOscaOffice ? ['Pending', 'Received', 'Ready for Pickup'] : ['Pending', 'Received', 'Forwarded', "At Mayor's Office", 'Ready for Pickup'];
            $query = fn (array $change = []) => array_filter(array_merge([
                'service' => $serviceKey, 'stage' => $stage, 'step' => $step,
                'search' => request('search'), 'barangay' => request('barangay'), 'originals' => request('originals'), 'sort' => request('sort'),
            ], $change), fn ($v) => $v !== null && $v !== '');
            // Which next step this list can take in bulk (same rules as the buttons on each application).
            $bulkNext = match ($step) {
                'Pending' => ['Received', 'Mark as Received', 'bi-inbox', 'Mark the requirements of the selected applications as received.'],
                'Received', 'Forwarded', "At Mayor's Office" => ['Ready for Pickup', 'Mark Ready for Pickup', 'bi-bag-check', 'Mark the selected applications as Ready for Pickup and notify the seniors.'],
                'Ready for Pickup' => ['Claimed', 'Mark as Claimed', 'bi-check2-all', 'Mark the selected applications as Claimed.'],
                default => null,
            };
        @endphp

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <small class="text-muted fw-semibold">Service Applications{{ !empty($service['classification']) ? ' · ' . $service['classification'] : '' }}</small>
            <a href="{{ route($rp . '.index') }}" class="btn btn-sm btn-outline-success fw-bold"><i class="bi bi-arrow-left me-1"></i> Services</a>
        </div>

        <form method="GET" action="{{ route($rp . '.service', $serviceKey) }}" class="sb-card">
            @if($stage)<input type="hidden" name="stage" value="{{ $stage }}">@endif
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="sb-filter-label" for="filterSearch">Search Senior</label>
                    <input type="search" name="search" id="filterSearch" value="{{ request('search') }}" class="form-control" placeholder="Search name..." autocomplete="off">
                </div>
                <div class="col-md-2">
                    <label class="sb-filter-label" for="filterBarangay">Barangay</label>
                    <select name="barangay" id="filterBarangay" class="form-select" onchange="this.form.submit()">
                        <option value="">All Barangays</option>
                        @foreach($barangays as $barangay)
                            <option value="{{ $barangay->id }}" @selected((string) request('barangay') === (string) $barangay->id)>{{ $barangay->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="sb-filter-label" for="filterStep">Step</label>
                    <select name="step" id="filterStep" class="form-select" onchange="this.form.submit()">
                        <option value="">Any step</option>
                        @foreach($federationSteps as $stepName)
                            <option value="{{ $stepName }}" @selected($step === $stepName)>{{ $stepName }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="sb-filter-label" for="filterSort">Order</label>
                    <select name="sort" id="filterSort" class="form-select" onchange="this.form.submit()">
                        <option value="">Deadlines first, then newest</option>
                        <option value="priority" @selected(request('sort') === 'priority') title="Verified IP first, then the oldest, then the higher DSS score">DSS priority</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill" aria-label="Apply filters"><i class="bi bi-funnel"></i></button>
                    @if(request()->hasAny(['search', 'barangay', 'stage', 'step', 'originals', 'sort']))
                        <a href="{{ route($rp . '.service', $serviceKey) }}" class="btn btn-outline-secondary flex-fill" title="Clear filters"><i class="bi bi-arrow-clockwise"></i></a>
                    @endif
                </div>
            </div>
        </form>

        <section class="sb-card">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="sb-card-title"><i class="bi bi-people text-success me-2"></i>Applicants</h2>
                <span class="text-muted small">{{ number_format($applications->total()) }} records</span>
            </div>
            @include('partials.service_board.stage_tabs', [
                'totals' => $totals,
                'stage' => $stage,
                'tabUrl' => fn ($tab) => route($rp . '.service', $query(['stage' => $tab, 'step' => $tab && $tab !== 'processing' ? null : $step])),
            ])
            @if(request('originals') === 'pending')
                <div class="alert alert-warning py-2"><i class="bi bi-building me-1"></i> Showing applications with originals still to hand in.</div>
            @endif
            @if($bulkNext && $applications->isNotEmpty())
                @include('partials.bulk_actions', [
                    'formId' => 'bulkApplicationsForm',
                    'action' => route($rp . '.bulk_advance'),
                    'noun' => 'application',
                    'hint' => 'Applications that cannot move to the next step are skipped.',
                    'actions' => [
                        ['name' => 'stage', 'value' => $bulkNext[0], 'label' => $bulkNext[1], 'icon' => $bulkNext[2], 'class' => 'btn-success', 'confirm' => $bulkNext[3], 'tone' => 'success'],
                    ],
                ])
            @elseif(!$step && $stage !== 'claimed' && $stage !== 'rejected')
                <p class="text-muted small mb-2"><i class="bi bi-info-circle me-1"></i>Pick a step above to move many applications at once.</p>
            @endif
            <div class="table-responsive">
                <table class="table sb-table align-middle mb-0">
                    <thead>
                        <tr>
                            @if($bulkNext)<th style="width:36px;"><input type="checkbox" class="form-check-input" data-bulk-all="bulkApplicationsForm" aria-label="Select all"></th>@endif
                            <th>Tracking No.</th>
                            <th>Senior Citizen</th>
                            @if($serviceKey === 'all')<th>Service</th>@endif
                            <th>Barangay</th>
                            <th>Stage</th>
                            <th>Date Applied</th>
                            <th class="text-end">View</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($applications as $app)
                            @php $appCanAct = $canAct($app); @endphp
                            <tr>
                                @if($bulkNext)
                                    <td>@if($appCanAct)<input type="checkbox" class="form-check-input osca-bulk-check" name="ids[]" value="{{ $app->id }}" form="bulkApplicationsForm" aria-label="Select: {{ $app->last_name }}, {{ $app->first_name }}">@endif</td>
                                @endif
                                <td class="fw-bold"><a class="text-success font-monospace" href="{{ route('admin.applications.track.show', $app->id) }}" title="Track this application">{{ \App\Services\ApplicationTracking::number($app) }}</a></td>
                                <td class="fw-semibold">{{ $app->last_name }}, {{ $app->first_name }}
                                    @include('partials.application_priority')
                                    @if((int) ($app->originals_pending ?? 0) > 0 && $app->stage === 'processing')
                                        <a href="{{ route('admin.applications.documents', $app->id) }}" class="badge text-bg-warning text-decoration-none d-inline-block mt-1"><i class="bi bi-building"></i> {{ $app->originals_pending }} original(s) to follow up</a>
                                    @endif
                                    <div>@include('partials.document_flag_badge', ['app' => $app])</div>
                                </td>
                                @if($serviceKey === 'all')
                                    <td data-label="Service">{{ $app->service_name }}@if($app->section_name)<small class="d-block text-muted">{{ $app->section_name }}</small>@endif</td>
                                @endif
                                <td data-label="Barangay">{{ $app->barangay ?? 'N/A' }}</td>
                                <td data-label="Stage">
                                    <span class="svc-stage is-{{ $app->stage }}">{{ \App\Services\ServiceApplicationBoard::STAGES[$app->stage] }}</span>
                                    @if($app->stage === 'processing' && $app->step_status)
                                        <small class="d-block text-muted">{{ $app->step_status }}</small>
                                    @endif
                                    <div>@include('partials.due_badge', ['application' => $app])</div>
                                    @include('partials.application_routing')
                                    @unless($appCanAct)<span class="badge text-bg-secondary mt-1" title="Processed by the Encoder at the OSCA Office">OSCA Office · view only</span>@endunless
                                </td>
                                <td data-label="Applied">{{ \Carbon\Carbon::parse($app->created_at)->format('M d, Y') }}</td>
                                <td class="text-end">
                                    <a href="{{ route($rp . '.show', $app->id) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye me-1"></i>View</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>No applicants found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($applications->hasPages())
                <div class="mt-3 d-flex justify-content-end">{{ $applications->links() }}</div>
            @endif
        </section>
    @endif
@endsection
