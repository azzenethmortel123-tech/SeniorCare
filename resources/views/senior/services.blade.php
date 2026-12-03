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
        .sc-svc-cats { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px; margin-bottom: 16px; }
        .sc-svc-cat { display: flex; gap: 12px; align-items: center; width: 100%; padding: 16px; border: 1px solid var(--sc-line); border-radius: var(--sc-radius); background: #fff; color: var(--sc-text); text-align: left; box-shadow: var(--sc-shadow); cursor: pointer; }
        .sc-svc-cat:hover { border-color: var(--sc-green); }
        .sc-svc-cat-icon { display: grid; flex: 0 0 48px; width: 48px; height: 48px; place-items: center; border-radius: 10px; background: var(--sc-green-soft); color: var(--sc-green); font-size: 1.35rem; }
        .sc-svc-cat-body { flex: 1 1 auto; min-width: 0; }
        .sc-svc-cat-body strong { display: block; font-size: 1.02rem; }
        .sc-svc-cat-body small { color: var(--sc-muted); }
        .sc-svc-cat-arrow { color: var(--sc-muted); }
        .sc-svc-sub { margin: 14px 0 6px; color: var(--sc-green-dark); font-size: .82rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .sc-svc-sub:first-child { margin-top: 0; }
        .sc-svc-list { display: grid; gap: 6px; margin: 0; padding: 0; list-style: none; }
        .sc-svc-item { display: flex; gap: 10px; align-items: center; width: 100%; padding: 12px 14px; border: 1px solid var(--sc-line); border-radius: 8px; background: #fff; color: var(--sc-text); text-align: left; cursor: pointer; }
        .sc-svc-item:hover { border-color: var(--sc-green); background: var(--sc-green-tint); }
        .sc-svc-item-body { flex: 1 1 auto; min-width: 0; }
        .sc-svc-item-body strong { display: block; }
        .sc-svc-item-body small { display: block; color: var(--sc-muted); }
        .sc-svc-item > .bi-chevron-right { color: var(--sc-muted); }
        .sc-svc-form { color: var(--sc-green); }
        .sc-svc-download { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 14px; padding: 12px 14px; border: 1px dashed var(--sc-green); border-radius: 8px; background: var(--sc-green-tint); }
        .sc-svc-download > i { color: var(--sc-green); font-size: 1.4rem; }
        .sc-svc-download > div { flex: 1 1 200px; }
        .sc-svc-download strong { display: block; }
        .sc-svc-download small { color: var(--sc-muted); }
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
        <p class="text-muted mb-0"><i class="bi bi-info-circle me-1"></i>{{ __('Choose a category, then tap a service to see its details and requirements.') }}</p>
        <a href="{{ route('senior.my_applications') }}" class="sc-btn outline small"><i class="bi bi-list-check"></i> {{ __('My Applications') }} ({{ $applicationStats['total'] }})</a>
    </div>

    @php
        // Category => sub-group (program or office) => services. Only categories with services are shown.
        $groupedServices = [];
        foreach ($catalog as $slug => $service) {
            [$categoryKey, $subGroup] = \App\Services\ServiceCatalog::placement($slug, $service);
            $groupedServices[$categoryKey][$subGroup][$slug] = $service;
        }
        $categoryOrder = array_intersect_key(\App\Services\ServiceCatalog::CATEGORIES, $groupedServices);
    @endphp

    {{-- 1. Categories: tap one to see its services. --}}
    @if($categoryOrder)
        <section class="sc-svc-cats" aria-label="{{ __('Service categories') }}">
            @foreach($categoryOrder as $categoryKey => [$categoryLabel, $categoryIcon])
                @php
                    $inCategory = collect($groupedServices[$categoryKey])->flatMap(fn ($items) => $items);
                    $openCount = $inCategory->filter(fn ($service) => $service['eligible'] ?? true)->count();
                @endphp
                <button type="button" class="sc-svc-cat" data-sc-open="serviceCategory-{{ $categoryKey }}">
                    <span class="sc-svc-cat-icon"><i class="bi {{ $categoryIcon }}"></i></span>
                    <span class="sc-svc-cat-body">
                        <strong>{{ __($categoryLabel) }}</strong>
                        <small>{{ $inCategory->count() }} {{ $inCategory->count() === 1 ? __('service') : __('services') }} · {{ $openCount }} {{ __('you can apply for') }}</small>
                    </span>
                    <i class="bi bi-chevron-right sc-svc-cat-arrow" aria-hidden="true"></i>
                </button>
            @endforeach
        </section>
    @else
        @include('senior.partials.empty', ['icon' => 'bi-gift', 'title' => __('There are no open services right now.'), 'text' => __('Check again soon, or ask your Barangay.')])
    @endif

    {{-- 2. Services of a category, grouped (e.g. Provincial, Municipal, National). --}}
    @foreach($categoryOrder as $categoryKey => [$categoryLabel, $categoryIcon])
        <dialog class="sc-dialog" id="serviceCategory-{{ $categoryKey }}" aria-labelledby="serviceCategoryTitle-{{ $categoryKey }}">
            <div class="sc-dialog-box">
                <div class="sc-dialog-head">
                    <h2 id="serviceCategoryTitle-{{ $categoryKey }}"><i class="bi {{ $categoryIcon }} text-success me-1"></i>{{ __($categoryLabel) }}</h2>
                    <button type="button" class="sc-icon-btn" data-sc-dismiss aria-label="{{ __('Close') }}"><i class="bi bi-x-lg"></i></button>
                </div>
                <div class="sc-dialog-body">
                    @foreach($groupedServices[$categoryKey] as $subGroup => $items)
                        <h3 class="sc-svc-sub">{{ __($subGroup) }}</h3>
                        <ul class="sc-svc-list">
                            @foreach($items as $slug => $service)
                                @php($eligible = $service['eligible'] ?? true)
                                <li>
                                    <button type="button" class="sc-svc-item" data-sc-open="serviceDetails-{{ $slug }}">
                                        <span class="sc-svc-item-body">
                                            <strong>{{ $service['title'] }}</strong>
                                            @if(!empty($service['description']))<small>{{ \Illuminate\Support\Str::limit($service['description'], 90) }}</small>@endif
                                        </span>
                                        @if(!empty($service['form_name']))<span class="sc-svc-form" title="{{ __('Has a form to download') }}"><i class="bi bi-file-earmark-arrow-down"></i></span>@endif
                                        @unless($eligible)@include('senior.partials.status_badge', ['status' => 'Not Eligible'])@endunless
                                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endforeach
                </div>
            </div>
        </dialog>
    @endforeach

    {{-- 3. Details of each service, with its form and the Apply button. --}}
    @foreach($catalog as $slug => $service)
        @php($eligible = $service['eligible'] ?? true)
        <dialog class="sc-dialog" id="serviceDetails-{{ $slug }}" aria-labelledby="serviceDetailsTitle-{{ $slug }}">
            <div class="sc-dialog-box">
                <div class="sc-dialog-head">
                    <h2 id="serviceDetailsTitle-{{ $slug }}"><i class="bi bi-gift text-success me-1"></i>{{ $service['title'] }}</h2>
                    <button type="button" class="sc-icon-btn" data-sc-dismiss aria-label="{{ __('Close') }}"><i class="bi bi-x-lg"></i></button>
                </div>
                <div class="sc-dialog-body">
                    @if(!empty($service['description']))<p>{{ $service['description'] }}</p>@endif
                    <dl class="sc-dl mb-3">
                        <div><dt>{{ __('Office') }}</dt><dd>{{ $service['office'] }}</dd></div>
                        @if(!empty($service['location']))<div><dt>{{ __('Place') }}</dt><dd>{{ $service['location'] }}</dd></div>@endif
                    </dl>
                    @if(!empty($service['form_name']) && !empty($service['service_id']))
                        <div class="sc-svc-download">
                            <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i>
                            <div>
                                <strong>{{ __('Form for this service') }}</strong>
                                <small>{{ __('Download it, fill it out, and upload it when you apply. You can also bring it to the office.') }}</small>
                            </div>
                            <a href="{{ route('services.form', $service['service_id']) }}" class="sc-btn small" data-no-loader><i class="bi bi-download"></i> {{ __('Download form') }}</a>
                        </div>
                    @endif
                    <strong class="d-block mb-1">{{ __('Requirements') }}</strong>
                    <ul class="mb-3">@foreach(collect($service['requirements'])->unique() as $req)<li>{{ $req }}</li>@endforeach</ul>
                    @unless($eligible)<p class="sc-help text-danger mb-2">{{ $service['ineligible_reason'] ?? __('Not Eligible') }}</p>@endunless
                    <p class="sc-help mb-0">{{ __('After you apply, bring the documents above to the office. You can follow the status in My Applications.') }}</p>
                </div>
                <div class="sc-dialog-foot">
                    <button type="button" class="sc-btn outline small" data-sc-dismiss>{{ __('Close') }}</button>
                    @if($eligible)<button type="button" class="sc-btn small" data-sc-dismiss data-sc-open="serviceApply-{{ $slug }}"><i class="bi bi-send"></i> {{ __('Apply') }}</button>@endif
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
    @endforeach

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
                                <td>@include('senior.partials.status_badge', ['status' => $tier['state']])</td>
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
    <script src="/assets/js/osca-identity-check.js?v=20261203"></script>
    <script src="/assets/js/osca-document-check.js"></script>
    @if($errors->any() && old('service_slug'))
        <script>document.getElementById({{ \Illuminate\Support\Js::from('serviceApply-' . old('service_slug')) }})?.showModal();</script>
    @endif
    @if(request('apply'))
        <script>document.getElementById({{ \Illuminate\Support\Js::from('serviceApply-' . request('apply')) }})?.showModal();</script>
    @endif
@endsection
