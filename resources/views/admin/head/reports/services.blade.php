@extends('admin.head.layout')

@section('title', 'Service Request Report')

@section('page_title', 'Service Request Report')

@section('page_subtitle', 'Service requests and their status')

@section('page_actions')
<div class="d-flex gap-2 no-print">
                <button onclick="window.print()" class="btn btn-outline-secondary fw-bold"><i class="bi bi-printer me-1"></i> Print</button>
                <a href="{{ route('admin.head.reports') }}" class="btn btn-outline-success fw-bold"><i class="bi bi-arrow-left me-1"></i> Back</a>
            </div>
@endsection

@push('styles')
<style>
</style>
<link rel="stylesheet" href="{{ asset('assets/css/pages/shared-1.css') }}?v=1">
<style>

    </style>
<style>@include('admin.head.reports._formal-overrides')</style>
@endpush

@section('content')
@include('reports.partials.document-header', ['title' => 'Service Application Report'])
            <div class="content-card no-print mb-4">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-muted small text-uppercase">Search Senior</label>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search name...">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-muted small text-uppercase">Request Type</label>
                        <select name="service_name" class="form-select">
                            <option value="">All Types</option>
                            @foreach(\App\Services\ServiceCatalog::all(true) as $service)
                                <option value="{{ $service['title'] }}" {{ request('service_name') === $service['title'] ? 'selected' : '' }}>
                                    {{ $service['title'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-bold text-muted small text-uppercase">Barangay</label>
                        <input type="text" name="barangay" value="{{ request('barangay') }}" class="form-control" placeholder="e.g. Poblacion">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-bold text-muted small text-uppercase">Status</label>
                        <select name="outcome" class="form-select">
                            <option value="">All</option>
                            <option value="pending" @selected(request('outcome') === 'pending')>Pending</option>
                            <option value="completed" @selected(request('outcome') === 'completed')>Completed</option>
                            <option value="rejected" @selected(request('outcome') === 'rejected')>Rejected</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-bold text-muted small text-uppercase">Stage</label>
                        <select name="status" class="form-select">
                            <option value="">All Stages</option>
                            @foreach(['Pending', 'Received', 'Forwarded', "At Mayor's Office", 'Ready for Pickup', 'Claimed', 'Rejected'] as $stage)
                                <option value="{{ $stage }}" @selected(request('status') === $stage)>{{ $stage }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 d-flex gap-2 justify-content-end">
                        @if(collect(['search', 'service_name', 'barangay', 'status', 'outcome'])->contains(fn ($key) => request()->filled($key)))
                            <a href="{{ route('admin.reports.services') }}" class="btn btn-outline-secondary fw-bold">Clear</a>
                        @endif
                        <button type="submit" class="btn btn-success fw-bold px-4">
                            <i class="bi bi-funnel-fill me-1"></i> Filter
                        </button>
                    </div>
                </form>
            </div>

            {{-- Summary of the filtered set — also printed with the report --}}
            <div class="row g-3 mb-4">
                @foreach([
                    ['Total Applications', $reportSummary['total'] ?? 0, '', 'bi-files'],
                    ['Pending', $reportSummary['pending'] ?? 0, 'warning', 'bi-hourglass-split'],
                    ['Completed', $reportSummary['completed'] ?? 0, 'success', 'bi-check-circle-fill'],
                    ['Rejected', $reportSummary['rejected'] ?? 0, 'danger', 'bi-x-circle-fill'],
                ] as [$label, $value, $tone, $icon])
                    <div class="col-6 col-lg-3">
                        <div class="stat-banner-card {{ $tone }} h-100 d-flex justify-content-between align-items-center p-3">
                            <div>
                                <p class="stat-banner-value mb-0 fs-3 fw-bold">{{ number_format($value) }}</p>
                                <p class="stat-banner-label mb-0 small fw-bold text-muted text-uppercase">{{ $label }}</p>
                            </div>
                            <i class="bi {{ $icon }} fs-4 text-muted no-print" aria-hidden="true"></i>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="content-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold m-0">Service Applications</h6>
                    <span class="badge bg-success">{{ isset($applications) ? (is_countable($applications) ? count($applications) : $applications->count()) : 0 }} records</span>
                </div>
                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>ID</th>
                                <th>Senior Name</th>
                                <th>Request Type</th>
                                <th>Barangay</th>
                                <th>Date Applied</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($applications ?? [] as $i => $app)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td class="fw-bold text-secondary">#{{ $app->id }}</td>
                                    <td>{{ $app->last_name }}, {{ $app->first_name }}</td>
                                    <td>{{ $app->service_name ?? 'N/A' }}</td>
                                    <td>{{ $app->barangay ?? 'N/A' }}</td>
                                    <td>{{ $app->created_at ?? 'N/A' }}</td>
                                    <td>
                                        @php
                                            $applicationStage = $app->step_status ?? 'Pending';
                                            $statusClass = match ($applicationStage) {
                                                'Claimed', 'Ready for Pickup' => 'bg-success',
                                                'Rejected' => 'bg-danger',
                                                'Pending' => 'bg-warning text-dark',
                                                default => 'bg-secondary',
                                            };
                                        @endphp
                                        <span class="badge {{ $statusClass }}">{{ $applicationStage }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-5">No service requests found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
</script>
@include('reports.partials.report-kit')
@endpush
