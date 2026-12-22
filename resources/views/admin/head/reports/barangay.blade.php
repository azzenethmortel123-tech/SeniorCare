@extends('admin.head.layout')

@section('title', 'Barangay Report')

@section('page_title', 'Barangay Report')

@section('page_subtitle', 'Senior counts and activity per barangay')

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
@include('reports.partials.document-header', ['title' => 'Senior Citizens by Barangay'])
            <div class="content-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold m-0">Seniors per Barangay</h6>
                    <span class="badge bg-danger">{{ isset($barangayData) ? (is_countable($barangayData) ? count($barangayData) : $barangayData->count()) : 0 }} barangays</span>
                </div>
                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Barangay</th>
                                <th>Total Seniors</th>
                                <th>Male</th>
                                <th>Female</th>
                                <th>Approved</th>
                                <th>Pending</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($barangayData ?? [] as $i => $b)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td class="fw-bold text-success">{{ $b->barangay ?? $b->name ?? 'N/A' }}</td>
                                    <td class="fw-bold">{{ $b->total ?? 0 }}</td>
                                    <td>{{ $b->male ?? 0 }}</td>
                                    <td>{{ $b->female ?? 0 }}</td>
                                    <td><span class="badge bg-success">{{ $b->approved ?? 0 }}</span></td>
                                    <td><span class="badge bg-warning text-dark">{{ $b->pending ?? 0 }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-5">No barangay data found.</td></tr>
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
