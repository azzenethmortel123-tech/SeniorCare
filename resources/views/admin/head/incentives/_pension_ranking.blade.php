{{-- DSWD Social Pension on the batch page: the ranking, choosing who fills the slots, and the DSWD's answer.
     Needs $batch, $stage, $isOpen, $ranking, $suggested, $withAgency, $masterlist. --}}
@php
    $slots = $batch->slots ?? null;
    $points = \App\Services\SocialPension::POINTS;
    $choosing = $stage === 'ready';
    $picked = array_map('intval', (array) old('applications', $suggested));
    $approvedRows = $masterlist->where('step_status', 'Claimed');
@endphp

@if($stage === 'submitted')
    <form method="POST" action="{{ route('admin.head.incentive_batches.approve', $batch->id) }}" class="ib-panel"
          data-confirm="Save the DSWD's answer? The ticked seniors become social pensioners. The others go back to the waiting list. They will all be notified."
          data-confirm-title="Save the DSWD's answer" data-confirm-ok="Save and notify" data-confirm-tone="success">
        @csrf
        <div class="ib-head">
            <h2>With the DSWD</h2>
            <a href="{{ route('admin.reports.incentives.list', ['application_batch' => $batch->id]) }}" target="_blank" class="btn btn-sm btn-outline-success">Print list</a>
        </div>
        <p class="ib-note mt-0 mb-2">Tick the seniors the DSWD approved. Those not ticked stay on the waiting list.</p>
        <table class="table align-middle mb-0 ib-table">
            <thead><tr><th>Approved</th><th>Senior</th><th>Barangay</th><th>Age</th></tr></thead>
            <tbody>
                @foreach($withAgency as $row)
                    <tr>
                        <td data-label="Approved"><label class="ib-pick"><input type="checkbox" class="form-check-input" name="approved[]" value="{{ $row->application_id }}"> <span class="ib-pick-name">{{ $row->full_name }}</span></label></td>
                        <td data-label="Senior"><strong>{{ $row->full_name }}</strong></td>
                        <td data-label="Barangay">{{ $row->barangay_name ?? '—' }}</td>
                        <td data-label="Age">{{ $row->current_age }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <label class="ib-consent mt-3">
            <input type="checkbox" name="go_signal" value="1" class="form-check-input" required>
            <span>This is the DSWD's official answer for this list.</span>
        </label>
        <div class="ib-foot"><button type="submit" class="btn btn-success">Save the DSWD's answer</button></div>
    </form>
@endif

@if($approvedRows->isNotEmpty())
    <section class="ib-panel">
        <div class="ib-head">
            <h2>Approved by the DSWD ({{ $approvedRows->count() }})</h2>
            <a href="{{ route('admin.head.pension_roster') }}" class="btn btn-sm btn-success">Open pension roster</a>
        </div>
        <p class="ib-note mt-0 mb-2">Include them in the next pension roster. Their payouts then follow the usual pension process.</p>
        <table class="table align-middle mb-0 ib-table">
            <thead><tr><th>Senior</th><th>Barangay</th><th>OSCA ID</th><th>Amount</th></tr></thead>
            <tbody>
                @foreach($approvedRows as $row)
                    <tr><td data-label="Senior"><strong>{{ $row->full_name }}</strong></td><td data-label="Barangay">{{ $row->barangay_name ?? '—' }}</td><td data-label="OSCA ID">{{ $row->osca_id_no ?: '—' }}</td><td data-label="Amount">{{ $row->amount_label }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endif

<form method="POST" action="{{ route('admin.head.incentive_batches.submit', $batch->id) }}" class="ib-panel" id="rankingForm"
      data-confirm="Submit the chosen seniors to the DSWD? The others stay on the waiting list, and everyone is notified of their own result."
      data-confirm-title="Submit the list" data-confirm-ok="Submit list" data-confirm-tone="success">
    @csrf
    <div class="ib-head">
        <h2>{{ in_array($stage, ['submitted', 'done'], true) ? 'Waiting list' : 'Priority ranking' }}</h2>
        @if($choosing && $ranking->isNotEmpty())<strong id="pickCount" aria-live="polite"></strong>@endif
    </div>
    @if($ranking->isEmpty())
        @include('partials.empty_state', ['icon' => 'bi-list-ol', 'boxed' => true, 'title' => in_array($stage, ['submitted', 'done'], true) ? 'No one is on the waiting list.' : 'Verified applicants will be ranked here.'])
    @else
        <p class="ib-note mt-0 mb-2">This is OSCA's suggested order for endorsement, not the official list of social pensioners. The DSWD validates each endorsed senior and decides who is approved.</p>
        <details class="ib-more mb-2">
            <summary>How the ranking works</summary>
            <ul>
                <li>Age: {{ $points['age_per_year'] }} point for each year above 60 (up to {{ $points['age_max'] }}).</li>
                <li>Disability or serious illness: {{ $points['condition'] }} points (PWD, bedridden, or an illness such as heart disease, cancer, stroke, kidney disease or diabetes).</li>
                <li>Waiting: {{ $points['wait_per_month'] }} point for each month since they applied (up to {{ $points['wait_max'] }}).</li>
                <li>Same points: the older senior is first. The ranking only suggests; the OSCA Head decides who is endorsed, and the DSWD decides who is approved.</li>
            </ul>
        </details>
        <table class="table align-middle mb-0 ib-table">
            <thead><tr>@if($choosing)<th>Choose</th>@endif<th>Rank</th><th>Senior</th><th>Barangay</th><th>Points</th><th>Why</th></tr></thead>
            <tbody>
                @foreach($ranking as $row)
                    <tr class="{{ $row->problem ? 'ib-off' : '' }}">
                        @if($choosing)<td data-label="Choose"><label class="ib-pick"><input type="checkbox" class="form-check-input" name="applications[]" value="{{ $row->application_id }}" data-suggested="{{ in_array((int) $row->application_id, $suggested, true) ? 1 : 0 }}" @checked(!$row->problem && in_array((int) $row->application_id, $picked, true)) @disabled($row->problem) aria-label="Choose {{ $row->full_name }}"> <span class="ib-pick-name">#{{ $row->rank }} {{ $row->full_name }}</span></label></td>@endif
                        <td data-label="Rank"><strong>{{ $row->rank }}</strong></td>
                        <td data-label="Senior"><div><strong>{{ $row->full_name }}</strong><small>Age {{ $row->current_age }}</small></div></td>
                        <td data-label="Barangay">{{ $row->barangay_name ?? '—' }}</td>
                        <td data-label="Points"><strong>{{ $row->points }}</strong></td>
                        <td data-label="Why"><div>
                            @if($row->problem)<span class="ib-state is-returned">{{ $row->problem }}</span>
                            @else
                                Age {{ $row->age_points }}@if($row->condition_points) · {{ $row->conditions }} {{ $row->condition_points }}@endif · Waiting {{ $row->wait_points }}
                                <small>Applied {{ $row->since->format('M d, Y') }}</small>
                            @endif
                        </div></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if($choosing)
            <div id="pickReason" hidden>
                <label class="form-label fw-bold mt-3" for="pickReasonText">Why is the list different from the suggested ranking?</label>
                <textarea id="pickReasonText" name="reason" class="form-control" rows="2" maxlength="500" placeholder="e.g. Verified by the social worker as more urgent">{{ old('reason') }}</textarea>
            </div>
            <div class="ib-foot"><button type="submit" class="btn btn-success" id="pickSubmit">Submit list to the DSWD</button></div>
        @endif
    @endif
</form>

@if($choosing && $ranking->isNotEmpty())
    @push('scripts')
        <script>
            (() => {
                const form = document.getElementById('rankingForm');
                const boxes = [...form.querySelectorAll('input[name="applications[]"]')];
                const slots = {{ (int) $slots }};
                const reason = document.getElementById('pickReason');
                const sync = () => {
                    const count = boxes.filter((box) => box.checked).length;
                    const changed = boxes.some((box) => box.checked !== (box.dataset.suggested === '1'));
                    const label = document.getElementById('pickCount');
                    label.textContent = slots ? `${count} of ${slots} slot(s) chosen` : `${count} chosen`;
                    label.style.color = slots && count > slots ? '#912018' : '#225026';
                    document.getElementById('pickSubmit').disabled = count === 0 || (slots > 0 && count > slots);
                    reason.hidden = !changed;
                    document.getElementById('pickReasonText').required = changed;
                };
                form.addEventListener('change', sync);
                sync();
            })();
        </script>
    @endpush
@endif
