@extends('admin.head.layout')
@section('title', $batch->title)
@section('page_title', $batch->title)
@section('page_subtitle', $program['label'] . ' · ' . \App\Services\IncentiveBatches::bracketText($batch))

@section('content')
    @include('admin.head.incentives._styles')
    @include('admin.head.partials.incentive_tabs', ['active' => 'batches'])
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <section class="ib-card">
        <div class="ib-card-main">
            <p class="ib-deadline">
                <span class="ib-state {{ $isOpen ? 'is-open' : '' }}">{{ $isOpen ? 'Open' : 'Closed' }}</span>
                {{ $isOpen ? 'Until' : 'Since' }} {{ \Carbon\Carbon::parse($isOpen ? $batch->deadline : ($batch->closed_at ?: $batch->deadline))->format('M d, Y') }}
            </p>
            <p>{{ $batch->notified_count }} senior(s) notified when it opened.</p>
            @if($batch->notes)<p>{{ $batch->notes }}</p>@endif
        </div>
        <dl class="ib-counts">
            <div><dt>Applied</dt><dd>{{ $progress->total->applied }}</dd></div>
            <div><dt>To verify</dt><dd>{{ $progress->total->to_verify }}</dd></div>
            <div><dt>Verified</dt><dd>{{ $progress->total->verified }}</dd></div>
            @if($isOpen)<div><dt>Not yet applied</dt><dd>{{ $progress->total->waiting }}</dd></div>@endif
        </dl>
        <div class="ib-actions">
            <a href="{{ route('admin.reports.incentives', ['program' => $batch->program]) }}" class="btn btn-success">Applicants</a>
            @if($isOpen)
                <button type="button" class="btn btn-outline-success" data-open-dialog="deadlineDialog">Change deadline</button>
                <button type="button" class="btn btn-outline-danger" data-open-dialog="closeDialog">Close now</button>
            @endif
        </div>
    </section>

    <section class="ib-panel">
        <h2>By barangay</h2>
        @if($progress->barangays->isEmpty())
            <div class="ib-empty">No eligible senior or application in this batch.</div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Barangay</th><th>Applied</th><th>To verify</th><th>Verified</th><th>Rejected</th>@if($isOpen)<th>Not yet applied</th>@endif</tr></thead>
                    <tbody>
                        @foreach($progress->barangays as $name => $row)
                            <tr><td>{{ $name }}</td><td>{{ $row->applied }}</td><td>{{ $row->to_verify }}</td><td>{{ $row->verified }}</td><td>{{ $row->rejected }}</td>@if($isOpen)<td>{{ $row->waiting }}</td>@endif</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if($progress->waiting->isNotEmpty())
        <section class="ib-panel">
            <h2>Eligible, not yet applied</h2>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Senior</th><th>Barangay</th><th>Bracket</th><th>Amount</th></tr></thead>
                    <tbody>
                        @foreach($progress->waiting as $senior)
                            <tr><td>{{ $senior->last_name }}, {{ $senior->first_name }}</td><td>{{ $senior->barangay_name ?? '—' }}</td><td>{{ $senior->bracket }}</td><td>{{ $senior->amount_label }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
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
                <p>Seniors can no longer apply. The {{ $progress->total->waiting }} who have not applied will wait for the next batch. A closed batch cannot be opened again.</p>
                <div class="ib-foot">
                    <button type="button" class="btn btn-outline-secondary" data-close-dialog>Cancel</button>
                    <button type="submit" class="btn btn-danger">Close batch</button>
                </div>
            </form>
        </dialog>
    @endif
@endsection

@push('scripts')
    @include('admin.head.incentives._dialog_script')
@endpush
