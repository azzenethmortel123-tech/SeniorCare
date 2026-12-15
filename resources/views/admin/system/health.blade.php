@extends('layouts.system_admin')

@section('title', 'System Health')
@section('page_title', 'System Health')
@section('page_subtitle', 'Database, email, backups, storage, security and errors at a glance')

@section('content')
@php
    $app = $snapshot['app'];
    $storage = $snapshot['storage'];
    $logErrors = $snapshot['errors'];
    $okCount = $overview['ok_count'];
    $total = $overview['total'];
    $attention = $overview['attention'];
    $databaseDown = !$snapshot['database']['ok'];
    [$stateTone, $stateIcon, $stateTitle, $stateText] = match (true) {
        $databaseDown => ['bad', 'bi-x-octagon-fill', 'Not working', 'The database cannot be reached. Most pages will fail.'],
        count($attention) === 0 => ['good', 'bi-check-circle-fill', 'All good', 'Every check passed.'],
        default => ['warn', 'bi-exclamation-triangle-fill', 'Running, with notes', count($attention) . ' ' . (count($attention) === 1 ? 'item' : 'items') . ' to look at when you have time.'],
    };
    $percent = $total ? round($okCount / $total * 100) : 0;
@endphp

<style>
    .hl-summary { display: flex; flex-wrap: wrap; gap: 16px 20px; align-items: center; justify-content: space-between; margin-bottom: 16px; padding: 18px 20px; border: 1px solid #e3e9e4; border-left: 5px solid var(--hl-accent); border-radius: 12px; background: #fff; }
    .hl-summary.tone-good { --hl-accent: var(--os-success, #2f7d3a); } .hl-summary.tone-warn { --hl-accent: var(--os-amber, #c9a227); } .hl-summary.tone-bad { --hl-accent: var(--os-danger, #b42318); }
    .hl-score { display: flex; gap: 16px; align-items: center; min-width: 0; }
    .hl-ring { position: relative; display: grid; flex: 0 0 76px; width: 76px; height: 76px; place-items: center; border-radius: 50%; background: conic-gradient(var(--hl-accent) {{ $percent }}%, var(--os-forest-soft, #edf1ee) 0); }
    .hl-ring::before { content: ""; position: absolute; inset: 8px; border-radius: 50%; background: #fff; }
    .hl-ring span { position: relative; line-height: 1; text-align: center; color: var(--os-forest, #17381a); font-size: 1.35rem; font-weight: 800; }
    .hl-ring small { display: block; color: var(--os-text-2, #64748b); font-size: .75rem; font-weight: 600; }
    .hl-state h2 { display: flex; gap: 8px; align-items: center; margin: 0 0 2px; color: var(--os-forest, #17381a); font-size: 1.15rem; font-weight: 800; }
    .hl-state h2 i { color: var(--hl-accent); }
    .hl-state p { margin: 0; color: var(--os-text-soft, #475569); }
    .hl-state small { color: var(--os-text-2, #64748b); }
    .hl-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .hl-actions form { margin: 0; }
    .hl-btn { display: inline-flex; gap: 6px; align-items: center; padding: 8px 14px; border: 1px solid #d6e4d8; border-radius: 8px; background: #fff; color: var(--os-forest, #17381a); font-size: .9rem; font-weight: 700; text-decoration: none; cursor: pointer; }
    .hl-btn:hover { border-color: var(--os-forest-2, #225026); background: #f4f8f4; color: var(--os-forest, #17381a); }
    .hl-btn.is-primary { border-color: var(--os-forest-2, #225026); background: var(--os-forest-2, #225026); color: #fff; }
    .hl-btn.is-primary:hover { background: var(--os-forest, #17381a); color: #fff; }

    .hl-attention { display: grid; gap: 8px; margin: 0; padding: 0; list-style: none; }
    .hl-attention li { display: flex; flex-wrap: wrap; gap: 10px 14px; align-items: center; padding: 12px 14px; border: 1px solid #f1dfa6; border-left: 4px solid var(--os-amber, #c9a227); border-radius: 10px; background: #fffbef; }
    .hl-attention li.is-bad { border-color: #f3c2bd; border-left-color: var(--os-danger, #b42318); background: #fff6f5; }
    .hl-attention .hl-att-icon { display: grid; flex: 0 0 38px; width: 38px; height: 38px; place-items: center; border-radius: 10px; background: #fff3c4; color: #6E5600; }
    .hl-attention li.is-bad .hl-att-icon { background: var(--os-danger-soft, #fdecea); color: var(--os-danger, #b42318); }
    .hl-attention .hl-att-text { flex: 1 1 260px; min-width: 0; }
    .hl-attention strong { display: block; color: var(--os-text, #1e293b); }
    .hl-attention small { color: var(--os-text-2, #64748b); }

    .hl-tiles { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 10px; }
    .hl-tile { display: flex; gap: 12px; align-items: flex-start; min-width: 0; padding: 12px 14px; border: 1px solid #e3e9e4; border-radius: 10px; background: #fff; color: inherit; text-decoration: none; }
    a.hl-tile:hover { border-color: #9fcca5; box-shadow: 0 6px 16px rgba(34, 80, 38, .08); color: inherit; }
    .hl-tile.is-check { border-color: #f1dfa6; background: #fffbef; }
    .hl-tile-icon { display: grid; flex: 0 0 40px; width: 40px; height: 40px; place-items: center; border-radius: 10px; background: var(--os-success-soft, #e7f4e9); color: var(--os-forest-2, #225026); font-size: 1.1rem; }
    .hl-tile.is-check .hl-tile-icon { background: #fff3c4; color: #6E5600; }
    .hl-tile.is-info .hl-tile-icon { background: #eef2f6; color: var(--os-text-soft, #475569); }
    .hl-tile-body { flex: 1 1 auto; min-width: 0; }
    .hl-tile-body small { display: block; color: var(--os-text-2, #64748b); font-size: .78rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; }
    .hl-tile-body strong { display: block; color: var(--os-text, #1e293b); line-height: 1.3; overflow-wrap: anywhere; }
    .hl-tile-body span { display: block; color: var(--os-text-2, #64748b); font-size: .8rem; overflow-wrap: anywhere; }
    .hl-badge { flex: 0 0 auto; padding: 2px 9px; border-radius: 999px; font-size: .78rem; font-weight: 800; }
    .hl-badge.is-ok { background: var(--os-success-soft, #e7f4e9); color: var(--os-forest-2, #1f6b2a); }
    .hl-badge.is-check { background: #fff3c4; color: #6E5600; }
    .hl-badge.is-info { background: #eef2f6; color: var(--os-text-soft, #475569); }
    @media (max-width: 575px) { .hl-summary { padding: 14px; } .hl-actions { width: 100%; } .hl-actions > * { flex: 1 1 auto; } .hl-btn { width: 100%; justify-content: center; } }
</style>

{{-- Overall state, score and quick actions --}}
<section class="hl-summary tone-{{ $stateTone }}" aria-label="Overall system state">
    <div class="hl-score">
        <div class="hl-ring" role="img" aria-label="{{ $okCount }} of {{ $total }} checks OK"><span>{{ $okCount }}<small>/{{ $total }}</small></span></div>
        <div class="hl-state">
            <h2><i class="bi {{ $stateIcon }}"></i> {{ $stateTitle }}</h2>
            <p>{{ $stateText }}</p>
            <small>{{ $okCount }} of {{ $total }} checks OK · checked {{ now()->format('M d, Y g:i A') }}</small>
        </div>
    </div>
    <div class="hl-actions">
        <a href="{{ route('admin.system.health') }}" class="hl-btn"><i class="bi bi-arrow-clockwise"></i> Check again</a>
        <form method="POST" action="{{ route('admin.system.settings.backup.create') }}">
            @csrf
            <button type="submit" class="hl-btn"><i class="bi bi-database-down"></i> Back up database</button>
        </form>
        <a href="{{ route('admin.system.errors') }}" class="hl-btn"><i class="bi bi-bug"></i> Error log</a>
    </div>
</section>

{{-- What needs attention, each with a way to fix it --}}
@if($attention)
    <section class="osca-panel mb-3">
        <div class="osca-panel-head">
            <div class="osca-panel-title">
                <span class="osca-panel-icon"><i class="bi bi-list-task"></i></span>
                <div><h2>Needs attention</h2><p>{{ count($attention) }} {{ count($attention) === 1 ? 'item' : 'items' }}</p></div>
            </div>
        </div>
        <div class="osca-panel-body">
            <ul class="hl-attention">
                @foreach($attention as $item)
                    @php $bad = in_array($item['key'], ['database', 'debug', 'maintenance'], true); @endphp
                    <li class="{{ $bad ? 'is-bad' : '' }}">
                        <span class="hl-att-icon"><i class="bi {{ $bad ? 'bi-exclamation-octagon-fill' : 'bi-exclamation-triangle-fill' }}"></i></span>
                        <span class="hl-att-text"><strong>{{ $item['fix'] }}</strong><small>{{ $bad ? 'Fix now' : 'Should be looked at' }} · {{ $item['label'] }}</small></span>
                        @if(!empty($item['url']))
                            <a href="{{ $item['url'] }}" class="hl-btn">Open <i class="bi bi-arrow-right"></i></a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif

{{-- Every check as a tile --}}
<section class="osca-panel mb-3">
    <div class="osca-panel-head">
        <div class="osca-panel-title">
            <span class="osca-panel-icon"><i class="bi bi-speedometer2"></i></span>
            <div><h2>System at a glance</h2><p>{{ $okCount }} of {{ $total }} OK · click a tile to open it</p></div>
        </div>
    </div>
    <div class="osca-panel-body">
        <div class="hl-tiles">
            @foreach($overview['tiles'] as $tile)
                @php $tag = !empty($tile['url']) ? 'a' : 'div'; @endphp
                <{{ $tag }} @if($tag === 'a') href="{{ $tile['url'] }}" @endif class="hl-tile {{ $tile['ok'] ? '' : 'is-check' }}">
                    <span class="hl-tile-icon"><i class="bi {{ $tile['icon'] }}"></i></span>
                    <span class="hl-tile-body">
                        <small>{{ $tile['label'] }}</small>
                        <strong>{{ $tile['value'] }}</strong>
                        @if(!empty($tile['detail']))<span title="{{ $tile['detail'] }}">{{ $tile['detail'] }}</span>@endif
                    </span>
                    <span class="hl-badge {{ $tile['ok'] ? 'is-ok' : 'is-check' }}">{!! $tile['ok'] ? '<i class="bi bi-check-lg"></i> OK' : '! Check' !!}</span>
                </{{ $tag }}>
            @endforeach
            @foreach($overview['info'] as $tile)
                <div class="hl-tile is-info">
                    <span class="hl-tile-icon"><i class="bi {{ $tile['icon'] }}"></i></span>
                    <span class="hl-tile-body"><small>{{ $tile['label'] }}</small><strong>{{ $tile['value'] }}</strong><span>{{ $tile['detail'] }}</span></span>
                    <span class="hl-badge is-info">Info</span>
                </div>
            @endforeach
        </div>
    </div>
</section>

<div class="row g-3">
    {{-- Laravel migrations: run on the server with php artisan migrate --force --}}
    <div class="col-xl-6">
        <section class="osca-panel h-100" id="updates">
            <div class="osca-panel-head">
                <div class="osca-panel-title">
                    <span class="osca-panel-icon"><i class="bi bi-list-check"></i></span>
                    <div><h2>Database updates</h2><p>{{ $overview['updates']['applied'] }} of {{ $overview['updates']['total'] }} migrations ran</p></div>
                </div>
            </div>
            <div class="osca-panel-body">
                @if($overview['updates']['error'])
                    <p class="mb-0"><span class="hl-badge is-check">Cannot check</span> {{ $overview['updates']['error'] }}</p>
                @elseif($overview['updates']['pending'])
                    <p class="mb-2"><span class="hl-badge is-check">{{ count($overview['updates']['pending']) }} to run</span>
                        Run on the server: <code>php artisan migrate --force</code></p>
                    <ul class="mb-0 small">
                        @foreach($overview['updates']['pending'] as $migration)
                            <li><code>{{ $migration }}</code></li>
                        @endforeach
                    </ul>
                @else
                    <p class="mb-2"><span class="hl-badge is-ok">Up to date</span> Every migration has run.</p>
                @endif
                @if($overview['updates']['recent'])
                    <div class="table-responsive mt-3">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>Last migrations that ran</th><th class="text-end">Batch</th></tr></thead>
                            <tbody>
                                @foreach($overview['updates']['recent'] as $row)
                                    <tr><td><code>{{ $row->migration }}</code></td><td class="text-end">{{ $row->batch }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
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
                    <div><dt>Logs folder</dt><dd>{{ $storage['logs_writable'] ? 'Writable' : 'Not writable' }}</dd></div>
                    <div><dt>Uploads link (public/storage)</dt><dd>{{ $storage['public_link'] ? 'Linked' : 'Missing' }}</dd></div>
                </dl>
            </div>
        </section>
    </div>
</div>

{{-- Latest errors; the full list is on the Error Log page --}}
<section class="osca-panel mt-3" id="errors">
    <div class="osca-panel-head">
        <div class="osca-panel-title">
            <span class="osca-panel-icon"><i class="bi bi-bug-fill"></i></span>
            <div><h2>Recent errors</h2><p>{{ number_format($logErrors['count_24h']) }} in the last 24 hours</p></div>
        </div>
        <a href="{{ route('admin.system.errors') }}" class="hl-btn">Open Error Log <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="osca-panel-body">
        @unless($logErrors['readable'])
            <div class="alert alert-warning mb-3">The log file cannot be read. Check the file permissions of <code>storage/logs</code>.</div>
        @endunless
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th style="width:170px;">When</th><th>Message</th></tr></thead>
                <tbody>
                    @forelse(array_slice($logErrors['entries'], 0, 5) as $entry)
                        <tr>
                            <td class="small text-nowrap">{{ $entry['at']?->format('M d, Y g:i A') ?? '—' }}@if($entry['at'])<span class="d-block text-muted">{{ $entry['at']->diffForHumans() }}</span>@endif</td>
                            <td class="small" style="word-break:break-word;"><code class="text-body">{{ $entry['message'] }}</code></td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="text-center text-muted py-4"><i class="bi bi-check2-circle me-1"></i> No errors recorded recently.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
