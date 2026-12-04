@extends('admin.treasurer.layout')

@section('title', 'Payouts & Payroll')
@section('page_title', 'Pension Payouts & Payroll')

@section('styles')
<style>
    .tr-tag { display: inline-block; padding: 3px 8px; border-radius: 3px; font-size: .75rem; font-weight: 700; white-space: nowrap; }
    .tr-tag.is-done { border: 1px solid #b9d8bd; background: #eef7ef; color: #225026; }
    .tr-tag.is-wait { border: 1px solid #e7d48f; background: #fdf8e6; color: #7a5c00; }
    .tr-sub { display: block; color: #64748b; font-size: .78rem; }
    .tr-actions { display: flex; flex-direction: column; gap: 6px; min-width: 150px; }
    .tr-actions form { display: flex; margin: 0; }
    .tr-actions .btn { display: inline-flex !important; gap: 6px; align-items: center; justify-content: center; width: 100%; white-space: nowrap; }
    @media (max-width: 767px) {
        .tr-stack thead { display: none; }
        .tr-stack, .tr-stack tbody, .tr-stack tr, .tr-stack td { display: block; width: 100%; }
        .tr-stack tr { margin: 0 0 10px; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; }
        .tr-stack td { padding: 4px 0 !important; border: 0 !important; }
        .tr-stack td[data-label]::before { content: attr(data-label); display: block; color: #64748b; font-size: .72rem; font-weight: 700; text-transform: uppercase; }
        .tr-actions { flex-direction: row; flex-wrap: wrap; }
        .tr-actions > * { flex: 1 1 140px; }
    }
</style>
@endsection

@section('content')
    @include('partials.admin_todo')
    @include('partials.calendar', ['calendarFor' => 'admin'])
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

    {{-- How the payroll works, so a new Treasurer account knows what to do and when. --}}
    <section class="osca-panel">
        <div class="osca-panel-head">
            <div class="osca-panel-title">
                <span class="osca-panel-icon"><i class="bi bi-signpost-split"></i></span>
                <div><h2>How the pension payroll works</h2><p>Your part is steps 4 and 5.</p></div>
            </div>
        </div>
        <div class="osca-panel-body">
            <ol class="osca-steps">
                <li><strong>LGU sends the roster</strong>The list of seniors who get the pension this quarter.</li>
                <li><strong>Payout date is set</strong>LGU-funded: the MSWDO sets it. DSWD: the MSWDO and the LGU agree on it.</li>
                <li><strong>OSCA Head schedules it</strong>The release is created with each senior's amount.</li>
                <li class="is-you"><strong>Print the payroll, prepare the funds</strong>Open <em>Payroll</em> below: names, OSCA IDs, amounts, total, and a signature column.</li>
                <li class="is-you"><strong>Record "Funds released"</strong>On payout day, after you hand over the funds. The OSCA Head and MSWDO are told.</li>
            </ol>
        </div>
    </section>

    <section class="osca-panel">
        <div class="osca-panel-head">
            <div class="osca-panel-title">
                <span class="osca-panel-icon"><i class="bi bi-calendar-event"></i></span>
                <div><h2>Coming payouts</h2><p>Dates already set; the OSCA Head will schedule the release.</p></div>
            </div>
        </div>
        @if($upcoming->isEmpty())
            <div class="osca-empty"><span class="osca-empty-icon"><i class="bi bi-calendar-x"></i></span>No coming payout dates yet.<small>They show here once the MSWDO (or the MSWDO and LGU) set the date.</small></div>
        @else
            <div class="osca-panel-body is-flush table-responsive">
                <table class="table align-middle mb-0 tr-stack">
                    <thead><tr><th>Roster</th><th>Payout</th><th>Source</th><th>Budget</th></tr></thead>
                    <tbody>
                        @foreach($upcoming as $batch)
                            <tr>
                                <td data-label="Roster"><strong>{{ $batch->release_title }}</strong><span class="tr-sub">{{ number_format((int) ($batch->matched_count ?? $batch->row_count ?? 0)) }} beneficiaries</span></td>
                                <td data-label="Payout">{{ \App\Services\PensionPayoutSchedule::when($batch) }}</td>
                                <td data-label="Source">{{ \App\Services\PensionPayoutSchedule::sourceLabel($batch->funding_level) }}</td>
                                <td data-label="Budget" class="text-nowrap">₱{{ number_format((float) $batch->total_budget, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="osca-panel">
        <div class="osca-panel-head">
            <div class="osca-panel-title">
                <span class="osca-panel-icon"><i class="bi bi-journal-check"></i></span>
                <div><h2>Scheduled pension releases</h2><p>Print the payroll and record when the funds were released.</p></div>
            </div>
        </div>
        @if($releases->isEmpty())
            <div class="osca-empty"><span class="osca-empty-icon"><i class="bi bi-journal-x"></i></span>No pension releases yet.<small>A release shows here after the OSCA Head schedules it.</small></div>
        @else
            <div class="osca-panel-body is-flush table-responsive">
                <table class="table align-middle mb-0 tr-stack">
                    <thead><tr><th>Release</th><th>Payout date</th><th>Payroll</th><th>Funds</th><th><span class="visually-hidden">Action</span></th></tr></thead>
                    <tbody>
                        @foreach($releases as $release)
                            @php $total = $totals[$release->id] ?? null; @endphp
                            <tr>
                                <td data-label="Release"><strong>{{ $release->title }}</strong><span class="tr-sub">{{ config('portal_content.allowance_funding_levels.' . ($release->funding_level ?? ''), 'Not recorded') }}</span></td>
                                <td data-label="Payout date" class="text-nowrap">{{ $release->date_released ? \Carbon\Carbon::parse($release->date_released)->format('M d, Y') : '—' }}</td>
                                <td data-label="Payroll">₱{{ number_format((float) ($total->total ?? 0), 2) }}<span class="tr-sub">{{ (int) ($total->beneficiaries ?? 0) }} beneficiaries · {{ (int) ($total->claimed ?? 0) }} claimed</span></td>
                                <td data-label="Funds">
                                    @if($release->funds_released_at ?? null)
                                        <span class="tr-tag is-done"><i class="bi bi-check2"></i> Released {{ \Carbon\Carbon::parse($release->funds_released_at)->format('M d') }}</span>
                                        @if($release->treasurer_note)<span class="tr-sub">{{ $release->treasurer_note }}</span>@endif
                                    @else
                                        <span class="tr-tag is-wait">To release</span>
                                    @endif
                                </td>
                                <td><div class="tr-actions">
                                    <a href="{{ route('admin.treasurer.payroll', $release->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> Payroll</a>
                                    @if($canRecord && !($release->funds_released_at ?? null))
                                        <form method="POST" action="{{ route('admin.treasurer.release_funds', $release->id) }}" data-confirm="Record that the funds for {{ $release->title }} were released?" data-confirm-ok="Record" data-confirm-tone="success">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-cash-coin"></i> Funds released</button>
                                        </form>
                                    @endif
                                </div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
