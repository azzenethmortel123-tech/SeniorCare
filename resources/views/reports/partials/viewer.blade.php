{{--
    Reports viewer: pick a category and a report from the drop-downs and the whole sheet of bond paper
    shows right away, the same way it prints. The report's own filters sit above the paper and
    refresh it as soon as a choice is made.

    $viewerReports: list of ['key', 'group', 'label', 'url', 'note' (optional), 'release' => true (optional)]
        A report with 'release' => true needs a pension release; its url has __ID__ where the release id goes.
    $viewerReleases (optional): list of ['id', 'label'] for those reports.
    $viewerFilters (optional): extra drop-downs (or dates) sent to the report, like barangay or period:
        ['name', 'label', 'type' => 'select'|'date', 'options' => [value => label], 'for' => [report keys] (optional)]
--}}
@if(!\App\Services\RolePermissions::allows('print_reports'))
    <div class="alert alert-warning d-flex gap-2 align-items-start" role="status">
        <i class="bi bi-lock-fill mt-1"></i>
        <div><strong>Printing reports is turned off for your account.</strong> The System Admin can turn it on in Settings &gt; Permissions.</div>
    </div>
@else
@php
    $viewerReports = collect($viewerReports ?? [])->values();
    $viewerReleases = collect($viewerReleases ?? [])->values();
    $viewerGroups = $viewerReports->pluck('group')->unique()->values();
    $viewerFilters = collect($viewerFilters ?? [])->values();
@endphp
<style>
    .osca-rv { margin-bottom: 22px; border: 1px solid #d5ddd6; border-radius: 14px; background: #fff; overflow: hidden; }
    .osca-rv-head { display: flex; flex-wrap: wrap; gap: 12px 14px; align-items: flex-end; padding: 14px 16px; border-bottom: 1px solid #e4e9e5; background: #fbfcfa; }
    .osca-rv-field { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
    .osca-rv-field label { margin: 0; color: #5b6b5e; font-size: .72rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
    .osca-rv-field input[type=date] { height: 38px; padding: 4px 10px; border: 1px solid #c9d3ca; border-radius: 9px; color: #17381a; font-size: .9rem; }
    .osca-rv-field[hidden] { display: none; }
    .osca-rv-field select { min-width: 190px; height: 38px; padding: 4px 34px 4px 10px; border: 1px solid #c9d3ca; border-radius: 9px; background-color: #fff; color: #17381a; font-size: .9rem; font-weight: 600; }
    .osca-rv-field select:focus { outline: 0; border-color: #225026; box-shadow: 0 0 0 3px rgba(34, 80, 38, .15); }
    .osca-rv-actions { display: flex; gap: 8px; margin-left: auto; }
    .osca-rv-btn { display: inline-flex; gap: 6px; align-items: center; height: 38px; padding: 0 14px; border: 1px solid #c9d3ca; border-radius: 9px; background: #fff; color: #17381a; font-size: .86rem; font-weight: 700; text-decoration: none; cursor: pointer; }
    .osca-rv-btn:hover { background: #eef5ef; color: #17381a; }
    .osca-rv-btn.is-primary { border-color: #225026; background: #225026; color: #fff; }
    .osca-rv-btn.is-primary:hover { background: #1b4020; color: #fff; }
    .osca-rv-note { padding: 8px 16px; border-bottom: 1px solid #e4e9e5; color: #5b6b5e; font-size: .84rem; }
    .osca-rv-note:empty { display: none; }
    .osca-rv-stage { position: relative; background: #dfe3e0; }
    .osca-rv-frame { display: block; width: 100%; height: 900px; border: 0; background: #dfe3e0; }
    .osca-rv-empty { padding: 60px 16px; color: #5b6b5e; text-align: center; }
    .osca-rv-loading { position: absolute; top: 70px; left: 50%; transform: translateX(-50%); padding: 6px 14px; border-radius: 999px; background: #17381a; color: #fff; font-size: .82rem; font-weight: 600; box-shadow: 0 6px 18px rgba(13, 36, 15, .25); }
    .osca-rv-loading[hidden] { display: none; }
    @media (max-width: 767.98px) {
        .osca-rv-field { flex: 1 1 100%; }
        .osca-rv-field select { width: 100%; min-width: 0; }
        .osca-rv-actions { width: 100%; margin-left: 0; }
        .osca-rv-actions .osca-rv-btn { flex: 1 1 0; justify-content: center; }
    }
    .osca-rv-more { margin-top: 6px; }
    .osca-rv-more > summary { display: inline-flex; gap: 8px; align-items: center; margin-bottom: 14px; padding: 9px 16px; border: 1px solid #c9d3ca; border-radius: 999px; background: #fff; color: #17381a; font-size: .88rem; font-weight: 700; cursor: pointer; list-style: none; }
    .osca-rv-more > summary::-webkit-details-marker { display: none; }
    .osca-rv-more > summary::after { content: "\F282"; font-family: bootstrap-icons; font-size: .8rem; transition: transform .15s ease; }
    .osca-rv-more[open] > summary::after { transform: rotate(180deg); }
    .osca-rv-more > summary:hover { background: #eef5ef; }
    @media print { .osca-rv, .osca-rv-more > summary { display: none !important; } }
</style>

<section class="osca-rv no-print" data-report-viewer>
    <div class="osca-rv-head">
        <div class="osca-rv-field">
            <label for="rvGroup">Category</label>
            <select id="rvGroup" data-rv-group>
                @foreach($viewerGroups as $group)
                    <option value="{{ $group }}">{{ $group }}</option>
                @endforeach
            </select>
        </div>
        <div class="osca-rv-field">
            <label for="rvReport">Report</label>
            <select id="rvReport" data-rv-report></select>
        </div>
        <div class="osca-rv-field" data-rv-release-wrap hidden>
            <label for="rvRelease">Pension release</label>
            <select id="rvRelease" data-rv-release>
                @forelse($viewerReleases as $release)
                    <option value="{{ $release['id'] }}">{{ $release['label'] }}</option>
                @empty
                    <option value="">No pension release yet</option>
                @endforelse
            </select>
        </div>
        @foreach($viewerFilters as $filter)
            <div class="osca-rv-field" data-rv-filter-wrap="{{ $filter['name'] }}" data-rv-for="{{ implode(',', $filter['for'] ?? []) }}">
                <label for="rvFilter{{ $loop->index }}">{{ $filter['label'] }}</label>
                @if(($filter['type'] ?? 'select') === 'date')
                    <input type="date" id="rvFilter{{ $loop->index }}" data-rv-filter="{{ $filter['name'] }}" value="{{ $filter['value'] ?? '' }}">
                @else
                    <select id="rvFilter{{ $loop->index }}" data-rv-filter="{{ $filter['name'] }}">
                        @foreach($filter['options'] ?? [] as $value => $text)
                            <option value="{{ $value }}" @selected((string) ($filter['value'] ?? '') === (string) $value)>{{ $text }}</option>
                        @endforeach
                    </select>
                @endif
            </div>
        @endforeach
        <div class="osca-rv-actions">
            <a href="#" class="osca-rv-btn" data-rv-open target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Full page</a>
            <button type="button" class="osca-rv-btn is-primary" data-rv-print><i class="bi bi-printer"></i> Print</button>
        </div>
    </div>
    <div class="osca-rv-note" data-rv-note></div>
    <div class="osca-rv-stage">
        <div class="osca-rv-loading" data-rv-loading hidden>Loading the report…</div>
        <iframe class="osca-rv-frame" data-rv-frame title="Report preview"></iframe>
        <div class="osca-rv-empty" data-rv-empty hidden>No pension release yet. This report shows once there is one.</div>
    </div>
</section>

<script>
(function () {
    const viewer = document.querySelector('[data-report-viewer]');
    // Inside the paper itself (the same page opened in the frame) the viewer does nothing.
    if (!viewer || new URLSearchParams(location.search).has('paper')) return;
    const reports = @json($viewerReports);
    const group = viewer.querySelector('[data-rv-group]');
    const report = viewer.querySelector('[data-rv-report]');
    const releaseWrap = viewer.querySelector('[data-rv-release-wrap]');
    const release = viewer.querySelector('[data-rv-release]');
    const frame = viewer.querySelector('[data-rv-frame]');
    const empty = viewer.querySelector('[data-rv-empty]');
    const loading = viewer.querySelector('[data-rv-loading]');
    const note = viewer.querySelector('[data-rv-note]');
    const open = viewer.querySelector('[data-rv-open]');
    const storeKey = 'osca-report-viewer:' + location.pathname;

    function current() {
        return reports.find((item) => item.key === report.value) || reports[0];
    }

    function fillReports(selected) {
        report.innerHTML = '';
        reports.filter((item) => item.group === group.value).forEach((item) => {
            const option = new Option(item.label, item.key);
            report.add(option);
        });
        if (selected && reports.some((item) => item.key === selected && item.group === group.value)) report.value = selected;
    }

    function urlFor(item) {
        if (!item) return null;
        if (item.release) {
            if (!release.value) return null;
            return item.url.replace('__ID__', encodeURIComponent(release.value));
        }
        return item.url;
    }

    function withFilters(url, item) {
        const address = new URL(url, location.href);
        viewer.querySelectorAll('[data-rv-filter]').forEach((field) => {
            const wrap = field.closest('[data-rv-filter-wrap]');
            if (wrap.hidden || field.value === '') return;
            address.searchParams.set(field.dataset.rvFilter, field.value);
        });
        return address.toString();
    }

    function showFilters(item) {
        viewer.querySelectorAll('[data-rv-filter-wrap]').forEach((wrap) => {
            const only = wrap.dataset.rvFor ? wrap.dataset.rvFor.split(',') : [];
            wrap.hidden = only.length > 0 && !(item && only.includes(item.key));
        });
    }

    function show() {
        const item = current();
        releaseWrap.hidden = !(item && item.release);
        note.textContent = item && item.note ? item.note : '';
        showFilters(item);
        let url = urlFor(item);
        if (url) url = withFilters(url, item);
        if (!url) {
            frame.hidden = true;
            empty.hidden = false;
            open.hidden = true;
            return;
        }
        frame.hidden = false;
        empty.hidden = true;
        open.hidden = false;
        open.href = url;
        const paper = new URL(url, location.href);
        paper.searchParams.set('paper', '1');
        loading.hidden = false;
        frame.src = paper.toString();
        try { localStorage.setItem(storeKey, JSON.stringify({ report: item.key, release: release.value })); } catch (error) { /* private mode */ }
        const address = new URL(location.href);
        address.searchParams.set('report', item.key);
        history.replaceState(null, '', address);
    }

    // The page inside the frame says how tall it is, so the whole paper shows without a second scroll bar.
    window.addEventListener('message', (event) => {
        if (event.origin !== location.origin || !event.data || !event.data.oscaPaper) return;
        frame.style.height = Math.max(500, Math.ceil(event.data.height) + 4) + 'px';
        loading.hidden = true;
    });
    frame.addEventListener('load', () => {
        loading.hidden = true;
        // Keep "Full page" in step with the filters chosen inside the paper.
        try {
            const inside = new URL(frame.contentWindow.location.href);
            inside.searchParams.delete('paper');
            open.href = inside.toString();
        } catch (error) { /* not reachable */ }
    });

    // The folded on-screen tables stay open after a filter or tab reloads the page, once opened.
    document.querySelectorAll('[data-rv-more]').forEach((more) => {
        const key = 'osca-rv-more:' + location.pathname;
        try { if (sessionStorage.getItem(key) === '1') more.open = true; } catch (error) { /* private mode */ }
        more.addEventListener('toggle', () => { try { sessionStorage.setItem(key, more.open ? '1' : '0'); } catch (error) { /* private mode */ } });
    });
    // The on-screen tables are folded away under the paper; they still print in full from the page itself.
    window.addEventListener('beforeprint', () => document.querySelectorAll('[data-rv-more]').forEach((more) => { more.open = true; }));

    group.addEventListener('change', () => { fillReports(); show(); });
    report.addEventListener('change', show);
    release.addEventListener('change', show);
    viewer.querySelectorAll('[data-rv-filter]').forEach((field) => field.addEventListener('change', show));
    viewer.querySelector('[data-rv-print]').addEventListener('click', () => {
        try { frame.contentWindow.focus(); frame.contentWindow.print(); } catch (error) { window.open(open.href, '_blank'); }
    });

    // Start with the report in the address (?report=), else the last one opened here, else the first.
    let saved = {};
    try { saved = JSON.parse(localStorage.getItem(storeKey) || '{}'); } catch (error) { saved = {}; }
    const wanted = new URLSearchParams(location.search).get('report') || saved.report;
    const start = reports.find((item) => item.key === wanted) || reports[0];
    if (!start) return;
    if (saved.release && Array.from(release.options).some((option) => option.value === String(saved.release))) release.value = saved.release;
    group.value = start.group;
    fillReports(start.key);
    show();
})();
</script>
@endif
