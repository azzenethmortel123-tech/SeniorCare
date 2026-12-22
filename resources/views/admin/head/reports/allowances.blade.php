@extends('admin.head.layout')

@section('title', 'Allowance Release Report')

@section('page_title', 'Allowance Release Report')

@section('page_subtitle', 'Releases, claims and amounts given')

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
@include('reports.partials.document-header', ['title' => 'Allowance Report'])
            <div class="content-card no-print mb-4">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-muted small text-uppercase">Barangay</label>
                        <select name="barangay" class="form-select">
                            <option value="">All Barangays</option>
                            @foreach($barangays ?? [] as $b)
                                <option value="{{ is_object($b) ? $b->name : $b }}" {{ request('barangay') == (is_object($b) ? $b->name : $b) ? 'selected' : '' }}>
                                    {{ is_object($b) ? $b->name : $b }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-muted small text-uppercase">Status</label>
                        <select name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="Claimed" {{ request('status') == 'Claimed' ? 'selected' : '' }}>Claimed</option>
                            <option value="Not Yet Claimed" {{ request('status') == 'Not Yet Claimed' ? 'selected' : '' }}>Not Yet Claimed</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-success w-100 fw-bold">
                            <i class="bi bi-funnel-fill me-1"></i> Filter
                        </button>
                    </div>
                </form>
            </div>

            <div class="content-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold m-0">Allowance Releases</h6>
                    <span class="badge bg-warning text-dark">{{ isset($allowances) ? (is_countable($allowances) ? count($allowances) : $allowances->count()) : 0 }} records</span>
                </div>
                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Release ID</th>
                                <th>Beneficiary</th>
                                <th>Barangay</th>
                                <th>Date Released</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($allowances ?? [] as $i => $a)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td class="fw-bold text-secondary">#{{ $a->id }}</td>
                                    <td>{{ $a->last_name }}, {{ $a->first_name }}</td>
                                    <td>{{ $a->barangay ?? 'N/A' }}</td>
                                    <td>{{ $a->date_released ?? 'N/A' }}</td>
                                    <td>
                                        @if(($a->status ?? '') == 'Claimed')
                                            <span class="badge bg-success">Claimed</span>
                                        @else
                                            <span class="badge bg-warning text-dark">{{ $a->status ?? 'Not Yet Claimed' }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-5">No allowance records found.</td></tr>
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
