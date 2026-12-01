@extends('layouts.senior')

@section('title', __('Services'))
@section('page_title', __('Services and Benefits'))
@section('page_subtitle', __('Check the requirements before you apply'))

@section('content')
    <style>
        .sc-row-actions .sc-btn { white-space: nowrap; }
        .sc-ladder { width: 100%; border-collapse: collapse; font-size: .95rem; }
        .sc-ladder th { padding: 8px 10px; border-bottom: 2px solid var(--sc-line); background: var(--sc-green-tint); color: var(--sc-green-dark); font-size: .8rem; font-weight: 600; text-transform: uppercase; }
        .sc-ladder td { padding: 8px 10px; border-bottom: 1px solid var(--sc-line); }
        .sc-ladder tbody tr:last-child td { border-bottom: 0; }
        .sc-ladder-title { margin: 14px 0 6px; color: var(--sc-green-dark); font-size: .95rem; font-weight: 600; }
        .sc-ladder-title small { color: var(--sc-muted); font-weight: 500; }
        @media (max-width: 575px) { .sc-ladder { font-size: .86rem; } .sc-ladder th, .sc-ladder td { padding: 7px 6px; } .sc-ladder .sc-pill { white-space: normal; } }
    </style>
    @include('senior.partials.doc_slot_styles')
    @if(!empty($message))
        <div class="sc-notice {{ $message_type === 'success' ? 'tone-green' : ($message_type === 'warning' ? '' : 'tone-red') }}" role="status">
            <i class="bi {{ $message_type === 'success' ? 'bi-check-circle-fill' : ($message_type === 'warning' ? 'bi-exclamation-triangle-fill' : 'bi-x-circle-fill') }}" aria-hidden="true"></i>
            <div>{{ $message }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="sc-notice tone-red" role="alert">
            <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
            <div>
                <strong class="d-block">{{ __('The application was not submitted.') }}</strong>
                <ul class="mb-0 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        </div>
    @endif

    <div class="sc-toolbar">
        <p class="text-muted mb-0"><i class="bi bi-info-circle me-1"></i>{{ __('Press View Details to read the full details and requirements. When ready, press Apply.') }}</p>
        <a href="{{ route('senior.my_applications') }}" class="sc-btn outline small"><i class="bi bi-list-check"></i> {{ __('My Applications') }} ({{ $applicationStats['total'] }})</a>
    </div>

    <section class="sc-card">
        <div class="sc-table-wrap">
            <table class="sc-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('Service') }}</th>
                        <th scope="col">{{ __('Requirements') }}</th>
                        <th scope="col" class="text-end"><span class="visually-hidden">{{ __('Action') }}</span></th>
                    </tr>
                </thead>
                <tbody>
        @forelse($catalog as $slug => $service)
            @php($eligible = $service['eligible'] ?? true)
                    <tr>
                        <td data-label="{{ __('Service') }}"><strong>{{ $service['title'] }}</strong><small class="d-block text-muted">{{ \Illuminate\Support\Str::limit($service['description'], 90) }}</small></td>
                        <td data-label="{{ __('Requirements') }}">
                            <ul class="sc-req-list">@foreach(collect($service['requirements'])->unique() as $req)<li>{{ $req }}</li>@endforeach</ul>
                        </td>
                        <td class="text-end">
                            <div class="sc-row-actions">
                                <button type="button" class="sc-btn outline small" data-sc-open="serviceDetails-{{ $slug }}"><i class="bi bi-eye"></i> {{ __('View') }}</button>
                                @if($eligible)
                                    <button type="button" class="sc-btn small" data-sc-open="serviceApply-{{ $slug }}"><i class="bi bi-send"></i> {{ __('Apply') }}</button>
                                @else
                                    <span class="sc-pill tone-slate" title="{{ $service['ineligible_reason'] ?? '' }}"><i class="bi bi-slash-circle"></i> {{ __('Not Eligible') }}</span>
                                @endif
                            </div>

            <dialog class="sc-dialog" id="serviceDetails-{{ $slug }}" aria-labelledby="serviceDetailsTitle-{{ $slug }}">
                <div class="sc-dialog-box">
                    <div class="sc-dialog-head">
                        <h2 id="serviceDetailsTitle-{{ $slug }}"><i class="bi bi-gift text-success me-1"></i>{{ $service['title'] }}</h2>
                        <button type="button" class="sc-icon-btn" data-sc-dismiss aria-label="{{ __('Close') }}"><i class="bi bi-x-lg"></i></button>
                    </div>
                    <div class="sc-dialog-body">
                        <p>{{ $service['description'] }}</p>
                        <dl class="sc-dl mb-3">
                            <div><dt>{{ __('Office') }}</dt><dd>{{ $service['office'] }}</dd></div>
                            @if(!empty($service['location']))<div><dt>{{ __('Place') }}</dt><dd>{{ $service['location'] }}</dd></div>@endif
                        </dl>
                        <strong class="d-block mb-1">{{ __('Requirements') }}</strong>
                        <ul class="mb-3">@foreach(collect($service['requirements'])->unique() as $req)<li>{{ $req }}</li>@endforeach</ul>
                        <p class="sc-help mb-0">{{ __('After you apply, bring the documents above to the office. You can follow the status in My Applications.') }}</p>
                    </div>
                    <div class="sc-dialog-foot">
                        <button type="button" class="sc-btn outline small" data-sc-dismiss>{{ __('Close') }}</button>
                        @if($eligible)<button type="button" class="sc-btn small" data-sc-dismiss data-sc-open="serviceApply-{{ $slug }}">{{ __('Apply') }}</button>@endif
                    </div>
                </div>
            </dialog>

            @if($eligible)
                <dialog class="sc-dialog" id="serviceApply-{{ $slug }}" aria-labelledby="serviceApplyTitle-{{ $slug }}">
                    <form method="POST" action="{{ route('senior.services') }}" enctype="multipart/form-data" class="sc-dialog-box" data-doc-form
                          data-person-first="{{ $senior->first_name ?? '' }}" data-person-last="{{ $senior->last_name ?? '' }}" data-person-birthdate="{{ isset($senior->birthdate) ? substr((string) $senior->birthdate, 0, 10) : '' }}">
                        @csrf
                        <input type="hidden" name="service_slug" value="{{ $slug }}">
                        <div class="sc-dialog-head">
                            <h2 id="serviceApplyTitle-{{ $slug }}"><i class="bi bi-send text-success me-1"></i>{{ __('Apply for a Service') }}</h2>
                            <button type="button" class="sc-icon-btn" data-sc-dismiss aria-label="{{ __('Close') }}"><i class="bi bi-x-lg"></i></button>
                        </div>
                        <div class="sc-dialog-body">
                            <p class="fw-semibold mb-3">{{ $service['title'] }}</p>
                            <span class="sc-label">{{ __('Upload the requirements') }}</span>
                            @include('senior.partials.requirement_slots', ['service' => $service, 'slug' => $slug, 'documentItems' => $documentItems ?? []])
                        </div>
                        <div class="sc-dialog-foot">
                            <button type="button" class="sc-btn outline small" data-sc-dismiss>{{ __('Cancel') }}</button>
                            <button type="submit" name="apply_service" value="1" class="sc-btn small"><i class="bi bi-send"></i> {{ __('Submit Application') }}</button>
                        </div>
                    </form>
                </dialog>
            @endif
                        </td>
                    </tr>
        @empty
                    <tr><td colspan="3"><div class="sc-empty"><i class="bi bi-gift"></i>{{ __('There are no open services right now.') }}</div></td></tr>
        @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="sc-card mt-3" id="incentives">
        <div class="mb-2">
            <h2 class="h6 fw-semibold mb-1"><i class="bi bi-gift text-success me-1"></i>{{ __('Incentives by Age') }}</h2>
            <p class="sc-help mb-0">{{ __('One-time cash incentives for each age group. You can receive all three programs. You will be told when you can apply.') }}</p>
        </div>
        @foreach($incentiveLadder as $programKey => $ladder)
            @php($programRules = \App\Services\SeniorIncentives::PROGRAMS[$programKey])
            <h3 class="sc-ladder-title">{{ $programRules['label'] }} <small>· {{ $programRules['agency'] }}</small></h3>
            <div class="sc-table-wrap">
                <table class="sc-ladder">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Age') }}</th>
                            <th scope="col">{{ __('Amount') }}</th>
                            <th scope="col">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ladder as $tier)
                            <tr>
                                <td><strong>{{ $tier['age'] }}</strong></td>
                                <td>{{ $tier['amount'] }}</td>
                                <td><span class="sc-pill {{ ['Available' => '', 'Claimed' => '', 'Scheduled' => '', 'In progress' => 'tone-teal'][$tier['state']] ?? 'tone-slate' }}">{{ __($tier['state']) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
        <p class="sc-help mt-2 mb-0">{{ __('ECAP (80, 85, 90, 95, 100) can be applied for up to 6 months before the birthday.') }}</p>
    </section>

    @include('senior.partials.service_history', ['applicationHistory' => $applicationHistory, 'historyTitle' => __('Application history')])

    @include('partials.message_popup')
    <script src="/assets/js/osca-identity-check.js"></script>
    <script src="/assets/js/osca-document-check.js"></script>
    @if($errors->any() && old('service_slug'))
        <script>document.getElementById({{ \Illuminate\Support\Js::from('serviceApply-' . old('service_slug')) }})?.showModal();</script>
    @endif
    @if(request('apply'))
        <script>document.getElementById({{ \Illuminate\Support\Js::from('serviceApply-' . request('apply')) }})?.showModal();</script>
    @endif
@endsection
