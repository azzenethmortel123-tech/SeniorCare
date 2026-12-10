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
        :root { --green: #225026; --green-dark: #17381a; --gold: #c9a227; --line: #cbd5e1; --muted: #64748b; --paper-w: 210mm; --paper-h: 297mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9eee9; color: #0f172a; font-family: Arial, Helvetica, sans-serif; font-size: 14px; }
        .bar { position: sticky; top: 0; z-index: 20; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; padding: 10px 16px; border-bottom: 3px solid var(--gold); background: var(--green-dark); color: #fff; }
        .bar h1 { margin: 0 12px 0 0; font-size: 1rem; }
        .bar h1 small { display: block; color: #cfe3d1; font-size: .78rem; font-weight: 400; }
        .bar .group { display: flex; flex-wrap: wrap; gap: 4px; align-items: center; padding-right: 8px; border-right: 1px solid rgba(255,255,255,.2); }
        .bar .group:last-child { border-right: 0; }
        .bar .spacer { flex: 1 1 auto; }
        .bar-end { display: flex; flex: none; gap: 10px; align-items: center; margin-left: auto; }
        .bar-end > * { position: relative; flex: none; margin: 0 !important; }
        .bar-end .osca-profile-chip { width: 38px; height: 38px; }
        .bar-profile { display: flex; align-items: center; }
        .tb { display: inline-flex; gap: 5px; align-items: center; height: 32px; padding: 0 10px; border: 1px solid rgba(255,255,255,.35); border-radius: 4px; background: transparent; color: #fff; font-size: .84rem; text-decoration: none; cursor: pointer; }
        .tb:hover { background: rgba(255,255,255,.12); }
        .tb.primary { border-color: var(--gold); background: var(--gold); color: #1d1600; font-weight: 700; }
        .bar select { height: 32px; border: 1px solid rgba(255,255,255,.35); border-radius: 4px; background: #fff; color: #0f172a; font-size: .84rem; }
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
        .hint { color: var(--muted); font-size: .8rem; }
        .flag-count { margin-left: 6px; padding: 1px 8px; border-radius: 999px; background: #fef3c7; color: #92400e; font-size: .72rem; font-weight: 700; vertical-align: middle; }
        .doc-check { margin-bottom: 8px; padding: 8px 10px; border: 1px solid var(--line); border-left-width: 4px; border-radius: 6px; font-size: .8rem; }
        .doc-check.is-ok { border-left-color: #1f6b35; }
        .doc-check.is-warn { border-left-color: #d97706; background: #fffbeb; }
        .doc-check.is-flagged { border-left-color: #b42318; background: #fef2f2; }
        .doc-check-name { font-weight: 700; word-break: break-word; }
        .doc-check.is-ok .doc-check-name i { color: #1f6b35; }
        .doc-check.is-warn .doc-check-name i { color: #d97706; }
        .doc-check.is-flagged .doc-check-name i { color: #b42318; }
        .doc-check-line { margin-top: 3px; color: #92400e; }
        .doc-check-admin { margin-top: 4px; color: #7f1d1d; }
        .doc-check-admin small { display: block; color: var(--muted); }
        .flag-link { padding: 0; border: 0; background: none; color: #b42318; font-size: .78rem; font-weight: 600; text-decoration: underline; cursor: pointer; }
        .flag-form summary { margin-top: 4px; color: #b42318; font-weight: 600; cursor: pointer; }
        .flag-form form { display: grid; gap: 5px; margin-top: 6px; }
        .flag-form select, .flag-form input { width: 100%; height: 30px; padding: 0 6px; border: 1px solid var(--line); border-radius: 4px; font-size: .8rem; }
        /* The confirm pop-up's buttons (this page has no Bootstrap). */
        .osca-confirm .btn { padding: 8px 16px; border: 1px solid transparent; font-size: .9rem; cursor: pointer; }
        .osca-confirm .btn-outline-secondary { border-color: #94a3b8; background: #fff; color: #334155; }
        .osca-confirm .btn-danger { background: #b42318; color: #fff; }
        .osca-confirm .btn-success { background: #1f6b35; color: #fff; }
        .flag-form button { justify-self: start; padding: 5px 12px; border: 0; border-radius: 5px; background: #b42318; color: #fff; font-weight: 700; cursor: pointer; }
        .pages { display: flex; flex-direction: column; gap: 18px; align-items: center; }
        .page { position: relative; display: flex; flex-direction: column; width: var(--paper-w); max-width: 100%; aspect-ratio: 210 / 297; padding: 14mm 14mm 12mm; background: #fff; box-shadow: 0 2px 10px rgba(15, 23, 42, .15); overflow: hidden; }
        .page-head { padding-bottom: 6px; margin-bottom: 8px; border-bottom: 2px solid var(--green); outline: none; }
        .page-head:focus, .caption:focus, .text-body:focus { background: #fffbea; }
        .page-head .t1 { color: var(--green-dark); font-size: 15px; font-weight: 700; }
        .page-head .t2 { color: #334155; font-size: 12px; }
        .slots { display: grid; flex: 1 1 auto; gap: 8px; min-height: 0; }
        .slot { position: relative; display: flex; flex-direction: column; min-height: 0; }
        .frame { position: relative; display: flex; flex: 1 1 auto; align-items: center; justify-content: center; min-height: 0; overflow: hidden; border: 1px dashed transparent; }
        .slot:hover .frame { border-color: #d7e3d8; }
        .frame img { max-width: 100%; max-height: 100%; object-fit: contain; cursor: grab; user-select: none; touch-action: none; transform-origin: center; }
        .frame img.dragging { cursor: grabbing; }
        .handle { position: absolute; z-index: 4; width: 14px; height: 14px; margin: -7px 0 0 -7px; border: 2px solid #fff; border-radius: 50%; background: var(--green); box-shadow: 0 0 0 1px rgba(15, 23, 42, .35); opacity: 0; touch-action: none; transition: opacity .15s; }
        .handle.nw, .handle.se { cursor: nwse-resize; }
        .handle.ne, .handle.sw { cursor: nesw-resize; }
        .size-badge { position: absolute; left: 6px; bottom: 6px; z-index: 2; padding: 1px 7px; border-radius: 10px; background: rgba(23, 56, 26, .85); color: #fff; font-size: 11px; font-weight: 700; opacity: 0; pointer-events: none; transition: opacity .15s; }
        .slot.selected .frame { border-color: var(--green); border-style: solid; }
        .slot.selected .handle, .slot.selected .size-badge,
        .slot:hover .handle, .slot:focus-within .handle, .frame.resizing .handle,
        .slot:hover .size-badge, .frame.resizing .size-badge { opacity: 1; }
        .caption { min-height: 18px; margin-top: 4px; color: #334155; font-size: 12px; text-align: center; outline: none; }
        .tools { position: absolute; top: 4px; right: 4px; z-index: 3; display: flex; gap: 3px; padding: 3px; border-radius: 4px; background: rgba(23, 56, 26, .9); opacity: 0; transition: opacity .15s; }
        .slot:hover .tools, .slot:focus-within .tools { opacity: 1; }
        .tools button { width: 28px; height: 28px; border: 0; border-radius: 3px; background: transparent; color: #fff; cursor: pointer; }
        .tools button:hover { background: rgba(255,255,255,.18); }
        .text-body { flex: 1 1 auto; font-size: 14px; line-height: 1.5; outline: none; }
        .loading { padding: 30px; color: var(--muted); text-align: center; }
        .empty { padding: 40px; border: 1px dashed var(--line); border-radius: 6px; background: #fff; color: var(--muted); text-align: center; }
        .page-no { position: absolute; bottom: 5mm; right: 14mm; color: #94a3b8; font-size: 10px; }
        @media (max-width: 991px) {
            .layout { grid-template-columns: minmax(0, 1fr); padding: 12px; }
            .side { position: static; }
            .tools { opacity: 1; }
        }
        @media (max-width: 575px) {
            .bar { padding: 8px 10px; }
            .bar .group { border-right: 0; }
            .page { padding: 7mm; }
        }
        @media print {
            body { background: #fff; }
            .bar, .side, .tools, .handle, .size-badge, .no-print { display: none !important; }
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
    <a class="tb" href="{{ $backUrl }}"><i class="bi bi-arrow-left"></i> Back</a>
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
    </div>
    <div class="group" aria-label="Page">
        <select id="perPage" title="Documents per page" aria-label="Documents per page">
            <option value="1">1 per page</option><option value="2">2 per page</option><option value="4">4 per page</option>
        </select>
        <select id="paper" title="Paper" aria-label="Paper">
            <option value="A4">A4</option><option value="long">Long (8.5 x 13)</option><option value="letter">Letter</option>
        </select>
        <button type="button" class="tb" id="addText"><i class="bi bi-file-earmark-plus"></i> Text page</button>
    </div>
    <span class="spacer"></span>
    {{-- Print, then the notification bell and the profile avatar (added by the page scripts), side by side. --}}
    <div class="bar-end">
        <button type="button" class="tb primary" id="printBtn"><i class="bi bi-printer"></i> Print</button>
        <span class="bar-profile" data-profile-slot></span>
    </div>
</header>

<div class="layout">
    <aside class="side">
        <section class="card">
            <h2>{{ isset($pageTitle) ? 'Senior' : 'Application' }}</h2>
            <dl>
                <dt>Senior</dt><dd>{{ trim($application->last_name . ', ' . $application->first_name . ' ' . $application->middle_name) }}</dd>
                <dt>OSCA ID</dt><dd>{{ $application->osca_id_no ?: '—' }}</dd>
                <dt>Barangay</dt><dd>{{ $application->barangay_name ?: '—' }}</dd>
                @unless(isset($pageTitle))<dt>Service</dt><dd>{{ $application->service_name }}</dd>@endunless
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
                @if(session('success') && empty($officeOriginals))<p class="hint mb-2" style="color:#1f6b35"><strong>{{ session('success') }}</strong></p>@endif
                @error('reason')<p class="hint mb-2" style="color:#b42318"><strong>{{ $message }}</strong></p>@enderror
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
                <h2><i class="bi bi-building"></i> Originals handed in at the office</h2>
                <p class="hint mb-2">Required originals are not uploaded. Tick each one when the senior hands it in; the rest stay on the follow-up list.</p>
                @if(session('success'))<p class="hint mb-2" style="color:#1f6b35"><strong>{{ session('success') }}</strong></p>@endif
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
                    <button type="submit" style="margin-top:8px;padding:6px 14px;border:0;border-radius:6px;background:#1f6b35;color:#fff;font-weight:700;cursor:pointer">Save</button>
                </form>
            </section>
        @endif
        @php
            $copyOriginals = array_values(array_diff($originals, array_column($officeOriginals ?? [], 'label')));
        @endphp
        @if($copyOriginals)
            <section class="card">
                <h2><i class="bi bi-briefcase"></i> Originals to see in person</h2>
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
            <h2>How to use</h2>
            <ul class="hint">
                <li>Drag a document to move it. Resize it by dragging a corner, with Ctrl + scroll, or by pinching on a phone.</li>
                <li>To copy a picture (e.g. two on one page), click it and press Ctrl+C then Ctrl+V, or use its copy button. A screenshot can be pasted too.</li>
                <li>Click the heading or the caption to edit the text, then style it from the bar.</li>
                <li>Press Print, or choose "Save as PDF" in the print window.</li>
            </ul>
        </section>
    </aside>

    <main class="pages" id="pages">
        @if(empty($documents))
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

    // Copy and paste: click a picture, then Ctrl+C and Ctrl+V (or its Duplicate button) to put a copy right
    // after it, e.g. two copies on one page. A picture copied from elsewhere (a screenshot) can be pasted too.
    let selected = null;
    let copied = null;
    function select(item) {
        selected = item;
        document.querySelectorAll('.slot.selected').forEach(slot => slot.classList.remove('selected'));
        const index = items.indexOf(item);
        document.querySelector('.slot[data-index="' + index + '"]')?.classList.add('selected');
    }
    function pasteCopy(source) {
        const copy = Object.assign({}, source);
        const at = selected && items.includes(selected) ? items.indexOf(selected) + 1 : items.length;
        items.splice(at, 0, copy);
        selected = copy;
        render();
        document.querySelector('.slot.selected')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    const typing = target => target && (target.isContentEditable || /^(INPUT|SELECT|TEXTAREA)$/.test(target.tagName));
    document.addEventListener('keydown', event => {
        if (typing(event.target) || !(event.ctrlKey || event.metaKey)) return;
        if (event.key.toLowerCase() === 'c' && selected && selected.kind === 'image' && !String(window.getSelection())) {
            copied = Object.assign({}, selected);
        }
    });
    document.addEventListener('paste', event => {
        if (typing(event.target)) return;
        const file = [...(event.clipboardData?.files || [])].find(f => f.type.startsWith('image/'));
        if (file) {
            event.preventDefault();
            const item = imageItem(URL.createObjectURL(file), 'Pasted picture');
            item.caption = '';
            pasteCopy(item);
        } else if (copied) {
            event.preventDefault();
            pasteCopy(copied);
        }
    });
    document.addEventListener('pointerdown', event => {
        if (!event.target.closest('.slot, .bar, .side')) select(null);
    });
    const headings = {};   // edited page headings, by the index of the page's first item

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
            out.push(imageItem(canvas.toDataURL('image/jpeg', 0.9), pdf.numPages > 1 ? doc.label + ' (page ' + n + ')' : doc.label));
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
                else items.push(imageItem(doc.url, doc.label));
            } catch (error) {
                console.error(error);
                items.push({ kind: 'note', label: doc.label, html: escapeHtml(doc.label) + ': could not be opened. <a href="' + doc.url + '" target="_blank">Open the file</a>.' });
            }
        }
        render();
    }

    function apply(img, item) {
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
            return slot;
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
                tool('bi-copy', 'Duplicate (or Ctrl+C, Ctrl+V)', () => pasteCopy(item))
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
        if (item === selected) slot.classList.add('selected');
        slot.dataset.index = index;
        return slot;
    }

    function render() {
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
        placeAll();
    });
    document.getElementById('addText').addEventListener('click', () => {
        items.push({ kind: 'text', html: '<p><b>Notes</b></p><p>Type here...</p>' });
        render();
        pagesEl.lastElementChild?.scrollIntoView({ behavior: 'smooth' });
    });
    document.getElementById('printBtn').addEventListener('click', () => window.print());

    if (documents.length) load();
})();
</script>
@include('partials.confirm-modal')
</body>
</html>
