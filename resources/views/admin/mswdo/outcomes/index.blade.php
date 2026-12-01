@extends('admin.mswdo.layout')

@section('title', 'Program Outcomes')
@section('page_title', 'Program Outcomes')

@section('content')
    @php
        $claimRate = $releaseTotals->beneficiary_count > 0
            ? round(($releaseTotals->claimed_count / $releaseTotals->beneficiary_count) * 100)
            : 0;
    @endphp

    <div class="mb-4">
        <h2 class="h4 fw-bold mb-1">Assistance Outcomes &amp; Payouts</h2>
        <p class="text-muted mb-0">Read-only summaries from approved releases and recorded claims.</p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="small text-secondary text-uppercase fw-bold">Approved release budget</div>
                <div class="fs-4 fw-bold mt-2">₱{{ number_format((float) $releaseTotals->approved_budget, 2) }}</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="small text-secondary text-uppercase fw-bold">Amount claimed</div>
                <div class="fs-4 fw-bold mt-2">₱{{ number_format((float) $releaseTotals->claimed_amount, 2) }}</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="small text-secondary text-uppercase fw-bold">Claimed beneficiaries</div>
                <div class="fs-4 fw-bold mt-2">{{ number_format((int) $releaseTotals->claimed_count) }} <span class="fs-6 text-muted">/ {{ number_format((int) $releaseTotals->beneficiary_count) }}</span></div>
                <div class="small text-muted">{{ $claimRate }}% claim rate</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="small text-secondary text-uppercase fw-bold">Provincial incentives claimed</div>
                <div class="fs-4 fw-bold mt-2">₱{{ number_format($incentiveOutcomes->claimed_amount, 2) }}</div>
                <div class="small text-muted">{{ number_format($incentiveOutcomes->claimed) }} claimed · {{ number_format($incentiveOutcomes->in_process) }} in process · {{ number_format($incentiveOutcomes->rejected) }} rejected</div>
            </div></div>
        </div>
    </div>

    <section class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h3 class="h6 fw-bold mb-0">Recent Approved Assistance Releases</h3>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Release</th><th>Program</th><th>Funding source</th><th>Beneficiaries</th><th>Claimed</th><th>Claimed amount</th></tr>
                </thead>
                <tbody>
                    @forelse($releaseOutcomes as $release)
                        @php
                            $programLabel = $release->release_type === 'pension'
                                ? 'Social Pension'
                                : (config('decision_support.programs.' . ($release->program_key ?? '') . '.label') ?? 'General Aid');
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $release->title }}</td>
                            <td>{{ $programLabel }}</td>
                            <td>
                                {{ config('portal_content.allowance_funding_levels.' . ($release->funding_level ?? ''), 'Not recorded') }}
                                @if($release->funding_agency)<small class="d-block text-muted">{{ $release->funding_agency }}</small>@endif
                            </td>
                            <td>{{ number_format((int) $release->beneficiary_count) }}</td>
                            <td>{{ number_format((int) $release->claimed_count) }}</td>
                            <td>₱{{ number_format((float) $release->claimed_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No approved assistance releases are recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="alert alert-info small mb-0">
        Provincial incentives are one-time claims by age. The amount counts only claims confirmed as received.
    </div>
@endsection
