@extends('layouts.barangay')

@section('title', 'Payout day')
@section('page_title', 'Payout Day')
@section('page_subtitle', $barangayName)

@push('styles')
<style>
    .pd-wrap { max-width: 1180px; margin: 0 auto; }
    .pd-head { padding: 16px; }
    .pd-head h6 { margin: 0 0 2px; font-weight: 700; }
    .pd-count { display: flex; align-items: baseline; gap: 8px; margin-top: 10px; }
    .pd-count strong { font-size: 1.6rem; line-height: 1; color: var(--os-forest, #183324); font-variant-numeric: lining-nums tabular-nums; }
    .pd-bar { height: 8px; margin-top: 8px; border-radius: 99px; background: var(--os-beige, #ece6d6); overflow: hidden; }
    .pd-bar span { display: block; height: 100%; background: var(--os-success, #2f7d3a); transition: width .3s; }
    .pd-tools { position: sticky; top: 0; z-index: 5; display: grid; gap: 8px; padding: 10px 0; background: var(--osca-bg, var(--os-ivory, #f7f1e3)); }
    .pd-find { display: flex; gap: 8px; }
    .pd-find .pd-search { flex: 1; min-width: 0; }
    .pd-scan { min-height: 44px; white-space: nowrap; }
    .pd-scan-video { width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: 12px; background: #111; display: block; }
    .pd-search { position: relative; }
    .pd-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #7a7a6e; }
    .pd-search i { z-index: 1; pointer-events: none; }
    .pd-search input.form-control { padding-left: 38px !important; min-height: 44px; font-size: 1rem; }
    /* The pop-up sits above the floating menu and chat buttons. */
    .pd-modal { z-index: 3000; }
    body.pd-modal-open .modal-backdrop { z-index: 2990; }
    body.pd-modal-open .float-chat-btn, body.pd-modal-open .float-chat-window { display: none !important; }
    .pd-tabs { display: flex; gap: 6px; }
    .pd-tabs button { flex: 1; min-height: 34px; border: 1px solid #d9d2bf; border-radius: 8px; background: #fff; color: var(--os-forest, #183324); font-size: .85rem; font-weight: 600; }
    .pd-tabs button.is-on { background: var(--os-forest, #183324); border-color: var(--os-forest, #183324); color: #fff; }
    .pd-list { display: grid; gap: 8px; padding-bottom: 24px; }
    .pd-row { display: grid; grid-template-columns: 52px minmax(0, 1fr) auto; gap: 12px; align-items: center; padding: 10px 12px; border: 1px solid #e6dfcc; border-radius: 10px; background: #fff; }
    .pd-row.is-claimed { background: #f3f8f2; border-color: #cfe3cf; }
    .pd-photo { width: 52px; height: 52px; border-radius: 50%; object-fit: cover; background: var(--os-beige, #ece6d6); display: grid; place-items: center; color: var(--os-forest, #183324); font-weight: 700; }
    .pd-home { display: inline-block; margin-top: 2px; padding: 1px 8px; border-radius: 999px; background: #fdf1d6; color: #7a4d00; font-size: .8rem; font-weight: 700; }
    .pd-name { font-weight: 700; color: var(--os-forest, #183324); line-height: 1.25; overflow-wrap: anywhere; }
    .pd-meta { font-size: .82rem; color: #5f6157; }
    .pd-claimed { font-size: .8rem; color: var(--os-success, #2f7d3a); font-weight: 600; }
    .pd-row .btn { min-height: 36px; font-size: .85rem; white-space: nowrap; }
    .pd-empty { grid-column: 1 / -1; padding: 28px 12px; text-align: center; color: #6b6b60; }
    /* PC / tablet: cards side by side, search and tabs on one line. */
    @media (min-width: 992px) {
        .pd-list { grid-template-columns: repeat(auto-fill, minmax(360px, 1fr)); }
        .pd-tools { grid-template-columns: minmax(0, 1fr) 360px; align-items: center; }
    }
    .pd-modal .modal-content { border: 0; border-top: 5px solid var(--os-amber, #c9a24a); border-radius: 14px; }
    .pd-who { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .pd-who input { position: absolute; opacity: 0; pointer-events: none; }
    .pd-who label { display: flex; align-items: center; justify-content: center; gap: 6px; min-height: 44px; border: 1px solid #d9d2bf; border-radius: 10px; font-weight: 600; cursor: pointer; text-align: center; }
    .pd-who input:checked + label { background: var(--os-forest, #183324); border-color: var(--os-forest, #183324); color: #fff; }
    .pd-who input:focus-visible + label { outline: 3px solid var(--os-amber, #c9a24a); outline-offset: 2px; }
    .pd-rsvp { font-size: .82rem; color: #6b7280; font-weight: 600; }
    .pd-rsvp.is-going { color: var(--os-forest-2, #225026); }
    .pd-saved { display: flex; flex-wrap: wrap; gap: 6px; }
    .pd-saved button { display: inline-flex; align-items: center; gap: 6px; min-height: 40px; padding: 4px 12px; border: 1px dashed var(--os-forest, #183324); border-radius: 999px; background: #fff; color: var(--os-forest, #183324); font-weight: 600; font-size: .88rem; }
    .pd-saved button small { color: #6b7280; font-weight: 500; }
    .pd-saved button.is-picked { border-style: solid; background: var(--os-forest, #183324); color: #fff; }
    .pd-saved button.is-picked small { color: #e5e7eb; }
    .pd-big-photo { width: 112px; height: 112px; border-radius: 12px; object-fit: cover; background: var(--os-beige, #ece6d6); display: grid; place-items: center; margin: 0 auto 8px; font-size: 2rem; font-weight: 700; color: var(--os-forest, #183324); }
    .pd-proof-preview { max-width: 100%; max-height: 180px; border-radius: 8px; margin-top: 8px; }
    @media (max-width: 575px) {
        .pd-row { grid-template-columns: 44px minmax(0, 1fr); }
        .pd-photo { width: 44px; height: 44px; }
        .pd-row .pd-action { grid-column: 1 / -1; }
        .pd-row .pd-action .btn { width: 100%; }
    }
</style>
@endpush

@section('content')
<div class="pd-wrap">
    <div class="content-card pd-head mb-2">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <div>
                <h6>{{ $release->title }}</h6>
                <small class="text-muted">Payout: {{ \App\Services\AllowanceReleaseNotices::date($release->date_released) }}</small>
            </div>
            <a href="{{ route('barangay.allowances', ['release_id' => $release->id]) }}" class="btn btn-sm btn-outline-secondary">Full list</a>
        </div>
        <div class="pd-count"><strong data-pd-claimed>{{ $people->where('status', 'Claimed')->count() }}</strong><span class="text-muted">of <span data-pd-total>{{ $people->count() }}</span> claimed</span></div>
        @php $pdGoing = $people->where('status', 'Not Yet Claimed')->where('rsvp', 'going')->count(); $pdNot = $people->where('status', 'Not Yet Claimed')->where('rsvp', 'not_going')->count(); @endphp
        @if($pdGoing || $pdNot)
            <small class="d-block text-muted mb-1"><i class="bi bi-phone"></i> From the senior portal: {{ $pdGoing }} said they will come · {{ $pdNot }} cannot come</small>
        @endif
        <div class="pd-bar"><span data-pd-bar style="width: {{ $people->count() ? round($people->where('status', 'Claimed')->count() / $people->count() * 100) : 0 }}%"></span></div>
        @unless($open)
            <div class="alert alert-info small mt-3 mb-0">Claims can be recorded from the payout date{{ $release->social_pension_roster_import_id && !$release->federation_distributed_at ? ', once the Federation sends out the list' : '' }}. You can look through the list now.</div>
        @endunless
    </div>

    <div class="pd-tools">
        <div class="pd-find">
            <div class="pd-search">
                <i class="bi bi-search"></i>
                <input type="search" class="form-control" placeholder="Search name or OSCA ID" data-pd-search autocomplete="off" aria-label="Search name or OSCA ID">
            </div>
            <button type="button" class="btn btn-outline-success pd-scan" data-pd-scan hidden><i class="bi bi-qr-code-scan me-1"></i>Scan ID</button>
        </div>
        <div class="pd-tabs" role="tablist" aria-label="Show">
            <button type="button" class="is-on" data-pd-tab="waiting">Not yet</button>
            <button type="button" data-pd-tab="claimed">Claimed</button>
            <button type="button" data-pd-tab="all">All</button>
        </div>
    </div>

    <div class="pd-list" data-pd-list aria-live="polite"></div>
</div>

{{-- Scan the QR code on the senior's digital OSCA ID (phones whose browser can read QR codes). --}}
<div class="modal fade" id="pdScanModal" tabindex="-1" aria-labelledby="pdScanTitle">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="pdScanTitle">Scan OSCA ID</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <video class="pd-scan-video" data-pd-scan-video playsinline muted></video>
                <p class="small text-muted mt-2 mb-0" data-pd-scan-msg>Point the camera at the QR code under the senior's digital ID.</p>
            </div>
        </div>
    </div>
</div>

{{-- Record a claim: the senior, or a representative with the authorization letter and their ID. --}}
<div class="modal fade pd-modal" id="pdClaimModal" tabindex="-1" aria-labelledby="pdClaimTitle">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" data-pd-form novalidate>
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="pdClaimTitle">Record Claim</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3">
                    <div data-pd-m-photo></div>
                    <div class="pd-name" data-pd-m-name></div>
                    <div class="pd-meta" data-pd-m-meta></div>
                    <small class="text-muted d-block mt-1">Check that the face matches the person in front of you.</small>
                </div>

                <div class="fw-semibold mb-2">Who received it?</div>
                <div class="pd-who mb-3">
                    <input type="radio" name="by" value="senior" id="pdBySenior" checked><label for="pdBySenior"><i class="bi bi-person-check"></i>The senior</label>
                    <input type="radio" name="by" value="representative" id="pdByRep"><label for="pdByRep"><i class="bi bi-people"></i>Representative</label>
                </div>

                {{-- Saved on the senior's profile: one tap fills the representative. --}}
                <div class="mb-3" data-pd-saved hidden>
                    <div class="small fw-semibold mb-1"><i class="bi bi-person-check me-1"></i>Saved representatives</div>
                    <div class="pd-saved" data-pd-saved-list></div>
                </div>

                <div data-pd-rep hidden>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold" for="pdRepName">Representative's name</label>
                        <input type="text" class="form-control" id="pdRepName" name="representative_name" maxlength="150" autocomplete="off">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold" for="pdRepRelation">Relation to the senior</label>
                        <select class="form-select" id="pdRepRelation" name="representative_relation">
                            <option value="">Choose</option>
                            @foreach($relations as $relation)<option value="{{ $relation }}">{{ $relation }}</option>@endforeach
                        </select>
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-semibold" for="pdProof" data-pd-proof-label>Photo of the claim (optional)</label>
                    <input type="file" class="form-control" id="pdProof" accept="image/*,application/pdf" data-pd-proof>
                    <small class="text-muted d-block" data-pd-proof-hint hidden>One photo or scan (JPG, PNG or PDF) showing the signed authorization letter, the senior's OSCA ID and the representative's valid ID.</small>
                    <img alt="Photo preview" class="pd-proof-preview" data-pd-preview hidden>
                </div>
                <div class="mb-1">
                    <label class="form-label small fw-semibold" for="pdNote">Note (optional)</label>
                    <input type="text" class="form-control" id="pdNote" name="note" maxlength="255" placeholder="e.g. senior is bedridden">
                </div>
                <div class="alert alert-danger small py-2 mt-3 mb-0" data-pd-error hidden></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success" data-pd-save><i class="bi bi-check2-circle me-1"></i>Save claim</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const people = @json($people);
    const open = @json($open);
    const undoMinutes = @json($undoMinutes);
    const claimUrl = (id) => @json(route('barangay.allowances.payout_claim', ['id' => '__ID__'])).replace('__ID__', id);
    const undoUrl = (id) => @json(route('barangay.allowances.payout_undo', ['id' => '__ID__'])).replace('__ID__', id);
    const csrf = @json(csrf_token());

    const $ = (sel, root = document) => root.querySelector(sel);
    const list = $('[data-pd-list]');
    const search = $('[data-pd-search]');
    let tab = 'waiting';
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const initials = (name) => name.split(/[ ,]+/).filter(Boolean).slice(0, 2).map((w) => w[0]).join('').toUpperCase();
    const photo = (p, cls) => p.photo
        ? `<img src="${esc(p.photo)}" alt="" class="${cls}" loading="lazy">`
        : `<div class="${cls}" aria-hidden="true">${esc(initials(p.name))}</div>`;
    const norm = (s) => String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');

    function row(p) {
        const claimed = p.status === 'Claimed';
        let detail = `<div class="pd-meta">${p.osca ? 'OSCA ' + esc(p.osca) + ' · ' : ''}₱${esc(p.amount)}</div>`;
        if (p.home && !claimed) {
            detail += `<div class="pd-home"><i class="bi bi-house-heart-fill"></i> Home visit: bring the payout to the senior</div>`;
        }
        if (claimed) {
            const who = p.representative ? `by ${esc(p.representative)}${p.relation ? ' (' + esc(p.relation) + ')' : ''}` : 'by the senior';
            detail += `<div class="pd-claimed"><i class="bi bi-check-circle-fill"></i> Claimed ${esc(p.claimed_at || '')} ${who}</div>`;
        } else if (p.status !== 'Not Yet Claimed') {
            detail += `<div class="pd-meta">${esc(p.status)}</div>`;
        }
        if (!claimed && p.rsvp) {
            detail += p.rsvp === 'going'
                ? `<div class="pd-rsvp is-going"><i class="bi bi-phone"></i> Said they will come</div>`
                : `<div class="pd-rsvp"><i class="bi bi-phone"></i> Said they cannot come (may send a representative)</div>`;
        }
        if (p.form) {
            detail += `<a class="pd-meta d-inline-block" href="${esc(p.form)}"><i class="bi bi-file-earmark-word"></i> Authorization form</a>`;
        }
        let action = '';
        if (!claimed && p.status === 'Not Yet Claimed' && open) {
            action = `<button type="button" class="btn btn-success" data-pd-record="${p.id}"><i class="bi bi-hand-thumbs-up me-1"></i>Record claim</button>`;
        } else if (claimed && p.undo) {
            action = `<button type="button" class="btn btn-outline-secondary" data-pd-undo="${p.id}"><i class="bi bi-arrow-counterclockwise me-1"></i>Undo</button>`;
        }
        return `<div class="pd-row${claimed ? ' is-claimed' : ''}">${photo(p, 'pd-photo')}<div><div class="pd-name">${esc(p.name)}</div>${detail}</div>${action ? `<div class="pd-action">${action}</div>` : ''}</div>`;
    }

    function render() {
        const q = norm(search.value.trim());
        const shown = people.filter((p) => {
            if (tab === 'waiting' && p.status === 'Claimed') return false;
            if (tab === 'claimed' && p.status !== 'Claimed') return false;
            return !q || norm(p.name).includes(q) || norm(p.osca).includes(q);
        });
        list.innerHTML = shown.length ? shown.map(row).join('') : `<div class="pd-empty">${q ? 'No one matches “' + esc(search.value.trim()) + '”.' : (tab === 'waiting' ? 'Everyone on the list has claimed.' : 'No one here yet.')}</div>`;
    }

    function setCounts(counts) {
        $('[data-pd-claimed]').textContent = counts.claimed;
        $('[data-pd-total]').textContent = counts.total;
        $('[data-pd-bar]').style.width = (counts.total ? Math.round(counts.claimed / counts.total * 100) : 0) + '%';
    }

    function replace(person) {
        const i = people.findIndex((p) => p.id === person.id);
        if (i > -1) people[i] = person;
    }

    search.addEventListener('input', render);
    // PC: Enter opens the claim when exactly one person on the screen can still claim.
    search.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        const buttons = list.querySelectorAll('[data-pd-record]');
        if (buttons.length === 1) buttons[0].click();
    });
    document.querySelectorAll('[data-pd-tab]').forEach((btn) => btn.addEventListener('click', () => {
        tab = btn.dataset.pdTab;
        document.querySelectorAll('[data-pd-tab]').forEach((b) => b.classList.toggle('is-on', b === btn));
        render();
    }));

    // ---- Scan the QR code on the senior's digital ID ----
    const scanBtn = $('[data-pd-scan]');
    const scanModalEl = $('#pdScanModal');
    const scanVideo = $('[data-pd-scan-video]');
    const scanMsg = $('[data-pd-scan-msg]');
    let scanStream = null;
    let scanTimer = null;
    if ('BarcodeDetector' in window && navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        Promise.resolve(BarcodeDetector.getSupportedFormats ? BarcodeDetector.getSupportedFormats() : ['qr_code'])
            .then((formats) => { if (formats.includes('qr_code')) scanBtn.hidden = false; })
            .catch(() => {});
    }
    function stopScan() {
        clearTimeout(scanTimer);
        if (scanStream) scanStream.getTracks().forEach((t) => t.stop());
        scanStream = null;
    }
    function found(raw) {
        const match = String(raw).match(/\/id\/(\d+\/[a-f0-9]{20})(?:[?#]|$)/);
        if (!match) return 'This is not the QR code of an OSCA ID.';
        const person = people.find((p) => p.qr === match[1]);
        if (!person) return 'This senior is not on this payout list, or the ID QR is old.';
        stopScan();
        bootstrap.Modal.getOrCreateInstance(scanModalEl).hide();
        tab = 'all';
        document.querySelectorAll('[data-pd-tab]').forEach((b) => b.classList.toggle('is-on', b.dataset.pdTab === 'all'));
        search.value = person.osca || person.name;
        render();
        if (open && person.status === 'Not Yet Claimed') openClaim(person.id);
        return null;
    }
    scanBtn.addEventListener('click', async () => {
        scanMsg.textContent = 'Point the camera at the QR code under the senior\'s digital ID.';
        bootstrap.Modal.getOrCreateInstance(scanModalEl).show();
        try {
            scanStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
        } catch (e) {
            scanMsg.textContent = 'The camera could not be opened. Allow camera access, or search the name instead.';
            return;
        }
        scanVideo.srcObject = scanStream;
        await scanVideo.play().catch(() => {});
        const detector = new BarcodeDetector({ formats: ['qr_code'] });
        const tick = async () => {
            if (!scanStream) return;
            try {
                const codes = await detector.detect(scanVideo);
                if (codes.length) {
                    const problem = found(codes[0].rawValue);
                    if (problem === null) return;
                    scanMsg.textContent = problem;
                }
            } catch (e) {}
            scanTimer = setTimeout(tick, 300);
        };
        tick();
    });
    scanModalEl.addEventListener('hidden.bs.modal', stopScan);

    // ---- Record a claim ----
    const modalEl = $('#pdClaimModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modalEl.addEventListener('show.bs.modal', () => document.body.classList.add('pd-modal-open'));
    modalEl.addEventListener('hidden.bs.modal', () => document.body.classList.remove('pd-modal-open'));
    const form = $('[data-pd-form]');
    const proof = $('[data-pd-proof]');
    const preview = $('[data-pd-preview]');
    const error = $('[data-pd-error]');
    let current = null;
    let proofBlob = null;

    function syncWho() {
        const rep = form.by.value === 'representative';
        $('[data-pd-rep]').hidden = !rep;
        $('[data-pd-proof-hint]').hidden = !rep;
        $('[data-pd-proof-label]').textContent = rep ? 'Authorization letter + representative\'s ID' : 'Photo of the claim (optional)';
    }
    form.querySelectorAll('[name="by"]').forEach((r) => r.addEventListener('change', syncWho));

    const savedBox = $('[data-pd-saved]');
    const savedList = $('[data-pd-saved-list]');
    function markPicked() {
        const name = form.representative_name.value.trim().toLowerCase();
        savedList.querySelectorAll('button').forEach((b) => b.classList.toggle('is-picked', form.by.value === 'representative' && b.dataset.name.toLowerCase() === name));
    }
    function showSaved(reps) {
        savedBox.hidden = !reps.length;
        savedList.innerHTML = reps.map((r) => '<button type="button" data-name="' + esc(r.name) + '" data-relation="' + esc(r.relation) + '"><i class="bi bi-person"></i>' + esc(r.name) + ' <small>' + esc(r.relation) + '</small></button>').join('');
    }
    savedList.addEventListener('click', (event) => {
        const pick = event.target.closest('button');
        if (!pick) return;
        $('#pdByRep').checked = true;
        syncWho();
        form.representative_name.value = pick.dataset.name;
        form.representative_relation.value = pick.dataset.relation;
        markPicked();
    });
    form.querySelectorAll('[name="by"]').forEach((r) => r.addEventListener('change', markPicked));
    form.representative_name.addEventListener('input', markPicked);

    // Phone photos are shrunk before upload: quicker on mobile data.
    function shrink(file) {
        return new Promise((resolve) => {
            const img = new Image();
            img.onload = () => {
                const scale = Math.min(1, 1600 / Math.max(img.width, img.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(img.width * scale);
                canvas.height = Math.round(img.height * scale);
                canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
                canvas.toBlob((blob) => resolve(blob || file), 'image/jpeg', 0.85);
                URL.revokeObjectURL(img.src);
            };
            img.onerror = () => resolve(file);
            img.src = URL.createObjectURL(file);
        });
    }
    // On a phone the camera opens; on a PC the file picker (photo or PDF scan).
    if (window.matchMedia('(pointer: coarse)').matches) proof.setAttribute('capture', 'environment');
    let proofName = 'claim.jpg';
    proof.addEventListener('change', async () => {
        const file = proof.files[0];
        const isPdf = file && file.type === 'application/pdf';
        proofBlob = file ? (isPdf ? file : await shrink(file)) : null;
        proofName = isPdf ? 'claim.pdf' : 'claim.jpg';
        preview.hidden = !proofBlob || isPdf;
        if (proofBlob && !isPdf) preview.src = URL.createObjectURL(proofBlob);
    });

    list.addEventListener('click', (event) => {
        const record = event.target.closest('[data-pd-record]');
        const undo = event.target.closest('[data-pd-undo]');
        if (record) openClaim(+record.dataset.pdRecord);
        if (undo) askUndo(+undo.dataset.pdUndo, undo);
    });

    function openClaim(id) {
        current = people.find((p) => p.id === id);
        if (!current) return;
        form.reset();
        proofBlob = null;
        preview.hidden = true;
        error.hidden = true;
        syncWho();
        showSaved(current.reps || []);
        $('[data-pd-m-photo]').innerHTML = photo(current, 'pd-big-photo');
        $('[data-pd-m-name]').textContent = current.name;
        $('[data-pd-m-meta]').textContent = (current.osca ? 'OSCA ' + current.osca + ' · ' : '') + '₱' + current.amount;
        modal.show();
    }

    function showError(data) {
        const messages = data && data.errors ? Object.values(data.errors).flat() : [(data && data.message) || 'Could not save. Check the connection and try again.'];
        error.innerHTML = messages.map(esc).join('<br>');
        error.hidden = false;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!current) return;
        const rep = form.by.value === 'representative';
        // Same checks as the server, before anything is sent.
        const missing = [];
        if (rep && !form.representative_name.value.trim()) missing.push('Type the name of the representative.');
        if (rep && !form.representative_relation.value) missing.push('Choose who the representative is to the senior.');
        if (rep && !proofBlob) missing.push('Take a photo of the authorization letter and the representative\'s ID.');
        if (missing.length) { showError({ errors: { form: missing } }); return; }

        const body = new FormData();
        body.append('by', form.by.value);
        if (rep) {
            body.append('representative_name', form.representative_name.value.trim());
            body.append('representative_relation', form.representative_relation.value);
        }
        if (form.note.value.trim()) body.append('note', form.note.value.trim());
        if (proofBlob) body.append('proof', proofBlob, proofName);

        const save = $('[data-pd-save]');
        save.disabled = true;
        try {
            const res = await fetch(claimUrl(current.id), { method: 'POST', body, headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } });
            const data = await res.json().catch(() => null);
            if (!res.ok) { showError(data); return; }
            replace(data.person);
            setCounts(data.counts);
            modal.hide();
            render();
            search.select();
        } catch (e) {
            showError(null);
        } finally {
            save.disabled = false;
        }
    });

    // ---- Undo (same officer, a few minutes only) ----
    function confirmBox(message) {
        const dialog = document.getElementById('oscaConfirmDialog');
        if (!dialog || typeof dialog.showModal !== 'function') return Promise.resolve(true);
        return new Promise((resolve) => {
            document.getElementById('oscaConfirmTitle').textContent = 'Undo this claim?';
            document.getElementById('oscaConfirmMessage').textContent = message;
            document.getElementById('oscaConfirmOk').textContent = 'Yes, undo';
            dialog.className = 'osca-confirm tone-danger';
            dialog.returnValue = '';
            dialog.addEventListener('close', () => resolve(dialog.returnValue === 'ok'), { once: true });
            dialog.showModal();
        });
    }

    async function askUndo(id, button) {
        const person = people.find((p) => p.id === id);
        if (!person || !(await confirmBox(person.name + ' goes back to "Not yet". Do this only if the claim was recorded by mistake.'))) return;
        button.disabled = true;
        try {
            const res = await fetch(undoUrl(id), { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } });
            const data = await res.json().catch(() => null);
            if (!res.ok) {
                button.disabled = false;
                button.outerHTML = `<span class="pd-meta">${esc((data && data.errors && Object.values(data.errors).flat()[0]) || 'Could not undo.')}</span>`;
                return;
            }
            replace(data.person);
            setCounts(data.counts);
            render();
        } catch (e) {
            button.disabled = false;
        }
    }

    // The undo button disappears once its minutes are up.
    setInterval(() => {
        let changed = false;
        people.forEach((p) => {
            if (p.undo && p._shownAt && Date.now() - p._shownAt > undoMinutes * 60000) { p.undo = false; changed = true; }
            if (p.undo && !p._shownAt) p._shownAt = Date.now();
        });
        if (changed) render();
    }, 30000);

    render();
})();
</script>
@endpush
