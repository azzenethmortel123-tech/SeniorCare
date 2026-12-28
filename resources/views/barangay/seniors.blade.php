@extends('layouts.barangay')
@section('title', 'Seniors')
@section('page_title', 'Seniors Masterlist')
@section('page_subtitle', 'Registered senior citizens of Barangay ' . $barangayName)

@push('styles')
<style>
    .sitio-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 0; padding: 12px 16px; border-bottom: 1px solid var(--card-border); }
    .sitio-tab {
        padding: 8px 12px; border-radius: 4px; font-size: .8rem; font-weight: 600;
        background: #fff; border: 1px solid var(--card-border); color: var(--os-text-soft, #475569); text-decoration: none;
    }
    .sitio-tab:hover { background: var(--os-forest-soft, #edf5ee); color: var(--primary); }
    .sitio-tab.active { background: var(--os-forest-2, #225026); color: #fff; border-color: var(--os-forest-2, #225026); }
    .badge-deceased { background: var(--os-danger-soft, #fee2e2); color: var(--os-danger, #b91c1c); }
    .badge-transferred { background: var(--os-warning-soft, #fef3c7); color: var(--os-warning-ink, #92400e); }
    .table thead th { background: #eef2ff; color: var(--primary); font-size: .78rem; text-transform: uppercase; font-weight: 700; }
    .masterlist-header { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 16px; }
    .masterlist-header h1 { font-size: 1.35rem; margin: 0 0 3px; }.masterlist-header p { margin: 0; color: var(--text-muted); font-size: .8rem; }
    .masterlist-actions { display: flex; gap: 8px; flex-wrap: wrap; }.masterlist-actions .btn { white-space: nowrap; }
    .masterlist-stats { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    .masterlist-stat { background:#fff; border:1px solid var(--card-border); border-left:4px solid var(--primary); border-radius:4px; padding:14px 16px; min-height:78px; }.masterlist-stat.interview { border-left-color:#1683d8; }.masterlist-stat.rejected { border-left-color:var(--os-danger, #dc2626); }.masterlist-stat.approved { border-left-color:var(--os-success, #16a34a); }.masterlist-stat .label { color:var(--text-muted); font-size:.78rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; }.masterlist-stat .value { color:var(--text-dark); font-size:1.55rem; font-weight:700; line-height:1; margin-top:7px; }
    .masterlist-card { background:#fff; border:1px solid var(--card-border); border-radius:4px; overflow:hidden; }.masterlist-card-head { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:14px 16px; border-bottom:1px solid var(--card-border); }.masterlist-card-head h6 { margin:0; font-weight:700; }.masterlist-card-head p { margin:3px 0 0; color:var(--text-muted); font-size:.78rem; }.masterlist-total { color:var(--text-muted); font-size:.8rem; white-space:nowrap; }.masterlist-legend { display:flex; flex-wrap:wrap; gap:14px; padding:10px 16px; border-bottom:1px solid var(--card-border); color:var(--text-muted); font-size:.75rem; }.masterlist-legend span { display:inline-flex; align-items:center; gap:5px; }.legend-dot { width:9px; height:9px; border-radius:50%; display:inline-block; }.legend-dot.red { background:var(--os-danger, #ef4444); }.legend-dot.yellow { background:var(--os-amber, #f4c430); }.legend-dot.green { background:var(--os-forest-2, #225026); }.legend-dot.gray { background:var(--os-text-3, #94a3b8); }
    .selection-toolbar { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:10px 16px; border-bottom:1px solid var(--card-border); background:var(--os-ivory-2, #fbfcfb); }
    .masterlist-filters { display:flex; align-items:center; gap:8px; padding:12px 16px; border-bottom:1px solid var(--card-border); background:var(--os-ivory-2, #fbfcfb); }.masterlist-filters .search-wrap { position:relative; flex:1; }.masterlist-filters .search-wrap i { position:absolute; top:9px; left:11px; color:var(--text-muted); }.masterlist-filters input { padding-left:32px; }.masterlist-filters select { width:170px; }.masterlist-filters .btn { white-space:nowrap; }
    @media (max-width: 1199.98px) { .masterlist-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 767.98px) { .masterlist-header { align-items:flex-start; flex-direction:column; }.masterlist-stats { grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; }.masterlist-card-head { align-items:flex-start; flex-direction:column; }.masterlist-total { align-self:flex-start; }.masterlist-filters { align-items:stretch; flex-direction:column; }.masterlist-filters select { width:100%; } }
</style>
@endpush

@section('page_actions')
    <a href="{{ route('barangay.reports') }}#archived" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-archive-fill me-1"></i> Archived Records
    </a>
    <a href="{{ route('barangay.seniors.archive_requests') }}" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-inbox me-1"></i> Archive Requests
    </a>
    <a href="{{ route('barangay.seniors.register') }}" class="btn btn-sm btn-success">
        <i class="bi bi-person-plus-fill me-1"></i> Register Senior
    </a>
@endsection

@section('content')

<div class="masterlist-stats">
    @foreach([['Total', 'Total Seniors', ''], ['Pending', 'Pending', 'pending'], ['Interview', 'For Interview', 'interview'], ['Approved', 'Approved', 'approved'], ['Rejected', 'Rejected', 'rejected']] as [$status, $label, $tone])
        <a href="{{ route('barangay.seniors', array_merge(request()->except(['status', 'page']), ['status' => $status === 'Total' ? 'all' : $status])) }}" class="masterlist-stat {{ $tone }} text-decoration-none text-dark"><div class="label">{{ $label }}</div><div class="value">{{ number_format($statusCounts[$status] ?? 0) }}</div></a>
    @endforeach
</div>

<!-- Sitio Tabs -->
<div class="masterlist-card">
<div class="masterlist-card-head">
    <div><h6><i class="bi bi-person-vcard text-success me-2"></i>Registered Senior Citizens</h6><p>Filter by sitio or review the complete barangay masterlist.</p></div>
    <span class="masterlist-total">Total: {{ $seniors->total() }} records</span>
</div>
@if(request('issued') === 'check')
    <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center justify-content-between py-2 mb-3">
        <span><i class="bi bi-calendar-check me-1"></i>Date Issued given by the senior. Open each senior, compare it with the uploaded OSCA ID, then <strong>Confirm</strong> or <strong>Correct</strong>.</span>
        <a href="{{ route('barangay.seniors') }}" class="btn btn-sm btn-outline-secondary">Show all</a>
    </div>
@endif
@if(request('birthday') === 'today')
    <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center justify-content-between py-2 mb-3">
        <span><i class="bi bi-cake2-fill me-1"></i>Showing seniors with a birthday today.</span>
        <a href="{{ route('barangay.seniors') }}" class="btn btn-sm btn-outline-secondary">Show all</a>
    </div>
@endif
<form method="GET" action="{{ route('barangay.seniors') }}" class="masterlist-filters">
    <input type="hidden" name="sitio" value="{{ $activeSitio }}">
    <div class="search-wrap"><i class="bi bi-search"></i><input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search name, OSCA ID, or phone" aria-label="Search seniors"></div>
    <select name="status" class="form-select form-select-sm" aria-label="Filter by status">
        <option value="all" @selected($statusFilter === 'all')>All Statuses</option>
        @foreach(['Pending', 'Interview', 'Approved', 'Rejected'] as $status)
            <option value="{{ $status }}" @selected($statusFilter === $status)>{{ $status }}</option>
        @endforeach
        <option value="Other" @selected($statusFilter === 'Other')>Other Statuses</option>
    </select>
    <select name="gender" class="form-select form-select-sm" aria-label="Filter by sex">
        <option value="">All Sexes</option>
        <option value="Male" @selected(request('gender') === 'Male')>Male</option>
        <option value="Female" @selected(request('gender') === 'Female')>Female</option>
    </select>
    <select name="age_group" class="form-select form-select-sm" aria-label="Filter by age group">
        <option value="">All Ages</option>
        @foreach(['60-69', '70-79', '80-89', '90+'] as $ageGroup)
            <option value="{{ $ageGroup }}" @selected(request('age_group') === $ageGroup)>{{ $ageGroup }}</option>
        @endforeach
    </select>
    <select name="is_pwd" class="form-select form-select-sm" aria-label="Filter by PWD">
        <option value="">PWD: All</option>
        <option value="1" @selected(request('is_pwd') === '1')>PWD: Yes</option>
        <option value="0" @selected(request('is_pwd') === '0')>PWD: No</option>
    </select>
    @if(\App\Services\PensionConditions::ready())
        <select name="pension_check" class="form-select form-select-sm" aria-label="Filter by pension check">
            <option value="">Pension check: All</option>
            <option value="none" @selected(request('pension_check') === 'none')>Pension check: Not yet answered</option>
        </select>
    @endif
    @if(\App\Services\PhilHealthAdvice::ready())
        <select name="has_philhealth" class="form-select form-select-sm" aria-label="Filter by PhilHealth">
            <option value="">PhilHealth: All</option>
            <option value="Yes" @selected(request('has_philhealth') === 'Yes')>PhilHealth: Yes</option>
            <option value="No" @selected(request('has_philhealth') === 'No')>PhilHealth: None yet</option>
            <option value="none" @selected(request('has_philhealth') === 'none')>PhilHealth: Not recorded</option>
        </select>
    @endif
    <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-funnel me-1"></i> Filter</button>
    @if($search !== '' || $statusFilter !== 'all' || collect(['gender', 'age_group', 'is_pwd', 'has_philhealth'])->contains(fn ($key) => request()->filled($key)))
        <a href="{{ route('barangay.seniors', ['sitio' => $activeSitio]) }}" class="btn btn-sm btn-outline-secondary">Clear</a>
    @endif
</form>
@include('partials.masterlist_barangay', [
    'mlLabel' => 'Sitio / Zone',
    'mlBarangays' => collect([['label' => 'All sitios', 'count' => $seniors->total(), 'url' => route('barangay.seniors'), 'active' => $activeSitio === 'all']])
        ->concat($sitioZones->map(fn ($sitio) => ['label' => $sitio->name, 'count' => $sitioCounts[$sitio->id] ?? 0, 'url' => route('barangay.seniors', ['sitio' => $sitio->id]), 'active' => (string) $activeSitio === (string) $sitio->id]))
        ->all(),
])

<div class="masterlist-legend"><span><i class="legend-dot red"></i> Deceased</span><span><i class="legend-dot yellow"></i> SSS / GSIS / PVAO</span><span><i class="legend-dot green"></i> Social Pensioner</span><span><i class="legend-dot gray"></i> Not Validated</span></div>

<div class="selection-toolbar">
    <span class="small text-muted"><span id="selectedSeniorCount">0</span> selected</span>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-sm btn-success" id="openBulkInterviewButton" disabled title="For Pending registrations">
            <i class="bi bi-chat-square-text me-1"></i> Move to Interview (<span id="selectedPendingCount">0</span>)
        </button>
        <button type="button" class="btn btn-sm btn-outline-danger" id="openBulkArchiveButton" disabled>
            <i class="bi bi-archive me-1"></i> Send Archive Request
        </button>
    </div>
</div>

@php $conditionsReady = \App\Services\PensionConditions::ready(); @endphp
<dialog class="bulk-interview-dialog" id="bulkInterviewDialog" aria-labelledby="bulkInterviewTitle">
    <form method="POST" action="{{ route('barangay.seniors.bulk_interview') }}" id="bulkInterviewForm" class="bulk-interview-box">
        @csrf
        <div id="bulkInterviewInputs"></div>
        <h2 id="bulkInterviewTitle"><i class="bi bi-chat-square-text"></i> Move to Interview</h2>
        <p class="text-muted small mb-3"><strong id="bulkInterviewCount">0</strong> Pending registration(s) will move to "Interview". Records that are not Pending are skipped.</p>
        <div class="row g-2">
            <div class="col-sm-6">
                <label for="bulkInterviewAt" class="form-label small fw-semibold mb-1">Interview schedule <span class="text-muted fw-normal">(optional)</span></label>
                <input type="datetime-local" id="bulkInterviewAt" name="interview_at" class="form-control" min="{{ today()->addDay()->format('Y-m-d\TH:i') }}">
            </div>
            <div class="col-sm-6">
                <label for="bulkInterviewPlace" class="form-label small fw-semibold mb-1">Venue <span class="text-muted fw-normal">(optional)</span></label>
                <input type="text" id="bulkInterviewPlace" name="interview_place" class="form-control" maxlength="150" placeholder="e.g. Barangay Hall">
            </div>
        </div>
        <p class="small text-muted mt-2 mb-0"><i class="bi bi-bell me-1"></i>With a schedule, each senior gets a notification in their portal.</p>
        <div class="d-flex justify-content-end gap-2 mt-3">
            <button type="button" class="btn btn-outline-secondary" data-close-bulk-interview>Cancel</button>
            <button type="submit" class="btn btn-success"><i class="bi bi-check2-all me-1"></i> Move to Interview</button>
        </div>
    </form>
</dialog>
<style>
    .bulk-interview-dialog { width: min(520px, calc(100vw - 24px)); padding: 0; border: 0; border-radius: 16px; background: transparent; }
    .bulk-interview-dialog::backdrop { background: rgba(13, 36, 15, .55); backdrop-filter: blur(2px); }
    .bulk-interview-box { padding: 22px; border: 1px solid var(--osca-border); border-top: 5px solid var(--osca-green-mid); border-radius: 16px; background: #fff; box-shadow: 0 24px 60px rgba(13, 36, 15, .3); }
    .bulk-interview-box h2 { margin: 0 0 6px; color: var(--osca-green-dark); font-size: 1.12rem; font-weight: 800; }
</style>

    <div class="table-responsive">
        <table class="table custom-table mb-0 align-middle">
            <thead>
                <tr>
                    <th><input type="checkbox" class="form-check-input" id="selectAllSeniors" aria-label="Select all seniors on this page"></th>
                    <th>No.</th>
                    <th>OSCA ID</th>
                    <th>Surname</th>
                    <th>First Name</th>
                    <th>Middle Name</th>
                    <th>Age</th>
                    <th>Sex</th>
                    <th>PWD</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($seniors as $senior)
                <tr>
                    <td><input type="checkbox" class="form-check-input senior-select" name="senior_ids[]" value="{{ $senior->id }}" data-status="{{ $senior->status }}" aria-label="Select {{ $senior->first_name }} {{ $senior->last_name }}"></td>
                    <td>{{ $seniors->firstItem() + $loop->index }}</td>
                    <td class="fw-bold text-muted text-nowrap">{{ $senior->osca_id_no ?? $senior->osca_no ?? '—' }}</td>
                    <td class="fw-semibold">{{ $senior->last_name }}</td>
                    <td>{{ $senior->first_name }}</td>
                    <td>{{ $senior->middle_name ?? '—' }}</td>
                    <td class="fw-semibold">{{ $senior->age }}</td>
                    <td>{{ $senior->gender }}</td>
                    <td><span class="badge {{ $senior->is_pwd ? 'bg-success' : 'bg-light text-muted border' }}">{{ $senior->is_pwd ? 'Yes' : 'No' }}</span></td>
                    <td>
                        @php
                            $isReturned = $senior->status === 'Rejected' && ($senior->reject_stage ?? null) === 'pending';
                        @endphp
                        <span class="badge {{ $senior->status === 'Approved' ? 'bg-success' : ($isReturned ? 'bg-warning text-dark' : ($senior->status === 'Rejected' ? 'bg-danger' : ($senior->status === 'Interview' ? 'bg-info text-dark' : 'bg-secondary'))) }}"
                              @if($senior->reject_reason) title="Reason: {{ $senior->reject_reason }}" @endif>
                            {{ $isReturned ? 'Returned' : $senior->status }}
                        </span>
                        @if(\App\Services\BeneficiaryPrioritizationService::isVerifiedIp($senior))
                            <span class="badge bg-success ms-1" title="Verified Indigenous Person">IP</span>
                        @elseif(($senior->ip_status ?? null) === 'Yes')
                            <span class="badge bg-warning text-dark ms-1" title="IP status not yet verified">IP?</span>
                        @endif
                        @if(($senior->registration_type ?? null) === 'transfer')
                            <span class="badge bg-light text-dark border ms-1" title="Transfer from {{ $senior->transferred_from }}"><i class="bi bi-arrow-left-right"></i> Transfer</span>
                        @endif
                        @if(($senior->registration_type ?? null) === 'not_in_list' && $senior->status === 'Pending')
                            <span class="badge bg-light text-dark border ms-1" title="Registered with OSCA ID {{ $senior->osca_id_no }}, which is not in the imported list. Check the card."><i class="bi bi-person-vcard"></i> OSCA card</span>
                        @endif
                        @if(!empty($senior->osca_id_duplicate_of))
                            <i class="bi bi-exclamation-octagon-fill ms-1 text-danger" title="Possible duplicate OSCA ID: {{ $senior->transfer_osca_id_no }}" aria-label="Possible duplicate OSCA ID"></i>
                        @endif
                        @if(!empty($senior->possible_duplicate_of) && ($senior->status ?? null) !== 'Approved')
                            <i class="bi bi-people-fill ms-1" style="color:var(--os-warning, #b45309);" title="Possible duplicate: same name as another record" aria-label="Possible duplicate"></i>
                        @endif
                        @if(\App\Services\SeniorIdentityVerification::needsReview($senior->id_ocr_status ?? null, $senior->face_match_status ?? null))
                            <i class="bi bi-shield-exclamation ms-1" style="color:var(--os-warning, #b45309);" title="Verify the ID at the interview" aria-label="Verify the ID"></i>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="d-flex justify-content-end align-items-center gap-1 flex-wrap">
                            <a href="{{ route('barangay.seniors.show', $senior->id) }}" class="btn btn-sm btn-outline-success" title="View profile" data-senior-view="{{ route('admin.seniors.profile', $senior->id, false) }}">
                                <i class="bi bi-eye"></i><span class="visually-hidden">View</span>
                            </a>
                            @php
                                $statusUrl = route('barangay.seniors.status', $senior->id);
                                $seniorLabel = $senior->last_name . ', ' . $senior->first_name;
                            @endphp
                            @if($senior->status === 'Pending' && ($senior->registration_type ?? null) === 'not_in_list' && !empty($senior->osca_id_no))
                                <button type="button" class="btn btn-sm btn-success" data-status-action="VerifyCard" data-url="{{ $statusUrl }}" data-name="{{ $seniorLabel }}" data-osca="{{ $senior->osca_id_no }}" data-id-check="{{ \App\Services\SeniorIdentityVerification::needsReview($senior->id_ocr_status ?? null, $senior->face_match_status ?? null) ? '1' : '0' }}">Verify card</button>
                                <button type="button" class="btn btn-sm btn-outline-warning" data-status-action="Returned" data-url="{{ $statusUrl }}" data-name="{{ $seniorLabel }}">Return</button>
                            @elseif($senior->status === 'Pending')
                                <button type="button" class="btn btn-sm btn-outline-primary" data-status-action="Interview" data-url="{{ $statusUrl }}" data-name="{{ $seniorLabel }}">Interview</button>
                                <button type="button" class="btn btn-sm btn-outline-warning" data-status-action="Returned" data-url="{{ $statusUrl }}" data-name="{{ $seniorLabel }}">Return</button>
                            @elseif($senior->status === 'Interview')
                                <button type="button" class="btn btn-sm btn-success" data-status-action="Approved" data-url="{{ $statusUrl }}" data-name="{{ $seniorLabel }}" data-conditions="{{ json_encode($conditionsReady ? \App\Services\PensionConditions::answers($senior) : null) }}" data-id-check="{{ \App\Services\SeniorIdentityVerification::needsReview($senior->id_ocr_status ?? null, $senior->face_match_status ?? null) ? '1' : '0' }}">Approve</button>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-status-action="Rejected" data-url="{{ $statusUrl }}" data-name="{{ $seniorLabel }}">Reject</button>
                            @elseif($senior->status === 'Rejected' && $senior->resubmission_allowed)
                                <button type="button" class="btn btn-sm btn-outline-primary" data-status-action="Pending" data-url="{{ $statusUrl }}" data-name="{{ $seniorLabel }}">Resubmit</button>
                            @elseif($senior->status === 'Rejected')
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-status-action="AllowResubmission" data-url="{{ route('barangay.seniors.allow_resubmission', $senior->id) }}" data-name="{{ $seniorLabel }}">Allow resubmission</button>
                            @else
                                @if($senior->status === 'Approved' && ($senior->active ?? 1) && empty($senior->is_deceased))
                                    <a href="{{ route('barangay.seniors.apply', $senior->id) }}" class="btn btn-sm btn-outline-success" title="Apply for a service or incentive for this senior">
                                        <i class="bi bi-clipboard2-plus"></i><span class="visually-hidden">Apply for this senior</span>
                                    </a>
                                @endif
                                @if($conditionsReady && $senior->status === 'Approved')
                                    @php $conditionsMet = \App\Services\PensionConditions::met($senior); @endphp
                                    <button type="button" class="btn btn-sm {{ $conditionsMet === null ? 'btn-outline-warning' : 'btn-outline-secondary' }}" data-status-action="Conditions" data-url="{{ route('barangay.seniors.pension_conditions', $senior->id) }}" data-name="{{ $seniorLabel }}" data-conditions="{{ json_encode(\App\Services\PensionConditions::answers($senior)) }}"
                                            title="DSWD Social Pension conditions: {{ $conditionsMet === null ? 'not answered yet' : "meets {$conditionsMet} of 4" }}">Pension check{{ $conditionsMet === null ? '' : " {$conditionsMet}/4" }}</button>
                                @endif
                                <span class="text-muted small" title="Approved records are locked. For a death or transfer, send an archive report."><i class="bi bi-lock-fill"></i> Approved</span>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="11" class="text-center text-muted py-4">
                        No senior citizens match this filter.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<dialog class="status-dialog" id="statusDialog" aria-labelledby="statusDialogTitle">
    <form method="POST" class="status-dialog-box" id="statusDialogForm">
        @csrf
        <input type="hidden" name="status" id="statusDialogStatus">
        <div class="status-dialog-icon" id="statusDialogIcon"><i class="bi bi-question-lg"></i></div>
        <h2 id="statusDialogTitle">—</h2>
        <p class="text-muted small mb-3" id="statusDialogText"></p>
        @if($conditionsReady)
            <fieldset class="pension-conditions" id="statusDialogConditions" hidden disabled>
                <legend>DSWD Social Pension conditions</legend>
                <p>Ask the senior. These answers do not approve the Social Pension.</p>
                @foreach(\App\Services\PensionConditions::QUESTIONS as $field => $question)
                    <div class="pension-condition" role="radiogroup" aria-labelledby="condition_{{ $field }}">
                        <span id="condition_{{ $field }}">{{ $question[1] }}</span>
                        <span class="pension-condition-options">
                            @foreach(['Yes', 'No'] as $answer)
                                <label><input type="radio" name="pension_conditions[{{ $field }}]" data-field="{{ $field }}" value="{{ $answer }}" data-meets="{{ $answer === $question[2] ? 1 : 0 }}" required> {{ $answer }}</label>
                            @endforeach
                        </span>
                    </div>
                @endforeach
                <div class="pension-conditions-met" id="statusDialogConditionsMet" aria-live="polite"></div>
            </fieldset>
        @endif
        <div id="statusDialogRemarksWrap">
            <label for="statusDialogRemarks" class="form-label small fw-semibold mb-1" id="statusDialogRemarksLabel">Remarks</label>
            <textarea id="statusDialogRemarks" name="remarks" class="form-control" rows="3" maxlength="1000"></textarea>
        </div>
        <label class="d-flex gap-2 align-items-start text-start small mt-3" id="statusDialogIdCheck" hidden>
            <input type="checkbox" class="form-check-input mt-1" name="id_verified" value="1" id="statusDialogIdVerified">
            <span>The automatic check flagged this ID. I checked the <strong>original valid ID</strong> and the person in person.</span>
        </label>
        <div class="d-flex justify-content-end gap-2 mt-3">
            <button type="button" class="btn btn-outline-secondary" data-close-status>Cancel</button>
            <button type="submit" class="btn btn-success" id="statusDialogSubmit">Continue</button>
        </div>
    </form>
</dialog>
<style>
    .status-dialog { width: min(480px, calc(100vw - 24px)); padding: 0; border: 0; border-radius: 16px; background: transparent; }
    .status-dialog::backdrop { background: rgba(13, 36, 15, .55); backdrop-filter: blur(2px); }
    .status-dialog-box { padding: 24px 22px 20px; border: 1px solid var(--osca-border); border-top: 5px solid var(--status-accent, var(--osca-green-mid)); border-radius: 16px; background: #fff; box-shadow: 0 24px 60px rgba(13, 36, 15, .3); text-align: center; }
    .status-dialog-box h2 { margin: 0 0 4px; color: var(--osca-green-dark); font-size: 1.12rem; font-weight: 800; }
    .status-dialog-box #statusDialogRemarksWrap { text-align: left; }
    .status-dialog-box [hidden] { display: none !important; }
    .pension-conditions { margin: 0 0 14px; padding: 12px 14px; border: 1px solid var(--osca-border); border-radius: 12px; background: #f8faf6; text-align: left; }
    .pension-conditions legend { float: none; width: auto; margin: 0; padding: 0 6px; color: var(--osca-green-dark); font-size: .85rem; font-weight: 800; }
    .pension-conditions p { margin: 0 0 6px; color: #5f6f61; font-size: .76rem; }
    .pension-condition { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 7px 0; border-top: 1px solid var(--osca-border); font-size: .83rem; }
    .pension-condition-options { display: flex; flex-shrink: 0; gap: 6px; }
    .pension-condition-options label { display: inline-flex; align-items: center; gap: 5px; min-height: 34px; padding: 4px 10px; border: 1px solid var(--osca-border); border-radius: 999px; background: #fff; cursor: pointer; font-weight: 600; }
    .pension-condition-options label:has(:checked) { border-color: var(--osca-green-mid); background: #e8f3e8; }
    .pension-condition-options input { accent-color: var(--osca-green-mid); }
    .pension-conditions-met { padding-top: 7px; border-top: 1px solid var(--osca-border); color: var(--osca-green-dark); font-size: .8rem; font-weight: 700; }
    .status-dialog-icon { display: grid; width: 54px; height: 54px; margin: 0 auto 12px; place-items: center; border-radius: 50%; background: color-mix(in srgb, var(--status-accent, var(--os-success, #2f7d3a)) 14%, #fff); color: var(--status-accent, var(--os-success, #2f7d3a)); font-size: 1.5rem; }
</style>
<script>
    (() => {
        const dialog = document.getElementById('statusDialog');
        const form = document.getElementById('statusDialogForm');
        const remarks = document.getElementById('statusDialogRemarks');
        const ACTIONS = {
            Interview: { title: 'Move to Interview', text: 'Move the registration of {name} to Interview.', remarks: false, icon: 'bi-chat-square-text', accent: '#0e7490', button: 'Move to Interview', cls: 'btn-success' },
            Returned: { title: 'Return for correction', text: 'Return the registration of {name} because something is missing or wrong. It can be resubmitted once fixed.', remarks: 'What is missing or wrong?', icon: 'bi-arrow-counterclockwise', accent: '#b45309', button: 'Return', cls: 'btn-warning' },
            Approved: { title: 'Approve registration', text: 'Once approved, the status of {name} can no longer change. It goes to OSCA for the ID.', remarks: 'Interview remarks', icon: 'bi-patch-check-fill', accent: '#2f7d3a', button: 'Approve', cls: 'btn-success' },
            VerifyCard: { status: 'Approved', title: 'Verify OSCA ID card', text: '{name} registered with OSCA ID {osca}, which is not in the imported list. Open the profile, check the uploaded card (front and back) against the OSCA records, then approve. No interview is needed.', remarks: 'What did you check?', icon: 'bi-person-vcard', accent: '#2f7d3a', button: 'Verify and approve', cls: 'btn-success' },
            Rejected: { title: 'Reject registration', text: 'Rejecting {name} is final. They can only resubmit if an admin allows it.', remarks: 'Reason for rejection', icon: 'bi-x-octagon-fill', accent: '#b42318', button: 'Reject', cls: 'btn-danger' },
            Pending: { title: 'Resubmit', text: 'Move the registration of {name} back to Pending for another review.', remarks: false, icon: 'bi-arrow-repeat', accent: '#0e7490', button: 'Resubmit', cls: 'btn-success' },
            Conditions: { title: 'Social Pension conditions', text: 'Update the answers of {name}.', remarks: false, icon: 'bi-clipboard2-check', accent: '#2f7d3a', button: 'Save answers', cls: 'btn-success' },
            AllowResubmission: { title: 'Allow resubmission', text: 'Allow {name} to apply again. They will be notified.', remarks: 'Why is it allowed?', icon: 'bi-unlock-fill', accent: '#475569', button: 'Allow', cls: 'btn-success' },
        };
        const conditions = document.getElementById('statusDialogConditions');
        const showMet = () => {
            const picked = [...conditions.querySelectorAll('input:checked')];
            document.getElementById('statusDialogConditionsMet').textContent = picked.length < 4
                ? picked.length + ' of 4 answered'
                : 'Meets ' + picked.filter((input) => input.dataset.meets === '1').length + ' of 4 conditions';
        };
        conditions?.addEventListener('change', showMet);
        document.addEventListener('click', (event) => {
            const button = event.target.closest('[data-status-action]');
            if (!button) return;
            const config = ACTIONS[button.dataset.statusAction];
            form.action = button.dataset.url;
            document.getElementById('statusDialogStatus').value = config.status || button.dataset.statusAction;
            document.getElementById('statusDialogStatus').disabled = ['AllowResubmission', 'Conditions'].includes(button.dataset.statusAction);
            document.getElementById('statusDialogTitle').textContent = config.title;
            document.getElementById('statusDialogText').textContent = config.text.replace('{name}', button.dataset.name).replace('{osca}', button.dataset.osca || '');
            document.getElementById('statusDialogIcon').innerHTML = '<i class="bi ' + config.icon + '"></i>';
            form.style.setProperty('--status-accent', config.accent);
            document.getElementById('statusDialogRemarksWrap').hidden = !config.remarks;
            document.getElementById('statusDialogRemarksLabel').textContent = config.remarks || '';
            remarks.required = !!config.remarks;
            remarks.disabled = !config.remarks;
            remarks.value = '';
            const idCheck = (config.status || button.dataset.statusAction) === 'Approved' && button.dataset.idCheck === '1';
            document.getElementById('statusDialogIdCheck').hidden = !idCheck;
            document.getElementById('statusDialogIdVerified').required = idCheck;
            document.getElementById('statusDialogIdVerified').checked = false;
            if (conditions) {
                const ask = ['Approved', 'Conditions'].includes(button.dataset.statusAction);
                const answers = ask ? JSON.parse(button.dataset.conditions || 'null') || {} : {};
                conditions.hidden = conditions.disabled = !ask;
                conditions.querySelectorAll('input').forEach((input) => { input.checked = answers[input.dataset.field] === input.value; });
                showMet();
            }
            const submit = document.getElementById('statusDialogSubmit');
            submit.textContent = config.button;
            submit.className = 'btn ' + config.cls;
            dialog.showModal();
            dialog.scrollTop = 0;
            if (config.remarks && (!conditions || conditions.hidden)) remarks.focus();
        });
        dialog.querySelector('[data-close-status]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
    })();
</script>

<div class="mt-3">
    {{ $seniors->links() }}
</div>

<!-- Archive Request Modal -->
<div class="modal fade" id="archiveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="archiveForm" method="POST" enctype="multipart/form-data">
                @csrf
                <div id="archiveSelectedInputs"></div>
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-archive-fill me-2"></i>Send Archive Request</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p><strong id="archiveSelectedCount">0</strong> selected senior record(s) will be sent to the Encoder to implement.</p>
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="reason" value="Deceased" id="reasonDeceased" required>
                            <label class="form-check-label" for="reasonDeceased">Deceased</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="reason" value="Transferred" id="reasonTransferred">
                            <label class="form-check-label" for="reasonTransferred">Transferred (moved residence)</label>
                        </div>
                    </div>
                    <div class="border rounded p-2 bg-light mb-3" id="transferOutForms" hidden>
                        <div class="small fw-semibold mb-2"><i class="bi bi-printer me-1"></i> Transfer form: print it, have it filled and signed, then attach a photo below.</div>
                        @include('partials.category_forms', ['category' => 'transfer_out'])
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date (optional)</label>
                        <input type="date" name="event_date" class="form-control" max="{{ today()->toDateString() }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="archiveProof">Photo of the document (optional)</label>
                        <div class="d-flex flex-wrap gap-2">
                            <label class="btn btn-outline-success btn-sm mb-0" for="archiveProofCamera"><i class="bi bi-camera me-1"></i>Take a photo</label>
                            <input type="file" id="archiveProofCamera" accept="image/*" capture="environment" class="d-none">
                            <label class="btn btn-outline-secondary btn-sm mb-0" for="archiveProof"><i class="bi bi-upload me-1"></i>Upload file</label>
                            <input type="file" id="archiveProof" name="proof" accept="image/*,application/pdf" class="d-none">
                        </div>
                        <small class="text-muted d-block mt-1" id="archiveProofName">Death certificate, or proof of transfer. JPG, PNG or PDF, up to 10 MB.</small>
                        <img id="archiveProofPreview" alt="" class="img-fluid rounded border mt-2" style="max-height:160px;" hidden>
                    </div>
                    <div class="mb-1">
                        <label class="form-label">Additional notes (optional)</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="e.g. moved to Batangas, or other details"></textarea>
                    </div>
                    <div class="alert alert-warning small mt-3 mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        The record is not archived right away. The Encoder reviews and implements it first.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Send to Encoder</button>
                </div>
            </form>
        </div>
    </div>
</div>
@include('partials.senior_view_modal')
@endsection

@push('scripts')
<script>
    const seniorCheckboxes = Array.from(document.querySelectorAll('.senior-select'));
    const selectAllSeniors = document.getElementById('selectAllSeniors');
    const openBulkArchiveButton = document.getElementById('openBulkArchiveButton');
    const selectedSeniorCount = document.getElementById('selectedSeniorCount');
    const archiveSelectedCount = document.getElementById('archiveSelectedCount');
    const archiveSelectedInputs = document.getElementById('archiveSelectedInputs');

    function updateSelectionState() {
        const selected = seniorCheckboxes.filter((checkbox) => checkbox.checked).length;
        selectedSeniorCount.textContent = selected;
        archiveSelectedCount.textContent = selected;
        openBulkArchiveButton.disabled = selected === 0;
        const pending = seniorCheckboxes.filter((checkbox) => checkbox.checked && checkbox.dataset.status === 'Pending').length;
        document.getElementById('selectedPendingCount').textContent = pending;
        document.getElementById('openBulkInterviewButton').disabled = pending === 0;
        selectAllSeniors.checked = seniorCheckboxes.length > 0 && selected === seniorCheckboxes.length;
        selectAllSeniors.indeterminate = selected > 0 && selected < seniorCheckboxes.length;
    }

    selectAllSeniors.addEventListener('change', function () {
        seniorCheckboxes.forEach((checkbox) => { checkbox.checked = this.checked; });
        updateSelectionState();
    });
    seniorCheckboxes.forEach((checkbox) => checkbox.addEventListener('change', updateSelectionState));
    openBulkArchiveButton.addEventListener('click', function () {
        archiveSelectedInputs.innerHTML = '';
        seniorCheckboxes.filter((checkbox) => checkbox.checked).forEach((checkbox) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'senior_ids[]';
            input.value = checkbox.value;
            archiveSelectedInputs.appendChild(input);
        });
        document.getElementById('archiveForm').action = '{{ route('barangay.seniors.archive.requests') }}';
        (function () {
            // Transfer-out: the printable transfer form shows only when "Transferred" is picked.
            const box = document.getElementById('transferOutForms');
            const form = document.getElementById('archiveForm');
            if (!box || form.dataset.transferReady) return;
            form.dataset.transferReady = '1';
            const sync = () => { box.hidden = !document.getElementById('reasonTransferred').checked; };
            form.querySelectorAll('input[name="reason"]').forEach((radio) => radio.addEventListener('change', sync));
            sync();
        })();
        (function () {
            const proof = document.getElementById('archiveProof');
            const camera = document.getElementById('archiveProofCamera');
            const name = document.getElementById('archiveProofName');
            const preview = document.getElementById('archiveProofPreview');
            if (!proof || proof.dataset.ready) return;
            proof.dataset.ready = '1';
            camera.addEventListener('change', () => {
                if (!camera.files[0]) return;
                const transfer = new DataTransfer();
                transfer.items.add(camera.files[0]);
                proof.files = transfer.files;
                proof.dispatchEvent(new Event('change'));
            });
            proof.addEventListener('change', () => {
                const file = proof.files[0];
                name.textContent = file ? 'Attached: ' + file.name : 'Death certificate, or proof of transfer.';
                preview.hidden = !(file && file.type.startsWith('image/'));
                if (!preview.hidden) preview.src = URL.createObjectURL(file);
            });
        })();
        new bootstrap.Modal(document.getElementById('archiveModal')).show();
    });

    const bulkInterviewDialog = document.getElementById('bulkInterviewDialog');
    document.getElementById('openBulkInterviewButton').addEventListener('click', () => {
        const pending = seniorCheckboxes.filter((checkbox) => checkbox.checked && checkbox.dataset.status === 'Pending');
        const holder = document.getElementById('bulkInterviewInputs');
        holder.innerHTML = '';
        pending.forEach((checkbox) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'senior_ids[]';
            input.value = checkbox.value;
            holder.appendChild(input);
        });
        document.getElementById('bulkInterviewCount').textContent = pending.length;
        bulkInterviewDialog.showModal();
    });
    bulkInterviewDialog.querySelector('[data-close-bulk-interview]').addEventListener('click', () => bulkInterviewDialog.close());
    bulkInterviewDialog.addEventListener('click', (event) => { if (event.target === bulkInterviewDialog) bulkInterviewDialog.close(); });
</script>
@endpush
