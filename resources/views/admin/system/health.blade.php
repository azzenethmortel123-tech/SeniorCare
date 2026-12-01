@extends('layouts.system_admin')

@section('title', 'System Health')
@section('page_title', 'System Health')
@section('page_subtitle', 'Database, storage, email, backups and system errors')

@section('content')
@php
    $app = $snapshot['app'];
    $storage = $snapshot['storage'];
    $logErrors = $snapshot['errors'];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-muted small mb-0"><i class="bi bi-clock me-1"></i> Sinuri noong {{ now()->format('M d, Y g:i:s A') }}</p>
    <a href="{{ route('admin.system.health') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-clockwise"></i> I-refresh</a>
</div>

@if($app['debug'] && $app['environment'] === 'production')
    <div class="alert alert-danger"><i class="bi bi-exclamation-octagon-fill me-1"></i> <strong>APP_DEBUG</strong> is on in production. The public may see error details. Set <code>APP_DEBUG=false</code> in <code>.env</code>.</div>
@endif

<div class="row g-3">
    <div class="col-xl-6">
        <section class="osca-panel h-100">
            <div class="osca-panel-head">
                <div class="osca-panel-title">
                    <span class="osca-panel-icon"><i class="bi bi-heart-pulse-fill"></i></span>
                    <div><h2>Status Checks</h2><p>Main parts of the system.</p></div>
                </div>
            </div>
            @include('admin.system.partials.health_status', ['snapshot' => $snapshot])
        </section>
    </div>

    <div class="col-xl-6">
        <section class="osca-panel h-100">
            <div class="osca-panel-head">
                <div class="osca-panel-title">
                    <span class="osca-panel-icon"><i class="bi bi-cpu-fill"></i></span>
                    <div><h2>Application</h2><p>Server version and configuration.</p></div>
                </div>
            </div>
            <div class="osca-panel-body">
                <dl class="osca-reg-grid p-0">
                    <div><dt>Environment</dt><dd>{{ $app['environment'] }}</dd></div>
                    <div><dt>Debug mode</dt><dd>{{ $app['debug'] ? 'On' : 'Off' }}</dd></div>
                    <div><dt>PHP</dt><dd>{{ $app['php'] }}</dd></div>
                    <div><dt>Laravel</dt><dd>{{ $app['laravel'] }}</dd></div>
                    <div><dt>Database driver</dt><dd>{{ $snapshot['database']['driver'] }}</dd></div>
                    <div><dt>Timezone</dt><dd>{{ $app['timezone'] }}</dd></div>
                    <div><dt>Logs folder</dt><dd>{{ $storage['logs_writable'] ? 'Writable' : 'Hindi writable' }}</dd></div>
                    <div><dt>Uploads link (public/storage)</dt><dd>{{ $storage['public_link'] ? 'Naka-link' : 'Wala — patakbuhin ang php artisan storage:link' }}</dd></div>
                </dl>
            </div>
        </section>
    </div>
</div>

<section class="osca-panel mt-3" id="errors">
    <div class="osca-panel-head">
        <div class="osca-panel-title">
            <span class="osca-panel-icon"><i class="bi bi-bug-fill"></i></span>
            <div>
                <h2>Recent System Errors</h2>
                <p>{{ number_format($logErrors['count_24h']) }} error sa nakaraang 24 oras · mula sa <code>storage/logs/laravel.log</code></p>
            </div>
        </div>
    </div>
    <div class="osca-panel-body">
        @unless($logErrors['readable'])
            <div class="alert alert-warning mb-3">The log file cannot be read. Check the file permissions of <code>storage/logs</code>.</div>
        @endunless
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:170px;">Kailan</th>
                        <th style="width:110px;">Level</th>
                        <th>Mensahe</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logErrors['entries'] as $entry)
                        <tr>
                            <td class="small text-nowrap">
                                {{ $entry['at']?->format('M d, Y g:i A') ?? '—' }}
                                @if($entry['at'])<span class="d-block text-muted">{{ $entry['at']->diffForHumans() }}</span>@endif
                            </td>
                            <td><span class="badge bg-danger-subtle text-danger-emphasis">{{ $entry['level'] }}</span></td>
                            <td class="small" style="word-break:break-word;"><code class="text-body">{{ $entry['message'] }}</code></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center"><i class="bi bi-check2-circle fs-1"></i>Walang naitalang error kamakailan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="small text-muted mt-2 mb-0">Ipinapakita ang unang linya ng bawat error. Nasa log file ang buong detalye (stack trace) para sa developer.</p>
    </div>
</section>
@endsection
