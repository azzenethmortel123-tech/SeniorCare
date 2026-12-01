@extends('admin.federation.layout')

@section('title', 'Incoming Barangay Reports')
@section('page_title', 'Incoming Barangay Reports')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h2 class="h4 fw-bold mb-1">Barangay Death / Transfer Reports</h2>
            <p class="text-muted mb-0">Barangay reports about deceased, transferred or restored seniors. The Encoder implements them in the system.</p>
        </div>
        <span class="badge text-bg-warning">{{ $reports->getCollection()->whereNull('federation_forwarded_at')->where('status', 'Pending')->count() }} not yet reviewed on this page</span>
    </div>

    <div class="alert alert-info small">
        These reports are for Federation awareness. You can mark them as reviewed; the Encoder updates the senior record.
    </div>

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3"><h3 class="h6 fw-bold mb-0">Reports from Barangays</h3></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Senior</th><th>Barangay</th><th>Request type</th><th>Report</th><th>Details</th><th>Event date</th><th>Submitted</th><th>Federation</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse($reports as $report)
                        <tr>
                            <td class="fw-semibold">
                                {{ $report->senior ? $report->senior->last_name . ', ' . $report->senior->first_name : 'Senior record removed' }}
                            </td>
                            <td>{{ $report->barangay->name ?? $report->senior?->barangay?->name ?? '—' }}</td>
                            <td>{{ ucfirst($report->request_type ?? 'archive') }}</td>
                            <td><span class="badge {{ $report->request_type === 'restore' ? 'text-bg-info' : ($report->reason === 'Deceased' ? 'text-bg-danger' : 'text-bg-warning') }}">{{ $report->reason }}</span></td>
                            <td>{{ $report->notes ?: '—' }}@if(!empty($report->proof_document_path))<a href="{{ \App\Services\SeniorFiles::url($report->proof_document_path) }}" target="_blank" rel="noopener" class="d-inline-block mt-1 small"><i class="bi bi-image"></i> View document</a>@endif</td>
                            <td>{{ $report->event_date?->format('M d, Y') ?? '—' }}</td>
                            <td>{{ $report->created_at?->format('M d, Y') ?? '—' }}</td>
                            <td>
                                @if($report->federation_forwarded_at)
                                    <span class="badge text-bg-success">Reviewed {{ $report->federation_forwarded_at->format('M d, Y') }}</span>
                                @elseif($report->status === 'Pending')
                                    <form method="POST" action="{{ route('admin.federation.archive_reports.forward', $report->id) }}" data-confirm="Mark this report as reviewed?" data-confirm-ok="Mark reviewed">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success"><i class="bi bi-check2 me-1"></i>Mark reviewed</button>
                                    </form>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <span class="badge {{ $report->status === 'Pending' ? 'text-bg-warning' : ($report->status === 'Approved' ? 'text-bg-success' : 'text-bg-danger') }}">
                                    {{ $report->status === 'Pending' ? 'Waiting for the Encoder' : ($report->status === 'Approved' ? 'Implemented' : 'Rejected') }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-5">No Barangay reports have been submitted.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($reports->hasPages())
            <div class="card-footer bg-white">{{ $reports->links() }}</div>
        @endif
    </section>
@include('reports.partials.report-kit')
@endsection
