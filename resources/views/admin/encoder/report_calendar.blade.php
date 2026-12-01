<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports to Submit | Encoder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { margin: 0; }
        .main-workspace { margin-left: 260px; min-height: 100vh; }
        .workspace-banner { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 26px; top: 0; z-index: 1020; }
        .rc-state { display: inline-block; padding: 3px 8px; border-radius: 3px; font-size: .75rem; font-weight: 700; white-space: nowrap; }
        .rc-state.is-done { border: 1px solid #b9d8bd; background: #eef7ef; color: #225026; }
        .rc-state.is-soon { border: 1px solid #e7d48f; background: #fdf8e6; color: #7a5c00; }
        .rc-state.is-open { border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; }
        .rc-late { display: block; margin-top: 4px; color: #a12626; font-size: .76rem; font-weight: 700; white-space: nowrap; }
        .rc-sub { display: block; color: #64748b; font-size: .78rem; }
        /* Buttons stack in one tidy column; the shared admin CSS squeezes buttons in tables, hence !important. */
        .rc-actions { width: 1%; }
        .rc-actions-inner { display: flex; flex-direction: column; gap: 6px; align-items: stretch; min-width: 150px; }
        .rc-actions-inner form { display: flex; margin: 0; }
        .rc-actions .btn { display: inline-flex !important; gap: 6px; align-items: center; justify-content: center; width: 100% !important; min-width: 0 !important; height: auto !important; padding: 6px 12px !important; font-size: .8rem !important; line-height: 1.2; white-space: nowrap; }
        .rc-dialog { width: min(460px, calc(100vw - 24px)); padding: 0; border: 0; border-radius: 8px; box-shadow: 0 18px 50px rgba(13, 36, 15, .3); }
        .rc-dialog::backdrop { background: rgba(13, 36, 15, .55); }
        .rc-dialog form { padding: 18px 20px; }
        .rc-dialog h2 { margin: 0 0 4px; color: #225026; font-size: 1.05rem; font-weight: 700; }
        .rc-dialog .rc-foot { display: flex; gap: 8px; justify-content: flex-end; margin-top: 14px; }
        @media (max-width: 991.98px) { .main-workspace { margin-left: 0; } }
        @media (max-width: 767px) {
            .workspace-banner { padding: 12px 16px; }
            .rc-stack thead { display: none; }
            .rc-stack, .rc-stack tbody, .rc-stack tr, .rc-stack td { display: block; width: 100%; }
            .rc-stack tr { margin-bottom: 10px; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff; }
            .rc-stack td { padding: 4px 0 !important; border: 0 !important; }
            .rc-stack td[data-label]::before { content: attr(data-label); display: block; color: #64748b; font-size: .72rem; font-weight: 700; text-transform: uppercase; }
            .rc-actions { width: 100%; padding-top: 8px !important; }
            .rc-actions-inner { flex-direction: row; flex-wrap: wrap; min-width: 0; }
            .rc-actions-inner > * { flex: 1 1 140px; }
        }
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
                <h4 class="fw-bold mb-0">Reports to Submit</h4>
                <small class="text-muted">Monthly, quarterly and yearly reports of the office, where they go, and a record of each one submitted.</small>
            </div>
        </div>
    </header>

    <div class="dashboard-container">
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        @unless($ready)
            <div class="alert alert-warning"><i class="bi bi-database-exclamation me-1"></i> The report records table is not in the database yet. Run its SQL in phpMyAdmin to record submissions.</div>
        @endunless

        <section class="osca-panel">
            <div class="table-responsive">
                <table class="table align-middle mb-0 rc-stack">
                    <thead>
                        <tr>
                            <th>Report</th>
                            <th>Submit to</th>
                            <th>Period</th>
                            <th>Status</th>
                            <th><span class="visually-hidden">Action</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            <tr>
                                <td data-label="Report"><strong>{{ $row->label }}</strong><span class="rc-sub">{{ ucfirst($row->frequency) }}</span></td>
                                <td data-label="Submit to">{{ $row->submit_to }}</td>
                                <td data-label="Period" class="text-nowrap">{{ $row->period }}<span class="rc-sub">Due {{ $row->due->format('M d, Y') }}</span></td>
                                <td data-label="Status">
                                    @if($row->submission && ($row->to_lgu ?? false))
                                        <span class="rc-state is-done"><i class="bi bi-send-check"></i> Sent {{ \Carbon\Carbon::parse($row->submission->submitted_on)->format('M d') }}</span>
                                        <span class="rc-sub">{{ !empty($row->submission->received_at) ? 'Received by the LGU ' . \Carbon\Carbon::parse($row->submission->received_at)->format('M d') : 'Waiting for the LGU to receive it' }}</span>
                                    @elseif($row->submission)
                                        <span class="rc-state is-done"><i class="bi bi-check2"></i> Submitted {{ \Carbon\Carbon::parse($row->submission->submitted_on)->format('M d') }}</span>
                                    @elseif($row->due_soon)
                                        <span class="rc-state is-soon">Due soon</span>
                                    @else
                                        <span class="rc-state is-open">Not yet</span>
                                    @endif
                                    @if($ready && $row->previous_missing)
                                        <span class="rc-late"><i class="bi bi-exclamation-triangle-fill"></i> {{ $row->previous_period }} not recorded</span>
                                    @endif
                                </td>
                                <td class="rc-actions"><div class="rc-actions-inner">
                                    @if($row->source === 'incentive_list')
                                        <a href="{{ route('admin.encoder.report_calendar.incentive_list', ['program' => 'provincial', 'period' => $row->period]) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> Print list</a>
                                    @elseif($row->source === 'masterlist')
                                        <a href="{{ route('admin.encoder.masterlists') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-table"></i> Masterlist</a>
                                    @endif
                                    @if($ready && !$row->submission)
                                        <button type="button" class="btn btn-sm btn-success" data-rc-open data-key="{{ $row->key }}" data-period="{{ $row->period }}" data-label="{{ $row->label }}" data-to-lgu="{{ ($row->to_lgu ?? false) ? 1 : 0 }}">@if($row->to_lgu ?? false)<i class="bi bi-send"></i> Send to LGU @else<i class="bi bi-check2-circle"></i> Mark submitted @endif</button>
                                    @endif
                                    @if($ready && $row->previous_missing)
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-rc-open data-key="{{ $row->key }}" data-period="{{ $row->previous_period }}" data-label="{{ $row->label }}" data-to-lgu="{{ ($row->to_lgu ?? false) ? 1 : 0 }}"><i class="bi bi-clock-history"></i> Record {{ $row->previous_period }}</button>
                                    @endif
                                </div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="small text-muted mt-2 mb-0">The Provincial list comes from the incentives the Head endorsed this quarter. The masterlist can be sent to the LGU any time, monthly or yearly.</p>
        </section>

        @if($history->isNotEmpty())
            <section class="osca-panel mt-3">
                <h2 class="h6 fw-bold mb-2">Submitted</h2>
                <div class="table-responsive">
                    <table class="table align-middle mb-0 rc-stack">
                        <thead><tr><th>Report</th><th>Period</th><th>Submitted</th><th>Notes</th><th><span class="visually-hidden">Action</span></th></tr></thead>
                        <tbody>
                            @foreach($history as $item)
                                <tr>
                                    <td data-label="Report">{{ \App\Services\ReportCalendar::REPORTS[$item->report_key]['label'] ?? $item->report_key }}</td>
                                    <td data-label="Period">{{ $item->period }}</td>
                                    <td data-label="Submitted">{{ \Carbon\Carbon::parse($item->submitted_on)->format('M d, Y') }}<span class="rc-sub">{{ $item->submitted_by_name }}@if(!empty($item->received_at)) · Received by the LGU {{ \Carbon\Carbon::parse($item->received_at)->format('M d') }}@endif</span></td>
                                    <td data-label="Notes">{{ $item->notes ?: '—' }}</td>
                                    <td class="rc-actions"><div class="rc-actions-inner">
                                        @if($item->file_path)
                                            <a href="{{ route('admin.encoder.report_calendar.download', $item->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-paperclip"></i> Copy</a>
                                        @endif
                                        @if(empty($item->received_at))
                                        <form method="POST" action="{{ route('admin.encoder.report_calendar.destroy', $item->id) }}" data-confirm="Remove this record? Do this only if it was recorded by mistake." data-confirm-ok="Remove" data-confirm-tone="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Remove</button>
                                        </form>
                                        @endif
                                    </div></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</main>

<dialog class="rc-dialog" id="rcDialog" aria-labelledby="rcDialogTitle">
    <form method="POST" action="{{ route('admin.encoder.report_calendar.store') }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="report_key" data-rc-key>
        <input type="hidden" name="period" data-rc-period>
        <h2 id="rcDialogTitle" data-rc-title>Mark as submitted</h2>
        <p class="small text-muted" data-rc-label></p>
        <label class="form-label small fw-bold" for="rcDate">Date submitted</label>
        <input type="date" id="rcDate" name="submitted_on" class="form-control mb-2" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
        <label class="form-label small fw-bold" for="rcNotes">Notes (optional)</label>
        <textarea id="rcNotes" name="notes" class="form-control mb-2" rows="2" maxlength="1000" placeholder="e.g. Received by Ms. Reyes, Budget Office"></textarea>
        <label class="form-label small fw-bold" for="rcCopy" data-rc-file-label>Received copy (optional)</label>
        <input type="file" id="rcCopy" name="received_copy" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
        <div class="rc-foot">
            <button type="button" class="btn btn-outline-secondary" data-rc-close>Cancel</button>
            <button type="submit" class="btn btn-success">Save</button>
        </div>
    </form>
</dialog>
<script>
    (() => {
        const dialog = document.getElementById('rcDialog');
        document.querySelectorAll('[data-rc-open]').forEach((button) => button.addEventListener('click', () => {
            dialog.querySelector('[data-rc-key]').value = button.dataset.key;
            dialog.querySelector('[data-rc-period]').value = button.dataset.period;
            dialog.querySelector('[data-rc-label]').textContent = button.dataset.label + ' · ' + button.dataset.period;
            // Reports for the LGU are sent through the system, so the file is the report itself.
            const toLgu = button.dataset.toLgu === '1';
            dialog.querySelector('[data-rc-title]').textContent = toLgu ? 'Send to the LGU' : 'Mark as submitted';
            dialog.querySelector('[data-rc-file-label]').textContent = toLgu ? 'Report file (required)' : 'Received copy (optional)';
            dialog.querySelector('#rcCopy').required = toLgu;
            dialog.showModal();
        }));
        dialog.querySelector('[data-rc-close]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
    })();
</script>
</body>
</html>
