@extends('admin.encoder.layout')

@section('title', 'Pensions Held at Office')
@section('page_title', 'Allowance Releases')
@section('page_subtitle', 'Pensions held at the OSCA Office: unclaimed after the follow-up, kept until the senior claims them')

@section('styles')
<style>
    .held-card { background: #fff; border: 1px solid #dfe8df; border-radius: 12px; padding: 18px; margin-bottom: 16px; }
    .held-card h2 { font-size: 1.05rem; font-weight: 800; color: #1f4023; margin: 0; }
    .held-table th { font-size: .74rem; text-transform: uppercase; letter-spacing: .04em; color: #5b6b5d; white-space: nowrap; }
    .held-days { font-size: .78rem; }
    @media (max-width: 767.98px) {
        .held-table thead { display: none; }
        .held-table tr { display: block; border: 1px solid #e5ece5; border-radius: 10px; padding: 10px 12px; margin-bottom: 10px; }
        .held-table td { display: flex; justify-content: space-between; gap: 12px; border: 0; padding: 4px 0; text-align: right; }
        .held-table td::before { content: attr(data-label); font-weight: 700; color: #5b6b5d; text-align: left; }
        .held-table td.held-name { display: block; text-align: left; font-size: 1rem; }
        .held-table td.held-name::before { content: none; }
        .held-table td.held-action { display: block; }
        .held-table td.held-action::before { content: none; }
        .held-table td.held-action .btn { width: 100%; }
    }
</style>
@endsection

@section('content')
    @include('admin.encoder.partials.allowance_tabs', ['active' => 'held'])

    @if($errors->any())
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}</div>
    @endif

    <div class="alert alert-light border small d-flex gap-2">
        <i class="bi bi-info-circle-fill text-success mt-1"></i>
        <div>
            These seniors still did not claim their pension after the follow-up schedule. The pension stays <strong>held at the OSCA Office</strong> until they claim it, on any office day.
            When the senior (or a representative with an authorization letter) comes, check the OSCA ID, release the pension, then press <strong>Record claim</strong>.
            The original "No Show" record is kept.
        </div>
    </div>

    <section class="held-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2><i class="bi bi-safe2 text-success me-2"></i>Held at Office</h2>
            <span class="badge rounded-pill text-bg-warning">{{ number_format($heldCount) }} not yet claimed</span>
        </div>

        <form method="GET" action="{{ route('admin.encoder.pension_held') }}" class="row g-2 align-items-end mb-3">
            <div class="col-md-5">
                <label class="form-label small fw-bold mb-1" for="heldSearch">Search senior</label>
                <input type="search" id="heldSearch" name="search" value="{{ request('search') }}" class="form-control" placeholder="Name or OSCA ID" autocomplete="off">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold mb-1" for="heldBarangay">Barangay</label>
                <select id="heldBarangay" name="barangay" class="form-select" onchange="this.form.submit()">
                    <option value="">All Barangays</option>
                    @foreach($barangays as $barangay)
                        <option value="{{ $barangay->id }}" @selected((string) request('barangay') === (string) $barangay->id)>{{ $barangay->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-fill"><i class="bi bi-search me-1"></i>Search</button>
                @if(request()->hasAny(['search', 'barangay']))
                    <a href="{{ route('admin.encoder.pension_held') }}" class="btn btn-outline-secondary" title="Clear"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle held-table mb-0">
                <thead>
                    <tr>
                        <th>Senior</th>
                        <th>Barangay</th>
                        <th>Release</th>
                        <th class="text-end">Amount</th>
                        <th>Held since</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($held as $row)
                        @php $since = \Illuminate\Support\Carbon::parse($row->held_since); @endphp
                        <tr>
                            <td class="held-name fw-semibold">
                                {{ $row->last_name }}, {{ $row->first_name }}{{ $row->middle_name ? ' ' . mb_substr($row->middle_name, 0, 1) . '.' : '' }}
                                <small class="d-block text-muted fw-normal">OSCA ID {{ $row->osca_id_no ?: '—' }}</small>
                                @if(isset($row->senior_active) && !(int) $row->senior_active)
                                    <span class="badge text-bg-secondary">Archived record: check with the Head first</span>
                                @endif
                            </td>
                            <td data-label="Barangay">{{ $row->barangay_name ?? '—' }}</td>
                            <td data-label="Release">{{ $row->release_title }}@if($row->date_released)<small class="d-block text-muted">{{ \Illuminate\Support\Carbon::parse($row->date_released)->format('M d, Y') }}</small>@endif</td>
                            <td data-label="Amount" class="text-end fw-bold">₱{{ number_format((float) $row->amount, 2) }}</td>
                            <td data-label="Held since">{{ $since->format('M d, Y') }}<small class="d-block text-muted held-days">{{ (int) $since->diffInDays(now()) }} day(s)</small></td>
                            <td class="text-end held-action">
                                <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#heldClaimModal"
                                        data-action="{{ route('admin.encoder.pension_held.claim', $row->allowance_id) }}"
                                        data-name="{{ $row->last_name }}, {{ $row->first_name }}"
                                        data-detail="{{ $row->release_title }} · ₱{{ number_format((float) $row->amount, 2) }}">
                                    <i class="bi bi-check2-circle me-1"></i>Record claim
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-5"><i class="bi bi-safe2 fs-1 d-block mb-2 opacity-50"></i>No pension is held at the office right now.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($held->hasPages())
            <div class="mt-3 d-flex justify-content-end">{{ $held->links() }}</div>
        @endif
    </section>

    <section class="held-card">
        <h2 class="mb-3"><i class="bi bi-clock-history text-success me-2"></i>Recently claimed at the office</h2>
        @if($recentClaims->isEmpty())
            <p class="text-muted small mb-0">No claims recorded at the office yet.</p>
        @else
            <ul class="list-group list-group-flush">
                @foreach($recentClaims as $claim)
                    <li class="list-group-item px-0 d-flex flex-wrap justify-content-between gap-2">
                        <span><strong>{{ $claim->last_name }}, {{ $claim->first_name }}</strong> <small class="text-muted">· {{ $claim->barangay_name ?? '—' }} · {{ $claim->release_title }}</small>
                            @if($claim->representative_name)<small class="d-block text-muted">By representative {{ $claim->representative_name }}</small>@endif
                        </span>
                        <small class="text-muted">₱{{ number_format((float) $claim->amount, 2) }} · {{ \Illuminate\Support\Carbon::parse($claim->claimed_at)->format('M d, Y g:i A') }}</small>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <div class="modal fade" id="heldClaimModal" tabindex="-1" aria-labelledby="heldClaimTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="POST" action="" enctype="multipart/form-data" id="heldClaimForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="heldClaimTitle">Record claim</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-1 fw-bold" data-held-name></p>
                    <p class="text-muted small" data-held-detail></p>
                    <label class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="claimed_by_representative" value="1" id="heldRepToggle">
                        <span class="form-check-label">Claimed by a representative</span>
                    </label>
                    <div id="heldRepFields" hidden>
                        <label class="form-label small fw-bold mb-1" for="heldRepName">Representative name</label>
                        <input type="text" id="heldRepName" name="representative_name" maxlength="255" class="form-control mb-2">
                        @if($hasDetails)
                            <label class="form-label small fw-bold mb-1" for="heldRepRelation">Relationship to the senior</label>
                            <select id="heldRepRelation" name="representative_relation" class="form-select mb-2">
                                <option value="">Choose…</option>
                                @foreach(\App\Http\Controllers\PayoutDayController::relations() as $relation)<option value="{{ $relation }}">{{ $relation }}</option>@endforeach
                            </select>
                            <label class="form-label small fw-bold mb-1" for="heldProof">Signed authorization form + representative's ID</label>
                            <input type="file" id="heldProof" name="proof" accept="image/*,application/pdf" class="form-control">
                        @endif
                    </div>
                    <p class="small text-muted mt-3 mb-0"><i class="bi bi-shield-check me-1"></i>Check the original OSCA ID before releasing. The senior gets a notice that the claim was recorded.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check2-circle me-1"></i>Record claim</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    (function () {
        const modal = document.getElementById('heldClaimModal');
        const form = document.getElementById('heldClaimForm');
        const toggle = document.getElementById('heldRepToggle');
        const fields = document.getElementById('heldRepFields');
        if (!modal || !form) return;
        modal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            form.action = button.dataset.action;
            form.reset();
            fields.hidden = true;
            modal.querySelector('[data-held-name]').textContent = button.dataset.name;
            modal.querySelector('[data-held-detail]').textContent = button.dataset.detail;
        });
        toggle.addEventListener('change', function () { fields.hidden = !toggle.checked; });
        form.addEventListener('submit', function () { form.querySelector('[type=submit]').disabled = true; });
    })();
</script>
@endsection
