@extends('layouts.barangay')

@section('title', 'Pensions & Allowances')
@section('page_title', 'Pensions & Allowances')
@section('page_subtitle', 'Releases and claims of your barangay')

@section('content')
@include('barangay.partials.pension_tabs', ['active' => 'releases'])
<div class="content-card mb-4">
    <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h6 class="fw-bold mb-1"><i class="bi bi-people-fill text-success me-2"></i>Social Pension Beneficiaries</h6>
            <small class="text-muted">Read-only recipient list from the pension roster for {{ $barangayName }}, automatically sorted by surname.</small>
        </div>
        @if($activePensionRoster['batch'])
            <span class="badge bg-success">Active roster · {{ number_format($activePensionRoster['seniors']->count()) }} recipients</span>
        @endif
    </div>
    @if($activePensionRoster['batch'])
        <div class="p-3 border-bottom small text-muted">
            Source: {{ $activePensionRoster['batch']->file_name }} · Updated {{ \Illuminate\Support\Carbon::parse($activePensionRoster['batch']->updated_at)->format('M j, Y g:i A') }}
        </div>
        <div class="table-responsive">
            <table class="table custom-table align-middle mb-0">
                <thead><tr><th>No.</th><th>OSCA ID</th><th>Beneficiary Name</th><th>Barangay</th></tr></thead>
                <tbody>
                    @forelse($activePensionRoster['seniors'] as $index => $senior)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $senior->osca_id_no ?: '—' }}</td>
                            <td>{{ $senior->last_name }}, {{ $senior->first_name }} {{ $senior->middle_name }}</td>
                            <td>{{ $senior->barangay_name ?? 'Unassigned' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">No active Social Pension beneficiaries in this barangay.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <div class="p-3 text-muted">No active Social Pension roster yet. Waiting for the Encoder's upload and the OSCA Head's approval.</div>
    @endif
</div>

<div class="content-card">
    <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div><h6 class="fw-bold mb-1"><i class="bi bi-cash-stack text-success me-2"></i>Payouts to Give</h6><small class="text-muted">Pension, allowance and incentive payouts for {{ $barangayName }} or all barangays</small></div>
        <form method="GET" class="d-flex gap-2">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search release title">
            <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-search"></i></button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table custom-table align-middle mb-0">
            <thead><tr><th>ID</th><th>Release Title</th><th>Coverage (Barangay)</th><th>Date Released</th><th class="text-center">Eligible</th><th class="text-center">Claimed</th><th class="text-center">Action</th></tr></thead>
            <tbody>
                @forelse($releases as $release)
                    <tr>
                        <td><span class="fw-bold text-secondary">#{{ $release->id }}</span></td>
                        <td class="fw-semibold">
                            {{ $release->title }}
                            <small class="d-block text-muted">{{ \App\Services\IncentivePayouts::typeLabel($release->release_type ?? null) }} · {{ config('portal_content.allowance_funding_levels.' . ($release->funding_level ?? ''), 'Not recorded') }}{{ $release->funding_agency ? ' — ' . $release->funding_agency : '' }}</small>
                        </td>
                        <td>{{ $release->barangay_name ?? 'All' }}</td>
                        <td>{{ $release->date_released ? \Carbon\Carbon::parse($release->date_released)->format('M d, Y') : '—' }}</td>
                        <td class="text-center">{{ $release->eligible_count ?? 0 }}</td>
                        <td class="text-center">{{ $release->claimed_count ?? 0 }}</td>
                        <td class="text-center">
                            <a href="{{ route('barangay.allowances', array_merge(request()->except(['page', 'release_id']), ['release_id' => $release->id])) }}" class="btn btn-outline-success btn-sm">
                                <i class="bi bi-people"></i> View beneficiaries
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-5">No payouts found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $releases->links() }}</div>
</div>

@if($selectedRelease)
    <div class="content-card mt-4">
        <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="fw-bold mb-1">{{ $selectedRelease->title }} — Beneficiary List</h6>
                <small class="text-muted">
                    {{ \App\Services\IncentivePayouts::typeLabel($selectedRelease->release_type ?? null) }} ·
                    {{ config('portal_content.allowance_funding_levels.' . ($selectedRelease->funding_level ?? ''), 'Not recorded') }}{{ $selectedRelease->funding_agency ? ' — ' . $selectedRelease->funding_agency : '' }} ·
                    Budget ₱{{ number_format((float) ($selectedRelease->total_budget ?? 0), 2) }} ·
                    {{ $selectedRelease->barangay_name ?? 'All Barangays' }} ·
                    {{ $selectedRelease->date_released ? \Carbon\Carbon::parse($selectedRelease->date_released)->format('M d, Y') : 'Date not recorded' }} ·
                    Automatically sorted by Barangay and beneficiary surname
                </small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('barangay.allowances.payout_day', $selectedRelease->id) }}" class="btn btn-sm btn-success"><i class="bi bi-cash-coin me-1"></i>Payout day</a>
                @if(in_array($selectedRelease->approval_status ?? null, [null, '', 'approved'], true))
                    <a href="{{ route('barangay.allowances.payout_list', ['releaseId' => $selectedRelease->id, 'type' => 'posting']) }}" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener"><i class="bi bi-pin-angle me-1"></i>List to post</a>
                    <a href="{{ route('barangay.allowances.payout_list', ['releaseId' => $selectedRelease->id, 'type' => 'checklist']) }}" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener"><i class="bi bi-card-checklist me-1"></i>Payout checklist</a>
                @endif
                <a href="{{ route('barangay.allowances', request()->except(['page', 'release_id'])) }}" class="btn btn-sm btn-outline-secondary">Close list</a>
            </div>
        </div>
        @unless($claimWindowOpen)
            <div class="alert alert-info mx-3 mt-3 mb-0">
                Claim marking opens on {{ \Carbon\Carbon::parse($selectedRelease->date_released)->format('M j, Y') }}.
                This list is read-only until the release date.
            </div>
        @endunless
        @if($claimWindowOpen)
            <div class="px-3 pt-3">
                @include('partials.bulk_actions', [
                    'formId' => 'bulkClaimForm',
                    'action' => route('barangay.allowances.bulk_claim'),
                    'noun' => 'beneficiary',
                    'hint' => 'For seniors who claimed in person. Update representative claims one by one.',
                    'actions' => [
                        ['name' => 'mark', 'value' => 'claimed', 'label' => 'Mark as Claimed', 'icon' => 'bi-check2-all', 'class' => 'btn-success', 'confirm' => 'Mark all selected beneficiaries as Claimed (in person).', 'tone' => 'success'],
                    ],
                ])
            </div>
        @endif
        <div class="table-responsive">
            <table class="table custom-table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:36px;">@if($claimWindowOpen)<input type="checkbox" class="form-check-input" data-bulk-all="bulkClaimForm" aria-label="Select all unclaimed">@endif</th>
                        <th>No.</th>
                        <th>OSCA ID</th>
                        <th>Beneficiary Name</th>
                        <th>Barangay</th>
                        <th class="text-end">Amount</th>
                        <th>Status</th>
                        <th>Date Claimed</th>
                        <th>Representative</th>
                        <th>Update Claim</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($beneficiaries as $index => $beneficiary)
                        <tr>
                            <td>
                                @if($claimWindowOpen && $beneficiary->status === 'Not Yet Claimed')
                                    <input type="checkbox" class="form-check-input osca-bulk-check" name="ids[]" value="{{ $beneficiary->id }}" form="bulkClaimForm" aria-label="Select: {{ $beneficiary->last_name }}, {{ $beneficiary->first_name }}">
                                @endif
                            </td>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $beneficiary->osca_id_no ?: '—' }}</td>
                            <td>{{ $beneficiary->last_name }}, {{ $beneficiary->first_name }} {{ $beneficiary->middle_name }}</td>
                            <td>{{ $beneficiary->beneficiary_barangay ?? '—' }}</td>
                            <td class="text-end">₱{{ number_format((float) $beneficiary->amount, 2) }}</td>
                            <td>{{ $beneficiary->status }}</td>
                            <td>{{ $beneficiary->claimed_at ? \Carbon\Carbon::parse($beneficiary->claimed_at)->format('M d, Y') : '—' }}</td>
                            <td>{{ $beneficiary->representative_name ?: '—' }}</td>
                            <td>
                                @if(!$claimWindowOpen)
                                    <span class="text-muted small">Not open yet</span>
                                @else
                                <form method="POST" action="{{ route('barangay.allowances.claim_status', $beneficiary->id) }}" class="allowance-claim-update-form">
                                    @csrf
                                    <select name="status" class="form-select form-select-sm mb-2 claim-status-select" aria-label="Claim status for {{ $beneficiary->last_name }}, {{ $beneficiary->first_name }}">
                                        <option value="Not Yet Claimed" @selected($beneficiary->status !== 'Claimed')>Not Yet Claimed</option>
                                        <option value="Claimed" @selected($beneficiary->status === 'Claimed')>Claimed</option>
                                    </select>
                                    <label class="form-check small mb-1">
                                        <input class="form-check-input representative-claim-toggle" type="checkbox" name="claimed_by_representative" value="1" @checked($beneficiary->representative_name)>
                                        <span class="form-check-label">Claimed by representative</span>
                                    </label>
                                    <input type="text" name="representative_name" class="form-control form-control-sm representative-claim-name mb-2"
                                           value="{{ $beneficiary->representative_name }}" maxlength="255" placeholder="Representative name" list="saved-reps-{{ $beneficiary->senior_id }}" autocomplete="off" @disabled(!$beneficiary->representative_name)>
                                    <button type="submit" class="btn btn-sm btn-outline-success">Save status</button>
                                </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted py-4">No beneficiary records for this barangay in this release.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @include('partials.saved_reps_datalist', ['rows' => $beneficiaries ?? null])
        </div>
    </div>

    <script>
        document.querySelectorAll('.allowance-claim-update-form').forEach((form) => {
            const claimStatus = form.querySelector('.claim-status-select');
            const representativeToggle = form.querySelector('.representative-claim-toggle');
            const representativeName = form.querySelector('.representative-claim-name');

            const syncRepresentativeField = () => {
                const canUseRepresentative = claimStatus.value === 'Claimed';
                representativeToggle.disabled = !canUseRepresentative;
                if (!canUseRepresentative) representativeToggle.checked = false;
                representativeName.disabled = !representativeToggle.checked;
                representativeName.required = representativeToggle.checked;
            };

            claimStatus.addEventListener('change', syncRepresentativeField);
            representativeToggle.addEventListener('change', syncRepresentativeField);
            syncRepresentativeField();
        });
    </script>
    @endif
    @endsection
