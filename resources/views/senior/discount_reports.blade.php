@extends('layouts.senior')

@section('title', __('Discount Complaint'))
@section('page_title', __('Discount Complaint'))
@section('page_subtitle', __('When a store or service did not give your senior citizen discount'))

@php
    $svc = \App\Services\DiscountReports::class;
    $errorsBag = $errors->getBag('report');
    $openForm = $errorsBag->any() || $reports->isEmpty();
    $tone = ['submitted' => 'tone-gold', 'in_review' => 'tone-info', 'resolved' => 'tone-green', 'closed' => ''];
@endphp

@section('content')
    <style>
        .sc-dr-layout { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr); gap: 16px; align-items: start; }
        @media (max-width: 991.98px) { .sc-dr-layout { grid-template-columns: 1fr; } }
        .sc-dr-rights { margin: 0; padding-left: 1.2em; line-height: 1.6; }
        .sc-dr-form summary { display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 1.15rem; font-weight: 700; color: var(--sc-ink); list-style: none; }
        .sc-dr-form summary::-webkit-details-marker { display: none; }
        .sc-dr-form summary .sc-btn { margin-left: auto; }
        .sc-dr-form[open] summary .sc-btn { display: none; }
        .sc-dr-issues { display: grid; gap: 8px; }
        .sc-dr-issues label { display: flex; gap: 10px; align-items: center; min-height: 48px; padding: 10px 12px; border: 1px solid var(--sc-line); border-radius: 10px; background: #fff; cursor: pointer; font-weight: 600; }
        .sc-dr-issues label:has(input:checked) { border-color: var(--sc-green); background: var(--sc-green-soft); }
        .sc-dr-issues input { width: 22px; height: 22px; accent-color: var(--sc-green); }
        .sc-dr-item { padding: 14px 0; border-bottom: 1px solid var(--os-forest-soft); scroll-margin-top: 90px; }
        .sc-dr-item:last-child { border-bottom: 0; }
        .sc-dr-item h3 { margin: 0 0 4px; font-size: 1.05rem; color: var(--sc-ink); overflow-wrap: anywhere; }
        .sc-dr-item p { margin: 0 0 4px; color: var(--sc-muted); }
        .sc-dr-state { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: .85rem; font-weight: 700; background: #f3f5f7; color: #475569; }
        .sc-dr-state.tone-gold { background: var(--sc-gold-soft); color: var(--sc-gold-dark); }
        .sc-dr-state.tone-info { background: var(--sc-teal-soft); color: var(--sc-teal); }
        .sc-dr-state.tone-green { background: var(--sc-green-soft); color: var(--sc-green); }
        .sc-dr-reply { margin-top: 8px; padding: 10px 12px; border-left: 4px solid var(--sc-green); border-radius: 6px; background: #f6faf5; }
    </style>

    <div class="sc-dr-layout">
        <div>
            <section class="sc-card" data-sc-read>
                <div class="sc-card-head"><h2><i class="bi bi-shield-check"></i> {{ __('Your rights as a senior citizen') }}</h2></div>
                <ul class="sc-dr-rights">
                    <li>{{ __('20% discount and no VAT on medicines, food at restaurants, fares, hospital and doctor fees, and more (RA 9994).') }}</li>
                    <li>{{ __('Your OSCA ID is enough to get the discount. Some stores also ask for your purchase booklet for medicines.') }}</li>
                    <li>{{ __('Priority lanes in stores, banks and government offices.') }}</li>
                </ul>
                <p class="sc-help mt-2 mb-0">{{ __('If a store or service refused, report it here. The OSCA will follow it up and write back to you on this page.') }}</p>
            </section>

            <details class="sc-card sc-dr-form mt-3" id="report-form" @if($openForm) open @endif>
                <summary><i class="bi bi-flag-fill text-danger"></i> {{ __('Make a report') }} <span class="sc-btn small">{{ __('Open') }}</span></summary>
                <form method="POST" action="{{ route('senior.discount_reports.store') }}" enctype="multipart/form-data" class="mt-3">
                    @csrf
                    @if($errorsBag->any())
                        <div class="sc-notice tone-red" role="alert"><i class="bi bi-x-circle-fill" aria-hidden="true"></i><div>{{ $errorsBag->first() }}</div></div>
                    @endif
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="sc-label" for="drName">{{ __('Name of the store or service') }}</label>
                            <input type="text" id="drName" name="business_name" value="{{ old('business_name') }}" class="form-control form-control-lg" maxlength="150" required placeholder="{{ __('e.g. ABC Pharmacy') }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="sc-label" for="drType">{{ __('What kind?') }}</label>
                            <select id="drType" name="business_type" class="form-select form-select-lg" required>
                                <option value="">{{ __('Choose') }}</option>
                                @foreach($svc::BUSINESS_TYPES as $key => $label)
                                    <option value="{{ $key }}" @selected(old('business_type') === $key)>{{ __($label) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="sc-label" for="drDate">{{ __('When did it happen?') }}</label>
                            <input type="date" id="drDate" name="incident_date" value="{{ old('incident_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" class="form-control form-control-lg" required>
                        </div>
                        <div class="col-12">
                            <label class="sc-label" for="drAddress">{{ __('Where is it?') }} <span class="sc-help">({{ __('optional') }})</span></label>
                            <input type="text" id="drAddress" name="business_address" value="{{ old('business_address') }}" class="form-control" maxlength="255" placeholder="{{ __('Street, barangay or town') }}">
                        </div>
                        <div class="col-12">
                            <span class="sc-label d-block">{{ __('What happened?') }}</span>
                            <div class="sc-dr-issues">
                                @foreach($svc::ISSUES as $key => $label)
                                    <label><input type="radio" name="issue" value="{{ $key }}" @checked(old('issue') === $key) required> {{ __($label) }}</label>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <label class="sc-label" for="drAmount">{{ __('Amount you paid (₱)') }} <span class="sc-help">({{ __('optional') }})</span></label>
                            <input type="number" id="drAmount" name="amount" value="{{ old('amount') }}" class="form-control" min="0" step="0.01" inputmode="decimal">
                        </div>
                        <div class="col-sm-6">
                            <label class="sc-label" for="drReceipt">{{ __('Photo of the receipt') }} <span class="sc-help">({{ __('optional') }})</span></label>
                            <input type="file" id="drReceipt" name="receipt" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                        </div>
                        <div class="col-12">
                            <label class="sc-label" for="drDetails">{{ __('Tell us more') }} <span class="sc-help">({{ __('optional, needed for Other') }})</span></label>
                            <textarea id="drDetails" name="details" class="form-control" rows="3" maxlength="2000" placeholder="{{ __('What did they say? Who did you talk to?') }}">{{ old('details') }}</textarea>
                        </div>
                    </div>
                    <button type="submit" class="sc-btn w-100 mt-3"><i class="bi bi-send"></i> {{ __('Send report') }}</button>
                </form>
            </details>
        </div>

        <section class="sc-card">
            <div class="sc-card-head"><h2><i class="bi bi-clipboard-check"></i> {{ __('My reports') }}</h2></div>
            @forelse($reports as $report)
                <article class="sc-dr-item" id="report-{{ $report->id }}" data-sc-read>
                    <span class="sc-dr-state {{ $tone[$report->status] ?? '' }}">{{ __($svc::STATUSES[$report->status] ?? $report->status) }}</span>
                    <h3 class="mt-1">{{ $report->business_name }}</h3>
                    <p>{{ __($svc::ISSUES[$report->issue] ?? $report->issue) }} · {{ \Illuminate\Support\Carbon::parse($report->incident_date)->format('M d, Y') }}</p>
                    <p class="small">{{ __('Tracking number') }}: <strong>{{ $report->tracking_no }}</strong>@if($report->submitted_by) · {{ __('Sent by') }} {{ $report->submitted_by }}@endif</p>
                    @if($report->office_note)
                        <div class="sc-dr-reply"><strong>{{ __('From the OSCA') }}:</strong> {{ $report->office_note }}</div>
                    @endif
                </article>
            @empty
                @include('senior.partials.empty', ['card' => false, 'icon' => 'bi-flag', 'title' => __('No reports yet.'), 'text' => __('Your reports and the replies of the OSCA will show here.')])
            @endforelse
        </section>
    </div>
@endsection
