@extends('layouts.senior')

@section('title', __('Services'))
@section('page_title', __('Services'))
@section('page_subtitle', __('Apply for a service and follow your applications'))

@section('content')
    <style>
        .sc-row-actions .sc-btn { white-space: nowrap; }
        .sc-ladder { width: 100%; border-collapse: collapse; font-size: .95rem; }
        .sc-ladder th { padding: 8px 10px; border-bottom: 2px solid var(--sc-line); background: var(--sc-green-tint); color: var(--sc-green-dark); font-size: .8rem; font-weight: 600; text-transform: uppercase; }
        .sc-ladder td { padding: 8px 10px; border-bottom: 1px solid var(--sc-line); }
        .sc-ladder tbody tr:last-child td { border-bottom: 0; }
        .sc-ladder-title { margin: 14px 0 6px; color: var(--sc-green-dark); font-size: .95rem; font-weight: 600; }
        .sc-ladder-title small { color: var(--sc-muted); font-weight: 500; }
        .sc-svc-tabs { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; margin-bottom: 14px; padding: 4px; border: 1px solid var(--sc-line); border-radius: 999px; background: #fff; }
        .sc-svc-tab { display: flex; gap: 6px; align-items: center; justify-content: center; min-height: 44px; padding: 8px 10px; border: 0; border-radius: 999px; background: transparent; color: var(--sc-muted); font-weight: 700; font-size: .98rem; white-space: nowrap; }
        @media (max-width: 420px) { .sc-svc-tab { gap: 5px; padding: 8px 6px; font-size: .92rem; } .sc-svc-tab > .bi { display: none; } }
        .sc-svc-tab.is-active { background: var(--sc-green); color: #fff; }
        .sc-svc-tab .sc-svc-count { min-width: 22px; padding: 0 7px; border-radius: 999px; background: var(--sc-green-soft); color: var(--sc-green-dark); font-size: .8rem; line-height: 22px; }
        .sc-svc-tab.is-active .sc-svc-count { background: rgba(255,255,255,.22); color: #fff; }
        .sc-svc-pane[hidden] { display: none !important; }
        .sc-svc-cats { overflow: hidden; margin-bottom: 16px; border: 1px solid var(--sc-line); border-radius: var(--sc-radius); background: #fff; box-shadow: var(--sc-shadow); }
        .sc-svc-cat { display: flex; gap: 12px; align-items: center; width: 100%; padding: 14px 16px; border: 0; border-bottom: 1px solid var(--sc-line); background: #fff; color: var(--sc-text); text-align: left; cursor: pointer; }
        .sc-svc-cat:last-child { border-bottom: 0; }
        .sc-svc-cat:hover { background: var(--sc-green-tint); }
        .sc-svc-cat-icon { display: grid; flex: 0 0 42px; width: 42px; height: 42px; place-items: center; border-radius: 10px; background: var(--sc-green-soft); color: var(--sc-green); font-size: 1.2rem; }
        .sc-svc-cat-body { flex: 1 1 auto; min-width: 0; }
        .sc-svc-cat-body strong { display: block; font-size: 1rem; line-height: 1.25; }
        .sc-svc-cat-body small { color: var(--sc-muted); }
        .sc-svc-open { margin-left: 4px; padding: 1px 8px; border-radius: 999px; background: var(--sc-green-soft); color: var(--sc-green-dark); font-size: .78rem; font-weight: 700; white-space: nowrap; }
        .sc-svc-cat-arrow { color: var(--sc-muted); }
        .sc-apps-summary { margin: -4px 0 10px; color: var(--sc-muted); font-size: .9rem; }
        .sc-svc-sub { margin: 14px 0 6px; color: var(--sc-green-dark); font-size: .82rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .sc-svc-sub:first-child { margin-top: 0; }
        .sc-svc-sub small { color: var(--sc-muted); font-weight: 600; text-transform: none; letter-spacing: 0; }
        .sc-incentive { margin-bottom: 10px; padding: 12px 14px; border: 1px solid var(--sc-line); border-radius: 10px; background: #fff; }
        .sc-incentive-head { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; margin-bottom: 4px; }
        .sc-incentive-head strong { color: var(--sc-green-dark); }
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

    @include('senior.partials.philhealth_advice')

    <div class="sc-svc-tabs" role="tablist" aria-label="{{ __('Services') }}">
        <button type="button" class="sc-svc-tab is-active" role="tab" aria-selected="true" data-svc-tab="services"><i class="bi bi-grid"></i> {{ __('Services') }}</button>
        <button type="button" class="sc-svc-tab" role="tab" aria-selected="false" data-svc-tab="my-applications"><i class="bi bi-list-check"></i> {{ __('My Applications') }} <span class="sc-svc-count">{{ $applicationStats['total'] }}</span></button>
    </div>

    @php
        // Classification > sub-class > services and cash incentives, all set up by the OSCA Head.
        $incentivePrograms = \App\Services\SeniorIncentives::programs(true);
        $claimableNow = \App\Services\SeniorIncentives::openClaimable($senior);
        $inBracket = \App\Services\SeniorIncentives::claimable($senior);
        $tree = [];
        foreach (\App\Services\ServiceCatalog::classifications() as $classId => $class) {
            $groups = [];
            foreach ($class['subclasses'] as $subId => $sub) {
                $services = collect($catalog)->filter(fn ($service) => (int) ($service['subclass_id'] ?? 0) === $subId && empty($service['program']))->all();
                $programs = collect($incentivePrograms)->filter(fn ($program) => (int) ($program['subclass_id'] ?? 0) === $subId)->all();
                if ($services || $programs) {
                    $groups[$subId] = ['sub' => $sub, 'services' => $services, 'programs' => $programs];
                }
            }
            if ($groups) {
                $tree[$classId] = ['class' => $class, 'groups' => $groups];
            }
        }
    @endphp

    {{-- 1. Classifications: tap one to see its sub-classes and services. --}}
    <div class="sc-svc-pane" data-svc-pane="services">
    @if($tree)
        <section class="sc-svc-cats" aria-label="{{ __('Service categories') }}">
            @foreach($tree as $classId => $node)
                @php
                    $count = collect($node['groups'])->sum(fn ($group) => count($group['services']) + count($group['programs']));
                    $openCount = collect($node['groups'])->sum(fn ($group) => collect($group['services'])->filter(fn ($service) => $service['eligible'] ?? true)->count()
                        + collect($group['programs'])->keys()->filter(fn ($key) => isset($claimableNow[$key]))->count());
                    $className = $node['class']['name'];
                    if (mb_strtoupper($className) === $className) {
                        $className = \Illuminate\Support\Str::title(mb_strtolower($className)); // "PHILHEALTH REGISTRATION" reads as "Philhealth Registration"
                    }
                @endphp
                <button type="button" class="sc-svc-cat" data-sc-open="serviceCategory-{{ $classId }}">
                    <span class="sc-svc-cat-icon"><i class="bi {{ $node['class']['icon'] }}"></i></span>
                    <span class="sc-svc-cat-body">
                        <strong>{{ $className }}</strong>
                        <small>{{ $count }} {{ $count === 1 ? __('service') : __('services') }}</small>@if($openCount > 0)<span class="sc-svc-open">{{ $openCount }} {{ __('open') }}</span>@endif
                    </span>
                    <i class="bi bi-chevron-right sc-svc-cat-arrow" aria-hidden="true"></i>
                </button>
            @endforeach
        </section>
    @else
        @include('senior.partials.empty', ['icon' => 'bi-gift', 'title' => __('There are no open services right now.'), 'text' => __('Check again soon, or ask your Barangay.')])
    @endif
    </div>

    {{-- 2. A classification: its sub-classes (e.g. Provincial, Municipal, ECAP) with their services. --}}
    @foreach($tree as $classId => $node)
        <dialog class="sc-dialog" id="serviceCategory-{{ $classId }}" aria-labelledby="serviceCategoryTitle-{{ $classId }}">
            <div class="sc-dialog-box">
                <div class="sc-dialog-head">
                    <h2 id="serviceCategoryTitle-{{ $classId }}"><i class="bi {{ $node['class']['icon'] }} text-success me-1"></i>{{ $node['class']['name'] }}</h2>
                    <button type="button" class="sc-icon-btn" data-sc-dismiss aria-label="{{ __('Close') }}"><i class="bi bi-x-lg"></i></button>
                </div>
                <div class="sc-dialog-body">
                    @if(!empty($node['class']['description']))<p class="sc-help">{{ $node['class']['description'] }}</p>@endif
                    @foreach($node['groups'] as $group)
                        <h3 class="sc-svc-sub">{{ $group['sub']['name'] }}@if($group['sub']['agency']) <small>· {{ $group['sub']['agency'] }}</small>@endif</h3>
                        @if(!empty($group['sub']['description']))<p class="sc-help mb-2">{{ $group['sub']['description'] }}</p>@endif

                        @foreach($group['programs'] as $programKey => $program)
                            @php
                                $milestone = $claimableNow[$programKey] ?? null;
                                $applySlug = $milestone ? \App\Services\SeniorIncentives::slug($programKey, $milestone) : null;
                            @endphp
                            <div class="sc-incentive">
                                <div class="sc-incentive-head">
                                    <strong>{{ $program['label'] }}</strong>
                                    @if($applySlug && isset($catalog[$applySlug]))
                                        <button type="button" class="sc-btn small" data-sc-open="serviceDetails-{{ $applySlug }}"><i class="bi bi-send"></i> {{ __('Apply') }}</button>
                                    @endif
                                </div>
                                @if($program['description'])<p class="sc-help mb-2">{{ $program['description'] }}</p>@endif
                                @if(isset($inBracket[$programKey]))
                                    @php $programBatch = $milestone ? \App\Services\IncentiveBatches::openFor($programKey) : null; @endphp
                                    <p class="mb-2">
                                        <strong>{{ __('Your bracket: :bracket, you will receive :amount.', ['bracket' => \App\Services\SeniorIncentives::bracketLabel($programKey, $inBracket[$programKey]), 'amount' => \App\Services\SeniorIncentives::amountLabel($programKey, $inBracket[$programKey])]) }}</strong>
                                        @if($programBatch)
                                            {{ __('Send your requirements until :date.', ['date' => \Carbon\Carbon::parse($programBatch->deadline)->format('M d, Y')]) }}
                                        @elseif(!$milestone)
                                            {{ __('Applications are not open yet. OSCA will notify you when they open.') }}
                                        @endif
                                    </p>
                                @endif
                                <div class="sc-table-wrap">
                                    <table class="sc-ladder">
                                        <thead><tr><th scope="col">{{ __('Age') }}</th><th scope="col">{{ __('Amount') }}</th><th scope="col">{{ __('Status') }}</th></tr></thead>
                                        <tbody>
                                            @foreach($incentiveLadder[$programKey] ?? [] as $tier)
                                                <tr>
                                                    <td><strong>{{ $tier['age'] }}</strong></td>
                                                    <td>{{ $tier['amount'] }}</td>
                                                    <td>@include('senior.partials.status_badge', ['status' => $tier['state'], 'label' => null])</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                @if(!empty($program['location']))<p class="sc-help mt-1 mb-0"><i class="bi bi-geo-alt"></i> {{ $program['location'] }}</p>@endif
                                @if(!empty($program['form_name']))
                                    <a href="{{ route('services.form', $program['service_id']) }}" class="sc-btn outline small mt-2" data-no-loader><i class="bi bi-download"></i> {{ __('Download form') }}</a>
                                @endif
                                @if($program['apply_months_before'])<p class="sc-help mt-1 mb-0">{{ __('You can apply up to :months months before your birthday.', ['months' => $program['apply_months_before']]) }}</p>@endif
                            </div>
                        @endforeach

                        @if($group['services'])
                            <ul class="sc-svc-list">
                                @foreach($group['services'] as $slug => $service)
                                    @php $eligible = $service['eligible'] ?? true; @endphp
                                    <li>
                                        <button type="button" class="sc-svc-item" data-sc-open="serviceDetails-{{ $slug }}">
                                            <span class="sc-svc-item-body">
                                                <strong>{{ $service['title'] }}</strong>
                                                @if(!empty($service['description']))<small>{{ \Illuminate\Support\Str::limit($service['description'], 90) }}</small>@endif
                                            </span>
                                            @if(!empty($service['form_name']))<span class="sc-svc-form" title="{{ __('Has a form to download') }}"><i class="bi bi-file-earmark-arrow-down"></i></span>@endif
                                            @unless($eligible)@include('senior.partials.status_badge', ['status' => 'Not Eligible', 'label' => null])@endunless
                                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    @endforeach
                </div>
            </div>
        </dialog>
    @endforeach

    {{-- 3. Details of each service, with its form and the Apply button. --}}
    @foreach($catalog as $slug => $service)
        @php $eligible = $service['eligible'] ?? true; @endphp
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
                        @if(!empty($service['processing_hours']))<div><dt>{{ __('Processing time') }}</dt><dd>{{ \App\Services\ApplicationDeadlines::label((int) $service['processing_hours']) }}</dd></div>@endif
                        @if(empty($service['program']))
                            <div><dt>{{ __('How often') }}</dt><dd>{{ app()->getLocale() === 'tl' ? (\App\Services\ServiceCatalog::FREQUENCY_TL[$service['claim_frequency'] ?? 'unlimited'] ?? '') : (\App\Services\ServiceCatalog::FREQUENCIES[$service['claim_frequency'] ?? 'unlimited'] ?? '') }}</dd></div>
                            @if(!empty($service['age_label']) && ($service['age_rule'] ?? 'all') !== 'all')<div><dt>{{ __('Age') }}</dt><dd>{{ $service['age_label'] }}</dd></div>@endif
                            @if(!empty($service['availed']['times']))
                                <div><dt>{{ __('You availed it') }}</dt><dd>{{ $service['availed']['times'] }} {{ __('time(s)') }} <span class="text-muted">· {{ __('last') }}: {{ $service['availed']['last'] }}</span></dd></div>
                            @endif
                        @endif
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
                    @php
                        $reqNotes = collect($service['requirement_rows'] ?? [])->mapWithKeys(fn ($row) => [trim(((object) $row)->label) => \App\Services\ServiceCatalog::copyNote($row)]);
                        $originals = array_values(array_unique(array_merge(
                            \App\Services\ServiceCatalog::originalsOf($service['requirement_rows'] ?? []),
                            \App\Services\RequirementDocuments::officeOriginals($service['requirements'] ?? [], $service['requirement_rows'] ?? null)
                        )));
                    @endphp
                    <ul class="mb-3">@foreach(collect($service['requirements'])->unique() as $req)<li>{{ $req }}@if($reqNotes->get(trim($req))) <span class="sc-pill {{ str_starts_with($reqNotes->get(trim($req)), 'original') ? 'tone-gold' : 'tone-green' }}">{{ $reqNotes->get(trim($req)) }}</span>@endif</li>@endforeach</ul>
                    @if($originals)
                        <div class="sc-notice mb-2" role="note"><i class="bi bi-building" aria-hidden="true"></i><div>{{ __('Bring the original to the office:') }} <strong>{{ implode(', ', $originals) }}</strong></div></div>
                    @endif
                    @unless($eligible)<p class="sc-help text-danger mb-2">{{ $service['ineligible_reason'] ?? __('Not Eligible') }}</p>@endunless
                    <p class="sc-help mb-0">{{ __('After you apply, bring the documents above to the office. You can follow the status under My Applications on this page.') }}</p>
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

    {{-- My Applications: each application with its steps and requirements. --}}
    <section id="my-applications" class="sc-my-apps sc-svc-pane" data-svc-pane="my-applications" aria-label="{{ __('My Applications') }}" hidden>
        @forelse($applications as $app)
            @if($loop->first)<p class="sc-apps-summary">{{ $applicationStats['active'] }} {{ __('in progress') }} · {{ $applicationStats['claimed'] }} {{ __('claimed') }}</p>@endif
            @include('senior.partials.application_card', ['app' => $app])
        @empty
            @include('senior.partials.empty', ['icon' => 'bi-inbox', 'title' => __('You have no applications yet'), 'text' => __('Open the Services tab, choose a service, and send your application.')])
            <div class="text-center mb-3"><button type="button" class="sc-btn outline small" data-svc-tab="services"><i class="bi bi-grid"></i> {{ __('See services') }}</button></div>
        @endforelse
        @if(collect($applicationHistory)->isNotEmpty())
            @include('senior.partials.service_history', ['applicationHistory' => $applicationHistory, 'historyTitle' => __('Application history')])
        @endif
    </section>
    <script>
        (function () {
            var tabs = document.querySelectorAll('.sc-svc-tab');
            function show(name) {
                document.querySelectorAll('[data-svc-pane]').forEach(function (pane) { pane.hidden = pane.dataset.svcPane !== name; });
                tabs.forEach(function (tab) {
                    var on = tab.dataset.svcTab === name;
                    tab.classList.toggle('is-active', on);
                    tab.setAttribute('aria-selected', on ? 'true' : 'false');
                });
            }
            document.querySelectorAll('[data-svc-tab]').forEach(function (button) {
                button.addEventListener('click', function () {
                    show(button.dataset.svcTab);
                    history.replaceState(null, '', button.dataset.svcTab === 'my-applications' ? '#my-applications' : location.pathname + location.search);
                    window.scrollTo({ top: 0 });
                });
            });
            // Links to "#my-applications" (after applying, from Home) open that tab.
            function fromHash() { if (location.hash === '#my-applications') { show('my-applications'); setTimeout(function () { window.scrollTo({ top: 0 }); }, 0); } }
            fromHash();
            window.addEventListener('hashchange', fromHash);
        })();
    </script>

    @include('partials.message_popup')
    <script src="/assets/js/osca-identity-check.js?v={{ @filemtime(public_path('assets/js/osca-identity-check.js')) ?: 1 }}"></script>
    <script src="/assets/js/osca-document-check.js?v={{ @filemtime(public_path('assets/js/osca-document-check.js')) ?: 1 }}"></script>
    @if($errors->any() && old('service_slug'))
        <script>document.getElementById({{ \Illuminate\Support\Js::from('serviceApply-' . old('service_slug')) }})?.showModal();</script>
    @endif
    @if(request('apply'))
        <script>document.getElementById({{ \Illuminate\Support\Js::from('serviceApply-' . request('apply')) }})?.showModal();</script>
    @endif
@endsection
