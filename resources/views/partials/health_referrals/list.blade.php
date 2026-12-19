{{-- Health referral list (OSCA Head and Barangay). Needs $referrals, $counts, $filters, $indexRoute, $showRoute; optional $barangays. --}}
<div class="hr-chips mb-3">
    <a href="{{ route($indexRoute, array_filter(['q' => $filters['q'], 'barangay_id' => $filters['barangay_id']])) }}" class="hr-chip {{ $filters['status'] === '' ? 'active' : '' }}">All <b>{{ array_sum($counts) }}</b></a>
    <a href="{{ route($indexRoute, array_filter(['status' => 'open', 'q' => $filters['q'], 'barangay_id' => $filters['barangay_id']])) }}" class="hr-chip {{ $filters['status'] === 'open' ? 'active' : '' }}">Still open <b>{{ array_sum($counts) - array_sum(array_intersect_key($counts, array_flip(\App\Services\HealthReferrals::CLOSED))) }}</b></a>
    @foreach(\App\Services\HealthReferrals::STATUSES as $key => [$label])
        <a href="{{ route($indexRoute, array_filter(['status' => $key, 'q' => $filters['q'], 'barangay_id' => $filters['barangay_id']])) }}" class="hr-chip {{ $filters['status'] === $key ? 'active' : '' }}">{{ $label }} <b>{{ $counts[$key] ?? 0 }}</b></a>
    @endforeach
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route($indexRoute) }}" class="row g-2 align-items-end">
            @if($filters['status'] !== '')<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
            <div class="{{ isset($barangays) ? 'col-md-6' : 'col-md-9' }}"><label class="form-label small fw-semibold">Search</label><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Senior name or reference no."></div>
            @isset($barangays)
                <div class="col-md-3"><label class="form-label small fw-semibold">Barangay</label>
                    <select name="barangay_id" class="form-select"><option value="">All</option>@foreach($barangays as $b)<option value="{{ $b->id }}" @selected((int) $filters['barangay_id'] === (int) $b->id)>{{ $b->name }}</option>@endforeach</select></div>
            @endisset
            <div class="col-md-3"><button class="btn btn-success w-100" type="submit"><i class="bi bi-search"></i> Search</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 hr-table">
            <thead class="table-light"><tr><th>Reference</th><th>Senior</th>@isset($barangays)<th>Barangay</th>@endisset<th>Reason</th><th>Status</th><th>Given</th><th>Letter</th><th>Last update</th><th></th></tr></thead>
            <tbody>
                @forelse($referrals as $referral)
                    <tr>
                        <td data-label="Reference" class="fw-semibold text-nowrap">{{ $referral->reference_no }}</td>
                        <td data-label="Senior" class="fw-semibold">{{ $referral->last_name }}, {{ $referral->first_name }}</td>
                        @isset($barangays)<td data-label="Barangay">{{ $referral->barangay_name ?? '—' }}</td>@endisset
                        <td data-label="Reason"><span class="d-inline-block text-truncate" style="max-width: 240px" title="{{ $referral->reason }}">{{ $referral->reason }}</span>@if($referral->level === 'urgent') <span class="badge text-bg-danger">Priority</span>@endif</td>
                        <td data-label="Status"><span class="badge {{ \App\Services\HealthReferrals::badge($referral->status) }}">{{ \App\Services\HealthReferrals::label($referral->status) }}</span></td>
                        <td data-label="Given" class="text-nowrap">{{ $referral->issued_at ? \Carbon\Carbon::parse($referral->issued_at)->format('M d, Y') : '—' }}</td>
                        <td data-label="Letter" class="text-nowrap">@if($referral->letter_printed_at)<span class="badge text-bg-success">Printed</span> <small class="text-muted">{{ \Carbon\Carbon::parse($referral->letter_printed_at)->format('M d') }}</small>@else<span class="badge text-bg-light border">Not yet printed</span>@endif</td>
                        <td data-label="Last update" class="text-nowrap">{{ $referral->last_update_at ? \Carbon\Carbon::parse($referral->last_update_at)->diffForHumans() : '—' }}@if($referral->file_count) <span class="badge text-bg-light border" title="Files uploaded"><i class="bi bi-paperclip"></i> {{ $referral->file_count }}</span>@endif</td>
                        <td class="text-end text-nowrap">@isset($letterRoute)<a href="{{ route($letterRoute, $referral->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> Letter</a> @endisset<a href="{{ route($showRoute, $referral->id) }}" class="btn btn-sm btn-outline-success text-nowrap"><i class="bi bi-clock-history"></i> History</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-5">No health referrals yet. Referrals appear here once the OSCA Head sends a referral from Health Monitoring.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($referrals->hasPages())<div class="card-footer bg-white">{{ $referrals->links() }}</div>@endif
</div>

@once
<style>
    .hr-chips { display: flex; flex-wrap: wrap; gap: 6px; }
    .hr-chip { display: inline-flex; gap: 6px; align-items: center; padding: 6px 12px; border: 1px solid #cfe0d1; border-radius: 999px; background: #fff; color: var(--os-forest-2, #225026); font-size: .82rem; font-weight: 600; text-decoration: none; }
    .hr-chip b { padding: 0 7px; border-radius: 999px; background: var(--os-forest-soft, #e8f3ea); font-size: .75rem; }
    .hr-chip.active { border-color: var(--os-forest-2, #225026); background: var(--os-forest-2, #225026); color: #fff; }
    .hr-chip.active b { background: var(--os-amber, #c9a227); color: #1f2a12; }
    @media (max-width: 767px) {
        .hr-table thead { display: none; }
        .hr-table tr { display: block; padding: 10px 12px; border-bottom: 1px solid #e5ece6; }
        .hr-table td { display: flex; justify-content: space-between; gap: 12px; padding: 3px 0; border: 0; }
        .hr-table td[data-label]::before { content: attr(data-label); color: var(--os-text-2, #64748b); font-size: .75rem; font-weight: 700; }
        .hr-table td.text-end { justify-content: flex-end; padding-top: 8px; }
    }
</style>
@endonce
