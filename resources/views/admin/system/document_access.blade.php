@extends('layouts.system_admin')

@section('title', 'Document Access Log')
@section('page_title', 'Document Access Log')
@section('page_subtitle', 'Data Privacy Act: which officer opened which senior\'s documents, and when')

@section('content')
    <div class="sa-card mb-3">
        <div class="p-3">
            <div class="small text-muted mb-3">
                Recorded each time an officer opens an ID, certificate, application file or proof of a senior.
                <details class="mt-1"><summary>Learn more</summary>Face photos shown in lists are not recorded, and the same officer opening the same file again within
                {{ \App\Services\DocumentAccessLog::REPEAT_MINUTES }} minutes counts once. Records are kept for
                {{ \App\Services\DocumentAccessLog::KEEP_YEARS }} years.</details>
            </div>
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-md">
                    <label class="small fw-bold text-muted d-block mb-1" for="daQ">Senior or officer</label>
                    <input type="search" id="daQ" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Name or OSCA ID">
                </div>
                <div class="col-6 col-md-auto">
                    <label class="small fw-bold text-muted d-block mb-1" for="daRole">Role</label>
                    <select id="daRole" name="role" class="form-select form-select-sm" style="min-width:170px;">
                        <option value="">All roles</option>
                        @foreach(['head_admin', 'encoder', 'federation_president', 'barangay_admin', 'system_admin'] as $role)
                            <option value="{{ $role }}" @selected(request('role') === $role)>{{ \App\Services\DocumentAccessLog::roleLabel($role) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-auto">
                    <label class="small fw-bold text-muted d-block mb-1" for="daFrom">From</label>
                    <input type="date" id="daFrom" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-auto">
                    <label class="small fw-bold text-muted d-block mb-1" for="daTo">To</label>
                    <input type="date" id="daTo" name="to" value="{{ request('to') }}" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-auto">
                    <button class="btn-sa-outline btn-sm">Filter</button>
                    <a href="{{ route('admin.system.document_access') }}" class="btn-sa-outline btn-sm">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="sa-card">
        @unless($ready)
            <div class="p-4 text-muted">The access log table is not set up yet. Run the database migrations.</div>
        @else
            <div class="sa-table-wrap">
                <table class="sa-table">
                    <thead>
                        <tr>
                            <th>When</th>
                            <th>Senior</th>
                            <th>Document</th>
                            <th>Opened by</th>
                            <th>IP address</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="small text-nowrap">{{ \Illuminate\Support\Carbon::parse($log->viewed_at)->format('M d, Y g:i A') }}</td>
                            <td>
                                {{ $log->last_name ? $log->last_name . ', ' . $log->first_name : 'Senior #' . $log->senior_id }}
                                @if($log->osca_id_no)<div class="small text-muted">{{ $log->osca_id_no }}</div>@endif
                            </td>
                            <td>{{ $log->document_label ?: 'Document' }}</td>
                            <td>
                                {{ $log->viewer_name ?: '—' }}
                                <span class="sa-badge sa-badge-role">{{ \App\Services\DocumentAccessLog::roleLabel($log->viewer_role) }}</span>
                            </td>
                            <td class="small text-muted">{{ $log->ip_address ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No document was opened{{ request()->hasAny(['q', 'role', 'from', 'to']) ? ' that matches the filter' : ' yet' }}.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($logs->hasPages())
                <div class="p-3 border-top">{{ $logs->links() }}</div>
            @endif
        @endunless
    </div>
@endsection
