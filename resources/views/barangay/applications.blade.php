@extends('layouts.barangay')
@section('title', 'Service Applications')
@section('page_title', 'Applications')
@section('page_subtitle', 'Barangay service applications')

@push('styles')
<style>
    .stage-tabs { display:flex; flex-wrap:wrap; gap:6px; margin-bottom:16px; padding:12px 16px 0; }
    .stage-tab { display:flex; align-items:center; min-width:138px; padding:12px 14px; border:1px solid var(--card-border); border-radius:4px; background:#fff; color:var(--text-muted); font-weight:600; font-size:.82rem; text-decoration:none; }.stage-tab:hover { border-color:var(--primary, #2f7d3a); color:var(--primary, #2f7d3a); }.stage-tab.active { background:var(--primary, #2f7d3a); border-color:var(--primary, #2f7d3a); color:#fff!important; }.stage-copy { display:flex; flex-direction:column; gap:2px; line-height:1.1; }.stage-label { font-size:.75rem; font-weight:700; }.stage-count { font-size:.68rem; opacity:.72; }
    .incentive-claim-form { display:flex; flex-wrap:wrap; gap:6px; justify-content:center; margin-top:6px; }
    .incentive-claim-form .form-select, .incentive-claim-form .form-control { width:auto; min-width:170px; }
    .incentive-rep { display:flex; flex-wrap:wrap; gap:6px; }
    .incentive-rep[hidden] { display:none; }
    .applications-heading { display:flex; align-items:center; justify-content:space-between; gap:12px; margin:0 16px 10px; }.applications-heading h5 { margin:0; font-size:1rem; }.applications-heading small { color:var(--text-muted); }
    @media (max-width:767.98px) { .stage-tabs { gap:5px; }.stage-tab { min-width:calc(50% - 5px); padding:10px; }.applications-heading { align-items:flex-start; flex-direction:column; } }
</style>
@endpush

@section('content')
<div class="content-card">
    <div class="alert alert-info mx-3 mt-3 mb-0">
        This list is limited to your barangay. The Federation President accepts or rejects applications. For incentives that already have a payout schedule, you can record whether the senior or their representative has received it.
    </div>
    <div class="stage-tabs">
        @foreach($stages as $currentStage)
            <a href="{{ route('barangay.applications', ['stage' => $currentStage, 'q' => $search]) }}" class="stage-tab {{ $stage === $currentStage ? 'active' : '' }}">
                <span class="stage-copy"><span class="stage-label">{{ $currentStage }}</span><span class="stage-count">{{ $counts[$currentStage] ?? 0 }} applications</span></span>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('barangay.applications') }}" class="filter-container d-flex flex-wrap align-items-end gap-3">
        <input type="hidden" name="stage" value="{{ $stage }}">
        <div style="flex:1 1 auto; min-width:220px;"><label for="applicationSearch" class="filter-label">Search Applications</label><div class="input-group mb-0"><span class="input-group-text"><i class="bi bi-search"></i></span><input type="search" id="applicationSearch" name="q" class="form-control" value="{{ $search }}" placeholder="Senior name or service..."></div></div>
        <button type="submit" class="btn btn-success"><i class="bi bi-funnel-fill me-1"></i> Filter</button>
        @if($search !== '')<a href="{{ route('barangay.applications', ['stage' => $stage]) }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg me-1"></i> Clear</a>@endif
    </form>
    <div class="applications-heading">
        <div><h5>{{ $stage }} Applications</h5><small>Service applications currently at {{ $stage }}.</small></div>
        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-2">{{ $applications->count() }} applications</span>
    </div>
    <div class="table-responsive">
        <table class="table custom-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Senior</th>
                    <th>Service</th>
                    <th>Barangay</th>
                    <th>Status</th>
                    <th>Date Applied</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($applications as $app)
                    <tr>
                        @php $applicationStatus = $app->step_status ?? $app->status ?? 'Pending'; @endphp
                        <td class="fw-semibold">{{ $app->first_name ?? '' }} {{ $app->last_name ?? '' }}
                            <a class="d-block small fw-normal font-monospace text-success" href="{{ route('admin.applications.track.show', $app->id) }}">{{ \App\Services\ApplicationTracking::number($app) }}</a></td>
                        <td class="text-secondary">{{ $app->service_title ?? $app->service_name ?? '—' }}</td>
                        <td>{{ $barangayName }}</td>
                        <td>
                            @php $st = strtolower($applicationStatus); @endphp
                            @if(in_array($st, ['approved', 'completed']))
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">{{ $applicationStatus }}</span>
                            @elseif(in_array($st, ['rejected', 'cancelled']))
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">{{ $applicationStatus }}</span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill">{{ $applicationStatus }}</span>
                            @endif
                            <div>@include('partials.due_badge', ['application' => $app])</div>
                        </td>
                        <td class="small text-muted">
                            {{ isset($app->created_at) ? \Carbon\Carbon::parse($app->created_at)->format('M d, Y') : '—' }}
                        </td>
                        <td class="text-center"><button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#applicationViewModal" data-senior="{{ $app->first_name }} {{ $app->last_name }}" data-service="{{ $app->service_title ?? $app->service_name ?? '—' }}" data-status="{{ $applicationStatus }}" data-date="{{ isset($app->created_at) ? \Carbon\Carbon::parse($app->created_at)->format('M d, Y') : '—' }}"><i class="bi bi-eye"></i> View</button>
                            @if($app->requirement_file_path)
                                <a href="{{ route('admin.applications.documents', $app->id) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer"></i> Documents</a>
                                @include('partials.document_flag_badge', ['app' => $app])
                            @endif
                            @if($applicationStatus === 'Scheduled' && \App\Services\SeniorIncentives::isIncentive($app->service_slug))
                                <form method="POST" action="{{ route('barangay.applications.incentive_claimed', $app->id) }}" class="incentive-claim-form" data-confirm="Record that {{ $app->first_name }} {{ $app->last_name }} received this incentive?" data-confirm-ok="Record" data-confirm-tone="success">
                                    @csrf
                                    <select name="claimed_by" class="form-select form-select-sm" aria-label="Received by" onchange="this.form.querySelector('.incentive-rep').hidden = this.value !== 'representative'; this.form.querySelector('.incentive-rep input').required = this.value === 'representative';">
                                        <option value="senior">Received by the senior</option>
                                        <option value="representative">Received by a representative</option>
                                    </select>
                                    <span class="incentive-rep" hidden>
                                        <input type="text" name="representative_name" class="form-control form-control-sm" maxlength="150" placeholder="Representative's name">
                                        <input type="text" name="representative_relation" class="form-control form-control-sm" maxlength="80" placeholder="Relationship (e.g. Son)">
                                    </span>
                                    <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check2-circle"></i> Record Received</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i> No applications found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="modal fade" id="applicationViewModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h5 class="modal-title fw-bold"><i class="bi bi-inbox-fill text-success me-2"></i>Application Details</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><dl class="row small mb-0"><dt class="col-4">Senior</dt><dd class="col-8" id="applicationViewSenior"></dd><dt class="col-4">Service</dt><dd class="col-8" id="applicationViewService"></dd><dt class="col-4">Status</dt><dd class="col-8" id="applicationViewStatus"></dd><dt class="col-4">Date Applied</dt><dd class="col-8" id="applicationViewDate"></dd></dl></div></div></div></div>
@if(method_exists($applications, 'links'))
    <div class="mt-3">{{ $applications->links() }}</div>
@endif
@endsection

@push('scripts')
<script>
    document.getElementById('applicationViewModal')?.addEventListener('show.bs.modal', event => { const button = event.relatedTarget; ['senior', 'service', 'status', 'date'].forEach(field => { document.getElementById(`applicationView${field.charAt(0).toUpperCase()}${field.slice(1)}`).textContent = button.dataset[field] || '—'; }); });
</script>
@endpush
