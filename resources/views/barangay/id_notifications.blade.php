@extends('layouts.barangay')
@section('title', 'OSCA ID Notifications')
@section('page_title', 'OSCA ID Notifications')
@section('page_subtitle', 'Track issued OSCA IDs and record collection')

@section('page_actions')
    <span class="badge text-bg-warning">{{ $handoffs->total() }} pending</span>
@endsection

@push('styles')
    <style>
        .workflow-card { border: 1px solid var(--os-border-strong, #cbd5e1); background: #fff; }
        .workflow-card th { background: var(--os-ivory-2, #f8fafc); color: var(--os-text-soft, #334155); font-size: .75rem; text-transform: uppercase; }
    </style>
@endpush

@section('content')
<section class="workflow-card">
    <div class="p-3 border-bottom">
        <h2 class="h6 fw-bold mb-0">IDs Ready for Pickup</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Senior</th><th>OSCA ID</th><th>Ready Since</th><th class="text-end">Action</th></tr></thead>
            <tbody>
                @forelse($handoffs as $handoff)
                    <tr>
                        <td class="fw-semibold">{{ $handoff->last_name }}, {{ $handoff->first_name }} {{ $handoff->middle_name }}</td>
                        <td class="fw-bold">{{ $handoff->osca_id_no }}</td>
                        <td>{{ \Carbon\Carbon::parse($handoff->id_ready_at)->format('M d, Y') }}</td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('barangay.seniors.id_collected', $handoff->senior_id) }}" data-confirm="Confirm that this senior has collected their OSCA ID?">
                                @csrf
                                <button class="btn btn-sm btn-success" type="submit"><i class="bi bi-check2-circle me-1"></i>Mark Collected</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-5">No OSCA IDs are awaiting pickup.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($handoffs->hasPages()) <div class="p-3">{{ $handoffs->links() }}</div> @endif
</section>
@endsection
