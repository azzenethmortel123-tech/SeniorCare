@extends('admin.head.layout')

@section('title')
System Reports & Analytics
@endsection

@section('page_title')
System Reports & Analytics
@endsection

@section('page_subtitle', 'Pick a report to view, print or export')

@push('styles')
<style>
</style>
<link rel="stylesheet" href="{{ asset('assets/css/pages/shared-1.css') }}?v=1">
<style>

    </style>
<style>@include('admin.head.reports._formal-overrides')</style>
@endpush

@section('content')
<!-- Summary Metrics -->
            @include('reports.partials.document-header', ['title' => 'OSCA Reports Summary'])
            <div class="row g-3 mb-4">
                <div class="col-xl-3 col-md-6">
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Total Seniors</div>
                            <h4 class="metric-value">{{ $summary['total_seniors'] ?? 0 }}</h4>
                        </div>
                        <div class="metric-icon bg-success-subtle text-success">
                            <i class="bi bi-people-fill"></i>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Total Events</div>
                            <h4 class="metric-value">{{ $summary['total_events'] ?? 0 }}</h4>
                        </div>
                        <div class="metric-icon bg-primary-subtle text-primary">
                            <i class="bi bi-calendar-event-fill"></i>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Allowance Releases</div>
                            <h4 class="metric-value">{{ $summary['total_allowances'] ?? 0 }}</h4>
                        </div>
                        <div class="metric-icon bg-warning-subtle text-warning">
                            <i class="bi bi-cash-stack"></i>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Archived Events</div>
                            <h4 class="metric-value">{{ $summary['archived_events'] ?? 0 }}</h4>
                        </div>
                        <div class="metric-icon bg-secondary-subtle text-secondary">
                            <i class="bi bi-archive-fill"></i>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Archived Announcements</div>
                            <h4 class="metric-value">{{ $summary['archived_announcements'] ?? 0 }}</h4>
                        </div>
                        <div class="metric-icon bg-secondary-subtle text-secondary">
                            <i class="bi bi-megaphone-fill"></i>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Archived Allowances</div>
                            <h4 class="metric-value">{{ $summary['archived_allowance_releases'] ?? 0 }}</h4>
                        </div>
                        <div class="metric-icon bg-secondary-subtle text-secondary">
                            <i class="bi bi-cash-stack"></i>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Service Requests</div>
                            <h4 class="metric-value">{{ $summary['total_services'] ?? 0 }}</h4>
                            @php $serviceOutcomes = $summary['service_outcomes'] ?? []; @endphp
                            <div class="small fw-semibold mt-1">
                                <a href="{{ route('admin.reports.services', ['outcome' => 'pending']) }}" class="text-decoration-none d-inline-block py-1 osca-tap" style="color:#8F4A08;">Pending {{ $serviceOutcomes['pending'] ?? 0 }}</a>
                                <span class="text-muted">·</span>
                                <a href="{{ route('admin.reports.services', ['outcome' => 'completed']) }}" class="text-decoration-none d-inline-block py-1 osca-tap" style="color:#1F6B3D;">Completed {{ $serviceOutcomes['completed'] ?? 0 }}</a>
                                <span class="text-muted">·</span>
                                <a href="{{ route('admin.reports.services', ['outcome' => 'rejected']) }}" class="text-decoration-none d-inline-block py-1 osca-tap" style="color:#A61F14;">Rejected {{ $serviceOutcomes['rejected'] ?? 0 }}</a>
                            </div>
                        </div>
                        <div class="metric-icon bg-info-subtle text-info">
                            <i class="bi bi-grid-fill"></i>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Incentives Claimed</div>
                            <h4 class="metric-value">{{ $summary['total_incentives_claimed'] ?? 0 }}</h4>
                        </div>
                        <div class="metric-icon bg-warning-subtle text-warning">
                            <i class="bi bi-cake2-fill"></i>
                        </div>
                    </div>
                </div>
            </div>



            @include('reports.partials.viewer', ['viewerReports' => \App\Services\ReportCatalog::head(), 'viewerReleases' => \App\Services\ReportCatalog::releases()])
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@include('reports.partials.report-kit')
@endpush
