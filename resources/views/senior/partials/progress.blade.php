{{-- "My Progress" on the senior Home: requests waiting on the senior, OSCA ID steps, active applications. --}}
@if(!empty($progress))
    @foreach($progress['document_requests'] as $docRequest)
        <div class="sc-notice" role="status">
            <i class="bi bi-file-earmark-arrow-up-fill" aria-hidden="true"></i>
            <div class="flex-grow-1">
                <strong class="d-block">{{ __('A document is needed for your application') }}: {{ $docRequest->service_name }}</strong>
                <span>{{ $docRequest->document_request }}</span>
                <div class="mt-2"><a href="{{ route('senior.my_applications') }}#application-{{ $docRequest->id }}" class="sc-btn small"><i class="bi bi-upload"></i> {{ __('Upload now') }}</a></div>
            </div>
        </div>
    @endforeach

    @if($progress['pending_profile_change'])
        <div class="sc-notice tone-info" role="status">
            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
            <div><strong class="d-block">{{ __('Your new contact details are waiting for approval') }}</strong>{{ __('OSCA will update your record once it is approved.') }}</div>
        </div>
    @endif

    <div class="sc-grid-2 mb-2">
        @php($id = $progress['id'])
        <section class="sc-card" aria-labelledby="idProgressTitle">
            <div class="sc-card-head">
                <h2 id="idProgressTitle"><i class="bi bi-person-vcard-fill"></i> {{ __('My OSCA ID') }}</h2>
            </div>
            <p class="mb-2 fw-semibold">{{ __($id['message']) }}</p>
            <ol class="sc-steps">
                @foreach($id['steps'] as $index => $step)
                    <li class="{{ $index < $id['current'] ? 'done' : ($index === $id['current'] ? 'current' : '') }}">{{ __($step) }}</li>
                @endforeach
            </ol>
        </section>

        <section class="sc-card" aria-labelledby="appProgressTitle">
            <div class="sc-card-head">
                <h2 id="appProgressTitle"><i class="bi bi-list-check"></i> {{ __('My Applications') }}</h2>
                <a href="{{ route('senior.my_applications') }}" class="sc-btn outline small">{{ __('View all') }} <i class="bi bi-arrow-right"></i></a>
            </div>
            @forelse($progress['applications'] as $application)
                <div class="d-flex justify-content-between align-items-center gap-2 py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                    <span class="fw-bold">{{ $application->service_name }}</span>
                    <span class="sc-pill {{ $application->step_status === 'Ready for Pickup' ? '' : 'tone-teal' }}">{{ __($application->step_status) }}</span>
                </div>
            @empty
                <div class="sc-empty py-3"><i class="bi bi-inbox"></i>{{ __('You have no active applications.') }}</div>
            @endforelse
        </section>
    </div>
@endif
