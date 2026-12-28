@extends('layouts.barangay')

@section('title', 'Pensions & Allowances')
@section('page_title', 'Pensions & Allowances')
@section('page_subtitle', 'No-show follow-up collections of your barangay')

@section('content')
    @include('barangay.partials.pension_tabs', ['active' => 'noshow'])
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <p class="text-muted small mb-3">Prepared by the OSCA Head and forwarded by the Federation. Beneficiaries stay with the barangay recorded for each cycle, even if their profile later moves.</p>
    @forelse($beneficiaries as $rows)
        @php($schedule = $rows->first())
        <section class="content-card mb-3 p-3">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-1">{{ $schedule->release_title }} · Cycle {{ $schedule->cycle_number }}</h2>
                    <div><strong>Collection:</strong> {{ \Carbon\Carbon::parse($schedule->scheduled_date)->format('F d, Y') }}
                        @if($schedule->scheduled_time) at {{ \Carbon\Carbon::parse($schedule->scheduled_time)->format('g:i A') }} @endif
                    </div>
                    <div><strong>Venue:</strong> {{ $schedule->venue }}</div>
                    @if($schedule->notes)<div><strong>Notes:</strong> {{ $schedule->notes }}</div>@endif
                </div>
                <div class="d-flex flex-column align-items-end gap-2">
                    <span class="badge text-bg-warning">{{ $rows->count() }} current no-show beneficiary/beneficiaries</span>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('barangay.allowances.no_show_report', $schedule->allowance_release_id) }}" target="_blank" rel="noopener"><i class="bi bi-printer" aria-hidden="true"></i> No-show report</a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table custom-table align-middle mb-0">
                    <thead><tr><th>No.</th><th>OSCA ID</th><th>Beneficiary</th><th>Original amount</th><th>Follow-up outcome</th><th>Action</th></tr></thead>
                    <tbody>
                        @foreach($rows as $index => $beneficiary)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $beneficiary->osca_id_no ?: '—' }}</td>
                                <td>{{ $beneficiary->last_name }}, {{ $beneficiary->first_name }} {{ $beneficiary->middle_name }}</td>
                                <td>₱{{ number_format((float) $beneficiary->amount, 2) }}</td>
                                <td>
                                    @if($beneficiary->report_submitted_at)
                                        {{ $beneficiary->report_outcome === 'claimed' ? 'Claimed during follow-up' : 'Still not claimed' }}
                                    @else
                                        <select form="no-show-report-{{ $schedule->schedule_id }}" name="outcomes[{{ $beneficiary->allowance_id }}]" class="form-select form-select-sm" required>
                                            @if($beneficiary->follow_up_claim_id)
                                                <option value="claimed" selected>Claimed during follow-up</option>
                                            @else
                                                <option value="" selected disabled>Select outcome</option>
                                                <option value="claimed">Claimed during follow-up</option>
                                                <option value="not_claimed">Still not claimed</option>
                                            @endif
                                        </select>
                                    @endif
                                </td>
                                <td>
                                    @if($beneficiary->report_submitted_at)
                                        <small class="text-muted">Report submitted {{ \Carbon\Carbon::parse($beneficiary->report_submitted_at)->format('M d, Y') }}</small>
                                    @elseif($beneficiary->follow_up_claim_id)
                                        <span class="badge text-bg-success">Late settlement recorded</span>
                                        @if($beneficiary->representative_name)
                                            <small class="d-block text-muted mt-1">By {{ $beneficiary->representative_name }}{{ !empty($beneficiary->representative_relation) ? ' (' . $beneficiary->representative_relation . ')' : '' }}
                                                @if(!empty($beneficiary->proof_document_path)) · <a href="{{ \App\Services\SeniorFiles::url($beneficiary->proof_document_path) }}" target="_blank" rel="noopener">Proof</a>@endif
                                            </small>
                                        @endif
                                    @elseif($schedule->scheduled_date <= today()->toDateString())
                                        <form method="POST" action="{{ route('barangay.pension_no_show_schedules.claim', [$schedule->schedule_id, $beneficiary->allowance_id]) }}" enctype="multipart/form-data" data-follow-up-claim>
                                            @csrf
                                            <label class="form-check small mb-1">
                                                <input class="form-check-input" type="checkbox" name="claimed_by_representative" value="1" data-rep-toggle>
                                                <span class="form-check-label">Claimed by representative</span>
                                            </label>
                                            <div data-rep-fields hidden>
                                                <input type="text" name="representative_name" maxlength="255" class="form-control form-control-sm mb-1" placeholder="Representative name" aria-label="Representative name" list="saved-reps-{{ $beneficiary->senior_id }}" autocomplete="off">
                                                @if(\Illuminate\Support\Facades\Schema::hasColumn('pension_no_show_follow_up_claims', 'proof_document_path'))
                                                <select name="representative_relation" class="form-select form-select-sm mb-1" aria-label="Relationship to the senior">
                                                    <option value="">Relationship to the senior</option>
                                                    @foreach(\App\Http\Controllers\PayoutDayController::relations() as $relation)<option value="{{ $relation }}">{{ $relation }}</option>@endforeach
                                                </select>
                                                <label class="form-label small mb-0">Signed authorization form + representative's ID</label>
                                                <input type="file" name="proof" accept="image/*,application/pdf" class="form-control form-control-sm mb-1">
                                                @endif
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-outline-success">Record late settlement</button>
                                            <a class="btn btn-sm btn-link px-0 d-block text-start" href="{{ route('barangay.allowances.authorization_form', $beneficiary->allowance_id) }}"><i class="bi bi-file-earmark-word" aria-hidden="true"></i> Authorization form (.docx)</a>
                                        </form>
                                    @else
                                        <small class="text-muted">Available {{ \Carbon\Carbon::parse($schedule->scheduled_date)->format('M d, Y') }}</small>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @include('partials.saved_reps_datalist', ['rows' => $rows])
            </div>
            @if(!$schedule->report_submitted_at && $schedule->scheduled_date <= today()->toDateString())
                <form id="no-show-report-{{ $schedule->schedule_id }}" method="POST" action="{{ route('barangay.pension_no_show_schedules.report', $schedule->schedule_id) }}" class="mt-3">
                    @csrf
                    <button type="submit" class="btn btn-primary">Submit Barangay outcome report</button>
                </form>
            @elseif($schedule->report_submitted_at)
                <div class="alert alert-success mt-3 mb-0">Barangay outcome report submitted {{ \Carbon\Carbon::parse($schedule->report_submitted_at)->format('M d, Y g:i A') }}.</div>
            @endif
        </section>
    @empty
        <div class="content-card p-4 text-center text-muted">No follow-up schedules have been forwarded to your Barangay.</div>
    @endforelse
    <script>
        // The representative's details show only when "Claimed by representative" is ticked.
        document.querySelectorAll('[data-follow-up-claim]').forEach((form) => {
            const toggle = form.querySelector('[data-rep-toggle]');
            const fields = form.querySelector('[data-rep-fields]');
            const sync = () => { fields.hidden = !toggle.checked; fields.querySelectorAll('input, select').forEach((el) => { el.required = toggle.checked; }); };
            toggle.addEventListener('change', sync);
            sync();
        });
    </script>
@endsection
