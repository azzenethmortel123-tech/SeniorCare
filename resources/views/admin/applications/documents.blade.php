<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $pageTitle ?? 'Requirement Documents' }} | OSCA SeniorCare</title>
    <link rel="icon" type="image/png" href="{{ osca_logo() }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style id="pageSizeStyle">@page { size: A4; margin: 0; }</style>
    <style>
        :root { --green: var(--os-forest-2, #225026); --green-dark: var(--os-forest, #17381a); --gold: var(--os-amber, #c9a227); --line: var(--os-border-strong, #cbd5e1); --muted: var(--os-text-2, #64748b); --paper-w: 210mm; --paper-h: 297mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9eee9; color: var(--os-text, #0f172a); font-family: Arial, Helvetica, sans-serif; font-size: 14px; }
        .bar { position: sticky; top: 0; z-index: 20; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; padding: 10px 16px; border-bottom: 3px solid var(--gold); background: var(--green-dark); color: #fff; }
        .bar h1 { margin: 0 12px 0 0; font-size: 1rem; }
        .bar h1 small { display: block; color: #cfe3d1; font-size: .78rem; font-weight: 400; }
        .bar .group { display: flex; flex-wrap: wrap; gap: 4px; align-items: center; padding-right: 8px; border-right: 1px solid rgba(255,255,255,.2); }
        .bar .group:last-child { border-right: 0; }
        .bar .spacer { flex: 1 1 auto; }
        .bar-end { position: relative; display: flex; flex: none; flex-wrap: wrap; justify-content: flex-end; gap: 10px; align-items: center; margin-left: auto; }
        .bar-end > * { position: relative; flex: none; margin: 0 !important; }
        .bar-end .osca-profile-chip { width: 38px; height: 38px; }
        .bar-profile { display: flex; align-items: center; }
        .tb { display: inline-flex; gap: 5px; align-items: center; height: 32px; padding: 0 10px; border: 1px solid rgba(255,255,255,.35); border-radius: 4px; background: transparent; color: #fff; font-size: .84rem; text-decoration: none; cursor: pointer; }
        .tb:hover { background: rgba(255,255,255,.12); }
        .tb.primary { border-color: var(--gold); background: var(--gold); color: #1d1600; font-weight: 700; }
        .tb.save { border-color: #fff; background: #fff; color: var(--green-dark); font-weight: 700; }
        .tb.save:disabled { opacity: .6; cursor: default; }
        .tb.save.is-dirty { box-shadow: 0 0 0 3px rgba(201, 162, 39, .55); }
        .save-state { color: rgba(255,255,255,.8); font-size: .78rem; line-height: 1.2; max-width: 150px; }
        @media (max-width: 1599px) {
            .tb .lbl { display: none; }
            .bar { gap: 6px; }
            .bar .group { gap: 3px; padding-right: 6px; }
            .tb { padding: 0 8px; }
            .bar h1 { margin-right: 6px; }
        }
        @media (max-width: 1499px) {
            /* Narrow bar: the button itself shows the state; only an error is spelled out, under the bar. */
            .save-state { display: none; }
            .save-state.is-error { position: absolute !important; top: calc(100% + 6px); right: 0; z-index: 5; display: block; max-width: 260px; padding: 6px 10px; border-radius: 6px; background: #7f1d1d; color: #fff; }
        }
        .save-state.is-dirty { color: #ffd76a; font-weight: 700; }
        .save-state.is-error { color: #ffb4a8; font-weight: 700; }
        .bar select { height: 32px; border: 1px solid rgba(255,255,255,.35); border-radius: 4px; background: #fff; color: var(--os-text, #0f172a); font-size: .84rem; }
        .layout { display: grid; grid-template-columns: 280px minmax(0, 1fr); gap: 18px; padding: 18px; }
        .layout > * { min-width: 0; }
        .side { align-self: start; position: sticky; top: 74px; display: grid; gap: 12px; }
        .card { padding: 14px; border: 1px solid var(--line); border-radius: 6px; background: #fff; }
        .card h2 { margin: 0 0 8px; color: var(--green-dark); font-size: .95rem; }
        .card dl { display: grid; grid-template-columns: auto 1fr; gap: 4px 10px; margin: 0; font-size: .84rem; }
        .card dt { color: var(--muted); }
        .card dd { margin: 0; font-weight: 600; }
        .card ul { margin: 0; padding-left: 18px; font-size: .84rem; }
        .card li { margin-bottom: 4px; }
        .check { display: flex; gap: 8px; align-items: flex-start; margin-bottom: 6px; font-size: .84rem; }
        .doc-pick { padding: 8px 10px; border: 1px solid #e3e8e1; border-radius: 8px; cursor: pointer; }
        .doc-pick:has(input:checked) { border-color: var(--os-forest-2, #295b2e); background: #eef5ee; }
        .doc-pick input { margin-top: 3px; accent-color: var(--os-forest-2, #295b2e); }
        .doc-pick-actions { display: flex; gap: 10px; align-items: center; margin-top: 10px; }
        .doc-pick-open { padding: 7px 14px; border: 0; border-radius: 8px; background: var(--os-forest-2, #295b2e); color: #fff; font-weight: 700; cursor: pointer; }
        .doc-pick-all { color: var(--os-forest-2, #295b2e); font-size: .84rem; font-weight: 700; }
        .doc-pick-empty { line-height: 1.6; }
        .hint { color: var(--muted); font-size: .8rem; }
        .flag-count { margin-left: 6px; padding: 1px 8px; border-radius: 999px; background: var(--os-warning-soft, #fef3c7); color: var(--os-warning-ink, #92400e); font-size: .78rem; font-weight: 700; vertical-align: middle; }
        .doc-check { margin-bottom: 8px; padding: 8px 10px; border: 1px solid var(--line); border-left-width: 4px; border-radius: 6px; font-size: .8rem; }
        .doc-check.is-ok { border-left-color: var(--os-success, #1f6b35); }
        .doc-check.is-warn { border-left-color: var(--os-warning, #d97706); background: var(--os-warning-soft, #fffbeb); }
        .doc-check.is-flagged { border-left-color: var(--os-danger, #b42318); background: var(--os-danger-soft, #fef2f2); }
        .doc-check-name { font-weight: 700; word-break: break-word; }
        .doc-check.is-ok .doc-check-name i { color: var(--os-success, #1f6b35); }
        .doc-check.is-warn .doc-check-name i { color: var(--os-warning, #d97706); }
        .doc-check.is-flagged .doc-check-name i { color: var(--os-danger, #b42318); }
        .doc-check-line { margin-top: 3px; color: var(--os-warning-ink, #92400e); }
        .doc-check-admin { margin-top: 4px; color: #7f1d1d; }
        .doc-check-admin small { display: block; color: var(--muted); }
        .flag-link { padding: 0; border: 0; background: none; color: var(--os-danger, #b42318); font-size: .78rem; font-weight: 600; text-decoration: underline; cursor: pointer; }
        .flag-form summary { margin-top: 4px; color: var(--os-danger, #b42318); font-weight: 600; cursor: pointer; }
        .flag-form form { display: grid; gap: 5px; margin-top: 6px; }
        .flag-form select, .flag-form input { width: 100%; height: 30px; padding: 0 6px; border: 1px solid var(--line); border-radius: 4px; font-size: .8rem; }
        /* The confirm pop-up's buttons (this page has no Bootstrap). */
        .osca-confirm .btn { padding: 8px 16px; border: 1px solid transparent; font-size: .9rem; cursor: pointer; }
        .flag-form button { justify-self: start; padding: 5px 12px; border: 0; border-radius: 5px; background: var(--os-danger, #b42318); color: #fff; font-weight: 700; cursor: pointer; }
        .pages { display: flex; flex-direction: column; gap: 18px; align-items: center; }
        .page { position: relative; display: flex; flex-direction: column; width: var(--paper-w); max-width: 100%; aspect-ratio: 210 / 297; padding: 14mm 14mm 12mm; background: #fff; box-shadow: 0 2px 10px rgba(15, 23, 42, .15); overflow: hidden; }
        .page-head { padding-bottom: 6px; margin-bottom: 8px; border-bottom: 2px solid var(--green); outline: none; }
        .page-head:focus, .caption:focus, .text-body:focus { background: var(--os-warning-soft, #fffbea); }
        .page-head .t1 { color: var(--green-dark); font-size: 15px; font-weight: 700; }
        .page-head .t2 { color: var(--os-text-soft, #334155); font-size: 12px; }
        .slots { display: grid; flex: 1 1 auto; gap: 8px; min-height: 0; }
        .slot { position: relative; display: flex; flex-direction: column; min-height: 0; }
        .frame { position: relative; display: flex; flex: 1 1 auto; align-items: center; justify-content: center; min-height: 0; overflow: hidden; border: 1px dashed transparent; }
        .slot:hover .frame { border-color: #d7e3d8; }
        .frame img { max-width: 100%; max-height: 100%; object-fit: contain; cursor: grab; user-select: none; touch-action: none; transform-origin: center; }
        .frame img.dragging { cursor: grabbing; }
        .handle { position: absolute; z-index: 4; width: 14px; height: 14px; margin: -7px 0 0 -7px; border: 2px solid #fff; border-radius: 50%; background: var(--green); box-shadow: 0 0 0 1px rgba(15, 23, 42, .35); opacity: 0; touch-action: none; transition: opacity .15s; }
        .handle.nw, .handle.se { cursor: nwse-resize; }
        .handle.ne, .handle.sw { cursor: nesw-resize; }
        .size-badge { position: absolute; left: 6px; bottom: 6px; z-index: 2; padding: 1px 7px; border-radius: 10px; background: rgba(23, 56, 26, .85); color: #fff; font-size: 12.5px; font-weight: 700; opacity: 0; pointer-events: none; transition: opacity .15s; }
        .slot.selected .frame { border-color: var(--green); border-style: solid; }
        .slot.selected .handle, .slot.selected .size-badge,
        .slot:hover .handle, .slot:focus-within .handle, .frame.resizing .handle,
        .slot:hover .size-badge, .frame.resizing .size-badge { opacity: 1; }
        .note-box { position: absolute; z-index: 5; min-width: 60px; min-height: 26px; padding: 4px 6px; border: 1px dashed var(--os-text-3, #94a3b8); border-radius: 3px; color: var(--os-text, #0f172a); font-size: 14px; line-height: 1.35; outline: none; cursor: text; }
        .note-box.has-bg { background: #fff; }
        .note-box:focus-within, .note-box.dragging { border-color: var(--green); border-style: solid; box-shadow: 0 0 0 2px rgba(31, 107, 53, .2); }
        .note-box .note-text { min-height: 16px; outline: none; }
        .note-box .note-bar { position: absolute; top: -26px; left: -1px; display: none; gap: 2px; padding: 2px; border-radius: 4px 4px 0 0; background: var(--green-dark); }
        .note-box:hover .note-bar, .note-box:focus-within .note-bar, .note-box.dragging .note-bar { display: flex; }
        .note-box .note-bar button { width: 24px; height: 22px; border: 0; border-radius: 3px; background: transparent; color: #fff; font-size: 12px; cursor: pointer; }
        .note-box .note-bar button:hover { background: rgba(255,255,255,.2); }
        .note-box .note-bar .grip { cursor: move; touch-action: none; }
        .note-box .note-size { position: absolute; right: -6px; bottom: -6px; width: 12px; height: 12px; border: 2px solid #fff; border-radius: 2px; background: var(--green); cursor: nwse-resize; touch-action: none; display: none; }
        .note-box:hover .note-size, .note-box:focus-within .note-size { display: block; }
        .float-pic { position: absolute; z-index: 4; border: 1px dashed transparent; cursor: move; touch-action: none; }
        .float-pic img { display: block; width: 100%; height: auto; user-select: none; }
        .float-pic:hover, .float-pic.selected, .float-pic.dragging { border-color: var(--green); }
        .float-pic:hover .note-bar, .float-pic.selected .note-bar, .float-pic.dragging .note-bar { display: flex; }
        .float-pic:hover .note-size, .float-pic.selected .note-size { display: block; }
        .float-pic .note-bar { position: absolute; top: -26px; left: -1px; display: none; gap: 2px; padding: 2px; border-radius: 4px 4px 0 0; background: var(--green-dark); }
        .float-pic .note-bar button { width: 24px; height: 22px; border: 0; border-radius: 3px; background: transparent; color: #fff; font-size: 12px; cursor: pointer; }
        .float-pic .note-size { position: absolute; right: -6px; bottom: -6px; width: 12px; height: 12px; border: 2px solid #fff; border-radius: 2px; background: var(--green); cursor: nwse-resize; touch-action: none; display: none; }
        .tb-color { width: 32px; height: 32px; padding: 2px; border: 1px solid rgba(255,255,255,.35); border-radius: 4px; background: transparent; cursor: pointer; }
        .caption { min-height: 18px; margin-top: 4px; color: var(--os-text-soft, #334155); font-size: 12px; text-align: center; outline: none; }
        .tools { position: absolute; top: 4px; right: 4px; z-index: 3; display: flex; gap: 3px; padding: 3px; border-radius: 4px; background: rgba(23, 56, 26, .9); opacity: 0; transition: opacity .15s; }
        .slot:hover .tools, .slot:focus-within .tools { opacity: 1; }
        .tools button { width: 28px; height: 28px; border: 0; border-radius: 3px; background: transparent; color: #fff; cursor: pointer; }
        .tools button:hover { background: rgba(255,255,255,.18); }
        .text-body { flex: 1 1 auto; font-size: 14px; line-height: 1.5; outline: none; }
        .loading { padding: 30px; color: var(--muted); text-align: center; }
        .empty { padding: 40px; border: 1px dashed var(--line); border-radius: 6px; background: #fff; color: var(--muted); text-align: center; }
        .page-no { position: absolute; bottom: 5mm; right: 14mm; color: var(--os-text-3, #94a3b8); font-size: 12.5px; }
        @media (max-width: 991px) {
            .layout { grid-template-columns: minmax(0, 1fr); padding: 12px; }
            .side { position: static; }
            .tools { opacity: 1; }
        }
        @media (max-width: 575px) {
            .bar { padding: 8px 10px; }
            .bar .group { border-right: 0; }
            .bar-end { flex: 1 1 100%; gap: 8px; }
            .page { padding: 7mm; }
        }
        @media print {
            body { background: #fff; }
            .bar, .side, .tools, .handle, .size-badge, .note-bar, .note-size, .no-print { display: none !important; }
            .float-pic, .float-pic.selected { border-color: transparent !important; }
            .note-box, .note-box:focus-within { border-color: transparent !important; box-shadow: none !important; }
            .layout { display: block; padding: 0; }
            .pages { display: block; gap: 0; }
            .page { width: var(--paper-w); height: var(--paper-h); max-width: none; aspect-ratio: auto; box-shadow: none; page-break-after: always; break-after: page; }
            .page:last-child { page-break-after: auto; break-after: auto; }
            .frame, .slot:hover .frame, .slot.selected .frame { border-color: transparent; }
            .page-head:focus, .caption:focus, .text-body:focus { background: transparent; }
        }
    </style>
</head>
<body>
<header class="bar">
    <a class="tb" href="{{ $backUrl }}" id="backLink"><i class="bi bi-arrow-left"></i> Back</a>
    <h1>{{ $pageTitle ?? 'Requirement documents' }}<small>{{ $application->last_name }}, {{ $application->first_name }} · {{ $application->service_name }}</small></h1>
    <div class="group" aria-label="Text style">
        <button type="button" class="tb" data-cmd="bold" title="Bold"><i class="bi bi-type-bold"></i></button>
        <button type="button" class="tb" data-cmd="italic" title="Italic"><i class="bi bi-type-italic"></i></button>
        <button type="button" class="tb" data-cmd="underline" title="Underline"><i class="bi bi-type-underline"></i></button>
        <select id="fontSize" title="Text size" aria-label="Text size">
            <option value="">Size</option><option value="2">Small</option><option value="3">Normal</option><option value="4">Large</option><option value="5">Larger</option><option value="6">Title</option>
        </select>
        <button type="button" class="tb" data-cmd="justifyLeft" title="Align left"><i class="bi bi-text-left"></i></button>
        <button type="button" class="tb" data-cmd="justifyCenter" title="Center"><i class="bi bi-text-center"></i></button>
        <button type="button" class="tb" data-cmd="justifyRight" title="Align right"><i class="bi bi-text-right"></i></button>
        <input type="color" class="tb-color" id="textColor" value="#b42318" title="Text color (select the text first)" aria-label="Text color">
    </div>
    <div class="group" aria-label="Page">
        <select id="perPage" title="Documents per page" aria-label="Documents per page">
            <option value="1">1 per page</option><option value="2">2 per page</option><option value="4">4 per page</option>
        </select>
        <select id="paper" title="Paper" aria-label="Paper">
            <option value="A4">A4</option><option value="long">Long (8.5 x 13)</option><option value="letter">Letter</option>
        </select>
        <button type="button" class="tb" id="addNote" title="Type on the picture's page: click a picture first"><i class="bi bi-input-cursor-text"></i> <span class="lbl">Text box</span></button>
        <button type="button" class="tb" id="addBlank" title="Add a blank page (to paste pictures or type on)"><i class="bi bi-file-earmark"></i> <span class="lbl">Blank page</span></button>
        <button type="button" class="tb" id="addText" title="Add a page for notes"><i class="bi bi-file-earmark-plus"></i> <span class="lbl">Text page</span></button>
    </div>
    <span class="spacer"></span>
    {{-- Print, then the notification bell and the profile avatar (added by the page scripts), side by side. --}}
    <div class="bar-end">
        @if(!empty($layoutSaveUrl))
            <span class="save-state" id="saveState" aria-live="polite">@if(!empty($savedLayout))Saved {{ $savedLayout['saved_at'] }}@if($savedLayout['saved_by']) · {{ $savedLayout['saved_by'] }}@endif @endif</span>
            <button type="button" class="tb save" id="saveBtn" title="{{ !empty($savedLayout) ? 'Saved ' . $savedLayout['saved_at'] : 'Save changes (Ctrl+S)' }}" disabled><i class="bi bi-floppy"></i> <span>{{ !empty($savedLayout) ? 'Saved' : 'Save' }}</span></button>
        @endif
        <button type="button" class="tb primary" id="printBtn"><i class="bi bi-printer"></i> Print</button>
        <span class="bar-profile" data-profile-slot></span>
    </div>
</header>

<div class="layout">
    <aside class="side">
        @isset($documentGroups)
            {{-- Pick which of the senior's documents to arrange; only those are loaded. --}}
            <section class="card doc-picker">
                <h2><i class="bi bi-ui-checks"></i> Documents to Edit</h2>
                @if(empty($documentGroups))
                    <p class="hint mb-0">No documents in this senior's record yet.</p>
                @else
                    <form method="GET" action="{{ $pickerUrl }}" id="docPicker">
                        @foreach($documentGroups as $group)
                            @php $value = implode('-', $group['ids']); $on = !array_diff($group['ids'], $picked); @endphp
                            <label class="check doc-pick">
                                <input type="checkbox" name="docs[]" value="{{ $value }}" @checked($on)>
                                <span>{{ $group['label'] }}
                                    <small class="hint" style="display:block">{{ $group['sides'] === 2 ? 'Front & back' : ($group['sides'] > 2 ? $group['sides'] . ' files' : '1 file') }}@if($group['uploaded']) · {{ \Carbon\Carbon::parse($group['uploaded'])->format('M d, Y') }}@endif</small>
                                </span>
                            </label>
                        @endforeach
                        <div class="doc-pick-actions">
                            <button type="submit" class="doc-pick-open"><i class="bi bi-box-arrow-in-right"></i> Open selected</button>
                            <a href="{{ $pickerUrl }}?all=1" class="doc-pick-all">Open all</a>
                        </div>
                    </form>
                @endif
            </section>
        @endisset
        <section class="card">
            <h2>{{ isset($pageTitle) ? 'Senior' : 'Application' }}</h2>
            <dl>
                <dt>Senior</dt><dd>{{ trim($application->last_name . ', ' . $application->first_name . ' ' . $application->middle_name) }}</dd>
                <dt>OSCA ID</dt><dd>{{ $application->osca_id_no ?: '—' }}</dd>
                <dt>Barangay</dt><dd>{{ $application->barangay_name ?: '—' }}</dd>
                @unless(isset($pageTitle))<dt>Service</dt><dd>{{ $application->service_name }}</dd>
                <dt>Tracking no.</dt><dd><a href="{{ route('admin.applications.track.show', $application->id) }}">{{ \App\Services\ApplicationTracking::number($application) }}</a></dd>@endunless
                <dt>Status</dt><dd>{{ $application->step_status ?? $application->status }}</dd>
            </dl>
        </section>
        @if(!empty($flagRows))
            {{-- What the upload check was unsure of, and each admin's own flag. The office still checks the originals. --}}
            @php $flaggedCount = collect($flagRows)->filter(fn ($row) => $row['auto'] || $row['admin'])->count(); @endphp
            <section class="card" id="documentCheck">
                <h2><i class="bi bi-shield-exclamation"></i> Document check
                    @if($flaggedCount)<span class="flag-count">{{ $flaggedCount }} to look at</span>@endif
                </h2>
                <p class="hint mb-2">From the upload check. Flag a file if it looks wrong.</p>
                @if(session('success') && empty($officeOriginals))<p class="hint mb-2" style="color:var(--os-success, #1f6b35)"><strong>{{ session('success') }}</strong></p>@endif
                @error('reason')<p class="hint mb-2" style="color:var(--os-danger, #b42318)"><strong>{{ $message }}</strong></p>@enderror
                @foreach($flagRows as $row)
                    <div class="doc-check {{ $row['admin'] ? 'is-flagged' : ($row['auto'] ? 'is-warn' : 'is-ok') }}">
                        <div class="doc-check-name">
                            <i class="bi {{ $row['admin'] ? 'bi-flag-fill' : ($row['auto'] ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill') }}"></i>
                            {{ $row['name'] }}
                        </div>
                        @foreach($row['auto'] as $text)
                            <div class="doc-check-line">{{ $text }}</div>
                        @endforeach
                        @if($row['admin'])
                            <div class="doc-check-admin">
                                <strong>{{ \App\Services\DocumentFlags::REASONS[$row['admin']['reason']] ?? 'Flagged' }}</strong>
                                @if(!empty($row['admin']['note'])) · {{ $row['admin']['note'] }}@endif
                                <small>{{ $row['admin']['by'] ?? 'Admin' }} · {{ \Illuminate\Support\Carbon::parse($row['admin']['at'])->format('M d, Y g:i A') }}</small>
                            </div>
                            <form method="POST" action="{{ route('admin.applications.documents.flag', [$application->id, $row['index']]) }}" class="m-0">
                                @csrf
                                <button type="submit" name="clear" value="1" class="flag-link" data-confirm="Remove the flag on this file?" data-confirm-ok="Remove flag" data-confirm-tone="danger">Remove flag</button>
                            </form>
                        @else
                            <details class="flag-form">
                                <summary><i class="bi bi-flag"></i> Flag this file</summary>
                                <form method="POST" action="{{ route('admin.applications.documents.flag', [$application->id, $row['index']]) }}">
                                    @csrf
                                    <select name="reason" required>
                                        <option value="">Why?</option>
                                        @foreach(\App\Services\DocumentFlags::REASONS as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="note" maxlength="300" placeholder="Note (optional)">
                                    <button type="submit">Flag</button>
                                </form>
                            </details>
                        @endif
                    </div>
                @endforeach
            </section>
        @endif
        @if(!empty($officeOriginals))
            <section class="card">
                <h2><i class="bi bi-building"></i> Originals Handed In at the Office</h2>
                <p class="hint mb-2">Required originals are not uploaded. Tick each one when the senior hands it in; the rest stay on the follow-up list.</p>
                @if(session('success'))<p class="hint mb-2" style="color:var(--os-success, #1f6b35)"><strong>{{ session('success') }}</strong></p>@endif
                <form method="POST" action="{{ route('admin.applications.originals', $application->id) }}">
                    @csrf
                    @foreach($officeOriginals as $original)
                        <label class="check">
                            <input type="checkbox" name="received[]" value="{{ $original['label'] }}" @checked(!empty($original['received_at']))>
                            <span>{{ $original['label'] }}
                                @if(!empty($original['received_at']))
                                    <small class="hint" style="display:block">Received {{ \Carbon\Carbon::parse($original['received_at'])->format('M d, Y') }}</small>
                                @else
                                    <small class="hint" style="display:block;color:#a15c00">To follow up</small>
                                @endif
                            </span>
                        </label>
                    @endforeach
                    <button type="submit" style="margin-top:8px;padding:6px 14px;border:0;border-radius:6px;background:var(--os-success, #1f6b35);color:#fff;font-weight:700;cursor:pointer">Save</button>
                </form>
            </section>
        @endif
        @php
            $copyOriginals = array_values(array_diff($originals, array_column($officeOriginals ?? [], 'label')));
        @endphp
        @if($copyOriginals)
            <section class="card">
                <h2><i class="bi bi-briefcase"></i> Originals to See in Person</h2>
                <p class="hint mb-2">Uploads are copies. Check these when the senior comes in.</p>
                @foreach($copyOriginals as $original)
                    <label class="check"><input type="checkbox"> <span>{{ $original }}</span></label>
                @endforeach
            </section>
        @endif
        @if($requirements)
            <section class="card">
                <h2>Requirements</h2>
                <ul>@foreach($requirements as $requirement)<li>{{ $requirement }}</li>@endforeach</ul>
            </section>
        @endif
        <section class="card">
            <h2>How to Use</h2>
            <ul class="hint">
                <li>Drag a document to move it. Resize it by dragging a corner, with Ctrl + scroll, or by pinching on a phone.</li>
                <li>To copy a picture onto the same page, click it and press Ctrl+C then Ctrl+V (or its <i class="bi bi-copy"></i> button). For another page, click that page before Ctrl+V; "Blank page" adds an empty one. A screenshot can be pasted too.</li>
                <li>To type on a picture's page, click the picture, then "Text box" (or its <i class="bi bi-input-cursor-text"></i> button). Move it by <i class="bi bi-arrows-move"></i>, resize it by its corner.</li>
                <li>Click the heading, caption or a text box to edit the text, then style it from the bar (bold, size, color...).</li>
                <li>Press Print, or choose "Save as PDF" in the print window.</li>
            </ul>
        </section>
    </aside>

    <main class="pages" id="pages">
        @if(isset($documentGroups) && empty($documents) && !empty($documentGroups))
            <div class="empty doc-pick-empty"><i class="bi bi-ui-checks" style="font-size:2rem;color:var(--os-forest-2, #295b2e)"></i><br><strong>Choose the documents to edit</strong><br><span class="hint">Tick them under "Documents to edit", then press "Open selected". Only those are loaded, so the page stays organized.</span></div>
        @elseif(empty($documents))
            <div class="empty">{{ isset($pageTitle) ? "No documents in this senior's record yet." : 'No uploaded requirements on this application.' }}</div>
        @else
            <div class="loading" id="loading"><i class="bi bi-hourglass-split"></i> Preparing the pages...</div>
        @endif
    </main>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
(function () {
    'use strict';
    const documents = @json($documents);
    const saved = @json($savedLayout['layout'] ?? null);
    const saveUrl = @json($layoutSaveUrl ?? null);
    const partial = @json(isset($documentGroups) && count($documents) < collect($documentGroups ?? [])->sum('sides'));
    const csrf = @json(csrf_token());
    const heading = {
        t1: @json('OSCA Bansud · ' . $application->service_name),
        t2: @json(trim($application->last_name . ', ' . $application->first_name . ' ' . $application->middle_name) . ($application->osca_id_no ? ' · OSCA ID ' . $application->osca_id_no : '') . ($application->barangay_name ? ' · Brgy. ' . $application->barangay_name : '')),
    };
    const PAPERS = { A4: ['210mm', '297mm', 'A4', '210 / 297'], long: ['8.5in', '13in', '8.5in 13in', '8.5 / 13'], letter: ['8.5in', '11in', 'letter', '8.5 / 11'] };
    const pagesEl = document.getElementById('pages');
    let items = [];
    let perPage = 1;
    let placers = []; // puts each picture's resize handles on its corners again
    const placeAll = () => requestAnimationFrame(() => placers.forEach(place => place()));
    window.addEventListener('resize', placeAll);

    // Copy and paste stay on the same page: click a picture, Ctrl+C, then Ctrl+V puts a copy on that page,
    // free to move, resize and turn. To put it on another page, click that page first (add a Blank page if needed).
    // A picture copied from elsewhere (a screenshot) is pasted the same way.
    const MARK = '[OSCA picture]';
    let selected = null;       // the page part (slot) last clicked
    let selectedFloat = null;  // a pasted copy on it, when that was clicked
    let copied = null;
    function select(item, float) {
        selected = item;
        selectedFloat = float || null;
        document.querySelectorAll('.slot.selected, .float-pic.selected').forEach(el => el.classList.remove('selected'));
        const slot = document.querySelector('.slot[data-index="' + items.indexOf(item) + '"]');
        slot?.classList.add('selected');
        if (float && slot) slot.querySelectorAll('.float-pic')[(item.floats || []).indexOf(float)]?.classList.add('selected');
    }
    const fromItem = item => item && item.kind === 'image'
        ? { src: item.src, key: item.key || null, page: item.page || 0, rotate: item.rotate || 0, w: 40 } : null;
    function addFloat(target, source) {
        if (!target || !source) return;
        target.floats = target.floats || [];
        const n = target.floats.length;
        const float = Object.assign({}, source, { x: Math.min(60, 6 + n * 5), y: Math.min(60, 6 + n * 5) });
        target.floats.push(float);
        selected = target;
        selectedFloat = float;
        render();
    }
    const pageItemOf = node => {
        const slot = node && node.closest ? node.closest('.slot') : null;
        return slot ? items[Number(slot.dataset.index)] : null;
    };
    const typing = target => target && (target.isContentEditable || /^(INPUT|SELECT|TEXTAREA)$/.test(target.tagName));
    const pictureToCopy = () => selectedFloat ? Object.assign({}, selectedFloat) : fromItem(selected);
    document.addEventListener('copy', event => {
        if (String(window.getSelection())) return; // text is selected: a normal copy
        const picture = pictureToCopy();
        if (!picture) return;
        copied = picture;
        event.clipboardData.setData('text/plain', MARK);
        event.preventDefault();
    });
    document.addEventListener('keydown', event => {
        if (!(event.ctrlKey || event.metaKey) || event.key.toLowerCase() !== 'c' || String(window.getSelection())) return;
        const picture = pictureToCopy();
        if (picture) copied = picture;
    });
    document.addEventListener('paste', event => {
        const target = pageItemOf(event.target) || selected || items[items.length - 1];
        const file = [...(event.clipboardData?.files || [])].find(f => f.type.startsWith('image/'));
        const text = event.clipboardData?.getData('text/plain') || '';
        if (file) {
            event.preventDefault();
            shrink(file).then(src => addFloat(target, { src, key: null, page: 0, rotate: 0, w: 40 }));
        } else if (copied && (text === MARK || (!text && !typing(event.target)))) {
            event.preventDefault();
            addFloat(target, copied);
        }
    });
    document.addEventListener('pointerdown', event => {
        if (!event.target.closest('.slot, .bar, .side')) select(null);
    });
    const headings = {};   // edited page headings, by the index of the page's first item

    // ---- Save changes: the arrangement is kept on the server; leaving with unsaved changes asks first. ----
    let ready = false;     // true once the first pages are drawn (changes before that are not the admin's)
    let dirty = false;
    let saving = false;
    const saveBtn = document.getElementById('saveBtn');
    const saveState = document.getElementById('saveState');
    const backLink = document.getElementById('backLink');
    function setState(text, kind) {
        if (!saveState) return;
        saveState.textContent = text;
        saveState.className = 'save-state' + (kind ? ' is-' + kind : '');
    }
    function markDirty() {
        if (!ready || dirty) return;
        dirty = true;
        if (saveBtn) { saveBtn.disabled = false; saveBtn.classList.add('is-dirty'); saveBtn.lastElementChild.textContent = 'Save'; saveBtn.title = 'Unsaved changes. Save (Ctrl+S)'; }
        setState(saveUrl ? 'Unsaved changes' : '', 'dirty');
        backLink.dataset.confirm = saveUrl
            ? 'You have changes that are not saved yet. Leave this page without saving?'
            : 'Your changes on this page will be lost. Leave this page?';
        backLink.dataset.confirmTitle = 'Leave without saving?';
        backLink.dataset.confirmOk = 'Leave without saving';
        backLink.dataset.confirmTone = 'warning';
    }
    function markSaved(text) {
        dirty = false;
        if (saveBtn) { saveBtn.disabled = true; saveBtn.classList.remove('is-dirty'); saveBtn.lastElementChild.textContent = 'Saved'; saveBtn.title = text; }
        setState(text, '');
        delete backLink.dataset.confirm;
    }
    // The centered pop-up handles the Back button; the browser's own box covers the browser back, refresh and close.
    let leaving = false;
    document.getElementById('oscaConfirmDialog')?.addEventListener('close', function () { if (this.returnValue === 'ok') leaving = true; });
    window.addEventListener('beforeunload', event => {
        if (dirty && !leaving) { event.preventDefault(); event.returnValue = ''; }
    });
    pagesEl.addEventListener('input', markDirty);

    // Only simple styling is kept from saved text: bold, italic, underline, size, alignment and line breaks.
    const ALLOWED = new Set(['B', 'STRONG', 'I', 'EM', 'U', 'P', 'DIV', 'BR', 'SPAN', 'FONT']);
    function clean(html) {
        const box = document.createElement('template');
        box.innerHTML = String(html || '');
        (function walk(node) {
            [...node.childNodes].forEach(child => {
                if (child.nodeType === Node.TEXT_NODE) return;
                if (child.nodeType !== Node.ELEMENT_NODE || !ALLOWED.has(child.tagName)) {
                    if (child.nodeType === Node.ELEMENT_NODE && !/^(SCRIPT|STYLE|IFRAME|OBJECT|EMBED|TEMPLATE)$/.test(child.tagName)) {
                        walk(child);
                        child.replaceWith(...child.childNodes);
                    } else {
                        child.remove();
                    }
                    return;
                }
                const align = (child.style && /^(left|center|right|justify)$/.test(child.style.textAlign)) ? child.style.textAlign : '';
                const size = child.tagName === 'FONT' && /^[1-7]$/.test(child.getAttribute('size') || '') ? child.getAttribute('size') : '';
                const color = child.tagName === 'FONT' && /^#[0-9a-f]{3,6}$/i.test(child.getAttribute('color') || '') ? child.getAttribute('color') : '';
                [...child.attributes].forEach(attr => child.removeAttribute(attr.name));
                if (align) child.style.textAlign = align;
                if (size) child.setAttribute('size', size);
                if (color) child.setAttribute('color', color);
                walk(child);
            });
        })(box.content);
        return box.innerHTML;
    }

    const pct = (value, min, max) => Math.min(max, Math.max(min, Number(value) || 0));
    function cleanNotes(notes) {
        return (Array.isArray(notes) ? notes : []).slice(0, 20).map(note => ({
            x: pct(note.x, 0, 95), y: pct(note.y, 0, 95), w: pct(note.w, 5, 100), h: pct(note.h, 0, 100), bg: !!note.bg, html: clean(note.html),
        }));
    }

    const floatsOut = item => (item.floats || []).map(float => Object.assign(
        { x: float.x, y: float.y, w: float.w, rotate: float.rotate || 0 },
        float.key ? { key: float.key, page: float.page || 0 } : { data: float.src }));
    function floatsIn(list, byKey) {
        return (Array.isArray(list) ? list : []).slice(0, 30).map(entry => {
            const src = entry.key ? byKey.get(entry.key + '#' + (entry.page || 0))?.src
                : (typeof entry.data === 'string' && /^data:image\/(jpeg|png|webp);base64,/.test(entry.data) ? entry.data : null);
            return src ? { src, key: entry.key || null, page: entry.page || 0, x: pct(entry.x, -20, 95), y: pct(entry.y, -20, 95), w: pct(entry.w, 5, 100), rotate: [0, 90, 180, 270].includes(+entry.rotate) ? +entry.rotate : 0 } : null;
        }).filter(Boolean);
    }

    function snapshot() {
        let known = documents.map(doc => doc.key);
        const list = items.filter(item => item.kind === 'image' || item.kind === 'text').map(item => item.kind === 'text'
            ? { kind: 'text', html: item.html, floats: floatsOut(item) }
            : Object.assign({ kind: 'image', caption: item.caption, label: item.label, scale: item.scale, rotate: item.rotate, dx: item.dx, dy: item.dy, notes: item.notes || [], floats: floatsOut(item) },
                item.key ? { key: item.key, page: item.page || 0 } : { data: item.src }));
        const paper = document.getElementById('paper').value;
        // Only some documents are open: the saved arrangement of the others is kept as it was.
        if (partial && saved) {
            const open = new Set(known);
            (saved.items || []).forEach(entry => { if (entry.key && !open.has(entry.key)) list.push(entry); });
            known = Array.from(new Set(known.concat(saved.known || [])));
        }
        return { v: 1, perPage, paper, headings, known, items: list };
    }

    // Puts the saved arrangement back. Files that are no longer there are left out; files added since are put last.
    function restore(layout) {
        const byKey = new Map(items.filter(item => item.key).map(item => [item.key + '#' + (item.page || 0), item]));
        const used = new Set();
        const next = [];
        (layout.items || []).forEach(entry => {
            if (entry.kind === 'text') {
                next.push({ kind: 'text', html: clean(entry.html), floats: floatsIn(entry.floats, byKey) });
            } else if (entry.key) {
                const base = byKey.get(entry.key + '#' + (entry.page || 0));
                if (!base) return;
                used.add(base);
                next.push(Object.assign({}, base, {
                    floats: floatsIn(entry.floats, byKey),
                    notes: cleanNotes(entry.notes),
                    caption: clean(entry.caption), scale: +entry.scale || 1, rotate: +entry.rotate || 0, dx: +entry.dx || 0, dy: +entry.dy || 0,
                }));
            } else if (typeof entry.data === 'string' && /^data:image\/(jpeg|png|webp);base64,/.test(entry.data)) {
                next.push(Object.assign(imageItem(entry.data, 'Pasted picture'), {
                    floats: floatsIn(entry.floats, byKey),
                    notes: cleanNotes(entry.notes),
                    caption: clean(entry.caption), pasted: true, scale: +entry.scale || 1, rotate: +entry.rotate || 0, dx: +entry.dx || 0, dy: +entry.dy || 0,
                }));
            }
        });
        const known = new Set(layout.known || []);
        items.forEach(item => { if (!used.has(item) && (item.kind === 'note' || (item.key && !known.has(item.key)))) next.push(item); });
        items = next;
        Object.entries(layout.headings || {}).forEach(([index, html]) => { headings[index] = clean(html); });
        perPage = [1, 2, 4].includes(+layout.perPage) ? +layout.perPage : 1;
        document.getElementById('perPage').value = String(perPage);
        const paper = document.getElementById('paper');
        if (PAPERS[layout.paper]) { paper.value = layout.paper; paper.dispatchEvent(new Event('change')); }
    }

    async function save() {
        if (!saveUrl || saving || !dirty) return;
        saving = true;
        saveBtn.disabled = true;
        setState('Saving...', '');
        try {
            const body = new FormData();
            body.append('_token', csrf);
            body.append('layout', JSON.stringify(snapshot()));
            const response = await fetch(saveUrl, { method: 'POST', body, credentials: 'same-origin', headers: { Accept: 'application/json' } });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(data.message || (response.status === 419 ? 'Your session ended. Copy your notes, then reload the page.' : 'Not saved. Try again.'));
            markSaved('Saved ' + data.saved_at);
        } catch (error) {
            saveBtn.disabled = false;
            setState(error.message || 'Not saved. Try again.', 'error');
        } finally {
            saving = false;
        }
    }
    saveBtn?.addEventListener('click', save);
    document.addEventListener('keydown', event => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') { event.preventDefault(); save(); }
    });

    // A pasted picture is shrunk (longest side 1600px) so it can be saved with the layout.
    function shrink(file) {
        return new Promise(resolve => {
            const reader = new FileReader();
            reader.onload = () => {
                const picture = new Image();
                picture.onload = () => {
                    const ratio = Math.min(1, 1600 / Math.max(picture.width, picture.height));
                    const canvas = document.createElement('canvas');
                    canvas.width = Math.round(picture.width * ratio);
                    canvas.height = Math.round(picture.height * ratio);
                    canvas.getContext('2d').drawImage(picture, 0, 0, canvas.width, canvas.height);
                    resolve(canvas.toDataURL('image/jpeg', 0.85));
                };
                picture.onerror = () => resolve(reader.result);
                picture.src = reader.result;
            };
            reader.readAsDataURL(file);
        });
    }

    const escapeHtml = value => String(value).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[c]);

    async function pdfPages(doc) {
        if (!window.pdfjsLib) return [{ kind: 'note', label: doc.label, html: 'PDF could not be opened here. <a href="' + doc.url + '" target="_blank">Open the PDF</a> and print it separately.' }];
        window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        const pdf = await window.pdfjsLib.getDocument({ url: doc.url, withCredentials: true }).promise;
        const out = [];
        for (let n = 1; n <= Math.min(pdf.numPages, 15); n++) {
            const page = await pdf.getPage(n);
            const viewport = page.getViewport({ scale: 2 });
            const canvas = document.createElement('canvas');
            canvas.width = viewport.width;
            canvas.height = viewport.height;
            await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;
            out.push(Object.assign(imageItem(canvas.toDataURL('image/jpeg', 0.9), pdf.numPages > 1 ? doc.label + ' (page ' + n + ')' : doc.label), { key: doc.key, page: n }));
        }
        return out;
    }

    function imageItem(src, label) {
        return { kind: 'image', src, label, caption: escapeHtml(label), scale: 1, rotate: 0, dx: 0, dy: 0 };
    }

    async function load() {
        for (const doc of documents) {
            try {
                if (doc.pdf) items.push(...await pdfPages(doc));
                else items.push(Object.assign(imageItem(doc.url, doc.label), { key: doc.key, page: 0 }));
            } catch (error) {
                console.error(error);
                items.push({ kind: 'note', label: doc.label, html: escapeHtml(doc.label) + ': could not be opened. <a href="' + doc.url + '" target="_blank">Open the file</a>.' });
            }
        }
        if (saved) restore(saved);
        render();
        ready = true;
    }

    function apply(img, item) {
        markDirty();
        img.style.transform = `translate(${item.dx}px, ${item.dy}px) rotate(${item.rotate}deg) scale(${item.scale})`;
    }

    function tool(icon, title, action) {
        const button = document.createElement('button');
        button.type = 'button';
        button.title = title;
        button.setAttribute('aria-label', title);
        button.innerHTML = '<i class="bi ' + icon + '"></i>';
        button.addEventListener('click', action);
        return button;
    }

    function slotFor(item, index) {
        const slot = document.createElement('div');
        slot.className = 'slot';
        const tools = document.createElement('div');
        tools.className = 'tools';

        if (item.kind === 'text') {
            const body = document.createElement('div');
            body.className = 'text-body';
            body.contentEditable = 'true';
            body.innerHTML = item.html;
            body.addEventListener('input', () => { item.html = body.innerHTML; });
            tools.append(tool('bi-trash', 'Remove page', () => { items.splice(index, 1); render(); }));
            slot.append(tools, body);
            return finishSlot(slot, item, index);
        }

        const frame = document.createElement('div');
        frame.className = 'frame';
        if (item.kind === 'note') {
            frame.innerHTML = '<p class="hint">' + item.html + '</p>';
        } else {
            const img = document.createElement('img');
            img.src = item.src;
            img.alt = item.label;
            img.draggable = false;
            apply(img, item);
            frame.append(img);

            // Corner handles: drag any corner to resize (the picture keeps its shape).
            const handles = ['nw', 'ne', 'sw', 'se'].map(corner => {
                const handle = document.createElement('span');
                handle.className = 'handle ' + corner;
                handle.title = 'Drag to resize';
                frame.append(handle);
                return handle;
            });
            const size = document.createElement('span');
            size.className = 'size-badge';
            frame.append(size);
            const place = () => {
                const f = frame.getBoundingClientRect();
                const r = img.getBoundingClientRect();
                if (!r.width) return;
                const clampX = x => Math.min(Math.max(x - f.left, 6), f.width - 6);
                const clampY = y => Math.min(Math.max(y - f.top, 6), f.height - 6);
                [[r.left, r.top], [r.right, r.top], [r.left, r.bottom], [r.right, r.bottom]].forEach(([x, y], i) => {
                    handles[i].style.left = clampX(x) + 'px';
                    handles[i].style.top = clampY(y) + 'px';
                });
                size.textContent = Math.round(item.scale * 100) + '%';
            };
            const resize = scale => {
                item.scale = Math.min(4, Math.max(0.2, +scale.toFixed(3)));
                apply(img, item);
                place();
            };
            img.addEventListener('load', place);
            if (img.complete) requestAnimationFrame(place);
            placers.push(place);

            handles.forEach(handle => {
                let from = null;
                handle.addEventListener('pointerdown', event => {
                    event.preventDefault();
                    event.stopPropagation();
                    const r = img.getBoundingClientRect();
                    const cx = r.left + r.width / 2;
                    const cy = r.top + r.height / 2;
                    from = { cx, cy, scale: item.scale, dist: Math.max(10, Math.hypot(event.clientX - cx, event.clientY - cy)) };
                    handle.setPointerCapture(event.pointerId);
                    frame.classList.add('resizing');
                });
                handle.addEventListener('pointermove', event => {
                    if (from) resize(from.scale * Math.hypot(event.clientX - from.cx, event.clientY - from.cy) / from.dist);
                });
                const end = () => { from = null; frame.classList.remove('resizing'); };
                handle.addEventListener('pointerup', end);
                handle.addEventListener('pointercancel', end);
            });

            // Ctrl + scroll (or a touchpad pinch) resizes; a plain scroll still scrolls the page.
            img.addEventListener('wheel', event => {
                if (!event.ctrlKey && !event.metaKey) return;
                event.preventDefault();
                resize(item.scale * (event.deltaY < 0 ? 1.06 : 1 / 1.06));
            }, { passive: false });

            // One finger or the mouse moves the picture; two fingers pinch to resize.
            const pointers = new Map();
            let start = null;
            let pinch = null;
            const spread = () => { const [a, b] = [...pointers.values()]; return Math.max(10, Math.hypot(a.x - b.x, a.y - b.y)); };
            img.addEventListener('pointerdown', event => {
                select(item);
                pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
                img.setPointerCapture(event.pointerId);
                if (pointers.size === 2) {
                    start = null;
                    pinch = { dist: spread(), scale: item.scale };
                } else if (pointers.size === 1) {
                    start = { x: event.clientX - item.dx, y: event.clientY - item.dy };
                    img.classList.add('dragging');
                }
            });
            img.addEventListener('pointermove', event => {
                if (!pointers.has(event.pointerId)) return;
                pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
                if (pinch && pointers.size === 2) {
                    resize(pinch.scale * spread() / pinch.dist);
                } else if (start) {
                    item.dx = event.clientX - start.x;
                    item.dy = event.clientY - start.y;
                    apply(img, item);
                    place();
                }
            });
            const stop = event => {
                pointers.delete(event.pointerId);
                if (pointers.size < 2) pinch = null;
                if (!pointers.size) { start = null; img.classList.remove('dragging'); }
            };
            img.addEventListener('pointerup', stop);
            img.addEventListener('pointercancel', stop);

            tools.append(
                tool('bi-zoom-out', 'Smaller', () => resize(item.scale - 0.1)),
                tool('bi-zoom-in', 'Bigger', () => resize(item.scale + 0.1)),
                tool('bi-arrow-clockwise', 'Turn', () => { item.rotate = (item.rotate + 90) % 360; apply(img, item); place(); }),
                tool('bi-bullseye', 'Center again', () => { Object.assign(item, { scale: 1, rotate: 0, dx: 0, dy: 0 }); apply(img, item); place(); }),
                tool('bi-copy', 'Copy on this page (or Ctrl+C, Ctrl+V)', () => addFloat(item, fromItem(item)))
            );
        }
        tools.append(
            tool('bi-arrow-up', 'Move earlier', () => { if (index > 0) { [items[index - 1], items[index]] = [items[index], items[index - 1]]; render(); } }),
            tool('bi-arrow-down', 'Move later', () => { if (index < items.length - 1) { [items[index + 1], items[index]] = [items[index], items[index + 1]]; render(); } }),
            tool('bi-trash', 'Remove from print', () => { items.splice(index, 1); render(); })
        );

        const caption = document.createElement('div');
        caption.className = 'caption';
        caption.contentEditable = 'true';
        caption.innerHTML = item.caption || '';
        caption.addEventListener('input', () => { item.caption = caption.innerHTML; });
        slot.append(tools, frame, caption);
        (item.notes || []).forEach(note => slot.append(noteBox(item, note, slot)));
        tools.append(tool('bi-input-cursor-text', 'Add a text box here', () => addNote(item)));
        return finishSlot(slot, item, index);
    }

    function finishSlot(slot, item, index) {
        (item.floats || []).forEach(float => slot.append(floatBox(item, float, slot)));
        slot.addEventListener('pointerdown', () => { if (selected !== item || selectedFloat) select(item); }, true);
        if (item === selected) slot.classList.add('selected');
        slot.dataset.index = index;
        return slot;
    }

    // A pasted copy on a page: drag it to move, its corner to resize, buttons to turn or remove. In % of the slot.
    function floatBox(item, float, slot) {
        const box = document.createElement('div');
        box.className = 'float-pic' + (float === selectedFloat ? ' selected' : '');
        const img = document.createElement('img');
        img.src = float.src;
        img.alt = 'Copy';
        img.draggable = false;
        const place = () => {
            box.style.left = float.x + '%';
            box.style.top = float.y + '%';
            box.style.width = float.w + '%';
            img.style.transform = float.rotate ? 'rotate(' + float.rotate + 'deg)' : '';
        };
        place();
        const bar = document.createElement('div');
        bar.className = 'note-bar';
        const button = (icon, title, action) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.title = title;
            b.setAttribute('aria-label', title);
            b.innerHTML = '<i class="bi ' + icon + '"></i>';
            b.addEventListener('pointerdown', event => event.stopPropagation());
            b.addEventListener('click', action);
            return b;
        };
        bar.append(
            button('bi-arrow-clockwise', 'Turn', () => { float.rotate = ((float.rotate || 0) + 90) % 360; place(); markDirty(); }),
            button('bi-x-lg', 'Remove this copy', () => { item.floats.splice(item.floats.indexOf(float), 1); selectedFloat = null; render(); })
        );
        const corner = document.createElement('span');
        corner.className = 'note-size';
        corner.title = 'Drag to resize';
        box.append(bar, img, corner);

        const follow = (handle, onMove) => {
            let from = null;
            handle.addEventListener('pointerdown', event => {
                event.preventDefault();
                event.stopPropagation();
                select(item, float);
                from = { x: event.clientX, y: event.clientY, area: slot.getBoundingClientRect(), float: Object.assign({}, float) };
                handle.setPointerCapture(event.pointerId);
                box.classList.add('dragging');
            });
            handle.addEventListener('pointermove', event => {
                if (!from) return;
                onMove((event.clientX - from.x) / from.area.width * 100, (event.clientY - from.y) / from.area.height * 100, from);
                place();
                markDirty();
            });
            const end = () => { from = null; box.classList.remove('dragging'); };
            handle.addEventListener('pointerup', end);
            handle.addEventListener('pointercancel', end);
        };
        follow(img, (dx, dy, from) => { float.x = pct(from.float.x + dx, -20, 95); float.y = pct(from.float.y + dy, -20, 95); });
        // Resizing from the corner keeps the shape: only the width is stored.
        follow(corner, (dx, dy, from) => { float.w = pct(from.float.w + dx, 5, 100); });
        return box;
    }

    // Text boxes typed on a picture's page. Kept in % of the slot, so they stay put on any paper size.
    function addNote(item) {
        if (!item || item.kind !== 'image') {
            item = selected && selected.kind === 'image' ? selected : items.find(entry => entry.kind === 'image');
        }
        if (!item) return;
        item.notes = item.notes || [];
        const note = { x: 8, y: 8 + (item.notes.length % 6) * 8, w: 45, h: 0, bg: true, html: 'Type here...' };
        item.notes.push(note);
        selected = item;
        render();
        const box = document.querySelector('.slot.selected .note-box:last-of-type .note-text');
        if (box) {
            box.focus();
            document.execCommand('selectAll', false, null);
        }
    }
    function noteBox(item, note, slot) {
        const box = document.createElement('div');
        box.className = 'note-box' + (note.bg ? ' has-bg' : '');
        const place = () => {
            box.style.left = note.x + '%';
            box.style.top = note.y + '%';
            box.style.width = note.w + '%';
            box.style.height = note.h ? note.h + '%' : '';
        };
        place();
        const bar = document.createElement('div');
        bar.className = 'note-bar';
        const button = (icon, title, action, cls) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.title = title;
            b.setAttribute('aria-label', title);
            b.innerHTML = '<i class="bi ' + icon + '"></i>';
            if (cls) b.className = cls;
            b.addEventListener('mousedown', event => event.preventDefault());
            if (action) b.addEventListener('click', action);
            return b;
        };
        const grip = button('bi-arrows-move', 'Drag to move', null, 'grip');
        bar.append(
            grip,
            button('bi-paint-bucket', 'White background on or off', () => { note.bg = !note.bg; box.classList.toggle('has-bg', note.bg); markDirty(); }),
            button('bi-x-lg', 'Remove this text box', () => { item.notes.splice(item.notes.indexOf(note), 1); render(); })
        );
        const text = document.createElement('div');
        text.className = 'note-text';
        text.contentEditable = 'true';
        text.innerHTML = note.html;
        text.addEventListener('input', () => { note.html = text.innerHTML; });
        const corner = document.createElement('span');
        corner.className = 'note-size';
        corner.title = 'Drag to resize';
        box.append(bar, text, corner);

        // Moving (by the grip) and resizing (by the corner), in % of the slot.
        const follow = (handle, onMove) => {
            let from = null;
            handle.addEventListener('pointerdown', event => {
                event.preventDefault();
                event.stopPropagation();
                const area = slot.getBoundingClientRect();
                from = { x: event.clientX, y: event.clientY, area, note: Object.assign({}, note), boxH: box.getBoundingClientRect().height };
                handle.setPointerCapture(event.pointerId);
                box.classList.add('dragging');
            });
            handle.addEventListener('pointermove', event => {
                if (!from) return;
                onMove((event.clientX - from.x) / from.area.width * 100, (event.clientY - from.y) / from.area.height * 100, from);
                place();
                markDirty();
            });
            const end = () => { from = null; box.classList.remove('dragging'); };
            handle.addEventListener('pointerup', end);
            handle.addEventListener('pointercancel', end);
        };
        follow(grip, (dx, dy, from) => { note.x = pct(from.note.x + dx, 0, 95); note.y = pct(from.note.y + dy, 0, 95); });
        follow(corner, (dx, dy, from) => {
            note.w = pct(from.note.w + dx, 5, 100 - note.x);
            note.h = pct(from.boxH / from.area.height * 100 + dy, 4, 100 - note.y);
        });
        return box;
    }

    function render() {
        markDirty();
        placers = [];
        pagesEl.innerHTML = '';
        if (!items.length) {
            pagesEl.innerHTML = '<div class="empty">Nothing to print. Add a text page or go back.</div>';
            return;
        }
        let pageNo = 0;
        for (let i = 0; i < items.length;) {
            // A text page always has a page of its own.
            const group = items[i].kind === 'text' ? [i] : [];
            if (!group.length) {
                for (let j = i; j < items.length && group.length < perPage && items[j].kind !== 'text'; j++) group.push(j);
            }
            const page = document.createElement('section');
            page.className = 'page';
            if (pagesEl.dataset.ratio) page.style.aspectRatio = pagesEl.dataset.ratio;
            const head = document.createElement('div');
            head.className = 'page-head';
            head.contentEditable = 'true';
            head.innerHTML = headings[i] || '<div class="t1">' + escapeHtml(heading.t1) + '</div><div class="t2">' + escapeHtml(heading.t2) + '</div>';
            const key = i;
            head.addEventListener('input', () => { headings[key] = head.innerHTML; });
            const slots = document.createElement('div');
            slots.className = 'slots';
            slots.style.gridTemplateColumns = group.length > 2 ? '1fr 1fr' : '1fr';
            slots.style.gridTemplateRows = group.length > 2 ? '1fr 1fr' : `repeat(${group.length}, 1fr)`;
            group.forEach(index => slots.append(slotFor(items[index], index)));
            const number = document.createElement('div');
            number.className = 'page-no';
            number.textContent = 'Page ' + (++pageNo);
            page.append(head, slots, number);
            pagesEl.append(page);
            i += group.length;
        }
        placeAll();
    }

    document.querySelectorAll('[data-cmd]').forEach(button => {
        button.addEventListener('mousedown', event => event.preventDefault());
        button.addEventListener('click', () => document.execCommand(button.dataset.cmd, false, null));
    });
    document.getElementById('fontSize').addEventListener('change', function () {
        if (this.value) document.execCommand('fontSize', false, this.value);
        this.value = '';
    });
    document.getElementById('perPage').addEventListener('change', function () { perPage = Number(this.value) || 1; render(); });
    document.getElementById('paper').addEventListener('change', function () {
        const [w, h, size, ratio] = PAPERS[this.value] || PAPERS.A4;
        document.documentElement.style.setProperty('--paper-w', w);
        document.documentElement.style.setProperty('--paper-h', h);
        document.getElementById('pageSizeStyle').textContent = '@page { size: ' + size + '; margin: 0; }';
        document.querySelectorAll('.page').forEach(page => { page.style.aspectRatio = ratio; });
        pagesEl.dataset.ratio = ratio;
        markDirty();
        placeAll();
    });
    document.getElementById('addNote').addEventListener('mousedown', event => event.preventDefault());
    document.getElementById('addNote').addEventListener('click', () => addNote(selected));
    // The color picker takes the focus, so the selected text is remembered and selected again before coloring.
    let lastRange = null;
    document.addEventListener('selectionchange', () => {
        const selection = window.getSelection();
        if (selection.rangeCount && selection.anchorNode && selection.anchorNode.parentElement?.closest('[contenteditable="true"]')) {
            lastRange = selection.getRangeAt(0).cloneRange();
        }
    });
    document.getElementById('textColor').addEventListener('input', function () {
        if (!lastRange) return;
        const selection = window.getSelection();
        selection.removeAllRanges();
        selection.addRange(lastRange);
        document.execCommand('styleWithCSS', false, false);
        document.execCommand('foreColor', false, this.value);
        markDirty();
    });
    document.getElementById('addBlank').addEventListener('click', () => {
        const page = { kind: 'text', html: '' };
        items.push(page);
        selected = page;
        selectedFloat = null;
        render();
        pagesEl.lastElementChild?.scrollIntoView({ behavior: 'smooth' });
    });
    document.getElementById('addText').addEventListener('click', () => {
        items.push({ kind: 'text', html: '<p><b>Notes</b></p><p>Type here...</p>' });
        render();
        pagesEl.lastElementChild?.scrollIntoView({ behavior: 'smooth' });
    });
    document.getElementById('printBtn').addEventListener('click', () => window.print());

    if (documents.length || (!partial && saved && saved.items && saved.items.length)) load();
})();
</script>
@include('partials.confirm-modal')
</body>
</html>
