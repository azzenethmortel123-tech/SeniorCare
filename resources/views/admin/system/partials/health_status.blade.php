{{-- Status checklist for the System Admin dashboard and System Health page. Expects $snapshot. --}}
@php
    $formatBytes = function ($bytes) {
        if ($bytes === null) return '—';
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) { $bytes /= 1024; $i++; }
        return number_format($bytes, $i ? 1 : 0) . ' ' . $units[$i];
    };
    $storage = $snapshot['storage'];
    $checks = [
        ['Database', 'bi-database', $snapshot['database']['ok'], $snapshot['database']['message']
            . ($snapshot['database']['size_bytes'] !== null ? ' · ' . $formatBytes($snapshot['database']['size_bytes']) . ', ' . $snapshot['database']['tables'] . ' tables' : '')],
        ['Storage', 'bi-hdd', $storage['ok'], $storage['used_percent'] !== null
            ? $storage['used_percent'] . '% used · ' . $formatBytes($storage['free_bytes']) . ' free'
            : ($storage['ok'] ? 'Writable' : 'Could not check')],
        ['Database backup', 'bi-cloud-arrow-down', $snapshot['backups']['ok'], $snapshot['backups']['message']],
        ['Email (SMTP)', 'bi-envelope', $snapshot['mail']['ok'], $snapshot['mail']['message']],
        ['Maintenance mode', 'bi-cone-striped', ! $snapshot['app']['maintenance'], $snapshot['app']['maintenance'] ? 'ON — users cannot sign in' : 'Off — system is open'],
    ];
@endphp
<ul class="sys-checks">
    @foreach($checks as [$label, $icon, $ok, $detail])
        <li class="sys-check {{ $ok ? 'is-ok' : 'is-warn' }}">
            <span class="sys-check-icon"><i class="bi {{ $icon }}"></i></span>
            <span class="sys-check-text">
                <strong>{{ $label }}</strong>
                <small>{{ $detail }}</small>
            </span>
            <span class="sys-check-state">
                <i class="bi {{ $ok ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' }}"></i>
                {{ $ok ? 'OK' : 'Check' }}
            </span>
        </li>
    @endforeach
</ul>

@once
    <style>
        .sys-checks { margin: 0; padding: 0; list-style: none; }
        .sys-check { display: flex; gap: 12px; align-items: center; padding: 12px 18px; }
        .sys-check + .sys-check { border-top: 1px solid var(--osca-border, var(--os-beige, #dbe5dc)); }
        .sys-check-icon { display: grid; flex: 0 0 38px; width: 38px; height: 38px; place-items: center; border-radius: 10px; background: var(--osca-green-soft, var(--os-forest-soft, #eaf5ec)); color: var(--osca-green, var(--os-forest-2, #1e4d23)); }
        .sys-check.is-warn .sys-check-icon { background: var(--os-warning-soft, #fef3c7); color: var(--os-warning, #b45309); }
        .sys-check-text { flex: 1 1 auto; min-width: 0; }
        .sys-check-text strong { display: block; color: var(--osca-green-dark, var(--os-forest-hover, #123015)); font-size: .9rem; }
        .sys-check-text small { display: block; overflow: hidden; color: var(--osca-muted, #5b6b62); text-overflow: ellipsis; white-space: nowrap; }
        .sys-check-state { flex: 0 0 auto; padding: 3px 10px; border-radius: 999px; background: var(--os-success-soft, #e7f4e9); color: var(--os-success, #2f7d3a); font-size: .78rem; font-weight: 800; }
        .sys-check.is-warn .sys-check-state { background: var(--os-warning-soft, #fef3c7); color: var(--os-warning-ink, #92400e); }
    </style>
@endonce
