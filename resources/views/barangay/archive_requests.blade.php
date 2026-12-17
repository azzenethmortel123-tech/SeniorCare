@extends('layouts.barangay')
@section('title', 'Archive / Restore Requests')
@section('page_title', 'Archive / Restore Requests')
@section('page_subtitle', 'Track Barangay reports and OSCA Head decisions')

@section('content')
    <section class="content-card overflow-hidden">
        <div class="p-3 border-bottom">
            <h2 class="h6 fw-bold mb-1">Request History</h2>
            <p class="small text-muted mb-0">Requests pass from the Barangay to Federation, then to OSCA Head for a final decision.</p>
        </div>
        <div class="table-responsive">
            <table class="table custom-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Senior</th>
                        <th>Request</th>
                        <th>Report details</th>
                        <th>Submitted</th>
                        <th>Head decision</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $request)
                        <tr>
                            <td class="fw-semibold">
                                {{ $request->senior ? $request->senior->last_name . ', ' . $request->senior->first_name : 'Senior record removed' }}
                            </td>
                            <td>
                                {{ ucfirst($request->request_type ?? 'archive') }} · {{ $request->reason }}
                                @if(($request->request_type ?? 'archive') !== 'restore' && $request->reason === 'Transferred')
                                    <div class="mt-1">@include('partials.category_forms', ['category' => 'transfer_out', 'compact' => true])</div>
                                @endif
                            </td>
                            <td>
                                {{ $request->notes ?: '—' }}
                                @if($request->review_notes)
                                    <small class="text-muted d-block">OSCA Head remarks: {{ $request->review_notes }}</small>
                                @endif
                            </td>
                            <td>{{ $request->created_at?->format('M d, Y') ?? '—' }}</td>
                            <td>
                                <span class="badge {{ $request->status === 'Pending' ? 'text-bg-warning' : ($request->status === 'Approved' ? 'text-bg-success' : 'text-bg-danger') }}">
                                    {{ $request->status }}
                                </span>
                                @if($request->reviewed_at)
                                    <small class="text-muted d-block">{{ $request->reviewed_at->format('M d, Y') }}</small>
                                @elseif($request->federation_forwarded_at)
                                    <small class="text-muted d-block">Forwarded to OSCA Head</small>
                                @else
                                    <small class="text-muted d-block">Awaiting Federation review</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">No archive or restore requests have been submitted.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($requests->hasPages())
            <div class="p-3">{{ $requests->links() }}</div>
        @endif
    </section>
@endsection
