@extends('admin.encoder.layout')
@section('title', 'Financial Incentives')
@section('page_title', 'Financial Incentives')
@section('page_subtitle', 'Check the requirements, then verify or return the application')

@section('content')
    @include('admin.head.incentives._styles')
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    @php
        $filters = array_filter(['program' => $program, 'barangay' => request('barangay'), 'search' => request('search')]);
        $tabUrl = fn ($key) => route('admin.encoder.incentives', $filters + ['status' => $key]);
        $count = fn ($key, $tone) => $counts[$key] ? [[$counts[$key], $tone, $counts[$key] . ' application(s)']] : [];
    @endphp
    @include('partials.module_tabs', ['label' => 'Incentive applications', 'tabs' => [
        ['url' => $tabUrl('pending'), 'icon' => 'bi-file-earmark-check', 'label' => 'To verify', 'active' => $tab === 'pending', 'pills' => $count('pending', 'gold')],
        ['url' => $tabUrl('returned'), 'icon' => 'bi-arrow-return-left', 'label' => 'Returned', 'active' => $tab === 'returned', 'pills' => $count('returned', '')],
        ['url' => $tabUrl('verified'), 'icon' => 'bi-check2-circle', 'label' => 'Verified', 'active' => $tab === 'verified', 'pills' => $count('verified', '')],
        ['url' => $tabUrl('payout'), 'icon' => 'bi-cash-coin', 'label' => 'For payout', 'active' => $tab === 'payout', 'pills' => $count('payout', 'gold')],
        ['url' => $tabUrl('claimed'), 'icon' => 'bi-bag-check', 'label' => 'Received', 'active' => $tab === 'claimed', 'pills' => $count('claimed', '')],
        ['url' => $tabUrl('all'), 'icon' => 'bi-list-ul', 'label' => 'All', 'active' => $tab === 'all'],
    ]])

    @if($tab === 'payout')
        @foreach($records->groupBy('payout_batch_id') as $payoutId => $group)
            <section class="ib-card">
                <div class="ib-card-main">
                    <h3>{{ $group[0]->batch_title }}</h3>
                    <p>{{ \Carbon\Carbon::parse($group[0]->payout_date)->format('M d, Y') }}@if($group[0]->payout_time), {{ $group[0]->payout_time }}@endif · {{ $group[0]->venue }}</p>
                </div>
                <dl class="ib-counts"><div><dt>Not yet received</dt><dd>{{ $group->count() }}</dd></div></dl>
                @if($payoutId)<a href="{{ route('admin.encoder.incentives.list', ['batch' => $payoutId]) }}" target="_blank" class="btn btn-outline-success">Print payout list</a>@endif
            </section>
        @endforeach
    @endif

    <section class="ib-panel">
        <form method="GET" action="{{ route('admin.encoder.incentives') }}" class="ib-filter">
            <input type="hidden" name="status" value="{{ $tab }}">
            <input type="search" name="search" class="form-control" placeholder="Senior's name" aria-label="Senior's name" value="{{ request('search') }}">
            <select name="program" class="form-select" aria-label="Incentive" onchange="this.form.submit()">
                <option value="">All incentives</option>
                @foreach($programs as $key => $rules)<option value="{{ $key }}" @selected($program === $key)>{{ $rules['label'] }}</option>@endforeach
            </select>
            <select name="barangay" class="form-select" aria-label="Barangay" onchange="this.form.submit()">
                <option value="">All barangays</option>
                @foreach($barangays as $barangay)<option value="{{ $barangay->id }}" @selected((string) request('barangay') === (string) $barangay->id)>{{ $barangay->name }}</option>@endforeach
            </select>
            <button type="submit" class="btn btn-success">Search</button>
        </form>

        @if($records->isEmpty())
            @include('partials.empty_state', ['icon' => 'bi-gift', 'boxed' => true, 'title' => ['pending' => 'No application to verify.', 'returned' => 'No application is waiting for a correction.', 'verified' => 'No verified application waiting for a payout.', 'payout' => 'No one is scheduled for a payout.', 'claimed' => 'No incentive recorded as received yet.', 'all' => 'No incentive application yet.'][$tab]])
        @else
            <table class="table align-middle mb-0 ib-table">
                <thead><tr><th>Senior</th><th>Incentive</th><th>Requirements sent</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    @foreach($records as $record)
                        @php $files = \App\Services\RequirementDocuments::filesOf($record->requirement_file_path, $record->requirement_file_name); @endphp
                        <tr>
                            <td data-label="Senior"><div><strong>{{ $record->last_name }}, {{ $record->first_name }}</strong><small>Age {{ $record->current_age }} · {{ $record->barangay_name ?? 'No barangay' }}</small></div></td>
                            <td data-label="Incentive"><div>{{ $record->program_label }}<small>{{ $record->bracket }} · {{ $record->amount_label }}</small></div></td>
                            <td data-label="Requirements sent"><div>
                                @forelse($files as $index => $file)
                                    <a class="ib-file" href="{{ route('admin.applications.documents.file', ['id' => $record->application_id, 'index' => $index]) }}" target="_blank" rel="noopener" title="{{ $file['name'] }}"><i class="bi bi-paperclip"></i> {{ $file['label'] }}</a>
                                @empty
                                    <span class="text-muted">No file</span>
                                @endforelse
                                @if(($record->originals_pending ?? 0) > 0)<small class="ib-deadline">{{ $record->originals_pending }} original(s) not yet handed in</small>@endif
                            </div></td>
                            <td data-label="Status"><div>
                                <span class="ib-state is-{{ $record->bucket }}">{{ ['returned' => 'Returned', 'pending' => 'To verify', 'endorsed' => 'List submitted', 'scheduled' => 'For payout', 'claimed' => 'Received'][\App\Services\SocialPension::is($record->program) ? '' : $record->bucket] ?? ($record->bucket === 'returned' ? 'Returned' : ($record->bucket === 'pending' ? 'To verify' : $record->step_label)) }}</span>
                                @if($record->bucket === 'returned')<small>{{ $record->document_request }}</small>@elseif($record->bucket === 'rejected' && $record->reject_reason)<small>{{ $record->reject_reason }}</small>@elseif($record->bucket === 'scheduled' && $record->payout_date)<small>{{ \Carbon\Carbon::parse($record->payout_date)->format('M d, Y') }}</small>@elseif($record->bucket === 'claimed' && ($record->claimed_by ?? null) === 'representative')<small>By {{ $record->representative_name }}</small>@endif
                            </div></td>
                            <td data-label="Action"><div class="ib-actions">
                                @if(count($files))<a href="{{ route('admin.applications.documents', $record->application_id) }}" class="btn btn-sm btn-outline-success">Check documents</a>@endif
                                @if(in_array($record->bucket, ['pending', 'returned'], true))
                                    <form method="POST" action="{{ route('admin.encoder.incentives.verify', $record->application_id) }}" data-confirm="The requirements of {{ $record->full_name }} are complete and correct?" data-confirm-ok="Verify" data-confirm-tone="success">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success">Verify</button>
                                    </form>
                                    @if($canReturn && $record->bucket === 'pending')
                                        <button type="button" class="btn btn-sm btn-outline-success" data-open-dialog="returnDialog" data-action="{{ route('admin.encoder.incentives.return', $record->application_id) }}" data-name="{{ $record->full_name }} · {{ $record->program_label }}">Return</button>
                                    @endif
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-open-dialog="rejectDialog" data-action="{{ route('admin.encoder.incentives.reject', $record->application_id) }}" data-name="{{ $record->full_name }} · {{ $record->program_label }}">Reject</button>
                                @endif
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        @if(in_array($tab, ['pending', 'returned'], true))<p class="ib-note">Return it if a document is missing or not clear: the senior can send it again. Reject it only if the senior is not qualified.</p>
        @elseif($tab === 'payout')<p class="ib-note">For viewing only. The barangay gives the payout and records who received it. Those who did not come get a follow-up date from the OSCA Head.</p>@endif
    </section>

    <dialog class="ib-dialog" id="returnDialog" aria-labelledby="returnTitle">
        <form method="POST">
            @csrf
            <h2 id="returnTitle">Return for Correction</h2>
            <p class="text-muted mb-0" data-dialog-name></p>
            <label class="form-label" for="returnReason">What to correct or add (the senior will see this)</label>
            <textarea id="returnReason" name="reason" class="form-control" rows="3" maxlength="500" required placeholder="e.g. Malabo ang Birth Certificate, mag-upload ng mas malinaw"></textarea>
            <div class="ib-foot">
                <button type="button" class="btn btn-outline-secondary" data-close-dialog>Cancel</button>
                <button type="submit" class="btn btn-success">Return and notify</button>
            </div>
        </form>
    </dialog>
    <dialog class="ib-dialog" id="rejectDialog" aria-labelledby="rejectTitle">
        <form method="POST">
            @csrf
            <h2 id="rejectTitle">Reject Application</h2>
            <p class="text-muted mb-0" data-dialog-name></p>
            <label class="form-label" for="rejectReason">Reason (the senior will see this)</label>
            <textarea id="rejectReason" name="reason" class="form-control" rows="3" maxlength="255" required></textarea>
            <div class="ib-foot">
                <button type="button" class="btn btn-outline-secondary" data-close-dialog>Cancel</button>
                <button type="submit" class="btn btn-danger">Reject</button>
            </div>
        </form>
    </dialog>
@endsection

@section('scripts')
    @include('admin.head.incentives._dialog_script')
@endsection
