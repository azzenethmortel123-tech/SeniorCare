{{--
    Cover page of every printed report: OSCA heading, title, period, editable description, prepared by.
    The tables start on the next page. Optional: $title (null = read from the page), $period, $description, $filters.
    On screen only a small editor shows, to change the description before printing (kept per report page).
--}}
@php
    app()->instance('osca.report_cover', true);
    $coverKey = \App\Http\Controllers\ReportCoverController::keyFor(request()->route()?->getName());
    $coverTitle = $title ?? null;
    // "this_month" → "This month"
    if (!empty($period) && preg_match('/^[a-z0-9_]+$/', (string) $period)) {
        $period = ucfirst(str_replace('_', ' ', $period));
    }
    $coverDefault = $description ?? ('This document presents the ' . ($coverTitle ?: '[report]') . ' of the Office of Senior Citizens Affairs (OSCA), Municipality of Bansud, Oriental Mindoro'
        . (!empty($period) ? ', covering ' . $period : '') . '. The tables on the following pages show the records for the applied filters.');
    $coverSaved = $coverKey ? \App\Services\SystemSettingsService::get($coverKey) : null;
    $coverText = $coverSaved ?: $coverDefault;
    $preparedBy = session('full_name') ?: (session('brgy_staff_name') ?: session('admin'));
    $preparedRole = \App\Services\AdminRoles::label((string) session('role')) ?: ucwords(str_replace('_', ' ', (string) session('role')));
    // The OSCA Head approves; name and position from the OSCA officials list (else the Head Admin account).
    $oscaHead = rescue(fn () => \Illuminate\Support\Facades\DB::table('osca_members')
        ->where('group_key', 'office_leader')->where('position', 'like', '%OSCA Head%')
        ->whereNull('archived_at')->first(['member_name', 'position']), null, false);
    $oscaHeadName = $oscaHead->member_name ?? rescue(fn () => \Illuminate\Support\Facades\DB::table('admins')
        ->where('role', 'head_admin')->where('active', 1)->orderBy('id')->value('full_name'), null, false);
    $oscaHeadPosition = $oscaHead->position ?? 'OSCA Head';
@endphp
<section class="osca-print-cover" data-cover data-cover-auto="{{ $coverTitle ? '0' : '1' }}" data-cover-custom="{{ $coverSaved ? '1' : '0' }}">
    <div class="osca-cover-top">
        <img src="{{ osca_logo() }}" alt="" class="osca-cover-logo">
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
        <p><strong>Prepared by:</strong> {{ collect([$preparedBy, $preparedRole])->filter()->implode(', ') ?: '—' }}</p>
        <p><strong>Date generated:</strong> {{ now()->format('F d, Y g:i A') }}</p>
    </div>
</section>

{{-- Signature block printed at the end of every report (moved there by the script below). --}}
<section class="osca-print-signatures" data-cover-signatures aria-hidden="true">
    <div class="osca-sign">
        <span class="osca-sign-label">Prepared by:</span>
        <span class="osca-sign-line">{{ $preparedBy ?: ' ' }}</span>
        <span class="osca-sign-role">{{ $preparedRole ?: 'Signature over printed name' }}</span>
    </div>
    <div class="osca-sign">
        <span class="osca-sign-label">Reviewed by:</span>
        <span class="osca-sign-line">&nbsp;</span>
        <span class="osca-sign-role">Signature over printed name</span>
    </div>
    <div class="osca-sign">
        <span class="osca-sign-label">Approved by:</span>
        <span class="osca-sign-line">{{ $oscaHeadName ?: ' ' }}</span>
        <span class="osca-sign-role">{{ $oscaHeadPosition }}</span>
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
        <div class="osca-cover-editor-grid">
            <div>
                <label class="form-label small fw-bold" for="oscaCoverText">Description editor</label>
                <textarea id="oscaCoverText" class="form-control" rows="10" maxlength="2000" data-cover-text aria-label="Cover page description">{{ $coverText }}</textarea>
            </div>
            <section class="osca-cover-preview" data-cover-preview aria-label="Live cover page preview">
                <div class="osca-cover-preview-heading">
                    <span>Republic of the Philippines</span>
                    <span>Province of Oriental Mindoro</span>
                    <span>Municipality of Bansud</span>
                    <strong>Office of Senior Citizens Affairs</strong>
                </div>
                <h3 data-cover-preview-title>{{ $coverTitle ?: 'Report' }}</h3>
                @if(!empty($period))
                    <p class="osca-cover-preview-period">{{ $period }}</p>
                @endif
                <p class="osca-cover-preview-description" data-cover-preview-description>{{ $coverText }}</p>
                <div class="osca-cover-preview-meta">
                    <span>Prepared by: {{ $preparedBy ?: '—' }}</span>
                    <span>{{ now()->format('F d, Y') }}</span>
                </div>
            </section>
        </div>
        <div class="osca-cover-editor-foot">
            <span class="osca-cover-status" data-cover-status role="status" aria-live="polite"></span>
            <button type="button" class="osca-cover-btn" data-cover-reset>Use default text</button>
            <button type="button" class="osca-cover-btn is-primary" data-cover-save><i class="bi bi-check-lg me-1"></i> Save</button>
        </div>
    </dialog>
@endif

@once
<style>
    .osca-print-cover, .osca-print-signatures { display: none; }
    /* Every printed page: office name at the lower left, page X of Y at the lower right. */
    @page {
        @bottom-left { content: "OSCA Bansud · SeniorCare · Official report"; font-family: "Times New Roman", Times, serif; font-size: 8.5pt; color: #555; }
        @bottom-right { content: "Page " counter(page) " of " counter(pages); font-family: "Times New Roman", Times, serif; font-size: 9pt; color: #000; }
    }
    .osca-cover-editor { width: min(960px, calc(100vw - 32px)); padding: 18px; border: 0; border-top: 5px solid #225026; border-radius: 14px; background: #fff; box-shadow: 0 24px 60px rgba(13, 36, 15, .3); }
    .osca-cover-editor::backdrop { background: rgba(13, 36, 15, .45); }
    .osca-cover-editor-head { display: flex; gap: 10px; align-items: flex-start; justify-content: space-between; margin-bottom: 10px; }
    .osca-cover-editor-head span { display: block; color: #17381a; font-weight: 700; }
    .osca-cover-editor-head small { color: #64748b; }
    .osca-cover-x { display: grid; flex: 0 0 auto; width: 32px; height: 32px; place-items: center; padding: 0; border: 0; border-radius: 50%; background: transparent; color: #64748b; cursor: pointer; }
    .osca-cover-x:hover { background: #f1f5f9; color: #123015; }
    .osca-cover-open { white-space: nowrap; }
    .osca-cover-editor textarea { width: 100%; font-size: .92rem; }
    .osca-cover-editor-grid { display: grid; grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr); gap: 16px; align-items: start; }
    .osca-cover-preview { min-height: 100%; padding: 20px; border: 1px solid #e8dec4; border-radius: 10px; background: #fffdf7; color: #183324; text-align: center; }
    .osca-cover-preview-heading { display: grid; gap: 2px; padding-bottom: 10px; border-bottom: 1px solid #d8cba9; font-size: .78rem; }
    .osca-cover-preview-heading strong { margin-top: 5px; font-size: .85rem; text-transform: uppercase; }
    .osca-cover-preview h3 { margin: 22px 0 5px; font-size: 1.25rem; font-weight: 800; text-transform: uppercase; }
    .osca-cover-preview-period { margin: 0 0 14px; color: #55604f; font-size: .88rem; }
    .osca-cover-preview-description { min-height: 90px; margin: 18px 0; color: #334155; font-size: .88rem; line-height: 1.6; text-align: justify; white-space: pre-line; }
    .osca-cover-preview-meta { display: grid; gap: 4px; padding-top: 10px; border-top: 1px solid #d8cba9; color: #55604f; font-size: .76rem; text-align: left; }
    .osca-cover-editor-foot { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: flex-end; margin-top: 8px; }
    .osca-cover-btn { padding: 6px 12px; border: 1px solid #b9d8bd; border-radius: 6px; background: #fff; color: #17381a; font-size: .85rem; font-weight: 700; cursor: pointer; }
    .osca-cover-btn.is-primary { border-color: #225026; background: #225026; color: #fff; }
    .osca-cover-status { margin-right: auto; color: #2f7d3a; font-size: .85rem; font-weight: 600; }
    @media (max-width: 680px) { .osca-cover-editor-grid { grid-template-columns: 1fr; } }
    @media print {
        .osca-cover-editor { display: none !important; }
        /* Clean white paper: no page tints, patterns or overlays. */
        html, body, main, .main-workspace, .dashboard-container, .main-content, .content-wrapper { background: #fff !important; }
        html body, html body :is(.main-workspace, .sa-main, .fed-main, .mswdo-main, .dashboard-container, .main-content, .content-wrapper) { background: #fff !important; }
        html body section.osca-print-cover :is(h1, h2, p, div, span, strong) { font-family: "Times New Roman", Times, serif !important; }
        html body *:not(img):not(#osca-formal) { background-image: none !important; box-shadow: none !important; }
        html body:not(#osca-formal), html:not(#osca-formal) { background: #fff !important; }
        /* Dashboard tiles print as plain text (ID-weighted so page styles cannot keep the dark fill). */
        html body :not(table, thead, tbody, tfoot, tr, th, td, img):not(#osca-formal) { background-color: transparent !important; color: #000 !important; }
        html body :is(.dh-stat, .metric-card, .summary-card, .stat-card, .osca-stat, .stat-mini, .kpi-card, [class*="stat-tile"]):not(#osca-formal) { border: 1px solid #999 !important; border-radius: 0 !important; }
        html body::before, html body::after { display: none !important; }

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
            min-height: 205mm; padding: 6mm 6mm; box-sizing: border-box;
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

        /* Subtle OSCA accents: green rules and a thin gold line; tables stay ink-light. */
        html body .osca-cover-office:not(#osca-formal) { color: #123B2A !important; }
        html body .osca-cover-top { padding-bottom: 4mm; border-bottom: 2px solid #123B2A; box-shadow: 0 3px 0 -1px #C99A4A !important; }
        html body .osca-cover-title h1:not(#osca-formal) { color: #123B2A !important; }
        html body .print-document-header { border-bottom: 2px solid #123B2A !important; }
        html body .print-document-header :is(h1, .print-document-office):not(#osca-formal) { color: #123B2A !important; }
        html body table thead th:not(#osca-formal) {
            background: #EEF3EF !important; border-bottom: 1.5px solid #123B2A !important;
            -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important;
        }
        html body table tfoot :is(td, th) { font-weight: 700 !important; border-top: 1.5px solid #123B2A !important; }
        html body tr { break-inside: avoid; page-break-inside: avoid; }
        html body table.osca-keep-whole { break-inside: avoid; page-break-inside: avoid; }
        html body :is(h2, h3, h4, h5, h6) { break-after: avoid; page-break-after: avoid; }
        html body thead { display: table-header-group; }
        html body tfoot { display: table-footer-group; }

        /* Prepared / Reviewed / Approved, kept together at the end of the report. */
        /* One signature block per report: the pages' older ones give way to it. */
        body:has(.osca-print-signatures) :is(.print-document-footer, .print-footer, .sig-row, .signature-row, .footer-note, .sign-block, table.signatures) { display: none !important; }
        html body .osca-print-signatures {
            display: grid !important; grid-template-columns: repeat(3, 1fr); gap: 10mm;
            margin-top: 14mm; break-inside: avoid; page-break-inside: avoid; text-align: left;
        }
        html body .osca-sign { display: flex; flex-direction: column; }
        html body .osca-sign-label { font-size: 10.5pt; margin-bottom: 11mm; }
        html body .osca-sign-line { display: block; min-height: 5mm; border-bottom: 1px solid #000; font-weight: 700; text-align: center; font-size: 11pt; text-transform: uppercase; }
        html body .osca-sign-role { font-size: 9.5pt; text-align: center; margin-top: 1mm; }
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
            // The report's own title, never the sidebar brand.
            var candidates = document.querySelectorAll('[data-report-title], .print-document-header h1, .report-title, .workspace-banner :is(h1, h4, h5), .topbar :is(h1, h4, h5), .page-title, main h1, main h2, h1, h2');
            var titleEl = Array.prototype.find.call(candidates, function (el) {
                return el.textContent.trim() && !el.closest('nav, aside, [class*="sidebar"], [id*="idebar"], .osca-print-cover, dialog');
            });
            var title = titleEl ? titleEl.textContent.trim().replace(/\s+/g, ' ') : (document.title.split(/[|\-–]/)[0] || 'Report').trim();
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
        // Short tables stay whole on one page, so a header is never left alone at the bottom.
        document.querySelectorAll('table').forEach(function (table) {
            if (table.rows.length <= 14) table.classList.add('osca-keep-whole');
        });
        // The signature block goes after the last part of the report.
        var signatures = document.querySelector('[data-cover-signatures]');
        if (signatures) {
            var tables = document.querySelectorAll('table:not(.signatures)');
            var last = tables.length ? tables[tables.length - 1] : null;
            var holder = last ? (last.closest('.table-responsive, .table-card, .content-card, .report-table-card, section') || last) : null;
            // Sections after the last table (e.g. an empty list with no table) still come before the signatures.
            var block = last ? (last.closest('section, .content-card, .table-card, .report-table-card') || holder) : null;
            if (block) {
                for (var sib = block.nextElementSibling; sib; sib = sib.nextElementSibling) {
                    if (sib.matches('section, .content-card, .table-card, .report-table-card') && !sib.matches('.no-print, .d-print-none, .screen-only, [data-cover-signatures]')) block = sib;
                }
            }
            holder = block || holder;
            if (holder && holder.parentElement) holder.insertAdjacentElement('afterend', signatures);
            else (cover.parentElement || document.body).appendChild(signatures);
        }
        if (editor) {
            var titlePreview = editor.querySelector('[data-cover-preview-title]');
            if (titlePreview) titlePreview.textContent = cover.querySelector('[data-cover-title]').textContent;
            var descriptionInput = editor.querySelector('[data-cover-text]');
            var descriptionPreview = editor.querySelector('[data-cover-preview-description]');
            if (descriptionInput && descriptionPreview) descriptionPreview.textContent = descriptionInput.value;
        }
        if (!editor) return;
        document.body.appendChild(editor);
        // A small "Cover page" button next to the page's Print button (or above the first table).
        var printButton = Array.prototype.find.call(document.querySelectorAll('button, a'), function (el) {
            return /print/i.test(el.textContent) && !el.closest('dialog, .osca-print-cover, .osca-col-bar, nav, aside, .osca-rv');
        });
        var open = document.querySelector('[data-cover-open]');
        if (!open) {
            open = document.createElement('button');
            open.type = 'button';
            open.className = (printButton ? printButton.className : 'osca-col-btn') + ' osca-cover-open no-print';
            open.innerHTML = '<i class="bi bi-file-earmark-text me-1"></i> Preview / edit cover';
            if (printButton) {
                printButton.insertAdjacentElement('beforebegin', open);
            } else {
                var bar = document.querySelector('.osca-col-bar');
                var firstTable = document.querySelector('.table-responsive, table');
                if (bar) bar.insertBefore(open, bar.firstChild);
                else if (firstTable) firstTable.parentElement.insertBefore(open, firstTable);
                else document.body.insertBefore(open, document.body.firstChild);
            }
        }
        open.addEventListener('click', function () { editor.showModal(); });
        editor.querySelector('[data-cover-close]').addEventListener('click', function () { editor.close(); });
        editor.addEventListener('click', function (event) { if (event.target === editor) editor.close(); });
        var box = editor.querySelector('[data-cover-text]');
        var printed = cover.querySelector('[data-cover-print]');
        var preview = editor.querySelector('[data-cover-preview-description]');
        var status = editor.querySelector('[data-cover-status]');
        var defaultText = @json($coverDefault).replace('[report]', cover.querySelector('[data-cover-title]').textContent);
        box.addEventListener('input', function () { printed.textContent = box.value; preview.textContent = box.value; status.textContent = ''; });
        editor.querySelector('[data-cover-reset]').addEventListener('click', function () { box.value = defaultText; printed.textContent = defaultText; preview.textContent = defaultText; status.textContent = ''; });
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
