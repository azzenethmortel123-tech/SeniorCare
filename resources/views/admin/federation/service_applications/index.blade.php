@extends('admin.federation.layout')

@section('title', 'Service Applications')
@section('page_title', 'Service Applications')

@section('content')
    @php
        $stages = ['Pending', 'Received', 'Forwarded', "At Mayor's Office", 'Ready for Pickup', 'Claimed', 'Rejected'];
    @endphp

    <div class="alert alert-info">
        The Federation President reviews requirements, accepts or rejects applications, updates the processing status, and sends status updates to applicants.
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="stat-banner-card h-100 d-flex justify-content-between align-items-center p-3">
                <div>
                    <p class="stat-banner-value mb-0 fs-3 fw-bold">{{ number_format($applicationSummary['services']) }}</p>
                    <p class="stat-banner-label mb-0 small fw-bold text-muted text-uppercase">Total Services</p>
                </div>
                <i class="bi bi-grid-fill fs-4 text-muted" aria-hidden="true"></i>
            </div>
        </div>
        <div class="col-md-4">
            <a href="{{ route('admin.federation.service_applications.index', ['outcome' => 'pending', 'search' => $search, 'barangay' => $barangayId]) }}" class="stat-banner-card warning h-100 d-flex justify-content-between align-items-center p-3 text-decoration-none text-dark">
                <div>
                    <p class="stat-banner-value mb-0 fs-3 fw-bold">{{ number_format($applicationSummary['pending']) }}</p>
                    <p class="stat-banner-label mb-0 small fw-bold text-muted text-uppercase">Pending Applications</p>
                </div>
                <i class="bi bi-hourglass-split fs-4 text-muted" aria-hidden="true"></i>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('admin.federation.service_applications.index', ['outcome' => 'completed', 'search' => $search, 'barangay' => $barangayId]) }}" class="stat-banner-card success h-100 d-flex justify-content-between align-items-center p-3 text-decoration-none text-dark">
                <div>
                    <p class="stat-banner-value mb-0 fs-3 fw-bold">{{ number_format($applicationSummary['completed']) }}</p>
                    <p class="stat-banner-label mb-0 small fw-bold text-muted text-uppercase">Completed Applications</p>
                </div>
                <i class="bi bi-check-circle-fill fs-4 text-muted" aria-hidden="true"></i>
            </a>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3" role="tablist" aria-label="Application status">
        @foreach($stages as $status)
            <a class="btn {{ ! $outcome && $stage === $status ? 'btn-primary' : 'btn-outline-secondary' }}"
               href="{{ route('admin.federation.service_applications.index', ['stage' => $status, 'search' => $search, 'barangay' => $barangayId]) }}">
                {{ $status }} <span class="badge text-bg-light ms-1">{{ $counts[$status] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.federation.service_applications.index') }}" class="card card-body mb-3">
        <input type="hidden" name="stage" value="{{ $stage }}">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="applicationOutcome" class="form-label">Status</label>
                <select id="applicationOutcome" name="outcome" class="form-select">
                    <option value="">By stage ({{ $stage }})</option>
                    <option value="pending" @selected($outcome === 'pending')>Pending</option>
                    <option value="completed" @selected($outcome === 'completed')>Completed</option>
                    <option value="rejected" @selected($outcome === 'rejected')>Rejected</option>
                </select>
            </div>
            <div class="col-md">
                <label for="applicationSearch" class="form-label">Search applicant, service, or barangay</label>
                <input type="search" id="applicationSearch" name="search" class="form-control" value="{{ $search }}">
            </div>
            <div class="col-md-4">
                <label for="applicationBarangay" class="form-label">Barangay</label>
                <select id="applicationBarangay" name="barangay" class="form-select">
                    <option value="">All barangays</option>
                    @foreach($barangays as $barangay)
                        <option value="{{ $barangay->id }}" {{ (string) $barangayId === (string) $barangay->id ? 'selected' : '' }}>
                            {{ $barangay->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
                @if($search !== '' || $outcome || ($barangayId !== null && $barangayId !== ''))
                    <a href="{{ route('admin.federation.service_applications.index', ['stage' => $stage]) }}" class="btn btn-outline-secondary">Clear</a>
                @endif
            </div>
        </div>
    </form>

    <section class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h2 class="h6 mb-0">{{ $outcome ? ucfirst($outcome) : $stage }} Applications</h2>
            <span class="text-muted">{{ $applications->count() }} records</span>
        </div>
        @php
            // Which next step this list can take in bulk (same rules as the buttons on each application).
            $bulkNext = $outcome ? null : match ($stage) {
                'Pending' => ['Received', 'Mark as Received', 'bi-inbox', 'Mark the requirements of the selected applications as received. Incentive applications are skipped (they go to the Mayor\'s Office first).'],
                'Received', 'Forwarded', "At Mayor's Office" => ['Ready for Pickup', 'Mark Ready for Pickup', 'bi-bag-check', 'Mark the selected applications as Ready for Pickup and notify the seniors.'],
                'Ready for Pickup' => ['Claimed', 'Mark as Claimed', 'bi-check2-all', 'Mark the selected applications as Claimed.'],
                default => null,
            };
        @endphp
        @if($bulkNext && $applications->isNotEmpty())
            <div class="px-3 pt-3">
                @include('partials.bulk_actions', [
                    'formId' => 'bulkApplicationsForm',
                    'action' => route('admin.federation.service_applications.bulk_advance'),
                    'noun' => 'application',
                    'hint' => 'Applications that cannot move to the next stage are skipped.',
                    'actions' => [
                        ['name' => 'stage', 'value' => $bulkNext[0], 'label' => $bulkNext[1], 'icon' => $bulkNext[2], 'class' => 'btn-success', 'confirm' => $bulkNext[3], 'tone' => 'success'],
                    ],
                ])
            </div>
        @endif
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        @if($bulkNext)<th scope="col" style="width:36px;"><input type="checkbox" class="form-check-input" data-bulk-all="bulkApplicationsForm" aria-label="Select all"></th>@endif
                        <th scope="col">Senior</th>
                        <th scope="col">Service</th>
                        <th scope="col">Barangay</th>
                        <th scope="col">Status</th>
                        <th scope="col">Date applied</th>
                        <th scope="col"><span class="visually-hidden">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applications as $application)
                        <tr>
                            @if($bulkNext)
                                <td><input type="checkbox" class="form-check-input osca-bulk-check" name="ids[]" value="{{ $application->id }}" form="bulkApplicationsForm" aria-label="Select: {{ $application->last_name }}, {{ $application->first_name }}"></td>
                            @endif
                            <td class="fw-semibold">{{ $application->last_name }}, {{ $application->first_name }}</td>
                            <td>{{ $application->service_name }}
                                @if((int) ($application->originals_pending ?? 0) > 0 && !in_array($application->step_status, ['Rejected', 'Claimed'], true))
                                    <a href="{{ route('admin.applications.documents', $application->id) }}" class="badge text-bg-warning text-decoration-none d-inline-block mt-1" title="Mark the originals received on the documents page">
                                        <i class="bi bi-building"></i> {{ $application->originals_pending }} original(s) to follow up
                                    </a>
                                @endif
                                <div class="mt-1">@include('partials.document_flag_badge', ['app' => $application])</div>
                            </td>
                            <td>{{ $application->barangay_name ?? 'N/A' }}</td>
                            <td><span class="badge text-bg-secondary">{{ $application->step_status }}</span>
                                <div>@include('partials.due_badge', ['application' => $application])</div></td>
                            <td class="text-nowrap">
                                {{ \Carbon\Carbon::parse($application->created_at)->format('M d, Y g:i A') }}
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.federation.service_applications.show', $application->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye me-1"></i>View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $bulkNext ? 7 : 6 }}" class="text-center text-muted py-4">No {{ strtolower($stage) }} service applications.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
