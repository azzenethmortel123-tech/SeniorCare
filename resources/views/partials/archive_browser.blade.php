{{-- Archived records in the system's standard layout: clickable summary cards, one panel with
     filter chips + search, one table, and a "View" pop-up. Filtering happens in the browser.
     $records: list of ['type','title','details','location','date','status','extra' => [label => value], 'links' => [[label, url, icon]]]
     $filters: list of ['key','label','count','icon','tone'] — key 'all', a type, or a status
     $statCount: how many filters also appear as summary cards (default 4) --}}
@php
    $records = collect($records)->values();
    $statCount = $statCount ?? 4;
    $typeIcons = ['Announcement' => 'bi-megaphone-fill', 'Event' => 'bi-calendar-event-fill', 'Allowance Release' => 'bi-cash-stack', 'Senior' => 'bi-person-vcard-fill'];
@endphp

<section class="osca-stat-grid" aria-label="Archive summary">
    @foreach(array_slice($filters, 0, $statCount) as $filter)
        <button type="button" class="osca-stat tone-{{ $filter['tone'] ?? 'green' }} text-start {{ $filter['key'] === 'all' ? 'is-active' : '' }}" data-archive-filter="{{ $filter['key'] }}" aria-pressed="{{ $filter['key'] === 'all' ? 'true' : 'false' }}">
            <span class="osca-stat-icon"><i class="bi {{ $filter['icon'] }}"></i></span>
            <span>
                <span class="osca-stat-value d-block">{{ number_format($filter['count']) }}</span>
                <span class="osca-stat-label d-block">{{ $filter['label'] }}</span>
            </span>
        </button>
    @endforeach
</section>

<section class="osca-panel">
    <div class="osca-panel-head">
        <div class="osca-panel-title">
            <span class="osca-panel-icon"><i class="bi bi-archive-fill"></i></span>
            <div>
                <h2>Archived Records</h2>
                <p>{{ $intro ?? 'Records past their coverage date, kept for history and reports.' }}</p>
            </div>
        </div>
        <div class="osca-panel-actions">
            <span class="badge rounded-pill text-bg-light border"><i class="bi bi-lock-fill me-1"></i>Read-only</span>
        </div>
    </div>

    <nav class="osca-chips" aria-label="Filter archived records">
        @foreach($filters as $filter)
            <button type="button" class="osca-chip {{ ($filter['tone'] ?? '') && $filter['key'] !== 'all' ? 'tone-' . $filter['tone'] : '' }} {{ $filter['key'] === 'all' ? 'active' : '' }}" data-archive-filter="{{ $filter['key'] }}" aria-pressed="{{ $filter['key'] === 'all' ? 'true' : 'false' }}">
                {{ $filter['label'] }} <span class="count">{{ number_format($filter['count']) }}</span>
            </button>
        @endforeach
    </nav>

    <div class="osca-filterbar mt-3" role="search">
        <div>
            <label for="archiveSearch">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="search" id="archiveSearch" class="form-control" placeholder="Title, details or place">
            </div>
        </div>
        <div>
            <label for="archiveSort">Sort</label>
            <select id="archiveSort" class="form-select">
                <option value="newest">Newest first</option>
                <option value="oldest">Oldest first</option>
                <option value="title">Title (A–Z)</option>
            </select>
        </div>
    </div>

    <div class="osca-panel-body">
        <div class="osca-result-meta">
            <span>Showing <strong id="archiveVisibleCount">{{ number_format($records->count()) }}</strong> of {{ number_format($records->count()) }} record(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:70px;">Date</th>
                        <th>Record</th>
                        <th>Type</th>
                        <th>Coverage / Place</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody id="archiveRows">
                    @forelse($records as $index => $record)
                        @php
                            $date = !empty($record['date']) ? rescue(fn () => \Illuminate\Support\Carbon::parse($record['date']), null, false) : null;
                            $status = $record['status'] ?? 'Archived';
                        @endphp
                        <tr class="archive-row"
                            data-type="{{ $record['type'] }}" data-status="{{ $status }}"
                            data-date="{{ $date?->format('Y-m-d') ?? '' }}" data-title="{{ strtolower($record['title'] ?? '') }}"
                            data-search="{{ strtolower(implode(' ', array_filter([$record['title'] ?? '', $record['details'] ?? '', $record['location'] ?? '', $record['type'], $status]))) }}">
                            <td>
                                @if($date)
                                    <span class="osca-date-tile is-past"><span class="m">{{ $date->format('M') }}</span><span class="d">{{ $date->format('d') }}</span></span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="osca-row-title">{{ $record['title'] ?: '—' }}</span>
                                <span class="osca-row-sub">{{ \Illuminate\Support\Str::limit($record['details'] ?? '', 90) ?: ($date?->format('F d, Y') ?? '') }}</span>
                            </td>
                            <td><span class="badge bg-success-subtle text-success-emphasis"><i class="bi {{ $typeIcons[$record['type']] ?? 'bi-archive' }} me-1"></i>{{ $record['type'] }}</span></td>
                            <td class="small">{{ $record['location'] ?: '—' }}</td>
                            <td><span class="badge {{ in_array($status, ['Deceased', 'Transferred'], true) ? 'bg-danger-subtle text-danger-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">{{ $status }}</span></td>
                            <td class="text-end">
                                <div class="osca-row-actions justify-content-end">
                                    <button type="button" class="btn btn-sm btn-outline-success" data-archive-view="{{ $index }}"><i class="bi bi-eye"></i> View</button>
                                    @foreach($record['links'] ?? [] as [$linkLabel, $linkUrl, $linkIcon])
                                        <a href="{{ $linkUrl }}" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" title="{{ $linkLabel }}"><i class="bi {{ $linkIcon }}"></i><span class="d-none d-xl-inline"> {{ $linkLabel }}</span></a>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-5 text-muted fw-semibold"><span class="osca-empty-icon"><i class="bi bi-archive"></i></span>No archived records yet.</td></tr>
                    @endforelse
                    <tr id="archiveNoMatch" hidden><td colspan="6" class="text-center py-5 text-muted fw-semibold"><span class="osca-empty-icon"><i class="bi bi-search"></i></span>No records match the filter.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<dialog class="archive-dialog" id="archiveDialog" aria-labelledby="archiveDialogTitle">
    <div class="archive-dialog-box">
        <div class="archive-dialog-head">
            <div>
                <span class="badge bg-success-subtle text-success-emphasis" id="archiveDialogType">Archived</span>
                <h2 id="archiveDialogTitle">—</h2>
            </div>
            <button type="button" class="archive-dialog-close" data-archive-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="archive-dialog-body"><dl class="archive-detail-grid" id="archiveDialogDetails"></dl></div>
        <div class="archive-dialog-foot" id="archiveDialogLinks"></div>
    </div>
</dialog>

<style>
    .osca-stat[data-archive-filter] { width: 100%; cursor: pointer; font: inherit; }
    .osca-chips button.osca-chip { font: inherit; cursor: pointer; }
    .archive-dialog { width: min(640px, calc(100vw - 24px)); max-width: none; max-height: calc(100vh - 32px); padding: 0; border: 0; border-radius: 16px; background: transparent; }
    .archive-dialog::backdrop { background: rgba(13, 36, 15, .55); backdrop-filter: blur(2px); }
    .archive-dialog-box { display: flex; flex-direction: column; max-height: calc(100vh - 32px); border: 1px solid var(--osca-border); border-top: 5px solid var(--osca-green-mid); border-radius: 16px; background: #fff; box-shadow: 0 24px 60px rgba(13, 36, 15, .3); }
    .archive-dialog-head { display: flex; gap: 12px; align-items: flex-start; justify-content: space-between; padding: 18px 20px 12px; border-bottom: 1px solid var(--os-forest-soft, #edf2ee); }
    .archive-dialog-head h2 { margin: 6px 0 0; color: var(--osca-green-dark); font-size: 1.12rem; font-weight: 800; }
    .archive-dialog-close { flex: 0 0 auto; width: 36px; height: 36px; padding: 0; border: 1px solid var(--osca-border); border-radius: 10px; background: var(--osca-green-soft); color: var(--osca-green-dark); }
    .archive-dialog-body { padding: 16px 20px; overflow-y: auto; }
    .archive-dialog-foot { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; padding: 0 20px 18px; }
    .archive-dialog-foot:empty { display: none; }
    .archive-detail-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 18px; margin: 0; }
    .archive-detail-grid dt { color: var(--osca-muted); font-size: .78rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; }
    .archive-detail-grid dd { margin: 2px 0 0; color: var(--osca-text); word-break: break-word; white-space: pre-line; }
    @media (max-width: 575.98px) { .archive-detail-grid { grid-template-columns: 1fr; } }
</style>

<script>
    (() => {
        const records = @json($records);
        const rows = Array.from(document.querySelectorAll('.archive-row'));
        const body = document.getElementById('archiveRows');
        const noMatch = document.getElementById('archiveNoMatch');
        const visibleCount = document.getElementById('archiveVisibleCount');
        const search = document.getElementById('archiveSearch');
        const sort = document.getElementById('archiveSort');
        const filterButtons = Array.from(document.querySelectorAll('[data-archive-filter]'));
        let currentFilter = 'all';

        const apply = () => {
            const term = search.value.trim().toLowerCase();
            let shown = 0;
            rows.forEach((row) => {
                const byFilter = currentFilter === 'all' || row.dataset.type === currentFilter || row.dataset.status === currentFilter;
                const bySearch = term === '' || row.dataset.search.includes(term);
                row.hidden = !(byFilter && bySearch);
                if (!row.hidden) shown += 1;
            });
            visibleCount.textContent = shown;
            if (noMatch) noMatch.hidden = shown !== 0 || rows.length === 0;
        };
        const reorder = () => {
            const mode = sort.value;
            rows.sort((a, b) => mode === 'title'
                ? a.dataset.title.localeCompare(b.dataset.title)
                : (mode === 'oldest' ? 1 : -1) * a.dataset.date.localeCompare(b.dataset.date));
            rows.forEach((row) => body.insertBefore(row, noMatch));
        };

        filterButtons.forEach((button) => button.addEventListener('click', () => {
            currentFilter = button.dataset.archiveFilter;
            filterButtons.forEach((item) => {
                const active = item.dataset.archiveFilter === currentFilter;
                item.classList.toggle(item.classList.contains('osca-stat') ? 'is-active' : 'active', active);
                item.setAttribute('aria-pressed', String(active));
            });
            apply();
        }));
        search.addEventListener('input', apply);
        sort.addEventListener('change', () => { reorder(); apply(); });
        reorder();

        const dialog = document.getElementById('archiveDialog');
        const escapeHtml = (value) => { const el = document.createElement('div'); el.textContent = value; return el.innerHTML; };
        document.querySelectorAll('[data-archive-view]').forEach((button) => button.addEventListener('click', () => {
            const record = records[Number(button.dataset.archiveView)];
            if (!record) return;
            document.getElementById('archiveDialogType').textContent = record.type || 'Archived';
            document.getElementById('archiveDialogTitle').textContent = record.title || 'Archived Record';
            const details = Object.assign({
                'Type': record.type,
                'Status': record.status || 'Archived',
                'Details': record.details || '—',
                'Coverage / Place': record.location || '—',
                'Date': record.date || '—',
            }, record.extra || {});
            document.getElementById('archiveDialogDetails').innerHTML = Object.entries(details)
                .filter(([, value]) => value !== null && value !== undefined && value !== '')
                .map(([label, value]) => `<div><dt>${escapeHtml(label)}</dt><dd>${escapeHtml(String(value))}</dd></div>`)
                .join('');
            document.getElementById('archiveDialogLinks').innerHTML = (record.links || [])
                .map(([label, url, icon]) => `<a href="${escapeHtml(url)}" class="btn btn-sm btn-outline-success" target="_blank" rel="noopener"><i class="bi ${escapeHtml(icon)}"></i> ${escapeHtml(label)}</a>`)
                .join('');
            dialog.showModal();
        }));
        dialog.querySelector('[data-archive-close]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
    })();
</script>
