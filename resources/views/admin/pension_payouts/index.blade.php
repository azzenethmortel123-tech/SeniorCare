@extends($layout)

@section('title', 'Pension Payout Schedule')
@section('page_title', 'Pension Payout Schedule')

@section('styles')
<style>
    .pp-card { margin-bottom: 14px; padding: 16px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff; }
    .pp-head { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; margin-bottom: 10px; }
    .pp-head h2 { margin: 0; font-size: 1rem; font-weight: 700; }
    .pp-head small { display: block; color: #64748b; }
    .pp-tag { display: inline-block; padding: 3px 8px; border-radius: 3px; font-size: .75rem; font-weight: 700; white-space: nowrap; }
    .pp-tag.is-lgu { border: 1px solid #b9d8bd; background: #eef7ef; color: #225026; }
    .pp-tag.is-dswd { border: 1px solid #bcd3ef; background: #eef4fb; color: #1d4f91; }
    .pp-tag.is-agreed { border: 1px solid #b9d8bd; background: #eef7ef; color: #225026; }
    .pp-tag.is-proposed { border: 1px solid #e7d48f; background: #fdf8e6; color: #7a5c00; }
    .pp-tag.is-none { border: 1px solid #e2e8f0; background: #f8fafc; color: #475569; }
    .pp-facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 6px 16px; margin-bottom: 12px; padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 4px; background: #f8fafc; font-size: .86rem; }
    .pp-facts span { display: block; color: #64748b; font-size: .72rem; font-weight: 700; text-transform: uppercase; }
    .pp-when { margin-bottom: 10px; padding: 10px 12px; border-left: 4px solid #c9a227; background: #fffbea; }
    .pp-form .btn { display: inline-flex; gap: 6px; align-items: center; }
    @media (max-width: 575px) { .pp-form .btn { width: 100%; justify-content: center; } }
</style>
@endsection

@section('content')
    @php $tomorrow = today()->addDay()->toDateString(); @endphp
    <p class="text-muted mb-3">
        Quarterly pension rosters submitted by the LGU. <strong>LGU-funded:</strong> the MSWDO sets the payout date.
        <strong>DSWD:</strong> the MSWDO or the LGU proposes a date and the other side accepts it or proposes another.
        The date must be tomorrow or later. The OSCA Head then schedules the release, and the Treasurer's Office prepares the payroll and funds.
    </p>
    @include('partials.admin_todo')
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    @if(!\App\Services\PensionPayoutSchedule::ready())
        <div class="alert alert-warning">The payout schedule is not set up yet on this server. Ask the System Admin to run the payout schedule SQL.</div>
    @endif

    @forelse($batches as $batch)
        @php
            $isDswd = \App\Services\PensionPayoutSchedule::isDswd($batch->funding_level);
            $action = \App\Services\PensionPayoutSchedule::actionFor($batch, $role);
            $status = $batch->payout_status ?? null;
        @endphp
        <section class="pp-card">
            <div class="pp-head">
                <div>
                    <h2>{{ $batch->release_title ?: 'Pension roster #' . $batch->id }}</h2>
                    <small>Submitted {{ \Carbon\Carbon::parse($batch->submitted_at ?? $batch->updated_at ?? now())->format('M d, Y') }}</small>
                </div>
                <div class="d-flex flex-wrap gap-1 align-items-start">
                    <span class="pp-tag {{ $isDswd ? 'is-dswd' : 'is-lgu' }}">{{ \App\Services\PensionPayoutSchedule::sourceLabel($batch->funding_level) }}</span>
                    <span class="pp-tag {{ $status === 'agreed' ? 'is-agreed' : ($status === 'proposed' ? 'is-proposed' : 'is-none') }}">
                        {{ $status === 'agreed' ? 'Date set' : ($status === 'proposed' ? 'Proposed by ' . \App\Services\PensionPayoutSchedule::roleLabel($batch->payout_proposed_by_role) : 'No date yet') }}
                    </span>
                </div>
            </div>
            <div class="pp-facts">
                <div><span>Funding</span>{{ config('portal_content.allowance_funding_levels.' . $batch->funding_level, 'Not recorded') }}{{ $batch->funding_agency ? ' · ' . $batch->funding_agency : '' }}</div>
                <div><span>Beneficiaries</span>{{ number_format((int) ($batch->matched_count ?? $batch->row_count ?? 0)) }}</div>
                <div><span>Total budget</span>₱{{ number_format((float) $batch->total_budget, 2) }}</div>
                <div><span>Monthly × months</span>₱{{ number_format((float) $batch->social_pension_monthly_amount, 2) }} × {{ (int) $batch->social_pension_coverage_months }}</div>
            </div>

            @if($batch->payout_date ?? null)
                <div class="pp-when">
                    <strong>{{ $status === 'agreed' ? 'Payout' : 'Proposed' }}:</strong> {{ \App\Services\PensionPayoutSchedule::when($batch) }}
                    @if($batch->payout_note)<div class="small text-muted mt-1">Note: {{ $batch->payout_note }}</div>@endif
                    @if($status === 'agreed')<div class="small text-muted mt-1">Waiting for the OSCA Head to schedule the release.</div>@endif
                </div>
            @endif

            @if($action === 'accept')
                <form method="POST" action="{{ route($routePrefix . '.accept', $batch->id) }}" class="d-inline" data-confirm="Accept {{ \App\Services\PensionPayoutSchedule::when($batch) }} as the payout date?" data-confirm-ok="Accept" data-confirm-tone="success">
                    @csrf
                    <button type="submit" class="btn btn-success btn-sm mb-2"><i class="bi bi-check2-circle"></i> Accept this date</button>
                </form>
            @elseif($action === 'wait')
                <p class="small text-muted mb-2"><i class="bi bi-hourglass-split"></i> Waiting for {{ $role === 'lgu_admin' ? 'the MSWDO' : 'the LGU' }} to accept or propose another date. You can still change your proposal.</p>
            @elseif($action === 'none' && !$isDswd && $role === 'lgu_admin')
                <p class="small text-muted mb-2"><i class="bi bi-info-circle"></i> LGU-funded: the MSWDO sets the payout date.</p>
            @endif

            @if(in_array($action, ['set', 'propose', 'accept', 'wait'], true))
                <details @if(!$status) open @endif>
                    <summary class="fw-semibold mb-2">{{ $action === 'set' ? ($status ? 'Change the payout date' : 'Set the payout date') : ($action === 'accept' ? 'Propose another date' : ($status ? 'Change the proposed date' : 'Propose a payout date')) }}</summary>
                    <form method="POST" action="{{ route($routePrefix . '.propose', $batch->id) }}" class="row g-2 align-items-end pp-form">
                        @csrf
                        <div class="col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold" for="date-{{ $batch->id }}">Payout date</label>
                            <input type="date" id="date-{{ $batch->id }}" name="payout_date" class="form-control form-control-sm" min="{{ $tomorrow }}" value="{{ $batch->payout_date ?? '' }}" required>
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            <label class="form-label small fw-semibold" for="time-{{ $batch->id }}">Time</label>
                            <input type="time" id="time-{{ $batch->id }}" name="payout_time" class="form-control form-control-sm" value="{{ $batch->payout_time ?? '' }}">
                        </div>
                        <div class="col-sm-12 col-lg-3">
                            <label class="form-label small fw-semibold" for="venue-{{ $batch->id }}">Venue</label>
                            <input type="text" id="venue-{{ $batch->id }}" name="payout_venue" class="form-control form-control-sm" maxlength="255" value="{{ $batch->payout_venue ?? '' }}" placeholder="e.g. Municipal covered court">
                        </div>
                        <div class="col-sm-12 col-lg-4">
                            <label class="form-label small fw-semibold" for="note-{{ $batch->id }}">Note</label>
                            <input type="text" id="note-{{ $batch->id }}" name="payout_note" class="form-control form-control-sm" maxlength="1000" placeholder="Optional">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-calendar-check"></i> {{ $action === 'set' ? 'Save payout date' : 'Send proposal' }}</button>
                        </div>
                    </form>
                </details>
            @endif
        </section>
    @empty
        <div class="osca-panel text-center text-muted py-4">No submitted pension rosters need a payout date right now.</div>
    @endforelse
@endsection
