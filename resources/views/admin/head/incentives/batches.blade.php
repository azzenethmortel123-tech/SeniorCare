@extends('admin.head.layout')
@section('title', 'Financial Incentives')
@section('page_title', 'Financial Incentives')
@section('page_subtitle', 'Open a batch so seniors can apply, until the deadline you set')

@section('content')
    @include('admin.head.incentives._styles')
    @include('admin.head.partials.incentive_tabs', ['active' => 'batches'])
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    @if(!$ready)
        <div class="alert alert-warning">Run the latest migration first. Until then, seniors can apply at any time.</div>
    @else
        <div class="ib-head">
            <h2>Open Now</h2>
            @if($programs)<button type="button" class="btn btn-success" data-open-dialog="openBatchDialog"><i class="bi bi-plus-lg"></i> Open a batch</button>@endif
        </div>
        @forelse($open as $batch)
            <section class="ib-card">
                <div class="ib-card-main">
                    <h3>{{ $batch->title }}</h3>
                    <p>{{ $allPrograms[$batch->program]['label'] ?? $batch->program }} · {{ \App\Services\IncentiveBatches::bracketText($batch) }}</p>
                    <p class="ib-deadline"><i class="bi bi-clock"></i> Until {{ \Carbon\Carbon::parse($batch->deadline)->format('M d, Y') }}</p>
                </div>
                <dl class="ib-counts">
                    <div><dt>Applied</dt><dd>{{ $batch->counts->applied }}</dd></div>
                    <div><dt>To verify</dt><dd>{{ $batch->counts->to_verify }}</dd></div>
                    <div><dt>Not yet applied</dt><dd>{{ $batch->counts->waiting }}</dd></div>
                </dl>
                <a href="{{ route('admin.head.incentive_batches.show', $batch->id) }}" class="btn btn-outline-success">View</a>
            </section>
            @include('admin.head.incentives._applicants_live', ['applicants' => $batch->applicants, 'live' => true])
        @empty
            @include('partials.empty_state', ['icon' => 'bi-gift', 'boxed' => true, 'title' => 'No open batch', 'text' => 'Seniors can see their bracket and amount, but cannot apply yet.'])
        @endforelse

        @if($closed->isNotEmpty())
            <div class="ib-head mt-4"><h2>Closed</h2></div>
            @foreach($closed as $batch)
                <section class="ib-card">
                    <div class="ib-card-main">
                        <h3>{{ $batch->title }}</h3>
                        <p>{{ $allPrograms[$batch->program]['label'] ?? $batch->program }} · {{ \App\Services\IncentiveBatches::bracketText($batch) }} · Closed {{ \Carbon\Carbon::parse($batch->closed_at ?: $batch->deadline)->format('M d, Y') }}</p>
                        <p class="mt-1"><span class="ib-state {{ ['ready' => 'is-pending', 'submitted' => 'is-pending', 'payout' => 'is-verified', 'done' => 'is-verified'][$batch->stage] ?? '' }}">{{ \App\Services\IncentiveBatches::stageLabel($batch, $batch->stage) }}</span></p>
                    </div>
                    <dl class="ib-counts">
                        <div><dt>Applied</dt><dd>{{ $batch->counts->applied }}</dd></div>
                        <div><dt>Verified</dt><dd>{{ $batch->counts->verified }}</dd></div>
                        <div><dt>{{ \App\Services\SocialPension::is($batch->program) ? 'Approved' : 'Received' }}</dt><dd>{{ $batch->counts->claimed }}</dd></div>
                    </dl>
                    <a href="{{ route('admin.head.incentive_batches.show', $batch->id) }}" class="btn {{ in_array($batch->stage, ['ready', 'submitted'], true) ? 'btn-success' : 'btn-outline-success' }}">{{ ['ready' => 'Submit list', 'submitted' => \App\Services\SocialPension::is($batch->program) ? 'DSWD answer' : 'Set payout'][$batch->stage] ?? 'View' }}</a>
                </section>
            @endforeach
        @endif

        <p class="ib-note">Brackets, amounts and requirements are set in <a href="{{ route('admin.head.services') }}">Service Applications</a>, under the service setup.</p>

        <dialog class="ib-dialog" id="openBatchDialog" aria-labelledby="openBatchTitle">
            <form method="POST" action="{{ route('admin.head.incentive_batches.store') }}">
                @csrf
                <h2 id="openBatchTitle">Open a Batch</h2>
                <label class="form-label" for="ibProgram">Incentive</label>
                <select id="ibProgram" name="program" class="form-select" required>
                    @foreach($programs as $key => $rules)
                        <option value="{{ $key }}" @selected(old('program') === $key) @disabled($openByProgram->has($key))>{{ $rules['label'] }}{{ $openByProgram->has($key) ? ' (already open)' : '' }}</option>
                    @endforeach
                </select>
                <label class="form-label" for="ibTitle">Batch name</label>
                <input id="ibTitle" name="title" class="form-control" maxlength="150" required value="{{ old('title') }}" placeholder="e.g. Provincial Incentive, 1st batch {{ now()->year }}">
                <span class="form-label d-block">Age brackets</span>
                @foreach($programs as $key => $rules)
                    <div class="ib-brackets" data-brackets="{{ $key }}" role="group" aria-label="Age brackets" hidden>
                        @foreach(\App\Services\IncentiveBatches::bracketChoices($key) as $age => $label)
                            <label><input type="checkbox" name="brackets[]" value="{{ $age }}" @checked(old('program') !== $key || in_array($age, (array) old('brackets', [])))> {{ $label }}</label>
                        @endforeach
                    </div>
                @endforeach
                <div id="ibSlotsBox" hidden>
                    <label class="form-label" for="ibSlots">Slots from the DSWD</label>
                    <input type="number" id="ibSlots" name="slots" class="form-control" min="1" max="5000" inputmode="numeric" value="{{ old('slots') }}" placeholder="e.g. 20">
                    <p class="ib-note mt-1">Only seniors who meet the 4 conditions can apply. The waiting list joins this batch on its own.</p>
                </div>
                <label class="form-label" for="ibDeadline">Deadline of requirements</label>
                <input type="date" id="ibDeadline" name="deadline" class="form-control" min="{{ today()->toDateString() }}" required value="{{ old('deadline') }}">
                <label class="form-label" for="ibNotes">Notes (optional, for the office)</label>
                <textarea id="ibNotes" name="notes" class="form-control" rows="2" maxlength="1000">{{ old('notes') }}</textarea>
                <p class="ib-note">All eligible seniors who have not applied, and their barangays, will be notified.</p>
                <div class="ib-foot">
                    <button type="button" class="btn btn-outline-secondary" data-close-dialog>Cancel</button>
                    <button type="submit" class="btn btn-success">Open and notify</button>
                </div>
            </form>
        </dialog>
    @endif
@endsection

@push('scripts')
    @include('admin.head.incentives._dialog_script')
    <script>
        (() => {
            const program = document.getElementById('ibProgram');
            if (!program) return;
            // Only the brackets of the chosen incentive are shown and sent.
            const sync = () => document.querySelectorAll('[data-brackets]').forEach((box) => {
                box.hidden = box.dataset.brackets !== program.value;
                box.querySelectorAll('input').forEach((input) => { input.disabled = box.hidden; });
                const slots = document.getElementById('ibSlots');
                slots.required = program.value === 'social_pension';
                slots.disabled = !slots.required;
                document.getElementById('ibSlotsBox').hidden = !slots.required;
            });
            program.addEventListener('change', sync);
            sync();
            @if($errors->any()) document.getElementById('openBatchDialog').showModal(); @endif
        })();
    </script>
@endpush
