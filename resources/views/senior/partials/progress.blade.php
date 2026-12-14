{{-- "My Progress" on the senior Home: requests waiting on the senior, OSCA ID steps, active applications. --}}
@if(!empty($progress))
    {{-- Document requests are shown on the application cards (My Applications) and sent as notifications. --}}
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
                <a href="{{ route('senior.services') . '#my-applications' }}" class="sc-btn outline small">{{ __('View all') }} <i class="bi bi-arrow-right"></i></a>
            </div>
            @forelse($progress['applications'] as $application)
                <div class="d-flex justify-content-between align-items-center gap-2 py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                    <span class="fw-bold">{{ $application->service_name }}</span>
                    @include('senior.partials.status_badge', ['status' => \App\Services\SeniorApplicationProgress::for($application, [])['label'], 'label' => null])
                </div>
            @empty
                @include('senior.partials.empty', ['card' => false, 'icon' => 'bi-inbox', 'title' => __('You have no active applications.'), 'actionUrl' => route('senior.services'), 'actionLabel' => __('Apply for a Service')])
            @endforelse
        </section>
    </div>
@endif
