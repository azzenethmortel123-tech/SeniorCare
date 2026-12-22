@extends('admin.head.layout')

@section('title', 'Monthly Report')

@section('page_title', 'Monthly Report')

@section('page_subtitle', 'Summary of the month\'s activity')

@section('page_actions')
<div class="d-flex gap-2 no-print">
                <button type="button" class="btn btn-outline-success fw-bold" data-cover-open><i class="bi bi-file-earmark-text me-1"></i> Preview / edit cover</button>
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
@include('reports.partials.document-header', ['title' => 'Monthly OSCA Report', 'period' => ($period ?? $month)])
            <div class="content-card no-print mb-4">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-muted small text-uppercase">Month</label>
                        <input type="month" name="month" value="{{ request('month', now()->format('Y-m')) }}" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-success w-100 fw-bold">
                            <i class="bi bi-funnel-fill me-1"></i> Generate
                        </button>
                    </div>
                </form>
            </div>

            @php($details = $details ?? [])
            {{-- Part I: the numbers. Parts II to V: the records behind them. --}}
            <section class="table-card monthly-section">
                <h6 class="monthly-heading">I. Summary for {{ $period ?? $month }}</h6>
                <div class="table-responsive">
                    <table class="table custom-table" data-report-columns="off">
                        <thead><tr><th>Indicator</th><th class="text-end">Count</th></tr></thead>
                        <tbody>
                            <tr><td>New senior citizens registered</td><td class="text-end">{{ $summary['new_seniors'] ?? 0 }}</td></tr>
                            <tr><td>Events held</td><td class="text-end">{{ $summary['events'] ?? 0 }}</td></tr>
                            <tr><td>Seniors given allowances</td><td class="text-end">{{ $summary['allowances'] ?? 0 }}</td></tr>
                            <tr><td>Service requests received</td><td class="text-end">{{ $summary['services'] ?? 0 }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="table-card monthly-section">
                <h6 class="monthly-heading">II. New Senior Citizens Registered</h6>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead><tr><th>#</th><th>Name</th><th>Barangay</th><th>Sex</th><th>Birthdate</th><th>Status</th><th>Date registered</th></tr></thead>
                        <tbody>
                            @forelse($details['new_seniors'] ?? [] as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ trim($row->last_name . ', ' . $row->first_name . ' ' . $row->middle_name) }}</td>
                                    <td>{{ $row->barangay_name ?? '—' }}</td>
                                    <td>{{ $row->gender ?? '—' }}</td>
                                    <td>{{ $row->birthdate ? \Carbon\Carbon::parse($row->birthdate)->format('M d, Y') : '—' }}</td>
                                    <td>{{ $row->status ?? '—' }}</td>
                                    <td>{{ \Carbon\Carbon::parse($row->created_at)->format('M d, Y') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">No new registrations this month.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="table-card monthly-section">
                <h6 class="monthly-heading">III. Events Held</h6>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead><tr><th>#</th><th>Event</th><th>Date</th><th>Category</th><th>Audience</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse($details['events'] ?? [] as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $row->title }}</td>
                                    <td>{{ \Carbon\Carbon::parse($row->date)->format('M d, Y') }}</td>
                                    <td>{{ $row->category ?? '—' }}</td>
                                    <td>{{ $row->target_audience ?? '—' }}</td>
                                    <td>{{ ucfirst((string) ($row->approval_status ?? '—')) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">No events this month.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="table-card monthly-section">
                <h6 class="monthly-heading">IV. Allowance Releases</h6>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead><tr><th>#</th><th>Release</th><th>Date released</th><th>Type</th><th>Funding</th><th class="text-end">Beneficiaries</th><th class="text-end">Claimed</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                            @forelse($details['allowances'] ?? [] as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $row->title ?: ('Release #' . $row->allowance_release_id) }}</td>
                                    <td>{{ \Carbon\Carbon::parse($row->date_released)->format('M d, Y') }}</td>
                                    <td>{{ $row->release_type ? ucwords(str_replace('_', ' ', $row->release_type)) : '—' }}</td>
                                    <td>{{ $row->funding_agency ?: '—' }}</td>
                                    <td class="text-end">{{ number_format((int) $row->beneficiaries) }}</td>
                                    <td class="text-end">{{ number_format((int) $row->claimed) }}</td>
                                    <td class="text-end">{{ $row->amount !== null ? '₱' . number_format((float) $row->amount, 2) : '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-muted">No allowance releases this month.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="table-card monthly-section">
                <h6 class="monthly-heading">V. Service Requests</h6>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead><tr><th>#</th><th>Service</th><th>Senior</th><th>Barangay</th><th>Date filed</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse($details['services'] ?? [] as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $row->service_name }}</td>
                                    <td>{{ trim(($row->last_name ?? '') . ', ' . ($row->first_name ?? ''), ', ') ?: '—' }}</td>
                                    <td>{{ $row->barangay_name ?? '—' }}</td>
                                    <td>{{ \Carbon\Carbon::parse($row->created_at)->format('M d, Y') }}</td>
                                    <td>{{ $row->step_status ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">No service requests this month.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="print-document-footer">
                <div class="print-signature">Prepared by</div>
                <div class="print-signature">Noted by: OSCA Head</div>
            </div>
            <style>
                .monthly-section { margin-bottom: 18px; }
                .monthly-heading { margin: 0 0 10px; padding: 0 4px; color: #17381a; font-weight: 800; }
                @media print { .monthly-section { margin-bottom: 8mm; overflow: visible !important; break-inside: auto; } .monthly-heading { padding: 0; font-size: 11pt; } }
            </style>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
</script>
@include('reports.partials.report-kit')
<style>
    @media print {
        .monthly-section .table-responsive { display: block !important; overflow: visible !important; }
        html body .monthly-section table.custom-table { display: table !important; table-layout: auto !important; }
        html body .monthly-section table.custom-table thead { display: table-header-group !important; }
        html body .monthly-section table.custom-table tbody { display: table-row-group !important; }
        html body .monthly-section table.custom-table tr { display: table-row !important; }
        html body .monthly-section table.custom-table th,
        html body .monthly-section table.custom-table td { display: table-cell !important; position: static !important; }
        html body .monthly-section table.custom-table th::before,
        html body .monthly-section table.custom-table td::before,
        html body .monthly-section table.custom-table th::after,
        html body .monthly-section table.custom-table td::after { display: none !important; content: none !important; }
    }
</style>
@endpush
