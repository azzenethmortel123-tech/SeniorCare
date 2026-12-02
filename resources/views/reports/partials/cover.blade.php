{{--
    Cover page of every printed report: OSCA heading, title, period, editable description, prepared by.
    The tables start on the next page. Optional: $title (null = read from the page), $period, $description, $filters.
    On screen only a small editor shows, to change the description before printing (kept per report page).
--}}
@php
    app()->instance('osca.report_cover', true);
    $coverKey = \App\Http\Controllers\ReportCoverController::keyFor(request()->route()?->getName());
    $coverTitle = $title ?? null;
    $coverDefault = $description ?? ('This document presents the ' . ($coverTitle ?: '[report]') . ' of the Office of Senior Citizens Affairs (OSCA), Municipality of Bansud, Oriental Mindoro'
        . (!empty($period) ? ', covering ' . $period : '') . '. The tables on the following pages show the records for the applied filters.');
    $coverSaved = $coverKey ? \App\Services\SystemSettingsService::get($coverKey) : null;
    $coverText = $coverSaved ?: $coverDefault;
    $preparedBy = session('full_name') ?: (session('brgy_staff_name') ?: session('admin'));
    $preparedRole = ucwords(str_replace('_', ' ', (string) session('role')));
@endphp
<section class="osca-print-cover" data-cover data-cover-auto="{{ $coverTitle ? '0' : '1' }}" data-cover-custom="{{ $coverSaved ? '1' : '0' }}">
    <div class="osca-cover-top">
        <img src="/assets/img/osca-logo.png" alt="" class="osca-cover-logo">
        <p>Republic of the Philippines</p>
        <p>Province of Oriental Mindoro</p>
        <p>Municipality of Bansud</p>
        <p class="osca-cover-office">Office of Senior Citizens Affairs (OSCA)</p>
    </div>
    <div class="osca-cover-title">
        <h1 data-cover-title>{{ $coverTitle }}</h1>
        @if(!empty($period))<p>{{ $period }}</p>@endif
        @if(!empty($filters))<p>Applied filters: {{ implode('; ', $filters) }}</p>@endif
    </div>
    <div class="osca-cover-description" data-cover-print>{{ $coverText }}</div>
    <div class="osca-cover-meta">
        <p><strong>Prepared by:</strong> {{ $preparedBy }}{{ $preparedRole ? ', ' . $preparedRole : '' }}</p>
        <p><strong>Date generated:</strong> {{ now()->format('F d, Y g:i A') }}</p>
    </div>
</section>

@if($coverKey)
    {{-- Opened from a small "Cover page" button next to Print; a centered pop-up, not part of the page. --}}
    <dialog class="osca-cover-editor no-print d-print-none" data-cover-editor aria-labelledby="oscaCoverEditorTitle">
        <div class="osca-cover-editor-head">
            <div>
                <span id="oscaCoverEditorTitle"><i class="bi bi-file-earmark-text me-1"></i> Cover page description</span>
                <small>Printed on the first page; the tables start on the next page.</small>
            </div>
            <button type="button" class="osca-cover-x" data-cover-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
        </div>
        <textarea class="form-control" rows="6" maxlength="2000" data-cover-text aria-label="Cover page description">{{ $coverText }}</textarea>
        <div class="osca-cover-editor-foot">
            <span class="osca-cover-status" data-cover-status role="status" aria-live="polite"></span>
            <button type="button" class="osca-cover-btn" data-cover-reset>Use default text</button>
            <button type="button" class="osca-cover-btn is-primary" data-cover-save><i class="bi bi-check-lg me-1"></i> Save</button>
        </div>
    </dialog>
@endif

@once
<style>
    .osca-print-cover { display: none; }
    .osca-cover-editor { width: min(560px, calc(100vw - 32px)); padding: 18px; border: 0; border-top: 5px solid #225026; border-radius: 14px; background: #fff; box-shadow: 0 24px 60px rgba(13, 36, 15, .3); }
    .osca-cover-editor::backdrop { background: rgba(13, 36, 15, .45); }
    .osca-cover-editor-head { display: flex; gap: 10px; align-items: flex-start; justify-content: space-between; margin-bottom: 10px; }
    .osca-cover-editor-head span { display: block; color: #17381a; font-weight: 700; }
    .osca-cover-editor-head small { color: #64748b; }
    .osca-cover-x { display: grid; flex: 0 0 auto; width: 32px; height: 32px; place-items: center; padding: 0; border: 0; border-radius: 50%; background: transparent; color: #64748b; cursor: pointer; }
    .osca-cover-x:hover { background: #f1f5f9; color: #123015; }
    .osca-cover-open { white-space: nowrap; }
    .osca-cover-editor textarea { width: 100%; font-size: .92rem; }
    .osca-cover-editor-foot { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: flex-end; margin-top: 8px; }
    .osca-cover-btn { padding: 6px 12px; border: 1px solid #b9d8bd; border-radius: 6px; background: #fff; color: #17381a; font-size: .85rem; font-weight: 700; cursor: pointer; }
    .osca-cover-btn.is-primary { border-color: #225026; background: #225026; color: #fff; }
    .osca-cover-status { margin-right: auto; color: #2f7d3a; font-size: .85rem; font-weight: 600; }
    @media print {
        .osca-cover-editor { display: none !important; }
        html, body, main, .main-workspace, .dashboard-container, .main-content, .content-wrapper { background: #fff !important; }

        /* Formal document: Times New Roman, black ruled tables, no cards, colours or shadows. */
        html body, html body * { font-family: "Times New Roman", Times, serif !important; color: #000 !important; }
        html body { font-size: 11pt !important; }
        html body :is(.card, .table-card, .content-card, .metric-card, .summary-card, .report-card, .report-table-card, .stat-mini, .sa-card, .osca-panel, .table-responsive) {
            border: 0 !important; border-radius: 0 !important; box-shadow: none !important; background: #fff !important; padding: 0 !important; margin-left: 0 !important; margin-right: 0 !important; overflow: visible !important;
        }
        html body :is(h1, h2, h3, h4, h5, h6) { font-weight: 700 !important; letter-spacing: 0 !important; }
        html body :is(h5, h6, .monthly-heading):not(#osca-formal) { font-size: 12pt !important; margin: 6mm 0 2mm !important; padding: 0 !important; }
        html body table:not(#osca-formal) { width: 100% !important; border-collapse: collapse !important; border: 1px solid #000 !important; font-size: 10.5pt !important; margin: 0 0 4mm !important; }
        html body table :is(th, td):not(#osca-formal) {
            color: #000 !important; font-family: "Times New Roman", Times, serif !important;
            border: 1px solid #000 !important; padding: 3px 6px !important; background: #fff !important;
            font-size: 10.5pt !important; line-height: 1.3 !important; vertical-align: top !important;
            text-transform: none !important; letter-spacing: 0 !important; box-shadow: none !important;
        }
        html body table th:not(#osca-formal) { font-weight: 700 !important; text-align: center !important; vertical-align: middle !important; -webkit-print-color-adjust: economy !important; print-color-adjust: economy !important; }
        html body table :is(td, th).text-end:not(#osca-formal) { text-align: right !important; }
        html body table td[colspan]:not(#osca-formal) { text-align: center !important; font-style: italic; }
        html body :is(.badge, .sc-pill, .summary-badge) { border: 0 !important; background: none !important; padding: 0 !important; font-weight: 400 !important; }
        .osca-cover-title h1 { font-size: 22pt !important; }
        .osca-cover-top p, .osca-cover-title p, .osca-cover-description { font-size: 12pt !important; }
        .osca-cover-meta { font-size: 11pt !important; }
        .osca-print-cover {
            display: flex !important; flex-direction: column; justify-content: space-between;
            min-height: 240mm; padding: 10mm 6mm; box-sizing: border-box;
            break-after: page; page-break-after: always;
            color: #000 !important; text-align: center; font-family: "Times New Roman", Times, serif;
        }
        /* The cover replaces the old one-line heading at the top of the first page. */
        body:has(.osca-print-cover) .print-document-header { display: none !important; }
        .osca-cover-logo { width: 28mm; height: 28mm; margin: 0 auto 4mm; object-fit: contain; }
        .osca-cover-top p { margin: 0 0 1mm; font-size: 11pt; }
        .osca-cover-office { margin-top: 3mm !important; font-weight: 700; text-transform: uppercase; }
        .osca-cover-title h1 { margin: 0 0 4mm; font-size: 24pt; font-weight: 800; line-height: 1.2; text-transform: uppercase; color: #000 !important; }
        .osca-cover-title p { margin: 0 0 1mm; font-size: 12pt; }
        .osca-cover-description { margin: 0 auto; max-width: 150mm; font-size: 11pt; line-height: 1.6; text-align: justify; white-space: pre-line; }
        .osca-cover-meta { text-align: left; font-size: 10pt; border-top: 1px solid #000; padding-top: 3mm; }
        .osca-cover-meta p { margin: 0 0 1mm; }
    }
</style>
<script>
(function () {
    function run() {
        var cover = document.querySelector('[data-cover]');
        if (!cover) return;
        var editor = document.querySelector('[data-cover-editor]');
        // Cover added by the report kit: put it at the top of the page content and take the title from the page.
        if (cover.dataset.coverAuto === '1') {
            var titleEl = document.querySelector('.print-document-header h1, .workspace-banner h4, .page-title, main h1, main h2, h1, h2');
            var title = titleEl ? titleEl.textContent.trim() : (document.title.split(/[|\-–]/)[0] || 'Report').trim();
            cover.querySelector('[data-cover-title]').textContent = title;
            var host = document.querySelector('.dashboard-container, .main-content, .content-wrapper, main .container-fluid, main, .container') || document.body;
            host.insertBefore(cover, host.firstChild);
            if (cover.dataset.coverCustom !== '1') {
                var printedText = cover.querySelector('[data-cover-print]');
                printedText.textContent = printedText.textContent.replace('[report]', title);
                var text = editor && editor.querySelector('[data-cover-text]');
                if (text) text.value = text.value.replace('[report]', title);
            }
        }
        if (!editor) return;
        document.body.appendChild(editor);
        // A small "Cover page" button next to the page's Print button (or above the first table).
        var printButton = Array.prototype.find.call(document.querySelectorAll('button, a'), function (el) {
            return /print/i.test(el.textContent) && !el.closest('dialog, .osca-print-cover, .osca-col-bar, nav, aside');
        });
        var open = document.createElement('button');
        open.type = 'button';
        open.className = (printButton ? printButton.className : 'osca-col-btn') + ' osca-cover-open no-print';
        open.innerHTML = '<i class="bi bi-file-earmark-text me-1"></i> Cover page';
        if (printButton) {
            printButton.insertAdjacentElement('afterend', open);
        } else {
            var bar = document.querySelector('.osca-col-bar');
            var firstTable = document.querySelector('.table-responsive, table');
            if (bar) bar.insertBefore(open, bar.firstChild);
            else if (firstTable) firstTable.parentElement.insertBefore(open, firstTable);
            else document.body.insertBefore(open, document.body.firstChild);
        }
        open.addEventListener('click', function () { editor.showModal(); });
        editor.querySelector('[data-cover-close]').addEventListener('click', function () { editor.close(); });
        editor.addEventListener('click', function (event) { if (event.target === editor) editor.close(); });
        var box = editor.querySelector('[data-cover-text]');
        var printed = cover.querySelector('[data-cover-print]');
        var status = editor.querySelector('[data-cover-status]');
        var defaultText = @json($coverDefault).replace('[report]', cover.querySelector('[data-cover-title]').textContent);
        box.addEventListener('input', function () { printed.textContent = box.value; status.textContent = ''; });
        editor.querySelector('[data-cover-reset]').addEventListener('click', function () { box.value = defaultText; printed.textContent = defaultText; status.textContent = ''; });
        editor.querySelector('[data-cover-save]').addEventListener('click', function () {
            status.textContent = 'Saving...';
            var token = (document.querySelector('meta[name="csrf-token"]') || {}).content || @json(csrf_token());
            fetch(@json(route('admin.reports.cover', [], false)), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ key: @json($coverKey), description: box.value.trim() === defaultText.trim() ? '' : box.value })
            }).then(function (r) { status.textContent = r.ok ? 'Saved. Used on every print of this report.' : 'Could not save. Try again.'; })
              .catch(function () { status.textContent = 'Could not save. Try again.'; });
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
})();
</script>
@endonce
