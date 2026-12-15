@extends('layouts.system_admin')

@section('title', 'Error Log')
@section('page_title', 'Error Log')
@section('page_subtitle', 'What the system wrote to its log, newest first')

@section('content')
@php
    $counts = $log['counts'];
    $cards = [
        'error' => ['Errors', 'bi-x-octagon', 'is-error'],
        'warning' => ['Warnings & notices', 'bi-exclamation-triangle', 'is-warning'],
        'info' => ['Information', 'bi-info-circle', 'is-info'],
    ];
    $sizeKb = $log['size'] ? number_format($log['size'] / 1024, 1) . ' KB' : '0 KB';
@endphp

<style>
    .el-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; margin-bottom: 14px; }
    .el-card { display: flex; gap: 12px; align-items: center; padding: 14px 16px; border: 1px solid #e3e9e4; border-top: 4px solid var(--el-accent); border-radius: 10px; background: #fff; color: inherit; text-decoration: none; }
    .el-card:hover, .el-card.active { border-color: var(--el-accent); box-shadow: 0 6px 16px rgba(15, 23, 42, .08); color: inherit; }
    .el-card.is-error { --el-accent: var(--os-danger, #b42318); } .el-card.is-warning { --el-accent: var(--os-amber, #c9a227); } .el-card.is-info { --el-accent: var(--os-info, #2563eb); } .el-card.is-all { --el-accent: var(--os-forest-2, #225026); }
    .el-card i { display: grid; width: 40px; height: 40px; place-items: center; border-radius: 10px; background: color-mix(in srgb, var(--el-accent) 12%, #fff); color: var(--el-accent); font-size: 1.1rem; }
    .el-card b { display: block; color: var(--os-text, #1e293b); font-size: 1.35rem; line-height: 1.1; }
    .el-card span { color: var(--os-text-2, #64748b); font-size: .85rem; }
    .el-tools { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; }
    .el-file { color: var(--os-text-2, #64748b); font-size: .85rem; }
    .el-file code { color: #9b1c4b; }
    .el-filter { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .el-filter .form-select, .el-filter .form-control { width: auto; min-width: 150px; }
    .el-filter .form-control { min-width: 240px; }
    .el-level { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: .78rem; font-weight: 800; }
    .el-level.is-error { background: var(--os-danger-soft, #fdecea); color: var(--os-danger, #b42318); }
    .el-level.is-warning { background: #fff3c4; color: #6E5600; }
    .el-level.is-info { background: #e8f0fe; color: var(--os-info, #1d4ed8); }
    .el-repeat { display: block; margin-top: 3px; color: var(--os-text-2, #64748b); font-size: .75rem; }
    .el-message { font-family: ui-monospace, SFMono-Regular, Consolas, monospace; font-size: .83rem; word-break: break-word; }
    @media (max-width: 575px) { .el-filter, .el-filter .form-select, .el-filter .form-control, .el-filter .btn { width: 100%; min-width: 0; } }
</style>

<div class="el-cards">
    <a href="{{ route('admin.system.errors', ['level' => 'all', 'q' => $search ?: null]) }}" class="el-card is-all {{ $level === 'all' ? 'active' : '' }}">
        <i class="bi bi-journal-text"></i><div><b>{{ number_format(array_sum($counts)) }}</b><span>All entries</span></div>
    </a>
    @foreach($cards as $key => [$label, $icon, $class])
        <a href="{{ route('admin.system.errors', ['level' => $key, 'q' => $search ?: null]) }}" class="el-card {{ $class }} {{ $level === $key ? 'active' : '' }}">
            <i class="bi {{ $icon }}"></i><div><b>{{ number_format($counts[$key]) }}</b><span>{{ $label }}</span></div>
        </a>
    @endforeach
</div>

<section class="osca-panel">
    <div class="osca-panel-head">
        <div class="el-tools w-100">
            <div class="el-file">
                @if($log['file'])
                    <i class="bi bi-file-earmark-text"></i> <code>{{ $log['file'] }}</code> ({{ $sizeKb }}) · the last part of the file is read
                @else
                    <i class="bi bi-file-earmark"></i> No log file yet: nothing has been logged.
                @endif
            </div>
            <form method="GET" class="el-filter" role="search">
                <select name="level" class="form-select form-select-sm" aria-label="Level" onchange="this.form.submit()">
                    @foreach(['all' => 'All levels', 'error' => 'Errors', 'warning' => 'Warnings & notices', 'info' => 'Information'] as $value => $label)
                        <option value="{{ $value }}" @selected($level === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search messages · press Enter" aria-label="Search messages">
                @if($search !== '' || $level !== 'all')
                    <a href="{{ route('admin.system.errors') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-circle"></i> Clear</a>
                @endif
                <a href="{{ route('admin.system.errors', request()->query()) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-arrow-clockwise"></i> Refresh</a>
                @if($log['size'])
                    <button type="submit" form="clearLogForm" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3"></i> Clear log</button>
                @endif
            </form>
            <form id="clearLogForm" method="POST" action="{{ route('admin.system.errors.clear') }}" class="d-none"
                  data-confirm-title="Clear the error log?" data-confirm="All {{ number_format(array_sum($counts)) }} entries ({{ $sizeKb }}) will be removed from this page. A copy of the old log is kept on the server for the developer." data-confirm-ok="Clear log" data-confirm-tone="danger">
                @csrf
            </form>
        </div>
    </div>
    <div class="osca-panel-body">
        @unless($log['readable'])
            <div class="alert alert-warning">The log file cannot be read. Check the file permissions of <code>storage/logs</code>.</div>
        @endunless
        <div class="table-responsive">
            <table class="table align-middle mb-0" data-report-columns="off">
                <thead><tr><th style="width:170px;">When</th><th style="width:120px;">Level</th><th>Message</th></tr></thead>
                <tbody>
                    @forelse($entries as $entry)
                        <tr>
                            <td class="small text-nowrap">{{ $entry['at']?->format('M d, Y') ?? '—' }}<span class="d-block text-muted">{{ $entry['at']?->format('g:i:s A') }}</span></td>
                            <td>
                                <span class="el-level is-{{ $entry['group'] }}">{{ ucfirst(strtolower($entry['level'])) }}</span>
                                @if($entry['repeat'] > 1)<span class="el-repeat">×{{ $entry['repeat'] }} in a row</span>@endif
                            </td>
                            <td class="el-message">{{ $entry['message'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-4"><i class="bi bi-check2-circle me-1"></i> {{ $search !== '' ? 'No entries match your search.' : 'Nothing here. The system has not logged anything at this level.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="small text-muted mt-2 mb-0">Only the first line of each entry is shown; paths inside the system are shortened to <code>[osca]</code>. The full details (stack trace) stay in the log file for the developer.</p>
    </div>
</section>
@endsection
