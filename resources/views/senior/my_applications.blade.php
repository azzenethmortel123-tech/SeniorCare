@extends('layouts.senior')

@section('title', __('My Applications'))
@section('page_title', __('My Applications'))
@section('page_subtitle', __('Track all your service applications here'))
@section('page_actions')
    <a href="{{ route('senior.services') }}" class="sc-btn"><i class="bi bi-plus-lg"></i> {{ __('Apply for a Service') }}</a>
@endsection

@section('content')
    @php
        $order = ['Pending', 'Received', 'Forwarded', "At Mayor's Office", 'Ready for Pickup', 'Claimed'];
        $active = $applications->whereNotIn('step_status', ['Claimed', 'Rejected'])->count();
        $claimed = $applications->where('step_status', 'Claimed')->count();
    @endphp

    <div class="sc-stats" aria-label="{{ __('Summary') }}">
        <div class="sc-stat"><i class="bi bi-files"></i><div><b>{{ $applications->count() }}</b><span>{{ __('Total applications') }}</span></div></div>
        <div class="sc-stat"><i class="bi bi-hourglass-split"></i><div><b>{{ $active }}</b><span>{{ __('In progress') }}</span></div></div>
        <div class="sc-stat"><i class="bi bi-check2-circle"></i><div><b>{{ $claimed }}</b><span>{{ __('Claimed') }}</span></div></div>
    </div>

    @forelse($applications as $app)
        @php
            $rejected = $app->step_status === 'Rejected';
            // Incentives are checked by OSCA, endorsed to the agency, then paid out on a schedule.
            $steps = \App\Services\SeniorIncentives::isIncentive($app->service_slug) ? \App\Services\SeniorIncentives::FLOW : $order;
            $currentIndex = array_search($app->step_status, $steps);
            $needsDocument = filled($app->document_request ?? null) && empty($app->document_request_fulfilled_at ?? null) && !in_array($app->step_status, ['Claimed', 'Rejected'], true);
            $tone = $rejected ? 'tone-red' : (in_array($app->step_status, ['Ready for Pickup', 'Scheduled', 'Claimed'], true) ? '' : 'tone-teal');
        @endphp
        <article class="sc-card sc-app" id="application-{{ $app->id }}">
            <div class="sc-app-head">
                <div>
                    <h3>{{ $app->service_name }}</h3>
                    <small>{{ __('Applied on') }} {{ \Carbon\Carbon::parse($app->applied_at ?? $app->created_at)->format('M d, Y') }}</small>
                </div>
                @include('senior.partials.status_badge', ['status' => $app->step_status])
            </div>

            @if($needsDocument)
                <div class="sc-notice mt-3 mb-0">
                    <i class="bi bi-file-earmark-arrow-up-fill" aria-hidden="true"></i>
                    <div class="flex-grow-1">
                        <strong class="d-block">{{ __('Federation needs another document') }}</strong>
                        <p class="mb-2">{{ $app->document_request }}</p>
                        <form method="POST" action="{{ route('senior.applications.upload_document', $app->id) }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-center sc-inline">
                            @csrf
                            <label class="visually-hidden" for="docUpload{{ $app->id }}">{{ __('Choose file') }}</label>
                            <input type="file" id="docUpload{{ $app->id }}" name="documents[]" class="form-control" accept=".pdf,.jpg,.jpeg,.png" multiple required style="max-width: 340px;">
                            <button type="submit" class="sc-btn small"><i class="bi bi-upload"></i> {{ __('Send document') }}</button>
                        </form>
                        <div class="sc-help">{{ __('PDF, JPG or PNG, up to 5 MB each. You can take a clear photo with your phone.') }}</div>
                    </div>
                </div>
            @elseif(filled($app->document_request ?? null) && !empty($app->document_request_fulfilled_at ?? null) && !in_array($app->step_status, ['Claimed', 'Rejected'], true))
                <div class="sc-app-note"><i class="bi bi-check2-circle me-1"></i>{{ __('Your requested document was sent. Federation will review it.') }}</div>
            @endif

            @if($rejected)
                <div class="sc-app-note" style="background: var(--sc-red-soft);"><i class="bi bi-x-circle me-1"></i>{{ __('Reason') }}: <strong>{{ $app->reject_reason ?? __('Not specified') }}</strong></div>
            @else
                <ol class="sc-steps" aria-label="{{ __('Progress') }}">
                    @foreach($steps as $i => $label)
                        <li class="{{ $currentIndex !== false && $i < $currentIndex ? 'done' : ($i === $currentIndex ? 'current' : '') }}">{{ __($label) }}</li>
                    @endforeach
                </ol>
                @if($app->step_status === 'Pending')
                    <div class="sc-app-note">
                        <i class="bi bi-info-circle me-1"></i>{{ __('Bring these to') }} <strong>{{ $app->office }}</strong>:
                        {{ collect($app->requirements)->unique()->implode(', ') }}
                    </div>
                @elseif($app->step_status === 'Ready for Pickup')
                    <div class="sc-app-note"><i class="bi bi-bag-check me-1"></i>{{ __('It is ready for pickup at') }} <strong>{{ $app->office }}</strong>. {{ __('Bring your OSCA ID.') }}</div>
                @elseif($app->step_status === 'Scheduled' && $app->payout)
                    <div class="sc-app-note">
                        <i class="bi bi-calendar-check me-1"></i>{{ __('Payout') }}: <strong>{{ \Carbon\Carbon::parse($app->payout->payout_date)->format('M d, Y') }}@if($app->payout->payout_time), {{ $app->payout->payout_time }}@endif</strong> · {{ $app->payout->venue }}.
                        {{ __('Bring your original OSCA ID. A representative brings an authorization letter, their own ID and a recent photo of you holding today\'s date.') }}
                    </div>
                @elseif($app->step_status === 'Claimed')
                    <div class="sc-app-note"><i class="bi bi-check-circle me-1"></i>{{ __('This application is complete. Thank you for claiming it.') }}</div>
                @endif
            @endif
        </article>
    @empty
        @include('senior.partials.empty', ['icon' => 'bi-inbox', 'title' => __('You have no applications yet'), 'text' => __('Choose a service and send your application here.'), 'actionUrl' => route('senior.services'), 'actionLabel' => __('Apply for a Service'), 'actionIcon' => 'bi-plus-lg'])
    @endforelse

    @include('senior.partials.service_history', ['applicationHistory' => $applicationHistory])
@endsection
