@extends('layouts.system_admin')

@section('title', 'System Activity')
@section('page_title', 'System Activity')
@section('page_subtitle', 'System Admin actions and security events (failed logins, lockouts, unlocks)')

@section('content')

    <div class="sa-card mb-3">
        <div class="p-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-auto">
                    <label class="small fw-bold text-muted d-block mb-1">Aksyon</label>
                    <select name="action" class="form-select form-select-sm" style="min-width:200px;">
                        <option value="">Lahat</option>
                        <option value="security" @selected(request('action') === 'security')>Security events lang</option>
                        @foreach(\App\Models\SystemActivityLog::FILTER_ACTIONS as $act)
                            <option value="{{ $act }}" @selected(request('action') === $act)>{{ (new \App\Models\SystemActivityLog(['action' => $act]))->actionLabel() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <label class="small fw-bold text-muted d-block mb-1">Mula</label>
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
                </div>
                <div class="col-auto">
                    <label class="small fw-bold text-muted d-block mb-1">Hanggang</label>
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm">
                </div>
                <div class="col-auto">
                    <button class="btn-sa-outline btn-sm">Filter</button>
                    <a href="{{ route('admin.system.activity') }}" class="btn-sa-outline btn-sm">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="sa-card">
        <div class="sa-table-wrap">
            <table class="sa-table">
                <thead>
                    <tr>
                        <th>Aksyon</th>
                        <th>Target</th>
                        <th>Ginawa Ni</th>
                        <th>Detalye</th>
                        <th>Petsa</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($logs as $log)
                    <tr @if($log->isSecurityEvent()) style="background:#fff8f1;" @endif>
                        <td class="fw-semibold">
                            @if($log->isSecurityEvent())
                                <i class="bi bi-shield-exclamation me-1" style="color:{{ in_array($log->action, ['login_failed', 'account_locked'], true) ? '#b42318' : '#b45309' }};" aria-hidden="true"></i>
                            @endif
                            {{ $log->actionLabel() }}
                        </td>
                        <td>
                            {{ $log->target_name ?? '—' }}
                            @if($log->target_type)
                                <span class="sa-badge sa-badge-role">{{ str_replace('_',' ', $log->target_type) }}</span>
                            @endif
                        </td>
                        <td>{{ $log->actor_name ?? 'Hindi kilala' }}</td>
                        <td class="small text-muted">{{ $log->description ?? '—' }}</td>
                        <td class="small text-muted">{{ $log->created_at->format('M d, Y g:i A') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Wala pang naka-log na aktibidad.</td></tr>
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
