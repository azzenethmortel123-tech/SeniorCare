@extends('layouts.system_admin')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')
@section('page_subtitle', 'System status, security and backups')

@section('content')
@php
    $security = $snapshot['security'];
    $errors24h = $snapshot['errors']['count_24h'];
    $backup = $snapshot['backups'];
    $issueCount = collect([
        $snapshot['database']['ok'], $snapshot['storage']['ok'], $backup['ok'],
        $snapshot['mail']['ok'], ! $snapshot['app']['maintenance'],
    ])->reject()->count();
@endphp

@include('partials.admin_todo')
<section class="osca-stat-grid is-six" aria-label="System summary">
    <a href="{{ route('admin.system.activity', ['action' => 'login_failed']) }}" class="osca-stat {{ $security['failed_logins_24h'] > 0 ? 'tone-red' : 'tone-green' }}">
        <span class="osca-stat-icon"><i class="bi bi-shield-exclamation"></i></span>
        <span>
            <span class="osca-stat-value d-block">{{ number_format($security['failed_logins_24h']) }}</span>
            <span class="osca-stat-label d-block">Failed logins (24 hours)</span>
        </span>
    </a>
    <a href="{{ route('admin.system.accounts') }}" class="osca-stat {{ $security['locked_now'] > 0 ? 'tone-gold' : 'tone-green' }}">
        <span class="osca-stat-icon"><i class="bi bi-lock-fill"></i></span>
        <span>
            <span class="osca-stat-value d-block">{{ number_format($security['locked_now']) }}</span>
            <span class="osca-stat-label d-block">Locked accounts</span>
        </span>
    </a>
    <a href="{{ route('admin.system.unlock_requests') }}" class="osca-stat {{ $security['pending_unlocks'] > 0 ? 'tone-gold' : 'tone-green' }}">
        <span class="osca-stat-icon"><i class="bi bi-unlock-fill"></i></span>
        <span>
            <span class="osca-stat-value d-block">{{ number_format($security['pending_unlocks']) }}</span>
            <span class="osca-stat-label d-block">Pending unlock request</span>
            @if($security['pending_unlocks'] > 0)
                <span class="osca-stat-hint">Needs review</span>
            @endif
        </span>
    </a>
    <a href="{{ route('admin.system.activity', ['action' => 'after_hours', 'from' => now()->subDays(6)->toDateString()]) }}" class="osca-stat {{ $afterHours['late_night'] > 0 ? 'tone-red' : ($afterHours['total'] > 0 ? 'tone-gold' : 'tone-green') }}">
        <span class="osca-stat-icon"><i class="bi bi-moon-stars-fill"></i></span>
        <span>
            <span class="osca-stat-value d-block">{{ number_format($afterHours['total']) }}</span>
            <span class="osca-stat-label d-block">After-hours activity (7 days)</span>
            @if($afterHours['late_night'] > 0)
                <span class="osca-stat-hint">{{ $afterHours['late_night'] }} late at night</span>
            @elseif($afterHours['total'] > 0)
                <span class="osca-stat-hint">{{ $afterHours['people'] }} {{ \Illuminate\Support\Str::plural('person', $afterHours['people']) }}</span>
            @endif
        </span>
    </a>
    <a href="{{ route('admin.system.health') }}#errors" class="osca-stat {{ $errors24h > 0 ? 'tone-red' : 'tone-green' }}">
        <span class="osca-stat-icon"><i class="bi bi-bug-fill"></i></span>
        <span>
            <span class="osca-stat-value d-block">{{ number_format($errors24h) }}</span>
            <span class="osca-stat-label d-block">System errors (24 hours)</span>
        </span>
    </a>
    <a href="{{ route('admin.system.settings', ['section' => 'backup']) }}" class="osca-stat {{ $backup['ok'] ? 'tone-green' : 'tone-gold' }}">
        <span class="osca-stat-icon"><i class="bi bi-cloud-arrow-down-fill"></i></span>
        <span>
            <span class="osca-stat-value d-block">{{ $backup['last_at'] ? $backup['last_at']->diffForHumans() : 'None yet' }}</span>
            <span class="osca-stat-label d-block">Last backup</span>
            @unless($backup['ok'])
                <span class="osca-stat-hint">Create a new backup</span>
            @endunless
        </span>
    </a>
</section>

<div class="row g-3">
    <div class="col-xl-5">
        <section class="osca-panel h-100">
            <div class="osca-panel-head">
                <div class="osca-panel-title">
                    <span class="osca-panel-icon"><i class="bi bi-heart-pulse-fill"></i></span>
                    <div>
                        <h2>System Status</h2>
                        <p>{{ $issueCount === 0 ? 'Everything is working normally.' : $issueCount . ' item(s) need attention.' }}</p>
                    </div>
                </div>
                <div class="osca-panel-actions">
                    <a href="{{ route('admin.system.health') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-right"></i> Details</a>
                </div>
            </div>
            @include('admin.system.partials.health_status', ['snapshot' => $snapshot])
        </section>
    </div>

    <div class="col-xl-7">
        <section class="osca-panel h-100">
            <div class="osca-panel-head">
                <div class="osca-panel-title">
                    <span class="osca-panel-icon"><i class="bi bi-shield-lock-fill"></i></span>
                    <div>
                        <h2>Recent Security Events</h2>
                        <p>Failed logins, lockouts, and unlocks.</p>
                    </div>
                </div>
                <div class="osca-panel-actions">
                    <a href="{{ route('admin.system.activity', ['action' => 'security']) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> View all</a>
                </div>
            </div>
            <div class="osca-panel-body">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Event</th>
                                <th>Account</th>
                                <th>Details</th>
                                <th>When</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($security['recent_events'] as $event)
                                <tr>
                                    <td class="fw-semibold">
                                        <i class="bi bi-shield-exclamation me-1" style="color:{{ in_array($event->action, ['login_failed', 'account_locked'], true) ? 'var(--os-danger, #b42318)' : 'var(--os-success, #2f7d3a)' }};" aria-hidden="true"></i>
                                        {{ $event->actionLabel() }}
                                    </td>
                                    <td>
                                        {{ $event->target_name ?? '—' }}
                                        @if($event->target_type)
                                            <span class="badge bg-secondary-subtle text-secondary-emphasis">{{ str_replace('_', ' ', $event->target_type) }}</span>
                                        @endif
                                    </td>
                                    <td class="small text-muted">{{ \App\Models\SystemActivityLog::english($event->description) ?? '—' }}</td>
                                    <td class="small text-muted text-nowrap" title="{{ $event->created_at->format('M d, Y g:i A') }}">{{ $event->created_at->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center"><i class="bi bi-shield-check fs-1"></i>No security events recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</div>

<section class="osca-panel mt-3">
    <div class="osca-panel-head">
        <div class="osca-panel-title">
            <span class="osca-panel-icon"><i class="bi bi-lightning-charge-fill"></i></span>
            <div><h2>Quick Actions</h2></div>
        </div>
    </div>
    <div class="osca-panel-body d-flex flex-wrap gap-2">
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.system.accounts.create') }}"><i class="bi bi-person-plus"></i> Create account</a>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.system.unlock_requests') }}"><i class="bi bi-unlock"></i> Unlock requests</a>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.system.reset_password') }}"><i class="bi bi-key"></i> Reset password</a>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.system.settings', ['section' => 'backup']) }}"><i class="bi bi-cloud-arrow-down"></i> Database backup</a>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.system.settings', ['section' => 'security']) }}"><i class="bi bi-shield-lock"></i> Security settings</a>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.system.settings', ['section' => 'general']) }}"><i class="bi bi-cone-striped"></i> Maintenance mode</a>
    </div>
</section>
@endsection
