@extends('admin.head.layout')
@section('title', $batch->title)
@section('page_title', $batch->title)
@section('page_subtitle', $program['label'] . ' · ' . \App\Services\IncentiveBatches::bracketText($batch))

@section('content')
    @include('admin.head.incentives._styles')
    @include('admin.head.partials.incentive_tabs', ['active' => 'batches'])
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    @if($isPension && ($newPensioners = count(\App\Services\SocialPension::notOnRoster())))
        <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2">
            <span class="flex-grow-1"><strong>{{ $newPensioners }} social pensioner(s)</strong> approved by the DSWD are not on the pension roster yet. The payouts are set in Pensions &amp; Allowances.</span>
            <a href="{{ route('admin.head.allowances.create', ['kind' => 'pension']) }}" class="btn btn-sm btn-warning">Add to the roster</a>
        </div>
    @endif

    @php
        $total = $progress->total;
        $steps = ['open' => 'Applications', 'checking' => 'Checking', 'ready' => 'Submit list', 'submitted' => 'Agency answer', 'approved' => 'Set payout', 'payout' => 'Payout', 'done' => 'Completed'];
        $tracksAgency = \App\Services\SeniorIncentives::tracksAgency();
        $problemLabels = \App\Services\IncentiveSeniorCheck::LABELS;
        $awaitingAgency = $masterlist->where('step_status', 'Endorsed')->filter(fn ($row) => $tracksAgency && empty($row->agency_approved_at));
        $approvedRows = $masterlist->where('step_status', 'Endorsed')->filter(fn ($row) => !$tracksAgency || !empty($row->agency_approved_at));
        if ($isPension) {
            $steps = ['open' => 'Applications', 'checking' => 'Checking', 'ready' => 'Choose for the slots', 'submitted' => 'With the DSWD', 'done' => 'Completed'];
        }
        $at = array_search($stage, array_keys($steps), true);
    @endphp
    @if($at !== false)
        <ol class="ib-steps" aria-label="Progress of this batch">
            @foreach(array_values($steps) as $i => $label)
                <li class="{{ $i < $at || $stage === 'done' ? 'is-done' : ($i === $at ? 'is-now' : '') }}" @if($i === $at) aria-current="step" @endif><span>{{ $label }}</span></li>
            @endforeach
        </ol>
    @endif

    <section class="ib-card">
        <div class="ib-card-main">
            <h3>{{ \App\Services\IncentiveBatches::stageLabel($batch, $stage) }}</h3>
            <p>
                @switch($stage)
                    @case('open') Seniors can apply until {{ \Carbon\Carbon::parse($batch->deadline)->format('M d, Y') }}. @break
                    @case('checking') The Encoder must finish {{ $total->to_verify }} application(s) before the list can be submitted. @break
                    @case('ready') @if($isPension) {{ $total->ready }} verified applicant(s) for {{ $batch->slots ?: 'the' }} slot(s). Check the ranking below, then submit the list. @break @endif {{ $total->ready }} senior(s) are complete and verified. Submit the masterlist to the {{ $program['agency'] }}. @break
                    @case('submitted') @if($isPension) {{ $total->endorsed }} senior(s) are with the DSWD. Once they answer, tick who was approved. @break @endif The masterlist of {{ $total->endorsed }} senior(s) is with the {{ $program['agency'] }}. @if($tracksAgency) When they answer, tick below who was approved. @else Once they answer and the funds are ready, give the go signal and set the payout. @endif @break
                    @case('approved') The {{ $program['agency'] }} approved {{ $total->approved }} senior(s). Once the funds are ready, set the payout date. @break
                    @case('payout') The barangays give it and record each claim. After the payout day, close it: whoever did not come is a No Show and you set their next date. @break
                    @case('done') @if($isPension) {{ $total->claimed }} approved by the DSWD. @if($total->ready) {{ $total->ready }} on the waiting list will join the next batch. @endif @break @endif Everyone in this batch received the incentive. @break
                    @default No complete and verified application in this batch.
                @endswitch
            </p>
            @if($batch->notes)<p>{{ $batch->notes }}</p>@endif
        </div>
        <dl class="ib-counts">
            <div><dt>Applied</dt><dd>{{ $total->applied }}</dd></div>
            <div><dt>To verify</dt><dd>{{ $total->to_verify }}</dd></div>
            <div><dt>Returned</dt><dd>{{ $total->returned }}</dd></div>
            <div><dt>Verified</dt><dd>{{ $total->verified }}</dd></div>
            <div><dt>{{ $isPension ? 'Approved' : 'Received' }}</dt><dd>{{ $total->claimed }}</dd></div>
            @if($isPension && $batch->slots)<div><dt>Slots</dt><dd>{{ $batch->slots }}</dd></div>@endif
        </dl>
        <div class="ib-actions">
            @if($isOpen)
                <button type="button" class="btn btn-outline-success" data-open-dialog="deadlineDialog">Change deadline</button>
                <button type="button" class="btn btn-outline-danger" data-open-dialog="closeDialog">Close now</button>
            @elseif($stage === 'ready' && !$isPension)
                <button type="button" class="btn btn-success" data-open-dialog="submitDialog">Submit list to {{ $program['agency'] }}</button>
            @elseif(($stage === 'approved' || ($stage === 'submitted' && !$tracksAgency)) && !$isPension)
                <button type="button" class="btn btn-success" data-open-dialog="payoutDialog">Schedule payout</button>
            @endif
        </div>
    </section>

    @foreach($payouts as $payout)
        <section class="ib-card">
            <div class="ib-card-main">
                <h3>{{ $payout->title }}</h3>
                <p>{{ \Carbon\Carbon::parse($payout->payout_date)->format('M d, Y') }}@if($payout->payout_time), {{ $payout->payout_time }}@endif · {{ $payout->venue }}</p>
            </div>
            <dl class="ib-counts"><div><dt>Received</dt><dd>{{ $payout->claimed }} of {{ $payout->total }}</dd></div></dl>
            <a href="{{ route('admin.reports.incentives.list', ['batch' => $payout->id]) }}" target="_blank" class="btn btn-outline-success">Print payout list</a>
            @if($payout->release_id)<a href="{{ route('admin.head.allowances.view', $payout->release_id) }}" class="btn btn-success">Open payout</a>@endif
        </section>
    @endforeach

    @if($isPension)
        @include('admin.head.incentives._pension_ranking')
    @else
    @if($stage === 'submitted' && $tracksAgency && $awaitingAgency->isNotEmpty())
        <form method="POST" action="{{ route('admin.head.incentive_batches.agency', $batch->id) }}" class="ib-panel"
              data-confirm="Save the agency's answer? The ticked seniors are approved. The others are told the reason and can apply again in the next batch."
              data-confirm-title="Save the agency's answer" data-confirm-ok="Save and notify" data-confirm-tone="success">
            @csrf
            <div class="ib-head">
                <h2>Answer of the {{ $program['agency'] }}</h2>
                <a href="{{ route('admin.reports.incentives.list', ['application_batch' => $batch->id]) }}" target="_blank" class="btn btn-sm btn-outline-success">Print list</a>
            </div>
            <p class="ib-note mt-0 mb-2">Everyone is ticked. Untick the seniors the agency did not approve.</p>
            <table class="table align-middle mb-0 ib-table">
                <thead><tr><th>Approved</th><th>Barangay</th><th>Bracket</th><th>Amount</th></tr></thead>
                <tbody>
                    @foreach($awaitingAgency as $row)
                        @php($problem = $problems[$row->senior_id] ?? null)
                        <tr>
                            <td data-label="Approved">
                                <label class="ib-pick"><input type="checkbox" class="form-check-input" name="approved[]" value="{{ $row->id }}" @checked(!old('_token') || in_array($row->id, array_map('intval', (array) old('approved', [])), true))> <span class="ib-pick-name">{{ $row->full_name }}</span></label>
                                @if($problem)<span class="ib-state is-returned d-inline-block mt-1">{{ $problemLabels[$problem] }}</span>@endif
                            </td>
                            <td data-label="Barangay">{{ $row->barangay_name ?? '—' }}</td>
                            <td data-label="Bracket">{{ $row->bracket }}</td>
                            <td data-label="Amount">{{ $row->amount_label }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <label class="form-label mt-3" for="agencyReason">Reason for those not approved</label>
            <input type="text" id="agencyReason" name="reason" class="form-control" maxlength="300" placeholder="e.g. Already received this bracket from the province" value="{{ old('reason') }}">
            <label class="ib-consent mt-3">
                <input type="checkbox" name="answer_confirmed" value="1" class="form-check-input" required>
                <span>This is the official answer of the {{ $program['agency'] }} for this list.</span>
            </label>
            @if(collect($problems)->only($awaitingAgency->pluck('senior_id'))->isNotEmpty())
                <p class="alert alert-warning py-2 mt-3 mb-0">Seniors marked deceased, moved or archived will not be included in the payout even if approved.</p>
            @endif
            <div class="ib-foot"><button type="submit" class="btn btn-success">Save the agency's answer</button></div>
        </form>
    @endif
    <section class="ib-panel">
        <div class="ib-head">
            <h2>Masterlist</h2>
            @if($masterlist->isNotEmpty())<a href="{{ route('admin.reports.incentives.list', ['application_batch' => $batch->id]) }}" target="_blank" class="btn btn-sm btn-outline-success">Print masterlist</a>@endif
        </div>
        @if($masterlist->isEmpty())
            @include('partials.empty_state', ['icon' => 'bi-list-check', 'boxed' => true, 'title' => 'Complete and verified applications will be listed here.'])
        @else
            <table class="table align-middle mb-0 ib-table">
                <thead><tr><th>Senior</th><th>Barangay</th><th>Bracket</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach($masterlist as $row)
                        <tr>
                            <td data-label="Senior"><strong>{{ $row->full_name }}</strong></td>
                            <td data-label="Barangay">{{ $row->barangay_name ?? '—' }}</td>
                            <td data-label="Bracket">{{ $row->bracket }}</td>
                            <td data-label="Amount">{{ $row->amount_label }}</td>
                            <td data-label="Status"><span class="ib-state is-verified">{{ $row->step_status === 'Endorsed' && !empty($row->agency_approved_at) ? 'Approved' : (['Endorsed' => 'Submitted', 'Claimed' => 'Received'][$row->step_status] ?? $row->step_status) }}</span>
                                @if(isset($problems[$row->senior_id]))<span class="ib-state is-returned d-inline-block mt-1">{{ $problemLabels[$problems[$row->senior_id]] }}</span>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="ib-note"><strong>Total: {{ $masterlist->count() }} senior(s), ₱{{ number_format($masterlist->sum('amount'), 2) }}</strong></p>
        @endif
    </section>
    @endif

    @if($masterlist->isNotEmpty() || $budget->checking_count)
        <section class="ib-panel" id="budget">
            <h2>Budget</h2>
            <div class="ib-budget">
                <div><span>In the masterlist</span><strong>₱{{ number_format($budget->listed, 2) }}{{ $budget->per }}</strong><small>To request from the {{ $program['agency'] }}</small></div>
                <div><span>Approved by the agency</span><strong>₱{{ number_format($budget->approved, 2) }}{{ $budget->per }}</strong></div>
                <div><span>Already given</span><strong>₱{{ number_format($budget->given, 2) }}{{ $budget->per }}</strong></div>
                @if($budget->checking_count)<div><span>Still being checked</span><strong>₱{{ number_format($budget->checking, 2) }}{{ $budget->per }}</strong><small>{{ $budget->checking_count }} application(s); added if they pass</small></div>@endif
            </div>
            @if($budget->rows->isNotEmpty())
                <table class="table align-middle mb-0 ib-table">
                    <thead><tr><th>Bracket</th><th>Amount each</th><th>Seniors</th><th>Total</th></tr></thead>
                    <tbody>
                        @foreach($budget->rows as $line)
                            <tr><td data-label="Bracket">{{ $line->bracket }}</td><td data-label="Amount each">₱{{ number_format($line->amount, 2) }}{{ $budget->per }}</td><td data-label="Seniors">{{ $line->seniors }}</td><td data-label="Total"><strong>₱{{ number_format($line->total, 2) }}{{ $budget->per }}</strong></td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    @endif

    @include('admin.head.incentives._applicants_live', ['live' => $isOpen])

    <section class="ib-panel">
        <h2>By barangay</h2>
        @include('admin.head.incentives._barangay_table')
    </section>

    @if($progress->waiting->isNotEmpty())
        <section class="ib-panel">
            <h2>Eligible, not yet applied</h2>
            <table class="table align-middle mb-0 ib-table">
                <thead><tr><th>Senior</th><th>Barangay</th><th>Bracket</th><th>Amount</th></tr></thead>
                <tbody>
                    @foreach($progress->waiting as $senior)
                        <tr><td data-label="Senior">{{ $senior->last_name }}, {{ $senior->first_name }}</td><td data-label="Barangay">{{ $senior->barangay_name ?? '—' }}</td><td data-label="Bracket">{{ $senior->bracket }}@if(!empty($senior->late)) <span class="badge text-bg-warning">Late claim</span>@endif @if(!empty($senior->early)) <span class="badge text-bg-info">Before birthday</span>@endif</td><td data-label="Amount">{{ $senior->amount_label }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif

    @if($isOpen)
        <dialog class="ib-dialog" id="deadlineDialog" aria-labelledby="deadlineTitle">
            <form method="POST" action="{{ route('admin.head.incentive_batches.deadline', $batch->id) }}">
                @csrf
                <h2 id="deadlineTitle">Change deadline</h2>
                <label class="form-label" for="newDeadline">New deadline</label>
                <input type="date" id="newDeadline" name="deadline" class="form-control" min="{{ today()->toDateString() }}" value="{{ substr($batch->deadline, 0, 10) }}" required>
                <div class="ib-foot">
                    <button type="button" class="btn btn-outline-secondary" data-close-dialog>Cancel</button>
                    <button type="submit" class="btn btn-success">Save and notify</button>
                </div>
            </form>
        </dialog>
        <dialog class="ib-dialog" id="closeDialog" aria-labelledby="closeTitle">
            <form method="POST" action="{{ route('admin.head.incentive_batches.close', $batch->id) }}">
                @csrf
                <h2 id="closeTitle">Close this batch?</h2>
                <p>Seniors can no longer apply. The {{ $total->waiting }} who have not applied will wait for the next batch. A closed batch cannot be opened again.</p>
                <div class="ib-foot">
                    <button type="button" class="btn btn-outline-secondary" data-close-dialog>Cancel</button>
                    <button type="submit" class="btn btn-danger">Close batch</button>
                </div>
            </form>
        </dialog>
    @elseif($stage === 'ready' && !$isPension)
        <dialog class="ib-dialog" id="submitDialog" aria-labelledby="submitTitle">
            <form method="POST" action="{{ route('admin.head.incentive_batches.submit', $batch->id) }}">
                @csrf
                <h2 id="submitTitle">Submit the list to {{ $program['agency'] }}?</h2>
                <p>{{ $total->ready }} verified senior(s) will be in the masterlist and will be notified.@unless($isPension) Total to request: <strong>₱{{ number_format($masterlist->where('step_status', 'Verified')->sum('amount'), 2) }}</strong>.@endunless</p>
                @if($total->returned)<p class="ib-deadline">{{ $total->returned }} returned application(s) were not corrected. They will not be included and can apply again in the next batch.</p>@endif
                <p class="mb-0">Print the masterlist and bring it to the {{ $program['agency'] }}. The system does not send it to them.</p>
                <div class="ib-foot">
                    <button type="button" class="btn btn-outline-secondary" data-close-dialog>Cancel</button>
                    <button type="submit" class="btn btn-success">Submit list</button>
                </div>
            </form>
        </dialog>
    @elseif(($stage === 'approved' || ($stage === 'submitted' && !$tracksAgency)) && !$isPension)
        @php($blocked = $approvedRows->filter(fn ($row) => isset($problems[$row->senior_id])))
        <dialog class="ib-dialog" id="payoutDialog" aria-labelledby="payoutTitle">
            <form method="POST" action="{{ route('admin.head.incentive_batches.payout', $batch->id) }}">
                @csrf
                <h2 id="payoutTitle">Schedule payout</h2>
                <p>{{ $approvedRows->count() - $blocked->count() }} approved senior(s) will be scheduled and notified. Total to give: <strong>₱{{ number_format($approvedRows->sum('amount') - $blocked->sum('amount'), 2) }}</strong>.</p>
                @if($blocked->isNotEmpty())
                    <div class="alert alert-warning py-2">
                        <strong>Not included:</strong>
                        <ul class="mb-0">
                            @foreach($blocked as $row)<li>{{ $row->full_name }} ({{ $row->barangay_name ?? 'No barangay' }}): {{ $problemLabels[$problems[$row->senior_id]] }}</li>@endforeach
                        </ul>
                    </div>
                @endif
                <label class="ib-consent">
                    <input type="checkbox" name="go_signal" value="1" class="form-check-input" required @checked(old('go_signal'))>
                    <span>As the OSCA Head, I give the go signal: the funds for this payout are ready.</span>
                </label>
                <label class="form-label" for="payTitle">Title</label>
                <input type="text" id="payTitle" name="title" class="form-control" maxlength="150" required value="{{ old('title', \Illuminate\Support\Str::limit($batch->title, 140, '') . ' payout') }}">
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label" for="payDate">Date</label>
                        <input type="date" id="payDate" name="payout_date" class="form-control" min="{{ today()->addDay()->toDateString() }}" required value="{{ old('payout_date') }}">
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="payTime">Time</label>
                        <input type="text" id="payTime" name="payout_time" class="form-control" maxlength="40" placeholder="e.g. 8:00 AM" value="{{ old('payout_time') }}">
                    </div>
                </div>
                <label class="form-label" for="payVenue">Place</label>
                <input type="text" id="payVenue" name="venue" class="form-control" maxlength="255" required placeholder="e.g. Bansud Municipal Gym" value="{{ old('venue') }}">
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label" for="payMode">How</label>
                        <select id="payMode" name="mode" class="form-select">
                            @foreach(\App\Services\SeniorIncentives::PAYOUT_MODES as $value => $label)<option value="{{ $value }}" @selected(old('mode') === $value)>{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="payBarangay">Barangay</label>
                        <select id="payBarangay" name="barangay_id" class="form-select">
                            <option value="">All barangays</option>
                            @foreach($barangays as $barangay)<option value="{{ $barangay->id }}" @selected((string) old('barangay_id') === (string) $barangay->id)>{{ $barangay->name }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <label class="form-label" for="payNotes">Notes (optional)</label>
                <textarea id="payNotes" name="notes" class="form-control" rows="2" maxlength="1000">{{ old('notes') }}</textarea>
                <div class="ib-foot">
                    <button type="button" class="btn btn-outline-secondary" data-close-dialog>Cancel</button>
                    <button type="submit" class="btn btn-success">Schedule and notify</button>
                </div>
            </form>
        </dialog>
    @endif
@endsection

@push('scripts')
    @include('admin.head.incentives._dialog_script')
@endpush
