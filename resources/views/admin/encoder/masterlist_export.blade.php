@extends('admin.encoder.layout')

@section('title', 'Masterlist Export')
@section('page_title', 'Masterlist Export')
@section('page_subtitle', 'Check the senior records, then download the masterlist to print or keep.')

@section('content')
        <section class="osca-panel mb-3">
            <div class="osca-panel-head">
                <div class="osca-panel-title">
                    <span class="osca-panel-icon"><i class="bi bi-file-earmark-spreadsheet-fill"></i></span>
                    <div>
                        <h2>Check and download the Masterlist</h2>
                        <p>Check the records for missing or wrong data, then download the masterlist as a CSV (opens in Excel) to print or keep.</p>
                    </div>
                </div>
            </div>
            <form method="GET" action="{{ route('admin.encoder.masterlist_export.download') }}" class="osca-panel-body" id="masterlistForm" data-check-url="{{ route('admin.encoder.masterlist_export.check') }}" data-no-loader>
                <div class="row g-3">
                    <div class="col-sm-6 col-lg-5">
                        <label class="form-label fw-semibold small" for="mlScope">Scope</label>
                        <select id="mlScope" name="scope" class="form-select">
                            <option value="approved" @selected(old('scope', 'approved') === 'approved')>Approved only ({{ number_format($previewCounts['approved']) }})</option>
                            <option value="all" @selected(old('scope') === 'all')>All active ({{ number_format($previewCounts['all']) }})</option>
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-7">
                        <label class="form-label fw-semibold small" for="mlBarangay">Barangay</label>
                        <select id="mlBarangay" name="barangay_id" class="form-select">
                            <option value="">All barangays</option>
                            @foreach($barangays as $barangay)
                                <option value="{{ $barangay->id }}" @selected((string) old('barangay_id') === (string) $barangay->id)>{{ $barangay->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold small"><i class="bi bi-clipboard2-check me-1"></i> Data check</span>
                        <span class="small text-muted" id="mlCheckLoading" hidden><span class="spinner-border spinner-border-sm me-1"></span> Checking…</span>
                    </div>
                    <div id="mlDataCheck">@include('partials.masterlist.data_check', ['dataCheck' => $dataCheck])</div>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                    <small class="text-muted"><i class="bi bi-info-circle me-1"></i> Archived and deceased seniors are excluded. The download is recorded in the activity log.</small>
                    <button type="submit" class="btn btn-success"><i class="bi bi-download"></i> Download CSV</button>
                </div>
            </form>
        </section>

@endsection

@section('scripts')
<script>
    (() => {
        const form = document.getElementById('masterlistForm');
        if (!form) return;
        const panel = document.getElementById('mlDataCheck');
        const loading = document.getElementById('mlCheckLoading');
        let pending;
        const refresh = () => {
            const params = new URLSearchParams({ scope: form.scope.value, barangay_id: form.barangay_id.value });
            pending?.abort();
            pending = new AbortController();
            loading.hidden = false;
            fetch(form.dataset.checkUrl + '?' + params, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: pending.signal })
                .then((response) => response.ok ? response.text() : Promise.reject())
                .then((html) => { panel.innerHTML = html; })
                .catch(() => {})
                .finally(() => { loading.hidden = true; });
        };
        form.scope.addEventListener('change', refresh);
        form.barangay_id.addEventListener('change', refresh);
    })();
</script>
@endsection
