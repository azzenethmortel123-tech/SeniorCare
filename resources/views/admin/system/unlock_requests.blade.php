@extends('layouts.system_admin')

@section('title', 'Unlock Requests')
@section('page_title', 'Senior Unlock Requests')
@section('page_subtitle', 'Review requests from locked senior accounts')

@section('content')
<div class="sa-card">
    <div class="sa-card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-unlock-fill me-1"></i> Account Unlock Requests</span>
        <span class="sa-badge sa-badge-role">{{ $requests->where('status', 'Pending')->count() }} pending</span>
    </div>
    <div class="sa-table-wrap">
        <table class="sa-table">
            <thead>
                <tr>
                    <th>Senior</th>
                    <th>Username</th>
                    <th>Lock Details</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Requested</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            @forelse($requests as $unlockRequest)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $unlockRequest->last_name }}, {{ $unlockRequest->first_name }}</div>
                        <div class="small text-muted">{{ $unlockRequest->email }}</div>
                    </td>
                    <td>{{ $unlockRequest->username }}</td>
                    <td class="small">
                        <div>{{ $unlockRequest->failed_login_attempts }} failed attempt(s)</div>
                        <div class="text-muted">Until {{ $unlockRequest->login_locked_until ? \Carbon\Carbon::parse($unlockRequest->login_locked_until)->format('M d, Y g:i A') : '—' }}</div>
                    </td>
                    <td class="small text-muted">{{ $unlockRequest->reason ?: '—' }}</td>
                    <td>
                        <span class="sa-badge {{ $unlockRequest->status === 'Pending' ? 'sa-badge-inactive' : ($unlockRequest->status === 'Approved' ? 'sa-badge-active' : 'sa-badge-role') }}">
                            {{ $unlockRequest->status }}
                        </span>
                        @if($unlockRequest->reviewer_note)
                            <div class="small text-muted mt-1">{{ $unlockRequest->reviewer_note }}</div>
                        @endif
                    </td>
                    <td class="small text-muted">{{ \Carbon\Carbon::parse($unlockRequest->requested_at)->format('M d, Y g:i A') }}</td>
                    <td>
                        @if($unlockRequest->status === 'Pending')
                            <div class="d-flex gap-1">
                                <form method="POST" action="{{ route('admin.system.unlock_requests.approve', $unlockRequest->id) }}">
                                    @csrf
                                    <button type="submit" class="btn-sa-success btn-sm"><i class="bi bi-unlock me-1"></i>Unlock</button>
                                </form>
                                <form method="POST" action="{{ route('admin.system.unlock_requests.reject', $unlockRequest->id) }}">
                                    @csrf
                                    <button type="submit" class="btn-sa-danger btn-sm">Reject</button>
                                </form>
                            </div>
                        @else
                            <span class="small text-muted">Reviewed</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Wala pang unlock requests.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
