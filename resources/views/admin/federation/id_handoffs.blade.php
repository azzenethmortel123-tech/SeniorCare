@extends('admin.federation.layout')

@section('title', 'OSCA ID Handoffs')
@section('page_title', 'OSCA ID Handoffs')
@section('page_subtitle', 'OSCA IDs generated and ready for pickup')

@section('content')
    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h2 class="h6 fw-bold mb-1">OSCA ID Generation and Pickup Status</h2>
            <p class="text-muted small mb-0">Barangay Admins and seniors are notified automatically when an ID is marked ready for pickup.</p>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Senior</th><th>OSCA ID</th><th>Barangay</th><th>Generated</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($handoffs as $handoff)
                        <tr>
                            <td class="fw-semibold">{{ $handoff->last_name }}, {{ $handoff->first_name }} {{ $handoff->middle_name }}</td>
                            <td class="fw-bold">{{ $handoff->osca_id_no }}</td>
                            <td>{{ $handoff->barangay_name ?? '—' }}</td>
                            <td>{{ $handoff->federation_notified_at ? \Carbon\Carbon::parse($handoff->federation_notified_at)->format('M d, Y') : '—' }}</td>
                            <td>
                                @if($handoff->collected_at)
                                    <span class="badge text-bg-success">Collected</span>
                                @elseif($handoff->id_ready_at)
                                    <span class="badge text-bg-info">Ready for Pickup</span>
                                @else
                                    <span class="badge text-bg-warning">Generated · In Preparation</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">No OSCA IDs have been generated yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($handoffs->hasPages()) <div class="card-footer bg-white">{{ $handoffs->links() }}</div> @endif
    </section>
@endsection
