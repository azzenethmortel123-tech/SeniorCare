@extends('layouts.senior')

@section('title', __('Financial Incentives'))
@section('page_title', __('Financial Incentives'))
@section('page_subtitle', __('Your age incentives, Social Pension and payouts'))

@section('content')
    @include('senior.partials.service_styles')
    @include('senior.partials.doc_slot_styles')
    <style>
        .fi-card { padding: 18px; }
        .fi-head { display: flex; flex-wrap: wrap; gap: 8px 12px; align-items: flex-start; justify-content: space-between; }
        .fi-head h2 { margin: 0; font-size: 1.12rem; font-weight: 700; color: var(--sc-green-dark); }
        .fi-head small { color: var(--sc-muted); font-size: .92rem; }
        .fi-main { display: flex; flex-wrap: wrap; gap: 12px 32px; align-items: flex-end; margin: 14px 0 10px; }
        .fi-main dt { color: var(--sc-muted); font-size: .92rem; font-weight: 600; }
        .fi-main dd { margin: 0; font-size: 1.35rem; font-weight: 800; line-height: 1.25; }
        .fi-more { margin-top: 12px; }
        .fi-more[open] summary .bi { transform: rotate(180deg); }
        .fi-more summary { display: inline-flex; gap: 8px; align-items: center; min-height: 44px; color: var(--sc-green-dark); font-weight: 700; cursor: pointer; }
        @media (max-width: 575.98px) { .fi-card .sc-btn.fi-apply { width: 100%; } }
    </style>

    @if(!empty($message))
        <div class="sc-notice {{ $message_type === 'success' ? 'tone-green' : ($message_type === 'warning' ? '' : 'tone-red') }}" role="status">
            <i class="bi {{ $message_type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' }}" aria-hidden="true"></i>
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

    <div class="sc-svc-tabs" role="tablist" aria-label="{{ __('Financial Incentives') }}">
        <button type="button" class="sc-svc-tab is-active" role="tab" aria-selected="true" data-svc-tab="incentives"><i class="bi bi-gift"></i> {{ __('Incentives') }}</button>
        <button type="button" class="sc-svc-tab" role="tab" aria-selected="false" data-svc-tab="pension"><i class="bi bi-wallet2"></i> {{ __('Pension and aid') }}@if($pensionSummary['waiting']) <span class="sc-svc-count">{{ $pensionSummary['waiting'] }}</span>@endif</button>
    </div>

    <div class="sc-svc-pane" data-svc-pane="incentives">
        @php
            $pill = [
                'open' => ['', 'bi-unlock', __('Open now')],
                'waiting' => ['tone-gold', 'bi-hourglass-split', __('Not yet open')],
                'applied' => ['tone-teal', 'bi-check2-circle', __('Already applied')],
                'next' => ['tone-slate', 'bi-calendar', __('Not yet for your age')],
                'none' => ['tone-slate', 'bi-dash-circle', __('Nothing left to claim')],
                'pensioner' => ['tone-green', 'bi-check2-circle', __('Already a pensioner')],
                'unasked' => ['tone-gold', 'bi-chat-left-text', __('For interview by the Barangay')],
                'unqualified' => ['tone-slate', 'bi-dash-circle', __('Not qualified for now')],
            ];
        @endphp
        {{-- 1. Each program: the senior's bracket and amount, always shown; Apply only while the batch is open. --}}
        @forelse($cards as $key => $card)
            @php [$tone, $icon, $label] = $pill[$card['state']]; @endphp
            <section class="sc-card fi-card">
                <div class="fi-head">
                    <div>
                        <h2>{{ $card['rules']['label'] }}</h2>
                        <small>{{ $card['rules']['source'] }}</small>
                    </div>
                    <span class="sc-pill {{ $tone }}"><i class="bi {{ $icon }}" aria-hidden="true"></i> {{ $label }}</span>
                </div>
                @php $isPension = \App\Services\SocialPension::is($key); @endphp
                @if($card['bracket'])
                    <dl class="fi-main">
                        <div><dt>{{ $isPension ? __('For ages') : ($card['state'] === 'next' ? __('Next bracket') : __('Your bracket')) }}</dt><dd>{{ $isPension ? str_replace('and up', __('and up'), $card['bracket']) : $card['bracket'] }} <small class="fs-6 fw-semibold">{{ $isPension ? '' : __('years old') }}</small></dd></div>
                        <div><dt>{{ $isPension ? __('Amount') : __('You will receive') }}</dt><dd>{{ str_replace('a month', __('a month'), $card['amount']) }}</dd></div>
                    </dl>
                @endif
                @if(!empty($card['late_until']) && in_array($card['state'], ['open', 'waiting'], true))
                    <p class="fw-semibold mb-2 text-danger"><i class="bi bi-hourglass-split" aria-hidden="true"></i> {{ __('You passed this bracket without claiming it. You can still apply until :date.', ['date' => \Carbon\Carbon::parse($card['late_until'])->format('M d, Y')]) }}</p>
                @endif
                @if($card['state'] === 'open' && isset($catalog[$card['slug']]))
                    @if($card['deadline'])<p class="fw-semibold mb-2"><i class="bi bi-clock" aria-hidden="true"></i> {{ __('Open until :date', ['date' => \Carbon\Carbon::parse($card['deadline'])->format('M d, Y')]) }}</p>@endif
                    <button type="button" class="sc-btn fi-apply" data-sc-open="serviceDetails-{{ $card['slug'] }}"><i class="bi bi-send" aria-hidden="true"></i> {{ __('Apply') }}</button>
                @elseif($card['state'] === 'waiting')
                    <p class="mb-0">{{ __('Applications are not open yet. Prepare the requirements; OSCA will notify you when they open.') }}</p>
                @elseif($card['state'] === 'pensioner')
                    <p class="mb-0">{{ __('You already receive the Social Pension. See your payouts in "Pension and aid".') }}</p>
                @elseif($card['state'] === 'unasked')
                    <p class="mb-0">{{ __('Your Barangay still has to ask you 4 questions before you can apply. Visit your Barangay.') }}</p>
                @elseif($card['state'] === 'unqualified')
                    <p class="mb-0">{{ __('This is for seniors who are frail, sickly or with disability, with no other pension, no regular income and no regular support from family. If your situation changed, tell your Barangay.') }}</p>
                @endif

                <details class="fi-more">
                    <summary><i class="bi bi-chevron-down" aria-hidden="true"></i> {{ $isPension ? __('See the requirements') : __('See the brackets and requirements') }}</summary>
                    @if($card['rules']['description'])<p class="sc-help mb-2">{{ $card['rules']['description'] }}</p>@endif
                    <div class="sc-table-wrap" @if($isPension) hidden @endif>
                        <table class="sc-ladder">
                            <thead><tr><th scope="col">{{ __('Age') }}</th><th scope="col">{{ __('Amount') }}</th><th scope="col">{{ __('Status') }}</th></tr></thead>
                            <tbody>
                                @foreach($card['ladder'] as $tier)
                                    <tr>
                                        <td><strong>{{ $tier['age'] }}</strong></td>
                                        <td>{{ $tier['amount'] }}</td>
                                        <td>@include('senior.partials.status_badge', ['status' => $tier['state'], 'label' => null])</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($card['rules']['requirements'])
                        <strong class="d-block mt-3 mb-1">{{ __('Requirements') }}</strong>
                        <ul class="mb-2">
                            @foreach($card['rules']['requirement_rows'] as $row)
                                @php $note = \App\Services\ServiceCatalog::copyNote($row); @endphp
                                <li>{{ $row->label }}@if($note) <span class="sc-pill {{ str_starts_with($note, 'original') ? 'tone-gold' : 'tone-green' }}">{{ $note }}</span>@endif</li>
                            @endforeach
                        </ul>
                    @endif
                    @if(!empty($card['rules']['form_name']))
                        <a href="{{ route('services.form', $card['rules']['service_id']) }}" class="sc-btn outline small" data-no-loader><i class="bi bi-download" aria-hidden="true"></i> {{ __('Download form') }}</a>
                    @endif
                    @if($card['rules']['apply_months_before'])<p class="sc-help mt-2 mb-0">{{ __('You can apply up to :months months before your birthday.', ['months' => $card['rules']['apply_months_before']]) }}</p>@endif
                </details>
            </section>
        @empty
            @include('senior.partials.empty', ['icon' => 'bi-gift', 'title' => __('There are no open services right now.'), 'text' => __('Check again soon, or ask your Barangay.')])
        @endforelse

        {{-- 2. Incentives already applied for: steps, what is missing, and re-upload when returned. --}}
        @if($applications->isNotEmpty())
            <h2 class="h5 fw-bold mt-4 mb-2" id="my-incentives">{{ __('My incentive applications') }}</h2>
            @foreach($applications as $app)
                @include('senior.partials.application_card', ['app' => $app])
            @endforeach
            @if($applicationHistory->isNotEmpty())
                @include('senior.partials.service_history', ['applicationHistory' => $applicationHistory, 'historyTitle' => __('Application history')])
            @endif
        @endif
    </div>

    <div class="sc-svc-pane" data-svc-pane="pension" hidden>
        @include('senior.partials.pension_history')
    </div>

    @include('senior.partials.service_dialogs')
    @include('senior.partials.service_tabs_script', ['hashTab' => 'pension'])
    @include('senior.partials.service_dialog_scripts')
@endsection
