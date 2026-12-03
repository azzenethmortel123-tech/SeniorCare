@extends('admin.mswdo.layout')

@section('title', $report->title)

@section('content')
    <a href="{{ route('admin.mswdo.reports') }}" class="btn btn-sm btn-outline-secondary mb-3">
        <i class="bi bi-arrow-left me-1"></i> Back to reports
    </a>

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h2 class="h6 fw-bold mb-1">{{ $report->title }}</h2>
            <small class="text-muted">
                Sent by {{ $report->submitted_by_name }} on {{ $report->created_at?->format('M d, Y g:i A') }}
                · {{ $report->senior_count }} senior record(s)
            </small>
            @php
                $reportFilters = $report->filters ?? [];
                $snapshotBarangays = collect($report->senior_snapshot ?? [])->pluck('barangay')->filter()->unique()->join(', ');
            @endphp
            <div class="small text-muted mt-1">
                Status: {{ $reportFilters['status'] ?? '—' }}
                · Barangay: {{ !empty($reportFilters['barangay_id']) ? ($snapshotBarangays ?: 'Selected barangay') : 'All barangays' }}
                @if(!empty($reportFilters['from_date']) || !empty($reportFilters['to_date']))
                    · Registration dates: {{ $reportFilters['from_date'] ?? 'Any start date' }} to {{ $reportFilters['to_date'] ?? 'Current date' }}
                @endif
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>OSCA ID</th><th>Name</th><th>Barangay</th><th>Status</th><th>Date Registered</th></tr>
                </thead>
                <tbody>
                    @forelse($report->senior_snapshot ?? [] as $senior)
                        <tr>
                            <td>{{ $senior['osca_id'] ?? '—' }}</td>
                            <td class="fw-semibold">{{ $senior['name'] ?? '—' }}</td>
                            <td>{{ $senior['barangay'] ?? '—' }}</td>
                            <td>{{ $senior['status'] ?? '—' }}</td>
                            <td>{{ !empty($senior['registered_at']) ? \Carbon\Carbon::parse($senior['registered_at'])->format('M d, Y') : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">No senior records in this report.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@include('reports.partials.report-kit')
@endsection
