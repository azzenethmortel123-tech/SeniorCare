<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masterlist Submissions | Encoder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { margin: 0; }
        .main-workspace { margin-left: 260px; min-height: 100vh; }
        .workspace-banner { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 26px; top: 0; z-index: 1020; }
        @media (max-width: 991.98px) { .main-workspace { margin-left: 0; } }
        @include('admin.encoder.partials.sidebar-styles')
    </style>
</head>
<body class="encoder-module">
@include('admin.encoder.partials.sidebar')
<main class="main-workspace">
    <header class="workspace-banner">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-light d-lg-none border" id="sidebarToggle" type="button" aria-label="Open navigation"><i class="bi bi-list fs-4"></i></button>
            <div>
                <h4 class="fw-bold mb-0">Masterlist Submissions</h4>
                <small class="text-muted">Prepare and submit the Senior Citizen Masterlist to the LGU. Every submission is recorded.</small>
            </div>
        </div>
    </header>

    <div class="dashboard-container">
        @if(session('success'))
            <div class="alert alert-success"><i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}</div>
        @endif

        <section class="osca-stat-grid" aria-label="Submission summary">
            <div class="osca-stat">
                <span class="osca-stat-icon"><i class="bi bi-inboxes-fill"></i></span>
                <span><span class="osca-stat-value d-block">{{ number_format($stats['total']) }}</span><span class="osca-stat-label d-block">Total submissions</span></span>
            </div>
            <div class="osca-stat tone-gold">
                <span class="osca-stat-icon"><i class="bi bi-calendar-check-fill"></i></span>
                <span>
                    <span class="osca-stat-value d-block" style="font-size:1.05rem !important;">{{ $stats['latest']?->submitted_at->format('M d, Y') ?? 'None yet' }}</span>
                    <span class="osca-stat-label d-block">Last submitted</span>
                </span>
            </div>
            <div class="osca-stat tone-green">
                <span class="osca-stat-icon"><i class="bi bi-check2-circle"></i></span>
                <span><span class="osca-stat-value d-block">{{ number_format($stats['acknowledged']) }}</span><span class="osca-stat-label d-block">Acknowledged by LGU</span></span>
            </div>
            <div class="osca-stat tone-red">
                <span class="osca-stat-icon"><i class="bi bi-arrow-counterclockwise"></i></span>
                <span>
                    <span class="osca-stat-value d-block">{{ number_format($stats['returned']) }}</span>
                    <span class="osca-stat-label d-block">Returned for correction</span>
                    @if($stats['returned'] > 0)<span class="osca-stat-hint">Check the LGU remarks</span>@endif
                </span>
            </div>
        </section>

        <section class="osca-panel mb-3">
            <div class="osca-panel-head">
                <div class="osca-panel-title">
                    <span class="osca-panel-icon"><i class="bi bi-send-fill"></i></span>
                    <div>
                        <h2>Submit the Masterlist to the LGU</h2>
                        <p>Creates a new copy of the current masterlist. Earlier submissions are never overwritten.</p>
                    </div>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.encoder.masterlists.store') }}" class="osca-panel-body" id="masterlistForm" data-confirm="Submit this masterlist to the LGU?" data-check-url="{{ route('admin.encoder.masterlists.check') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-lg-5">
                        <label class="form-label fw-semibold small" for="mlTitle">Title</label>
                        <input type="text" id="mlTitle" name="title" class="form-control" maxlength="150" required
                               value="{{ old('title', 'Senior Citizen Masterlist — ' . now()->format('F Y')) }}">
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label fw-semibold small" for="mlScope">Scope</label>
                        <select id="mlScope" name="scope" class="form-select">
                            <option value="approved" @selected(old('scope', 'approved') === 'approved')>Approved only ({{ number_format($previewCounts['approved']) }})</option>
                            <option value="all" @selected(old('scope') === 'all')>All active ({{ number_format($previewCounts['all']) }})</option>
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-4">
                        <label class="form-label fw-semibold small" for="mlBarangay">Barangay</label>
                        <select id="mlBarangay" name="barangay_id" class="form-select">
                            <option value="">All barangays</option>
                            @foreach($barangays as $barangay)
                                <option value="{{ $barangay->id }}" @selected((string) old('barangay_id') === (string) $barangay->id)>{{ $barangay->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold small" for="mlRemarks">Note for the LGU (optional)</label>
                        <textarea id="mlRemarks" name="encoder_remarks" class="form-control" rows="2" maxlength="1000" placeholder="e.g. Updated masterlist for the 4th quarter">{{ old('encoder_remarks') }}</textarea>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold small"><i class="bi bi-clipboard2-check me-1"></i> Data check before submitting</span>
                        <span class="small text-muted" id="mlCheckLoading" hidden><span class="spinner-border spinner-border-sm me-1"></span> Checking…</span>
                    </div>
                    <div id="mlDataCheck">@include('partials.masterlist.data_check', ['dataCheck' => $dataCheck])</div>
                    <label class="form-check mt-2 small" id="mlAcknowledge" @if($dataCheck['errors'] === 0) hidden @endif>
                        <input type="checkbox" class="form-check-input" name="acknowledge_issues" value="1" @checked(old('acknowledge_issues'))>
                        <span class="form-check-label">Submit anyway despite the errors. I understand the LGU may return it.</span>
                    </label>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                    <small class="text-muted"><i class="bi bi-info-circle me-1"></i> Archived and deceased seniors are excluded. The date and time of submission are recorded automatically.</small>
                    <button type="submit" class="btn btn-success"><i class="bi bi-send-check"></i> Submit to LGU</button>
                </div>
            </form>
        </section>

        @include('partials.masterlist.history', [
            'indexRoute' => 'admin.encoder.masterlists',
            'showRoute' => 'admin.encoder.masterlists.show',
            'downloadRoute' => 'admin.encoder.masterlists.download',
        ])
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<style>
    .ml-check { border: 1px solid var(--osca-border); border-left: 4px solid var(--osca-status-approved); border-radius: 12px; background: #fff; }
    .ml-check.is-warning { border-left-color: var(--osca-gold); }
    .ml-check.is-error { border-left-color: var(--osca-status-rejected); }
    .ml-check-head { display: flex; gap: 12px; align-items: center; padding: 12px 14px; }
    .ml-check-icon { display: grid; flex: 0 0 40px; width: 40px; height: 40px; place-items: center; border-radius: 12px; background: #e7f4e9; color: var(--osca-status-approved); font-size: 1.2rem; }
    .ml-check.is-warning .ml-check-icon { background: var(--osca-gold-soft); color: var(--osca-status-pending); }
    .ml-check.is-error .ml-check-icon { background: #fdecea; color: var(--osca-status-rejected); }
    .ml-check-list { border-top: 1px solid #edf2ee; }
    .ml-check-item + .ml-check-item { border-top: 1px solid #f0f4f1; }
    .ml-check-item summary { display: flex; gap: 10px; align-items: center; padding: 9px 14px; cursor: pointer; list-style: none; font-size: .88rem; }
    .ml-check-item summary::-webkit-details-marker { display: none; }
    .ml-check-item[open] summary .bi-chevron-down { transform: rotate(180deg); }
    .ml-check-item ul { columns: 2 260px; margin: 0; padding: 0 14px 10px 40px; font-size: .84rem; }
    .ml-check-item li { break-inside: avoid; padding: 2px 0; }
</style>
<script>
    document.getElementById('sidebarToggle')?.addEventListener('click', () => document.getElementById('sidebarPanel')?.classList.toggle('show'));

    (() => {
        const form = document.getElementById('masterlistForm');
        if (!form) return;
        const panel = document.getElementById('mlDataCheck');
        const loading = document.getElementById('mlCheckLoading');
        const ack = document.getElementById('mlAcknowledge');
        const syncAck = () => {
            const errors = Number(panel.querySelector('[data-errors]')?.dataset.errors || 0);
            ack.hidden = errors === 0;
            if (errors === 0) ack.querySelector('input').checked = false;
            form.dataset.confirm = errors > 0
                ? 'There are still ' + errors + ' data error(s). Submit the masterlist to the LGU anyway?'
                : 'Submit this masterlist to the LGU?';
        };
        let pending;
        const refresh = () => {
            const params = new URLSearchParams({ scope: form.scope.value, barangay_id: form.barangay_id.value });
            pending?.abort();
            pending = new AbortController();
            loading.hidden = false;
            fetch(form.dataset.checkUrl + '?' + params, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: pending.signal })
                .then((response) => response.ok ? response.text() : Promise.reject())
                .then((html) => { panel.innerHTML = html; syncAck(); })
                .catch(() => {})
                .finally(() => { loading.hidden = true; });
        };
        form.scope.addEventListener('change', refresh);
        form.barangay_id.addEventListener('change', refresh);
        syncAck();
    })();
</script>
</body>
</html>
