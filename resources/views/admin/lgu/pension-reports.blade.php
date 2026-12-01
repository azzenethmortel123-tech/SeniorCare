@extends('admin.lgu.layout')

@section('title', 'Pension Reports')
@section('page_title', 'Pension Release Reports')

@section('styles')
<style>
        .panel { background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 16px; margin-bottom: 14px; }
        .table { font-size: 12px; }
        .table th { white-space: nowrap; background: #f8fafc; }
</style>
@endsection

@section('content')
    <p class="text-muted mb-3">Release summaries are available now. Final beneficiary details are available after OSCA Head review and LGU submission.</p>
    

    <section class="panel">
        <h2 class="h6">Conducted pension releases</h2>
        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle mb-0">
                <thead><tr><th>Release</th><th>Release date</th><th>Beneficiaries</th><th>Claimed</th><th>No Show</th><th>Final report status</th><th>Action</th></tr></thead>
                <tbody>
                @forelse($releases as $release)
                    @php($releaseSchedule = $schedulesByRelease->get($release->id))
                    @php($releaseFollowUp = $followUpsByRelease->get($release->id))
                    @php($releaseCycles = $allSchedulesByRelease->get($release->id, collect()))
                    <tr>
                        <td>{{ $release->title }}</td>
                        <td>{{ $release->date_released ? \Illuminate\Support\Carbon::parse($release->date_released)->format('M j, Y') : '—' }}</td>
                        <td>{{ $release->beneficiary_count }}</td>
                        <td>{{ $release->claimed_count }}</td>
                        <td>{{ $release->no_show_count }}</td>
                        <td>
                            @if($release->final_report_submission)
                                <span class="badge text-bg-success">Submitted to LGU</span>
                            @elseif(!$release->no_show_count && $release->beneficiary_count > 0 && (int) $release->claimed_count === (int) $release->beneficiary_count)
                                <span class="badge text-bg-info">Awaiting Head review and submission</span>
                            @elseif(!$release->no_show_count)
                                <span class="text-muted">No final report available</span>
                            @elseif($releaseFollowUp && $releaseSchedule && (int) $releaseFollowUp->id === (int) $releaseSchedule->id)
                                <span class="badge text-bg-success">Reviewed report submitted</span>
                            @elseif($releaseSchedule)
                                <span class="badge text-bg-info">Cycle {{ $releaseSchedule->cycle_number }} in progress · {{ \Illuminate\Support\Carbon::parse($releaseSchedule->scheduled_date)->format('M j, Y') }}</span>
                            @else
                                <span class="badge text-bg-warning">Schedule needed</span>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.lgu.pension_reports', ['release_id' => $release->id]) }}">View</a>
                            @if($release->final_report_submission)
                                <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.lgu.pension_reports.pdf', $release->id) }}">Download PDF</a>
                            @else
                                <span class="btn btn-outline-secondary btn-sm disabled" aria-disabled="true">PDF after submission</span>
                            @endif
                        </td>
                    </tr>
                    @if($releaseCycles->isNotEmpty())
                        <tr>
                            <td colspan="7" class="small text-muted">
                                @foreach($releaseCycles as $cycle)
                                    <span class="me-3">Cycle {{ $cycle->cycle_number }}: {{ \Illuminate\Support\Carbon::parse($cycle->scheduled_date)->format('M j, Y') }}{{ $cycle->federation_forwarded_at ? ' · Forwarded' : ' · Awaiting Federation' }}</span>
                                @endforeach
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No closed pension releases are available.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if($selectedRelease)
        <section class="panel">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h2 class="h6 mb-1">{{ $selectedRelease->title }} — Final Pension Report</h2>
                    <div class="small text-muted">
                        Release date: {{ $selectedRelease->date_released ? \Illuminate\Support\Carbon::parse($selectedRelease->date_released)->format('M j, Y') : '—' }}
                        · Beneficiaries: {{ $selectedRelease->beneficiary_count }}
                        · Original claims: {{ $selectedRelease->claimed_count }}
                        · Original no-shows: {{ $selectedRelease->no_show_count }}
                    </div>
                </div>
                @if($finalReportSubmission)
                    <a class="btn btn-outline-secondary btn-sm text-nowrap" href="{{ route('admin.lgu.pension_reports.pdf', $selectedRelease->id) }}">Download PDF</a>
                @endif
            </div>
            @if($finalReportSubmission)
                <div class="small text-muted mb-3">
                    Head review: {{ \Illuminate\Support\Carbon::parse($finalReportSubmission->reviewed_at)->format('M j, Y g:i A') }}
                    · Submitted to LGU: {{ \Illuminate\Support\Carbon::parse($finalReportSubmission->submitted_to_lgu_at)->format('M j, Y g:i A') }}
                    @if($finalReportSubmission->submission_reference) · Reference: {{ $finalReportSubmission->submission_reference }} @endif
                </div>
            @else
                <div class="alert alert-info">The final beneficiary-level report and PDF will be available after OSCA Head reviews the report and records submission to the LGU. Only release summaries are available before then.</div>
            @endif
            @if($selectedRelease->no_show_count > 0)
                <div class="border rounded p-3 mb-3">
                    @if($canScheduleFollowUp)
                        <h3 class="h6">Schedule the separate no-show payout</h3>
                        <p class="small text-muted">A new cycle includes only unresolved beneficiaries from the prior cycle. Original outcomes are preserved.</p>
                        <form method="POST" action="{{ route('admin.lgu.pension_no_show_schedules.create') }}" class="row g-2 align-items-end">
                            @csrf
                            <input type="hidden" name="allowance_release_id" value="{{ $selectedRelease->id }}">
                            <div class="col-12 col-md-3">
                                <label class="form-label small mb-1" for="followUpDate">Follow-up date</label>
                                <input id="followUpDate" type="date" name="scheduled_date" min="{{ today()->addDay()->toDateString() }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-12 col-md-2">
                                <label class="form-label small mb-1" for="followUpTime">Time</label>
                                <input id="followUpTime" type="time" name="scheduled_time" class="form-control form-control-sm">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label small mb-1" for="followUpVenue">Venue</label>
                                <input id="followUpVenue" type="text" name="venue" maxlength="255" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-12 col-md-2">
                                <label class="form-label small mb-1" for="followUpNotes">Notes</label>
                                <input id="followUpNotes" type="text" name="notes" maxlength="1000" class="form-control form-control-sm">
                            </div>
                            <div class="col-12 col-md-2">
                                <button type="submit" class="btn btn-primary btn-sm w-100">Set follow-up schedule</button>
                            </div>
                        </form>
                    @else
                        <h3 class="h6">Separate no-show payout schedule · Cycle {{ $schedule->cycle_number }}</h3>
                        <div>{{ \Illuminate\Support\Carbon::parse($schedule->scheduled_date)->format('F j, Y') }}{{ $schedule->scheduled_time ? ' · ' . \Illuminate\Support\Carbon::parse($schedule->scheduled_time)->format('g:i A') : '' }} · {{ $schedule->venue }}</div>
                        <div class="small text-muted">
                            @if($schedule->federation_forwarded_at)
                                Federation notified affected Barangays on {{ \Illuminate\Support\Carbon::parse($schedule->federation_forwarded_at)->format('M j, Y g:i A') }}.
                            @else
                                Awaiting Federation to notify affected Barangays.
                            @endif
                            @if($followUp)
                                Cycle {{ $followUp->cycle_number }} was reviewed and submitted to LGU on {{ \Illuminate\Support\Carbon::parse($followUp->submitted_to_lgu_at)->format('M j, Y g:i A') }}.
                                @if($followUp->submission_reference) Reference: {{ $followUp->submission_reference }}. @endif
                            @else
                                Final outcome report will appear here after Barangay reporting, Federation consolidation, and OSCA Head review.
                            @endif
                        </div>
                    @endif
                </div>
            @endif
            @if($finalReportSubmission)
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead><tr><th>No.</th><th>OSCA ID</th><th>Beneficiary</th><th>Current Barangay</th><th>Original amount</th><th>Original outcome</th><th>Original claim details</th><th>Follow-up outcome</th><th>Final status</th></tr></thead>
                        <tbody>
                        @forelse($reportRows as $index => $beneficiary)
                            <tr class="report-beneficiary-row">
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $beneficiary->osca_id_no ?: '—' }}</td>
                                <td>{{ $beneficiary->last_name }}, {{ $beneficiary->first_name }} {{ $beneficiary->middle_name }}</td>
                                <td>{{ $beneficiary->barangay_name ?: 'Unassigned' }}</td>
                                <td>₱{{ number_format((float) $beneficiary->amount, 2) }}</td>
                                <td>{{ $beneficiary->original_status }}</td>
                                <td>
                                    @if($beneficiary->original_status === 'Claimed')
                                        {{ $beneficiary->original_claimed_at ? \Illuminate\Support\Carbon::parse($beneficiary->original_claimed_at)->format('M j, Y g:i A') : 'Claim time not recorded' }}
                                        · {{ $beneficiary->original_representative_name ?: 'Self' }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    @forelse($beneficiary->follow_up_outcomes as $cycleOutcome)
                                        <div>
                                            <strong>Cycle {{ $cycleOutcome['cycle_number'] }} · Captured Barangay: {{ $cycleOutcome['barangay_name'] ?: 'Not recorded' }}:</strong>
                                            @if($cycleOutcome['outcome'] === 'claimed')
                                                Received {{ $cycleOutcome['follow_up_claimed_at'] ? '· ' . \Illuminate\Support\Carbon::parse($cycleOutcome['follow_up_claimed_at'])->format('M j, Y g:i A') : '' }}
                                                · {{ $cycleOutcome['representative_name'] ?: 'Self' }}
                                            @else
                                                Not claimed in follow-up
                                            @endif
                                        </div>
                                    @empty
                                        @if($beneficiary->original_status === 'No Show')
                                            No recorded follow-up claim
                                        @else
                                            Not applicable
                                        @endif
                                    @endforelse
                                </td>
                                <td>{{ $beneficiary->settlement_status }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">No beneficiaries are recorded for this release.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
@include('reports.partials.report-kit')
@endsection
