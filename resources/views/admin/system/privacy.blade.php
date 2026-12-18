@extends('layouts.system_admin')

@section('title', 'Data Privacy')
@section('page_title', 'Data Privacy')
@section('page_subtitle', 'Remove a senior\'s personal data upon request (RA 10173)')

@section('content')
@unless($ready)
    <div class="alert alert-warning">Run the latest database migrations to use this page.</div>
@else
<section class="osca-panel">
    <div class="osca-panel-head">
        <div class="osca-panel-title">
            <span class="osca-panel-icon"><i class="bi bi-incognito"></i></span>
            <div>
                <h2>Remove personal data upon request</h2>
                <p>Under the Data Privacy Act of 2012 (RA 10173), a senior may ask OSCA to remove their personal data.</p>
            </div>
        </div>
    </div>
    <div class="osca-panel-body">
        <div class="dp-grid mb-3">
            <div class="dp-box dp-remove">
                <strong><i class="bi bi-eraser me-1"></i> Removed</strong>
                <span>Name, birthplace, contacts, address, OSCA ID and other ID numbers, photos and uploaded documents, health notes and emergency contacts. The account can no longer sign in.</span>
            </div>
            <div class="dp-box dp-keep">
                <strong><i class="bi bi-bar-chart me-1"></i> Kept (no longer tells who it is)</strong>
                <span>Record number, barangay, sex, age and birth year, status, illnesses, pension and service history, so the counts and past reports still add up.</span>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.system.privacy') }}" class="d-flex flex-wrap gap-2 mb-3" role="search">
            <input type="search" name="q" value="{{ $search }}" class="form-control" style="max-width:420px" placeholder="Search name, OSCA ID or record #" aria-label="Search senior" minlength="2" required>
            <button type="submit" class="btn btn-success"><i class="bi bi-search me-1"></i> Search</button>
        </form>

        @if($search !== '')
            <div class="d-grid gap-2">
                @forelse($results as $senior)
                    <article class="dp-row">
                        <div class="flex-grow-1" style="min-width:200px;">
                            <strong>{{ $senior->last_name }}, {{ $senior->first_name }} {{ $senior->middle_name }}</strong>
                            <div class="small text-muted">
                                Record #{{ $senior->id }} · {{ $senior->barangay_name ?? 'No barangay' }}
                                @if($senior->osca_id_no) · OSCA ID {{ $senior->osca_id_no }} @endif
                                @if($senior->birthdate) · Born {{ \Carbon\Carbon::parse($senior->birthdate)->format('M j, Y') }} @endif
                                · {{ $senior->status }}{{ $senior->active ? '' : ' (archived)' }}
                            </div>
                        </div>
                        @if($senior->removed)
                            <span class="badge rounded-pill text-bg-secondary"><i class="bi bi-check2 me-1"></i>Data removed</span>
                        @else
                            <button type="button" class="btn btn-sm btn-outline-danger" data-dp-open
                                    data-id="{{ $senior->id }}"
                                    data-name="{{ $senior->last_name }}, {{ $senior->first_name }}"
                                    data-action="{{ route('admin.system.privacy.remove', $senior->id) }}">
                                <i class="bi bi-eraser me-1"></i> Remove personal data
                            </button>
                        @endif
                    </article>
                @empty
                    <p class="text-muted mb-0">No senior matches "{{ $search }}".</p>
                @endforelse
            </div>
        @endif
    </div>
</section>

<section class="osca-panel mt-4">
    <div class="osca-panel-head">
        <div class="osca-panel-title">
            <span class="osca-panel-icon"><i class="bi bi-journal-text"></i></span>
            <div>
                <h2>Removal log</h2>
                <p>Every removal, who did it and why. The removed data itself is not kept here.</p>
            </div>
        </div>
    </div>
    <div class="osca-panel-body">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Date</th><th>Record</th><th>Barangay</th><th>Reason</th><th>What was removed</th><th>Done by</th></tr></thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="text-nowrap">{{ \Carbon\Carbon::parse($log->created_at)->format('M j, Y g:i A') }}</td>
                            <td class="text-nowrap">#{{ $log->senior_id }}</td>
                            <td>{{ $log->barangay_name ?? '—' }}</td>
                            <td>{{ $log->reason }}@if($log->request_reference)<div class="small text-muted">Ref: {{ $log->request_reference }}</div>@endif</td>
                            <td class="small">{{ $log->removed_summary }}</td>
                            <td>{{ $log->removed_by_name }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">No personal data has been removed yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs && $logs->hasPages())<div class="mt-3">{{ $logs->links() }}</div>@endif
    </div>
</section>

<dialog class="dp-dialog" id="dpDialog" aria-labelledby="dpTitle">
    <form method="POST" action="" id="dpForm">
        @csrf
        <div class="dp-dialog-head">
            <h2 id="dpTitle"><i class="bi bi-exclamation-triangle-fill text-danger me-1"></i> Remove personal data?</h2>
            <button type="button" class="btn-close" data-dp-close aria-label="Close"></button>
        </div>
        <div class="dp-dialog-body">
            <p class="mb-2">You are removing the personal data of <strong data-dp-name></strong> (record #<span data-dp-id></span>). <strong>This cannot be undone.</strong></p>
            <label class="form-label fw-semibold" for="dpReason">Reason / request details</label>
            <textarea id="dpReason" name="reason" class="form-control mb-2" rows="3" required minlength="5" maxlength="1000" placeholder="e.g. Written request of the senior received on Dec 18, 2026">{{ old('reason') }}</textarea>
            <label class="form-label fw-semibold" for="dpRef">Request reference <span class="text-muted fw-normal">(optional)</span></label>
            <input id="dpRef" name="request_reference" class="form-control mb-2" maxlength="120" value="{{ old('request_reference') }}" placeholder="Letter or ticket number">
            <label class="form-label fw-semibold" for="dpConfirm">Type <code>REMOVE</code> to confirm</label>
            <input id="dpConfirm" name="confirm" class="form-control" required autocomplete="off" pattern="REMOVE">
        </div>
        <div class="dp-dialog-foot">
            <button type="button" class="btn btn-outline-secondary" data-dp-close>Cancel</button>
            <button type="submit" class="btn btn-danger" id="dpSubmit" disabled><i class="bi bi-eraser me-1"></i> Remove personal data</button>
        </div>
    </form>
</dialog>
@endunless

<style>
    .dp-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(280px, 100%), 1fr)); gap: 12px; }
    .dp-box { border-radius: 10px; padding: 12px 14px; font-size: .9rem; }
    .dp-box strong { display: block; margin-bottom: 4px; }
    .dp-remove { background: #fdf1f0; border: 1px solid #f2caca; color: #6b2620; }
    .dp-keep { background: #eef6f1; border: 1px solid #cfe3d7; color: #1d4a36; }
    .dp-row { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; border: 1px solid var(--os-beige, #e3ddcc); border-radius: 10px; padding: 10px 14px; background: #fff; }
    .dp-dialog { width: min(520px, calc(100vw - 24px)); border: 0; border-radius: 14px; padding: 0; box-shadow: 0 20px 50px rgba(0,0,0,.25); }
    .dp-dialog::backdrop { background: rgba(20, 30, 25, .55); }
    .dp-dialog-head { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 16px 18px; border-bottom: 1px solid #eee; }
    .dp-dialog-head h2 { margin: 0; font-size: 1.1rem; }
    .dp-dialog-body { padding: 16px 18px; }
    .dp-dialog-foot { display: flex; justify-content: flex-end; gap: 8px; padding: 0 18px 18px; }
</style>
<script>
    (() => {
        const dialog = document.getElementById('dpDialog');
        if (!dialog) return;
        const form = document.getElementById('dpForm');
        const confirmInput = document.getElementById('dpConfirm');
        const submit = document.getElementById('dpSubmit');
        const sync = () => { submit.disabled = confirmInput.value !== 'REMOVE'; };
        confirmInput.addEventListener('input', sync);
        document.querySelectorAll('[data-dp-open]').forEach((button) => button.addEventListener('click', () => {
            form.action = button.dataset.action;
            dialog.querySelector('[data-dp-name]').textContent = button.dataset.name;
            dialog.querySelector('[data-dp-id]').textContent = button.dataset.id;
            confirmInput.value = '';
            sync();
            dialog.showModal();
        }));
        dialog.querySelectorAll('[data-dp-close]').forEach((button) => button.addEventListener('click', () => dialog.close()));
        dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
    })();
</script>
@endsection
