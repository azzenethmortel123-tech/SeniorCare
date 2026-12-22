@extends('admin.head.layout')

@section('title', 'Claimed vs Unclaimed Report')

@section('page_title', 'Claimed vs Unclaimed Report')

@section('page_subtitle', 'Claimed and unclaimed benefits per release')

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
@include('reports.partials.document-header', ['title' => 'Claimed and Unclaimed Assistance Report'])
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="metric-card">
                        <div class="text-muted small fw-bold text-uppercase mb-1">Total Releases</div>
                        <h3 class="fw-bold mb-0">{{ $total ?? 0 }}</h3>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="metric-card">
                        <div class="text-muted small fw-bold text-uppercase mb-1">Claimed</div>
                        <h3 class="fw-bold mb-0 text-success">{{ $claimed ?? 0 }}</h3>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="metric-card">
                        <div class="text-muted small fw-bold text-uppercase mb-1">Not Yet Claimed</div>
                        <h3 class="fw-bold mb-0 text-warning">{{ $unclaimed ?? 0 }}</h3>
                    </div>
                </div>
            </div>

            <div class="content-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold m-0">Detailed Breakdown</h6>
                </div>
                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Beneficiary</th>
                                <th>Barangay</th>
                                <th>Date Released</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(collect($records ?? []) as $i => $r)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ data_get($r, 'last_name') }}, {{ data_get($r, 'first_name') }}</td>
                                    <td>{{ data_get($r, 'barangay', 'N/A') }}</td>
                                    <td>{{ data_get($r, 'date_released', 'N/A') }}</td>
                                    <td>
                                        @if(data_get($r, 'status', '') == 'Claimed')
                                            <span class="badge bg-success">Claimed</span>
                                        @else
                                            <span class="badge bg-warning text-dark">Not Yet Claimed</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-5">No records found.</td></tr>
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
