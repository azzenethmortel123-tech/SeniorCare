{{-- One application on the Services page: simple steps for the senior
     (Pending → Requirements Completed / Partial → Ready for Claim → Claimed), what was already handed in,
     and what is still missing. Needs $app (from SeniorPortalController::seniorApplications). --}}
@php
    $p = $app->progress;
    $needsDocument = \App\Services\ServiceApplicationSubmission::isWaitingForFiles($app);
    $correctionDue = $needsDocument ? \App\Services\SeniorIncentives::correctionDue($app) : null;
@endphp
<article class="sc-card sc-app" id="application-{{ $app->id }}" data-sc-read>
    <div class="sc-app-head">
        <div>
            <h3>{{ $app->service_name }}</h3>
            <small>{{ __('Applied on') }} {{ \Carbon\Carbon::parse($app->applied_at ?? $app->created_at)->format('M d, Y') }}</small>
            @php $trackingNo = \App\Services\ApplicationTracking::number($app); @endphp
            <div class="sc-track" data-sc-read-skip>
                <span class="sc-track-label">{{ __('Tracking number') }}</span>
                <strong class="sc-track-no">{{ $trackingNo }}</strong>
                <button type="button" class="sc-btn outline small" data-sc-copy="{{ $trackingNo }}" data-sc-copied="{{ __('Copied') }}"><i class="bi bi-copy"></i> {{ __('Copy') }}</button>
                <button type="button" class="sc-btn outline small" data-sc-open="historyDialog-{{ $app->id }}"><i class="bi bi-clock-history"></i> {{ __('View history') }}</button>
            </div>
            @php $route = \App\Services\ApplicationRouting::for($app); @endphp
            <small class="d-block mt-1"><i class="bi bi-building" aria-hidden="true"></i> {{ __('Opisinang hahawak') }}: <strong>{{ $route['office'] }}</strong>@unless($route['done'] || $route['with'] === 'Senior citizen') · {{ __('Nasa') }}: <strong>{{ __($route['with']) }}</strong>@endunless</small>
            @if(!empty($app->due_at) && \App\Services\ApplicationDeadlines::isOpen($app))
                <small class="d-block mt-1"><i class="bi bi-hourglass-split" aria-hidden="true"></i> {{ __('Expected to be done by') }} <strong>{{ \Carbon\Carbon::parse($app->due_at)->format('M d, Y g:i A') }}</strong></small>
            @endif
        </div>
        @include('senior.partials.status_badge', ['status' => $p['label'], 'label' => null])
    </div>

    @if($needsDocument)
        <div class="sc-notice mt-3 mb-0">
            <i class="bi bi-file-earmark-arrow-up-fill" aria-hidden="true"></i>
            <div class="flex-grow-1">
                <strong class="d-block">{{ \App\Services\ApplicationRouting::isOscaOffice($app->service_slug ?? null) || \App\Services\SeniorIncentives::isIncentive($app->service_slug ?? null) ? __('The OSCA Office needs another document') : __('Federation needs another document') }}</strong>
                <p class="mb-2">{{ $app->document_request }}</p>
                @if($correctionDue)<p class="fw-semibold mb-2"><i class="bi bi-clock" aria-hidden="true"></i> {{ __('Upload it until :date. After that, you will need to apply again at the next opening.', ['date' => $correctionDue->format('M d, Y')]) }}</p>@endif
                <form method="POST" action="{{ route('senior.applications.upload_document', $app->id) }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-center sc-inline">
                    @csrf
                    <label class="visually-hidden" for="docUpload{{ $app->id }}">{{ __('Choose file') }}</label>
                    <input type="file" id="docUpload{{ $app->id }}" name="documents[]" class="form-control" accept=".pdf,.jpg,.jpeg,.png" multiple required style="max-width: 340px;">
                    <button type="submit" class="sc-btn small"><i class="bi bi-upload"></i> {{ __('Send document') }}</button>
                </form>
                <div class="sc-help">{{ __('PDF, JPG or PNG, up to 5 MB each. You can take a clear photo with your phone.') }}</div>
            </div>
        </div>
    @endif

    @php
        $officeOriginals = \App\Http\Controllers\ApplicationDocumentController::officeOriginals($app);
        // The originals still to hand in; after an office reminder, every paper still missing.
        $originalsDue = \App\Services\ApplicationChecklist::ready() && !empty($app->documents_reminded_at)
            ? collect(\App\Services\ApplicationChecklist::missing($app))
            : collect($officeOriginals)->whereNull('received_at')->pluck('label');
    @endphp
    @if(($officeOriginals || $originalsDue->isNotEmpty()) && !in_array($app->step_status, ['Rejected', 'Claimed'], true))
        {{-- Required originals handed in at the office: listed until the office marks them received. --}}
        <div class="sc-notice mt-3 mb-0" style="{{ $originalsDue->isEmpty() ? 'background: var(--sc-green-soft, #e7f0e2);' : '' }}">
            <i class="bi {{ $originalsDue->isEmpty() ? 'bi-check2-circle' : 'bi-building' }}" aria-hidden="true"></i>
            <div>
                @if($originalsDue->isNotEmpty())
                    <strong class="d-block">{{ __('Hand in the original at the office') }}</strong>
                    {{ $originalsDue->implode(', ') }}@if($app->office ?? null) · <strong>{{ $app->office }}</strong>@endif
                @else
                    <strong class="d-block">{{ __('The office received your originals') }}</strong>
                    {{ collect($officeOriginals)->pluck('label')->implode(', ') }}
                @endif
            </div>
        </div>
    @endif

    @if($p['rejected'])
        <div class="sc-app-note" style="background: var(--sc-red-soft);"><i class="bi bi-x-circle me-1"></i>{{ __('Reason') }}: <strong>{{ $app->reject_reason ?? __('Not specified') }}</strong></div>
    @else
        <ol class="sc-steps" aria-label="{{ __('Progress') }}" data-sc-read-skip>
            @foreach($p['steps'] as $i => $stepName)
                <li class="{{ $i < $p['index'] ? 'done' : ($i === $p['index'] ? 'current' : '') }}">{{ __($stepName) }}</li>
            @endforeach
        </ol>

        @if($p['index'] < 3)
            {{-- Requirements: shown even while Pending. --}}
            <div class="sc-appreq {{ $p['missing'] ? 'is-partial' : 'is-complete' }}">
                <div class="sc-appreq-head">
                    <i class="bi {{ $p['missing'] ? 'bi-exclamation-circle' : 'bi-check2-circle' }}" aria-hidden="true"></i>
                    <strong>{{ __($p['requirements']) }}</strong>
                </div>
                @if($p['submitted'])
                    <div class="sc-appreq-list">
                        <span>{{ __('Handed in') }}:</span>
                        @foreach($p['submitted'] as $item)<span class="sc-appreq-item done"><i class="bi bi-check-lg" aria-hidden="true"></i>{{ $item }}</span>@endforeach
                    </div>
                @endif
                @if($p['missing'])
                    <div class="sc-appreq-list">
                        <span>{{ __('Still needed') }}:</span>
                        @foreach($p['missing'] as $item)<span class="sc-appreq-item"><i class="bi bi-dash-lg" aria-hidden="true"></i>{{ $item }}</span>@endforeach
                    </div>
                @endif
                @if($p['index'] === 0 && $app->office)
                    <div class="sc-help mt-1">{{ __('Bring the originals to') }} <strong>{{ $app->office }}</strong>.</div>
                @endif
            </div>
        @endif

        @if($p['index'] === 2 && $app->step_status === 'Scheduled' && $app->payout)
            <div class="sc-app-note">
                <i class="bi bi-calendar-check me-1"></i>{{ __('Payout') }}: <strong>{{ \Carbon\Carbon::parse($app->payout->payout_date)->format('M d, Y') }}@if($app->payout->payout_time), {{ $app->payout->payout_time }}@endif</strong> · {{ $app->payout->venue }}.
                {{ __('Bring your original OSCA ID. A representative brings an authorization letter, their own ID and a recent photo of you holding today\'s date.') }}
            </div>
        @elseif($p['index'] === 2)
            <div class="sc-app-note"><i class="bi bi-bag-check me-1"></i>{{ __('It is ready for pickup at') }} <strong>{{ $app->office }}</strong>. {{ __('Bring your OSCA ID.') }}
                @if($app->step_status === 'Ready for Pickup' && ($pickupWhen = \App\Services\PickupSchedule::forSenior($app)))
                    <div class="mt-1"><i class="bi bi-calendar-week me-1"></i>{{ __('Your pickup day') }}: <strong>{{ $pickupWhen }}</strong>. {{ __('If you cannot come, you may come on another office day.') }}</div>
                @endif
            </div>
        @elseif($p['index'] === 3)
            <div class="sc-app-note"><i class="bi bi-check-circle me-1"></i>{{ __('This application is complete. Thank you for claiming it.') }}</div>
        @endif

        @if($app->step_status === 'Claimed' && \App\Services\ServiceFeedback::ready())
            @include('senior.partials.application_feedback', ['app' => $app])
        @endif
    @endif
</article>
