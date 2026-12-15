@extends('layouts.barangay')

@section('title', 'Yearly Validation')
@section('page_title', 'Yearly Validation')
@section('page_subtitle', $barangayName)

@push('styles')
<style>
    .vl-wrap { max-width: 1180px; margin: 0 auto; display: grid; gap: 14px; }
    .vl-head { padding: 16px; }
    .vl-head h6 { margin: 0 0 2px; font-weight: 700; }
    .vl-count { display: flex; align-items: baseline; gap: 8px; margin-top: 10px; }
    .vl-count strong { font-size: 1.6rem; line-height: 1; color: var(--os-forest, #183324); font-variant-numeric: tabular-nums; }
    .vl-bar { height: 8px; margin-top: 8px; border-radius: 99px; background: var(--os-beige, #ece6d6); overflow: hidden; }
    .vl-bar span { display: block; height: 100%; background: var(--os-success, #2f7d3a); }
    .vl-tools { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .vl-tabs { display: inline-flex; border: 1px solid #d6cfbd; border-radius: 10px; overflow: hidden; background: #fff; }
    .vl-tabs a { padding: 9px 14px; font-weight: 700; color: #3c4a3f; text-decoration: none; min-height: 42px; display: inline-flex; align-items: center; gap: 6px; }
    .vl-tabs a.active { background: var(--os-success, #2f7d3a); color: #fff; }
    .vl-search { position: relative; flex: 1 1 240px; }
    .vl-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #7a7a6e; z-index: 1; pointer-events: none; }
    .vl-search input.form-control { padding-left: 38px !important; min-height: 42px; }
    .vl-list { display: grid; gap: 8px; }
    .vl-row { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 14px; padding: 12px 14px; background: #fff; border: 1px solid #e4dcc8; border-radius: 12px; }
    .vl-row .form-check-input { width: 1.35rem; height: 1.35rem; margin: 0; flex: 0 0 auto; }
    .vl-name { flex: 1 1 220px; min-width: 0; }
    .vl-name strong { display: block; color: var(--os-forest, #183324); }
    .vl-name small { color: var(--os-text-2, #6b7280); }
    .vl-actions { display: flex; gap: 8px; flex-wrap: wrap; }
    .vl-actions .btn { min-height: 42px; font-weight: 700; border-radius: 10px; }
    .btn-osca { background: var(--os-success, #2f7d3a); border-color: var(--os-success, #2f7d3a); color: #fff; }
    .btn-osca:hover { background: var(--os-forest-2, #256530); border-color: var(--os-forest-2, #256530); color: #fff; }
    .vl-badge { display: inline-block; padding: 3px 10px; border-radius: 99px; font-size: .78rem; font-weight: 700; }
    .vl-badge.living { background: var(--os-success-soft, #e7f4e9); color: var(--os-success, #2f7d3a); }
    .vl-badge.deceased { background: var(--os-danger-soft, #fdecea); color: var(--os-danger, #b42318); }
    .vl-badge.transferred, .vl-badge.not_found { background: var(--os-warning-soft, #fef3c7); color: var(--os-warning-ink, #92400e); }
    .vl-bulk { position: sticky; bottom: 12px; z-index: 6; display: none; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 14px; border-radius: 12px; background: var(--os-forest, #183324); color: #fff; box-shadow: 0 10px 30px rgba(0,0,0,.2); }
    .vl-bulk.show { display: flex; }
    .vl-modal { z-index: 3000; }
    body.vl-modal-open .modal-backdrop { z-index: 2990; }
    body.vl-modal-open .float-chat-btn, body.vl-modal-open .float-chat-window { display: none !important; }
    .vl-choice { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
    .vl-choice label { display: grid; place-items: center; gap: 4px; padding: 12px 6px; border: 2px solid #e4dcc8; border-radius: 12px; cursor: pointer; font-weight: 700; text-align: center; }
    .vl-choice input { position: absolute; opacity: 0; pointer-events: none; }
    .vl-choice input:checked + label { border-color: var(--os-success, #2f7d3a); background: var(--os-success-soft, #e7f4e9); }
    .vl-choice input:focus-visible + label { outline: 3px solid var(--os-amber, #c9a227); }
    @media (max-width: 575.98px) {
        .vl-actions { width: 100%; }
        .vl-actions .btn, .vl-actions form { flex: 1 1 0; }
        .vl-actions form .btn { width: 100%; }
    }
</style>
@endpush

@section('content')
<div class="vl-wrap">
    @if(session('success'))
        <div class="alert alert-success mb-0">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger mb-0">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger mb-0">{{ $errors->first() }}</div>
    @endif

    @if(!$round)
        <section class="content-card p-4 text-center">
            <i class="bi bi-clipboard2-check fs-1 text-success"></i>
            <h6 class="fw-bold mt-2 mb-1">No validation round is open</h6>
            <p class="text-muted mb-0">The OSCA Head starts one each year. You will get a notification when it opens.</p>
        </section>
    @else
        @php
            $pct = $counts['total'] ? round($counts['checked'] / $counts['total'] * 100) : 0;
            $deadline = \Carbon\Carbon::parse($round->deadline);
        @endphp
        <section class="content-card vl-head">
            <h6>{{ $round->title }}</h6>
            <small class="text-muted">Confirm each senior is living and still lives in the barangay. Deadline <strong>{{ $deadline->format('M j, Y') }}</strong>.</small>
            <div class="vl-count"><strong>{{ $counts['checked'] }}</strong><span>of {{ $counts['total'] }} checked · {{ $counts['left'] }} left</span></div>
            <div class="vl-bar"><span style="width: {{ $pct }}%"></span></div>
        </section>

        <form class="vl-tools" method="GET" action="{{ route('barangay.validation') }}">
            <div class="vl-tabs">
                <a href="{{ route('barangay.validation', ['tab' => 'todo']) }}" class="{{ $tab === 'todo' ? 'active' : '' }}"><i class="bi bi-hourglass-split"></i> To check ({{ $counts['left'] }})</a>
                <a href="{{ route('barangay.validation', ['tab' => 'checked']) }}" class="{{ $tab === 'checked' ? 'active' : '' }}"><i class="bi bi-check2-all"></i> Checked ({{ $counts['checked'] }})</a>
            </div>
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="vl-search"><i class="bi bi-search"></i><input class="form-control" type="search" name="q" value="{{ $search }}" placeholder="Search name or OSCA ID"></div>
        </form>

        @if($tab === 'todo' && $seniors->count())
            <label class="d-inline-flex align-items-center gap-2 fw-semibold">
                <input class="form-check-input m-0" type="checkbox" id="vlAll"> Tick all on this page
            </label>
        @endif

        <div class="vl-list">
            @forelse($seniors as $senior)
                @php $name = $senior->last_name . ', ' . $senior->first_name . ($senior->middle_name ? ' ' . mb_substr($senior->middle_name, 0, 1) . '.' : ''); @endphp
                <div class="vl-row">
                    @if($tab === 'todo')
                        <input class="form-check-input vl-pick" type="checkbox" value="{{ $senior->id }}" aria-label="Tick {{ $name }}">
                    @endif
                    <div class="vl-name">
                        <strong>{{ $name }}</strong>
                        <small>{{ $senior->osca_id_no ?: 'No OSCA ID yet' }}@if($senior->birthdate) · {{ \Carbon\Carbon::parse($senior->birthdate)->age }} yrs @endif</small>
                        @if($tab === 'checked')
                            <div class="mt-1">
                                <span class="vl-badge {{ $senior->result }}">{{ $results[$senior->result] ?? $senior->result }}</span>
                                @if($senior->event_date) <small class="text-muted ms-1">{{ \Carbon\Carbon::parse($senior->event_date)->format('M j, Y') }}</small> @endif
                                @if($senior->archive_request_id) <small class="text-muted ms-1"><i class="bi bi-send-check"></i> Archive report sent</small> @endif
                            </div>
                            @if($senior->note) <small class="d-block mt-1">“{{ $senior->note }}”</small> @endif
                            <small class="d-block text-muted">By {{ $senior->checked_by_name ?: '—' }} · {{ $senior->checked_at ? \Carbon\Carbon::parse($senior->checked_at)->format('M j, g:i A') : '' }}</small>
                        @endif
                    </div>
                    <div class="vl-actions">
                        @if($tab === 'todo')
                            <form method="POST" action="{{ route('barangay.validation.living') }}">
                                @csrf
                                <input type="hidden" name="senior_ids" value="{{ $senior->id }}">
                                <button class="btn btn-osca" type="submit"><i class="bi bi-check-lg"></i> Living, still here</button>
                            </form>
                            <button class="btn btn-outline-secondary" type="button" data-vl-report="{{ $senior->id }}" data-vl-name="{{ $name }}"><i class="bi bi-three-dots"></i> Other</button>
                        @elseif(in_array($senior->result, ['living', 'not_found'], true))
                            <form method="POST" action="{{ route('barangay.validation.undo') }}" data-confirm="{{ $name }} goes back to the to-check list." data-confirm-title="Take back this check?" data-confirm-ok="Take back">
                                @csrf
                                <input type="hidden" name="senior_id" value="{{ $senior->id }}">
                                <button class="btn btn-outline-secondary btn-sm" type="submit"><i class="bi bi-arrow-counterclockwise"></i> Take back</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="content-card p-4 text-center text-muted">
                    @if($search !== '') No senior matches "{{ $search }}".
                    @elseif($tab === 'todo') <i class="bi bi-check-circle-fill text-success fs-3 d-block mb-1"></i> All seniors are checked. Salamat!
                    @else Nothing checked yet. @endif
                </div>
            @endforelse
        </div>

        @if($seniors instanceof \Illuminate\Pagination\AbstractPaginator)
            <div>{{ $seniors->links() }}</div>
        @endif

        @if($tab === 'todo')
            <form class="vl-bulk" id="vlBulk" method="POST" action="{{ route('barangay.validation.living') }}"
                  data-confirm="The ticked seniors will be marked as living and still in the barangay." data-confirm-title="Mark ticked as living?" data-confirm-ok="Mark as living" data-confirm-tone="success">
                @csrf
                <input type="hidden" name="senior_ids" id="vlBulkIds">
                <span><strong id="vlBulkCount">0</strong> ticked</span>
                <button class="btn btn-warning fw-bold" type="submit"><i class="bi bi-check2-all"></i> Mark ticked as living</button>
            </form>

            <div class="modal fade vl-modal" id="vlReportModal" tabindex="-1" aria-labelledby="vlReportTitle">
                <div class="modal-dialog modal-dialog-centered">
                    <form class="modal-content" method="POST" action="{{ route('barangay.validation.report') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="senior_id" id="vlReportSenior">
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold" id="vlReportTitle">Other result</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body d-grid gap-3">
                            <div class="fw-semibold" id="vlReportName"></div>
                            <div class="vl-choice" role="radiogroup" aria-label="Result">
                                <input type="radio" name="result" id="vlResDeceased" value="deceased" required>
                                <label for="vlResDeceased"><i class="bi bi-flower1 fs-4"></i> Deceased</label>
                                <input type="radio" name="result" id="vlResMoved" value="transferred">
                                <label for="vlResMoved"><i class="bi bi-house-up fs-4"></i> Moved out</label>
                                <input type="radio" name="result" id="vlResNotFound" value="not_found">
                                <label for="vlResNotFound"><i class="bi bi-question-circle fs-4"></i> Not found</label>
                            </div>
                            <div id="vlArchiveFields" class="d-grid gap-3" hidden>
                                <div>
                                    <label class="form-label fw-semibold" for="vlEventDate">Date it happened <span class="text-muted fw-normal">(if known)</span></label>
                                    <input class="form-control" type="date" id="vlEventDate" name="event_date" max="{{ now()->toDateString() }}">
                                </div>
                                <div>
                                    <label class="form-label fw-semibold" for="vlProof">Death certificate or transfer document <span class="text-muted fw-normal">(optional)</span></label>
                                    <input class="form-control" type="file" id="vlProof" name="proof" accept="image/jpeg,image/png,application/pdf">
                                </div>
                                <p class="small text-muted mb-0"><i class="bi bi-info-circle"></i> This sends an archive report to the Encoder, the same as on the Seniors page.</p>
                            </div>
                            <div>
                                <label class="form-label fw-semibold" for="vlNote">Note <span class="text-muted fw-normal" id="vlNoteHint">(optional)</span></label>
                                <textarea class="form-control" id="vlNote" name="note" rows="2" maxlength="255" placeholder="e.g. Moved to Batangas City with her daughter"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-osca">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endif
</div>
@endsection

@push('scripts')
<script>
(() => {
    const picks = [...document.querySelectorAll('.vl-pick')];
    const all = document.getElementById('vlAll');
    const bulk = document.getElementById('vlBulk');
    const sync = () => {
        const ids = picks.filter(p => p.checked).map(p => p.value);
        if (!bulk) return;
        document.getElementById('vlBulkIds').value = ids.join(',');
        document.getElementById('vlBulkCount').textContent = ids.length;
        bulk.classList.toggle('show', ids.length > 0);
        if (all) all.checked = ids.length > 0 && ids.length === picks.length;
    };
    picks.forEach(p => p.addEventListener('change', sync));
    all?.addEventListener('change', () => { picks.forEach(p => { p.checked = all.checked; }); sync(); });

    const modalEl = document.getElementById('vlReportModal');
    if (!modalEl || !window.bootstrap) return;
    const modal = new bootstrap.Modal(modalEl);
    const archiveFields = document.getElementById('vlArchiveFields');
    const note = document.getElementById('vlNote');
    const noteHint = document.getElementById('vlNoteHint');
    const onResult = () => {
        const value = modalEl.querySelector('input[name="result"]:checked')?.value;
        archiveFields.hidden = !(value === 'deceased' || value === 'transferred');
        note.required = value === 'not_found';
        noteHint.textContent = value === 'not_found' ? '(required: what did you find out?)' : '(optional)';
    };
    modalEl.querySelectorAll('input[name="result"]').forEach(r => r.addEventListener('change', onResult));
    document.querySelectorAll('[data-vl-report]').forEach(btn => btn.addEventListener('click', () => {
        modalEl.querySelector('form').reset();
        document.getElementById('vlReportSenior').value = btn.dataset.vlReport;
        document.getElementById('vlReportName').textContent = btn.dataset.vlName;
        onResult();
        modal.show();
    }));
    modalEl.addEventListener('show.bs.modal', () => document.body.classList.add('vl-modal-open'));
    modalEl.addEventListener('hidden.bs.modal', () => document.body.classList.remove('vl-modal-open'));
})();
</script>
@endpush
