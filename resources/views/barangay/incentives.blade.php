@extends('layouts.barangay')
@section('title', 'Financial Incentives')
@section('page_title', 'Financial Incentives')
@section('page_subtitle', 'Help your seniors prepare and send their requirements on time')

@section('content')
    @include('admin.head.incentives._styles')

    @forelse($batches as $batch)
        <section class="ib-card">
            <div class="ib-card-main">
                <h3>{{ \App\Services\SeniorIncentives::program($batch->program)['label'] }}</h3>
                <p>{{ \App\Services\IncentiveBatches::bracketText($batch) }}</p>
                <p class="ib-deadline">Until {{ \Carbon\Carbon::parse($batch->deadline)->format('M d, Y') }}</p>
                @if($batch->notes)<p>{{ $batch->notes }}</p>@endif
            </div>
            <dl class="ib-counts">
                <div><dt>Applied</dt><dd>{{ $batch->counts->applied }}</dd></div>
                <div><dt>Returned</dt><dd>{{ $batch->counts->returned }}</dd></div>
                <div><dt>Not yet applied</dt><dd>{{ $batch->counts->waiting }}</dd></div>
            </dl>
            @if($batch->counts->waiting > 0)
                <div class="ib-actions">
                    @if($batch->reminded)
                        <button type="button" class="btn btn-outline-secondary" disabled>Reminded today</button>
                    @else
                        <form method="POST" action="{{ route('barangay.incentives.remind', $batch->id) }}" data-confirm="Send a reminder to the {{ $batch->counts->waiting }} senior(s) who have not applied yet?" data-confirm-ok="Send" data-confirm-tone="success">
                            @csrf
                            <button type="submit" class="btn btn-success">Send reminder</button>
                        </form>
                    @endif
                </div>
            @endif
        </section>
    @empty
        @include('partials.empty_state', ['icon' => 'bi-gift', 'boxed' => true, 'class' => 'mb-3', 'title' => 'No incentive is open for application now', 'text' => 'You will be notified when the OSCA Head opens one.'])
    @endforelse

    @if($notAsked)
        <section class="ib-card">
            <div class="ib-card-main"><h3>Social Pension: {{ $notAsked }} senior(s) not yet asked</h3><p>Answer the 4 questions first ("Pension check"). Only those who meet all 4 can apply.</p></div>
            <a href="{{ route('barangay.seniors', ['pension_check' => 'none']) }}" class="btn btn-success">Answer the questions</a>
        </section>
    @endif

    @php
        $tabUrl = fn ($key) => route('barangay.incentives', array_filter(['status' => $key, 'search' => request('search')]));
        $count = fn ($key, $tone) => $counts[$key] ? [[$counts[$key], $tone, $counts[$key] . ' application(s)']] : [];
        $lastColumn = ['waiting' => 'Requirements', 'returned' => 'To correct', 'applied' => 'Status'][$tab];
    @endphp
    @include('partials.module_tabs', ['label' => 'Seniors', 'tabs' => [
        ['url' => $tabUrl('waiting'), 'icon' => 'bi-hourglass-split', 'label' => 'Not yet applied', 'active' => $tab === 'waiting', 'pills' => $count('waiting', 'gold')],
        ['url' => $tabUrl('returned'), 'icon' => 'bi-arrow-return-left', 'label' => 'Returned', 'active' => $tab === 'returned', 'pills' => $count('returned', 'red')],
        ['url' => $tabUrl('applied'), 'icon' => 'bi-check2-circle', 'label' => 'Applied', 'active' => $tab === 'applied', 'pills' => $count('applied', '')],
    ]])

    <section class="ib-panel">
        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        <form method="GET" action="{{ route('barangay.incentives') }}" class="ib-filter">
            <input type="hidden" name="status" value="{{ $tab }}">
            <input type="search" name="search" class="form-control" placeholder="Senior's name" aria-label="Senior's name" value="{{ request('search') }}">
            <button type="submit" class="btn btn-success">Search</button>
        </form>
        @if($records->isEmpty())
            @include('partials.empty_state', ['icon' => 'bi-people', 'boxed' => true, 'title' => ['waiting' => 'No senior of your barangay is waiting to apply.', 'returned' => 'No application was returned.', 'applied' => 'No senior of your barangay has applied yet.'][$tab]])
        @else
            <table class="table align-middle mb-0 ib-table">
                <thead><tr><th>Senior</th><th>Contact</th><th>Incentive</th><th>Amount</th><th>{{ $lastColumn }}</th></tr></thead>
                <tbody>
                    @foreach($records as $record)
                        <tr>
                            <td data-label="Senior"><div><strong>{{ $record->last_name }}, {{ $record->first_name }}</strong><small>Age {{ $record->current_age }}@if(in_array($record->mobility_status ?? null, ['Bedridden', 'Needs assistance'], true)) · {{ $record->mobility_status }}@endif</small></div></td>
                            <td data-label="Contact"><div>{{ ($record->phone ?? null) ?: 'No number' }}</div></td>
                            <td data-label="Incentive"><div>{{ $record->program_label }}<small>{{ $record->bracket }}</small></div></td>
                            <td data-label="Amount"><div>{{ $record->amount_label }}</div></td>
                            <td data-label="{{ $lastColumn }}"><div>
                                @if($tab === 'waiting')
                                    <details class="ib-more">
                                        <summary>See what to prepare</summary>
                                        <ul>@foreach(\App\Services\SeniorIncentives::program($record->program)['requirements'] as $requirement)<li>{{ $requirement }}</li>@endforeach</ul>
                                    </details>
                                    <a href="{{ route('barangay.incentives.apply', [$record->id, $record->program]) }}" class="btn btn-sm btn-success mt-2">Apply for the senior</a>
                                @elseif($tab === 'returned')
                                    {{ $record->document_request }}
                                    @php $correctionDue = \App\Services\SeniorIncentives::correctionDue($record); @endphp
                                    @if($correctionDue)<small>Upload until {{ $correctionDue->format('M d, Y') }}</small>@endif
                                    <form method="POST" action="{{ route('barangay.incentives.upload', $record->application_id) }}" enctype="multipart/form-data" class="ib-upload">
                                        @csrf
                                        <input type="file" name="documents[]" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,image/*" multiple required aria-label="Corrected document of {{ $record->full_name }}">
                                        <button type="submit" class="btn btn-sm btn-success">Send</button>
                                    </form>
                                @else
                                    <span class="ib-state is-{{ $record->bucket }}">{{ ['pending' => 'Being checked', 'returned' => 'Returned'][$record->bucket] ?? $record->step_label }}</span>
                                    @if($record->bucket === 'scheduled' && !empty($record->payout_date))<small>{{ \Carbon\Carbon::parse($record->payout_date)->format('M d, Y') }} · {{ $record->venue }}</small>@endif
                                    @if($record->bucket === 'rejected' && $record->reject_reason)<small>{{ $record->reject_reason }}</small>@endif
                                @endif
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
