@extends('layouts.senior')

@section('title', __('Services'))
@section('page_title', __('Services'))
@section('page_subtitle', __('Apply for a service and follow your applications'))

@section('content')
    @include('senior.partials.service_styles')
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
        // Classification > sub-class > services, all set up by the OSCA Head. Incentives are on their own page.
        $tree = [];
        foreach (\App\Services\ServiceCatalog::classifications() as $classId => $class) {
            $groups = [];
            foreach ($class['subclasses'] as $subId => $sub) {
                $services = collect($catalog)->filter(fn ($service) => (int) ($service['subclass_id'] ?? 0) === $subId && empty($service['program']))->all();
                if ($services) {
                    $groups[$subId] = ['sub' => $sub, 'services' => $services];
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
                    $count = collect($node['groups'])->sum(fn ($group) => count($group['services']));
                    $openCount = collect($node['groups'])->sum(fn ($group) => collect($group['services'])->filter(fn ($service) => $service['eligible'] ?? true)->count());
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
    @include('senior.partials.service_dialogs')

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
    @include('senior.partials.service_tabs_script', ['hashTab' => 'my-applications'])

    @include('senior.partials.service_dialog_scripts')
@endsection
