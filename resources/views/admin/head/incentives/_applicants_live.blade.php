{{-- Live table of everyone who applied in a batch: search, filters and sorting in the browser,
     and a refresh every 30 seconds while the batch is open.
     Needs $batch, $applicants (IncentiveBatches::applicants()) and $live (true while open). --}}
@php
    $tableId = 'ibLive' . $batch->id;
    $barangayNames = $applicants->pluck('barangay')->unique()->sort()->values();
    $bracketNames = $applicants->pluck('bracket')->unique()->values();
@endphp
<section class="ib-panel ib-live" id="{{ $tableId }}" data-url="{{ route('admin.head.incentive_batches.applicants', $batch->id) }}" data-live="{{ $live ? 1 : 0 }}">
    <div class="ib-head">
        <h2>Applicants <span class="ib-live-count" data-live-count>{{ $applicants->count() }}</span></h2>
        <span class="ib-live-status" data-live-status>@if($live)<i class="ib-live-dot" aria-hidden="true"></i> Live · updated {{ now()->format('g:i:s A') }}@endif</span>
    </div>
    <div class="ib-live-tools" role="search">
        <input type="search" class="form-control form-control-sm" data-live-search placeholder="Search a name" aria-label="Search a name">
        <select class="form-select form-select-sm" data-live-state aria-label="Status">
            <option value="">All statuses</option>
            @foreach(\App\Services\IncentiveBatches::APPLICANT_STATES as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
        </select>
        <select class="form-select form-select-sm" data-live-barangay aria-label="Barangay">
            <option value="">All barangays</option>
            @foreach($barangayNames as $name)<option value="{{ $name }}">{{ $name }}</option>@endforeach
        </select>
        <select class="form-select form-select-sm" data-live-bracket aria-label="Bracket" @if($bracketNames->count() < 2) hidden @endif>
            <option value="">All brackets</option>
            @foreach($bracketNames as $name)<option value="{{ $name }}">{{ $name }}</option>@endforeach
        </select>
        <select class="form-select form-select-sm" data-live-sort aria-label="Sort by">
            <option value="newest">Newest first</option>
            <option value="oldest">First to apply</option>
            <option value="name">Name A–Z</option>
            <option value="age">Oldest senior first</option>
            <option value="barangay">Barangay</option>
            <option value="state">Status</option>
        </select>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0 ib-table">
            <thead><tr><th>#</th><th>Senior</th><th>Barangay</th><th>Age</th><th>Bracket</th><th>Amount</th><th>Applied</th><th>Status</th></tr></thead>
            <tbody data-live-rows>
                @foreach($applicants as $i => $row)
                    <tr><td data-label="#">{{ $i + 1 }}</td><td data-label="Senior"><strong>{{ $row['name'] }}</strong></td><td data-label="Barangay">{{ $row['barangay'] }}</td><td data-label="Age">{{ $row['age'] }}</td><td data-label="Bracket">{{ $row['bracket'] }}</td><td data-label="Amount">₱{{ number_format($row['amount'], 2) }}</td><td data-label="Applied">{{ $row['applied_label'] }}</td><td data-label="Status"><span class="ib-state is-{{ $row['state'] }}">{{ $row['state_label'] }}</span></td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @include('partials.empty_state', ['icon' => 'bi-person-lines-fill', 'boxed' => true, 'text' => $applicants->isEmpty() ? 'No one has applied yet.' : 'No applicant matches the filter.', 'attrs' => 'data-live-empty' . ($applicants->isNotEmpty() ? ' hidden' : '')])
    <script type="application/json" data-live-data>@json($applicants)</script>
</section>

@once
    <style>
        .ib-live-count { display: inline-block; min-width: 26px; margin-left: 4px; padding: 1px 8px; border-radius: 999px; background: #e7f0e3; color: #225026; font-size: .85rem; text-align: center; }
        .ib-live-status { color: #64748b; font-size: .82rem; }
        .ib-live-dot { display: inline-block; width: 8px; height: 8px; margin-right: 4px; border-radius: 50%; background: #2f8a3b; animation: ibPulse 1.6s ease-in-out infinite; }
        @keyframes ibPulse { 50% { opacity: .35; } }
        @media (prefers-reduced-motion: reduce) { .ib-live-dot { animation: none; } }
        .ib-live-tools { display: grid; grid-template-columns: minmax(160px, 2fr) repeat(4, minmax(120px, 1fr)); gap: 8px; margin: 10px 0; }
        .ib-live-tools [hidden] { display: none; }
        .ib-live .ib-tag { display: inline-block; margin-left: 4px; padding: 0 6px; border-radius: 6px; font-size: .72rem; font-weight: 700; }
        .ib-live .ib-tag.late { background: #fdecc8; color: #8a5a00; }
        .ib-live .ib-tag.early { background: #e0ecfb; color: #1f4f8a; }
        .ib-live small.ib-note-line { display: block; color: #64748b; white-space: normal; }
        @media (max-width: 767.98px) { .ib-live-tools { grid-template-columns: 1fr 1fr; } .ib-live-tools [data-live-search] { grid-column: 1 / -1; } }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const order = @json(array_keys(\App\Services\IncentiveBatches::APPLICANT_STATES));
            const peso = new Intl.NumberFormat('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const esc = (text) => String(text ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

            document.querySelectorAll('.ib-live').forEach((box) => {
                let rows = JSON.parse(box.querySelector('[data-live-data]').textContent || '[]');
                const $ = (sel) => box.querySelector(sel);
                const body = $('[data-live-rows]');
                const empty = $('[data-live-empty]');

                const fillSelect = (select, values) => {
                    const chosen = select.value;
                    const first = select.options[0].outerHTML;
                    select.innerHTML = first + values.map((v) => `<option value="${esc(v)}">${esc(v)}</option>`).join('');
                    select.value = values.includes(chosen) ? chosen : '';
                };

                const render = () => {
                    const term = $('[data-live-search]').value.trim().toLowerCase();
                    const state = $('[data-live-state]').value;
                    const barangay = $('[data-live-barangay]').value;
                    const bracket = $('[data-live-bracket]').value;
                    const sort = $('[data-live-sort]').value;
                    const list = rows.filter((r) => (!term || r.name.toLowerCase().includes(term))
                        && (!state || r.state === state) && (!barangay || r.barangay === barangay) && (!bracket || r.bracket === bracket));
                    const time = (r) => r.applied_at ? Date.parse(r.applied_at) : 0;
                    const by = {
                        newest: (a, b) => time(b) - time(a) || b.id - a.id,
                        oldest: (a, b) => time(a) - time(b) || a.id - b.id,
                        name: (a, b) => a.name.localeCompare(b.name),
                        age: (a, b) => b.age - a.age || a.name.localeCompare(b.name),
                        barangay: (a, b) => a.barangay.localeCompare(b.barangay) || a.name.localeCompare(b.name),
                        state: (a, b) => order.indexOf(a.state) - order.indexOf(b.state) || time(a) - time(b),
                    }[sort];
                    list.sort(by);
                    body.innerHTML = list.map((r, i) => `<tr>
                        <td data-label="#">${i + 1}</td>
                        <td data-label="Senior"><strong>${esc(r.name)}</strong></td>
                        <td data-label="Barangay">${esc(r.barangay)}</td>
                        <td data-label="Age">${r.age}</td>
                        <td data-label="Bracket">${esc(r.bracket)}${r.late ? '<span class="ib-tag late">Late claim</span>' : ''}${r.early ? '<span class="ib-tag early">Before birthday</span>' : ''}</td>
                        <td data-label="Amount">₱${peso.format(r.amount)}</td>
                        <td data-label="Applied">${esc(r.applied_label)}</td>
                        <td data-label="Status"><span class="ib-state is-${esc(r.state)}">${esc(r.state_label)}</span>${r.note ? `<small class="ib-note-line">${esc(r.note)}</small>` : ''}</td>
                    </tr>`).join('');
                    $('[data-live-count]').textContent = rows.length;
                    empty.hidden = list.length > 0;
                    (empty.querySelector('[data-empty-text]') || empty).textContent = rows.length ? 'No applicant matches the filter.' : 'No one has applied yet.';
                };

                box.querySelectorAll('[data-live-search], [data-live-state], [data-live-barangay], [data-live-bracket], [data-live-sort]')
                    .forEach((el) => el.addEventListener(el.matches('[data-live-search]') ? 'input' : 'change', render));
                render();

                if (box.dataset.live !== '1') return;
                const status = $('[data-live-status]');
                const refresh = async () => {
                    if (document.hidden) return;
                    try {
                        const res = await fetch(box.dataset.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                        if (!res.ok) throw new Error(res.status);
                        const data = await res.json();
                        rows = data.rows;
                        fillSelect($('[data-live-barangay]'), [...new Set(rows.map((r) => r.barangay))].sort());
                        const brackets = [...new Set(rows.map((r) => r.bracket))];
                        fillSelect($('[data-live-bracket]'), brackets);
                        $('[data-live-bracket]').hidden = brackets.length < 2;
                        status.innerHTML = `<i class="ib-live-dot" aria-hidden="true"></i> Live · updated ${esc(data.updated)}`;
                        render();
                    } catch (e) {
                        status.textContent = 'Could not refresh. Trying again…';
                    }
                };
                setInterval(refresh, 30000);
                document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
            });
        });
    </script>
@endonce
