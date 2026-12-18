@extends('layouts.system_admin')

@section('title', 'System Activity')
@section('page_title', 'System Activity')
@section('page_subtitle', 'System Admin actions and security events (failed logins, lockouts, unlocks)')

@section('content')

    <div class="sa-card mb-3">
        <div class="p-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-auto">
                    <label class="small fw-bold text-muted d-block mb-1">Action</label>
                    <select name="action" class="form-select form-select-sm" style="min-width:200px;">
                        <option value="">All</option>
                        <option value="security" @selected(request('action') === 'security')>Security events only</option>
                        <option value="after_hours" @selected(request('action') === 'after_hours')>Outside office hours (8 AM–5 PM, Mon–Fri)</option>
                        <option value="late_night" @selected(request('action') === 'late_night')>Late night only (10 PM–5 AM)</option>
                        @foreach(\App\Models\SystemActivityLog::FILTER_ACTIONS as $act)
                            <option value="{{ $act }}" @selected(request('action') === $act)>{{ (new \App\Models\SystemActivityLog(['action' => $act]))->actionLabel() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <label class="small fw-bold text-muted d-block mb-1">From</label>
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
                </div>
                <div class="col-auto">
                    <label class="small fw-bold text-muted d-block mb-1">To</label>
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm">
                </div>
                <div class="col-auto">
                    <button class="btn-sa-outline btn-sm">Filter</button>
                    <a href="{{ route('admin.system.activity') }}" class="btn-sa-outline btn-sm">Clear</a>
                </div>
            </form>
        </div>
    </div>

    @if(!empty($afterHours))
        <div class="alert alert-warning d-flex gap-2 align-items-start mb-3" role="note">
            <i class="bi bi-moon-stars-fill mt-1" aria-hidden="true"></i>
            <div><strong>Outside office hours.</strong> Office hours are 8:00 AM to 5:00 PM, Monday to Friday. Shown: sign-ins, failed sign-ins and actions done outside them{{ request('from') ? '' : ' in the last 30 days' }}. Use of the system is noted once an hour per person.</div>
        </div>
    @endif

    <div class="sa-card">
        <div class="sa-table-wrap">
            <table class="sa-table">
                <thead>
                    <tr>
                        <th>Action</th>
                        <th>Target</th>
                        <th>Done By</th>
                        <th>Details</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($logs as $log)
                    <tr @if($log->isSecurityEvent()) style="background:var(--os-warning-soft, #fff8f1);" @endif>
                        <td class="fw-semibold">
                            @if($log->isSecurityEvent())
                                <i class="bi bi-shield-exclamation me-1" style="color:{{ in_array($log->action, ['login_failed', 'account_locked'], true) ? 'var(--os-danger, #b42318)' : 'var(--os-warning, #b45309)' }};" aria-hidden="true"></i>
                            @endif
                            {{ $log->actionLabel() }}
                        </td>
                        <td>
                            {{ $log->target_name ?? '—' }}
                            @if($log->target_type)
                                <span class="sa-badge sa-badge-role">{{ str_replace('_',' ', $log->target_type) }}</span>
                            @endif
                        </td>
                        <td>{{ $log->actor_name ?? 'Unknown' }}</td>
                        <td class="small text-muted">{{ \App\Models\SystemActivityLog::english($log->description) ?? '—' }}</td>
                        <td class="small text-muted">{{ $log->created_at->format('D, M d, Y g:i A') }}
                            @if(\App\Services\OfficeHours::isOutside($log->created_at))
                                <span class="sa-badge d-inline-block mt-1" style="background:{{ \App\Services\OfficeHours::isLateNight($log->created_at) ? '#fde8e8;color:#9b1c1c' : '#fff4e0;color:#8a5a00' }}"><i class="bi bi-moon-stars me-1" aria-hidden="true"></i>{{ \App\Services\OfficeHours::label($log->created_at) }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No activity logged yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="p-3 border-top">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

@endsection
