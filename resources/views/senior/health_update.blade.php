@extends('layouts.senior')

@section('title', __('Health Update'))
@section('page_title', __('Health Update'))
@section('page_subtitle', __('Quarterly health report'))

@php
    $treatmentLabel = fn ($status) => $status === 'Oo' ? __('Treated') : __('Not yet treated');
    $optional = '<span class="sc-optional">(' . e(__('optional')) . ')</span>';
@endphp

@section('content')
    @if($errors->any())
        <div class="sc-notice tone-red" role="alert">
            <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
            <ul class="mb-0 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="sc-split">
        <div>
        <section class="sc-card">
            <div class="sc-card-head">
                <h2><i class="bi bi-heart-pulse"></i> {{ __('Quarterly Health Update') }}</h2>
                <span class="sc-pill">Q{{ $quarter }} {{ $year }}</span>
            </div>
            @if($alreadySubmitted)
                <div class="sc-empty"><i class="bi bi-check-circle-fill text-success"></i>{{ __('You already submitted the health update for :period. The next one opens on :date.', ['period' => 'Q' . $quarter . ' ' . $year, 'date' => $nextOpens->translatedFormat('F j, Y')]) }}</div>
            @else
                <div class="sc-notice tone-gold mb-0 sc-hu-open" role="status">
                    <i class="bi bi-bell-fill" aria-hidden="true"></i>
                    <div class="flex-grow-1">
                        <strong>{{ __('The health update for :period is open.', ['period' => 'Q' . $quarter . ' ' . $year]) }}</strong>
                        <div>{{ __('It takes about 3 minutes. Please answer it before :date.', ['date' => $closes->translatedFormat('F j, Y')]) }}</div>
                    </div>
                    <button type="button" class="sc-btn small text-nowrap" data-open-health-update><i class="bi bi-pencil-square"></i> {{ __('Answer now') }}</button>
                </div>
            @endif
        </section>

        <section class="sc-card">
            <div class="sc-card-head">
                <h2><i class="bi bi-capsule"></i> {{ __('My Illnesses') }}</h2>
                <p>{{ __('Change it anytime when your treatment changes.') }}</p>
            </div>
            @if($myIllnesses->isEmpty())
                @include('senior.partials.empty', ['card' => false, 'icon' => 'bi-heart', 'title' => __('No illness recorded.'), 'text' => __('Illnesses you add in the health update show here.')])
            @else
                <form method="POST" action="{{ route('senior.health_update.illnesses') }}">
                    @csrf
                    <div class="sc-checklist">
                        @foreach($myIllnesses as $illness)
                            <div class="sc-check-row">
                                <span class="fw-semibold">{{ $illness->illness_name }}</span>
                                <select name="treatment[{{ $illness->id }}]" class="form-select form-select-sm" aria-label="{{ __('Treatment status') }}: {{ $illness->illness_name }}">
                                    <option value="Oo" @selected($illness->treatment_status === 'Oo')>{{ __('Treated') }}</option>
                                    <option value="Hindi" @selected($illness->treatment_status !== 'Oo')>{{ __('Not yet treated') }}</option>
                                </select>
                            </div>
                        @endforeach
                    </div>
                    <div class="d-flex justify-content-end mt-3">
                        <button type="submit" class="sc-btn small"><i class="bi bi-check2"></i> {{ __('Save changes') }}</button>
                    </div>
                </form>
            @endif
        </section>
        </div>

        <aside>
            <section class="sc-card">
                <div class="sc-card-head">
                    <h2><i class="bi bi-clock-history"></i> {{ __('Health Update History') }}</h2>
                </div>
                @forelse($history as $h)
                    <details class="sc-history" @if($loop->first) open @endif>
                        <summary>
                            <strong>Q{{ $h->quarter }} {{ $h->year }}</strong>
                            <small>{{ \Carbon\Carbon::parse($h->submitted_at)->format('M d, Y') }}</small>
                        </summary>
                        <dl class="sc-mini-dl">
                            @if($h->weight_kg)<div><dt>{{ __('Weight') }}</dt><dd>{{ $h->weight_kg }} kg</dd></div>@endif
                            @if($h->height_in)<div><dt>{{ __('Height') }}</dt><dd>{{ intdiv((int) round($h->height_in), 12) }} ft {{ (int) round($h->height_in) % 12 }} in</dd></div>@endif
                            @if($h->annual_income !== null)<div><dt>{{ __('Annual income') }}</dt><dd>₱{{ number_format((float) $h->annual_income, 2) }}</dd></div>@endif
                            @if($h->receives_pension)<div><dt>{{ __('Pension') }}</dt><dd>{{ __($h->receives_pension === 'Oo' ? 'Yes' : 'No') }}@if($h->pension_source) — {{ $h->pension_source }}@endif</dd></div>@endif
                            @if($h->org_affiliated)<div><dt>{{ __('Organization') }}</dt><dd>{{ $h->org_affiliated }}@if($h->org_position) — {{ $h->org_position }}@endif</dd></div>@endif
                            @if($h->medication)<div><dt>{{ __('Medicines') }}</dt><dd>{{ $h->medication }}</dd></div>@endif
                            @if($h->other_health_concerns)<div><dt>{{ __('Other concerns') }}</dt><dd>{{ $h->other_health_concerns }}</dd></div>@endif
                            @if($h->assistance_received)<div><dt>{{ __('Assistance received') }}</dt><dd>{{ implode('; ', $h->assistance_received) }}</dd></div>@endif
                            @if($h->assistance_needed)<div><dt>{{ __('Assistance needed') }}</dt><dd>{{ implode('; ', $h->assistance_needed) }}</dd></div>@endif
                            @if($h->notes)<div><dt>{{ __('Notes') }}</dt><dd>{{ $h->notes }}</dd></div>@endif
                        </dl>
                        @if($h->illnessSnapshots->count() > 0)
                            <div class="d-flex flex-wrap gap-1 mt-2">
                                @foreach($h->illnessSnapshots as $snap)
                                    <span class="sc-pill {{ $snap->treatment_status === 'Oo' ? '' : 'tone-gold' }}">{{ $snap->illness_name }} · {{ $treatmentLabel($snap->treatment_status) }}</span>
                                @endforeach
                            </div>
                        @endif
                    </details>
                @empty
                    @include('senior.partials.empty', ['card' => false, 'icon' => 'bi-heart', 'title' => __('You have not submitted a health update yet.'), 'text' => __('Use the form on this page to send your first update.')])
                @endforelse
            </section>

            <section class="sc-card">
                <div class="sc-card-head">
                    <h2><i class="bi bi-book-half"></i> {{ __('Health Education') }}</h2>
                    <p>{{ __('Short reminders from WHO, the Department of Health and CDC') }}</p>
                </div>
                @foreach([
                    ['Hypertension / High Blood Pressure', 'High blood pressure may have no symptoms but can cause stroke and heart disease.', ['Limit salt and processed food.', 'Exercise properly and keep a healthy weight.', 'Have your blood pressure checked regularly.'], 'https://www.who.int/news-room/fact-sheets/detail/hypertension', 'WHO: Hypertension'],
                    ['Diabetes', 'Diabetes can be controlled with proper food, medicine and regular monitoring.', ['Be careful with too much sugar.', 'Take care of your feet and check your blood sugar regularly.', 'Do not miss your check-ups.'], 'https://www.who.int/health-topics/diabetes', 'WHO: Diabetes'],
                    ['Arthritis / Bone and Joint Pain', 'Joint pain often improves with proper rest, exercise and medicine.', ['Exercise gently and do not overexert yourself.', 'Keep a good sleeping place and posture.', 'Report new or painful movement to your doctor.'], 'https://www.cdc.gov/arthritis/basics/index.html', 'CDC: Arthritis Basics'],
                    ['Heart Disease', 'A healthy lifestyle and regular check-ups help prevent complications.', ['Limit stress and avoid smoking.', 'Stay active at a safe level.', 'Monitor your blood pressure and cholesterol.'], 'https://doh.gov.ph/', 'Department of Health Philippines'],
                ] as [$topic, $summary, $tips, $url, $source])
                    <details class="sc-history">
                        <summary><strong>{{ __($topic) }}</strong></summary>
                        <p class="mb-1">{{ __($summary) }}</p>
                        <ul class="mb-1 ps-3">@foreach($tips as $tip)<li>{{ __($tip) }}</li>@endforeach</ul>
                        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="small"><i class="bi bi-link-45deg"></i> {{ $source }}</a>
                    </details>
                @endforeach
            </section>
        </aside>
    </div>

    @unless($alreadySubmitted)
        <dialog class="sc-dialog sc-dialog-wide" id="healthUpdateDialog" aria-labelledby="healthUpdateTitle" data-auto-open="{{ $errors->any() ? 'always' : 'once' }}">
                <form action="{{ route('senior.health_update.submit') }}" method="POST" class="sc-dialog-box">
                    @csrf
                    <div class="sc-dialog-head">
                        <h2 id="healthUpdateTitle"><i class="bi bi-heart-pulse text-success me-1"></i>{{ __('Quarterly Health Update') }} · Q{{ $quarter }} {{ $year }}</h2>
                        <button type="button" class="sc-icon-btn" data-sc-dismiss aria-label="{{ __('Close') }}"><i class="bi bi-x-lg"></i></button>
                    </div>
                    <div class="sc-dialog-body">
                    <p class="text-muted">{{ __('Fill out the form below. You can submit once each quarter (January–March, April–June, July–September, October–December).') }}</p>

                    <fieldset class="sc-fieldset">
                        <legend>{{ __('Body and Health') }}</legend>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label" for="weight_kg">{{ __('Weight (kg)') }}</label>
                                <input type="number" step="0.1" id="weight_kg" name="weight_kg" class="form-control" value="{{ old('weight_kg', $senior->weight_kg) }}" placeholder="{{ __('e.g.') }} 58.5">
                            </div>
                            @php
                                $savedHeight = is_numeric($senior->height_in ?? null) ? (float) $senior->height_in : null;
                                $heightFt = old('height_ft', $savedHeight ? intdiv((int) round($savedHeight), 12) : '');
                                $heightInch = old('height_inch', $savedHeight ? round($savedHeight - intdiv((int) round($savedHeight), 12) * 12) : '');
                            @endphp
                            <div class="col-sm-6">
                                <span class="form-label d-block" id="heightLabel">{{ __('Height') }}</span>
                                <div class="input-group" role="group" aria-labelledby="heightLabel">
                                    <input type="number" min="3" max="8" step="1" name="height_ft" class="form-control" value="{{ $heightFt ?: '' }}" placeholder="5" aria-label="{{ __('Height') }} (ft)">
                                    <span class="input-group-text">ft</span>
                                    <input type="number" min="0" max="11" step="1" name="height_inch" class="form-control" value="{{ $heightFt ? $heightInch : '' }}" placeholder="2" aria-label="{{ __('Height') }} (in)">
                                    <span class="input-group-text">in</span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3">
                            <span class="form-label d-block">{{ __('Illnesses') }}</span>
                            <p class="text-muted small mb-2">{{ __('Tick each illness you have, then answer if it is being treated.') }}</p>
                            <div class="sc-checklist">
                                @foreach($illnessChoices as $name => $choice)
                                    <div class="sc-check-row">
                                        <input type="hidden" name="illnesses[{{ $name }}][name]" value="{{ $name }}">
                                        <label class="d-flex align-items-center gap-2 m-0">
                                            <input type="checkbox" class="form-check-input m-0" name="illnesses[{{ $name }}][selected]" value="1" data-illness-toggle @checked(old("illnesses.$name.selected", $choice['current'] ? '1' : null))>
                                            <span>{{ $choice['label'] }}</span>
                                        </label>
                                        <select name="illnesses[{{ $name }}][treatment_status]" class="form-select form-select-sm" aria-label="{{ __('Treatment status') }}: {{ $name }}">
                                            <option value="Oo" @selected(($choice['current']->treatment_status ?? null) === 'Oo')>{{ __('Treated') }}</option>
                                            <option value="Hindi" @selected(($choice['current']->treatment_status ?? null) !== 'Oo')>{{ __('Not yet treated') }}</option>
                                        </select>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="row g-3 mt-0">
                            <div class="col-md-7">
                                <label class="form-label" for="new_illness_name">{{ __('Others (not on the list)') }} {!! $optional !!}</label>
                                <input type="text" id="new_illness_name" name="new_illness[name]" class="form-control" maxlength="50" value="{{ old('new_illness.name') }}">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label" for="new_illness_treatment">{{ __('Treatment status') }}</label>
                                <select id="new_illness_treatment" name="new_illness[treatment_status]" class="form-select">
                                    <option value="Hindi" @selected(old('new_illness.treatment_status') === 'Hindi')>{{ __('Not yet treated') }}</option>
                                    <option value="Oo" @selected(old('new_illness.treatment_status') === 'Oo')>{{ __('Treated') }}</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="medication">{{ __('Medicines being taken') }} {!! $optional !!}</label>
                                <textarea id="medication" name="medication" class="form-control" rows="2" maxlength="2000">{{ old('medication') }}</textarea>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="sc-fieldset">
                        <legend>{{ __('Income and Pension') }}</legend>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="annual_income">{{ __('Annual Income (₱)') }} *</label>
                                <input type="number" id="annual_income" name="annual_income" min="0" max="9999999999.99" step="0.01" class="form-control" required
                                       value="{{ old('annual_income', is_numeric($senior->annual_income ?? null) ? $senior->annual_income : '') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="quarterlyPensionStatus">{{ __('Receiving another pension?') }} *</label>
                                <select name="receives_pension" id="quarterlyPensionStatus" class="form-select" required>
                                    <option value="">{{ __('Select') }}</option>
                                    <option value="Oo" @selected(old('receives_pension', $senior->receives_pension) === 'Oo')>{{ __('Yes') }}</option>
                                    <option value="Hindi" @selected(old('receives_pension', $senior->receives_pension) === 'Hindi')>{{ __('No') }}</option>
                                </select>
                            </div>
                            <div class="col-md-6 {{ old('receives_pension', $senior->receives_pension) === 'Oo' ? '' : 'd-none' }}" id="quarterlyPensionSourceWrap">
                                <label class="form-label" for="quarterlyPensionSource">{{ __('Pension source') }} *</label>
                                <select name="pension_source" id="quarterlyPensionSource" class="form-select">
                                    <option value="">{{ __('Select') }}</option>
                                    @foreach(['Government', 'Private', 'Relatives'] as $source)
                                        <option value="{{ $source }}" @selected(old('pension_source', $senior->pension_source) === $source)>{{ $source }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="org_affiliated">{{ __('Organization') }} {!! $optional !!}</label>
                                <input id="org_affiliated" name="org_affiliated" maxlength="255" class="form-control" value="{{ old('org_affiliated', $senior->org_affiliated) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="org_position">{{ __('Position in the organization') }} {!! $optional !!}</label>
                                <input id="org_position" name="org_position" maxlength="100" class="form-control" value="{{ old('org_position', $senior->org_position) }}">
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="sc-fieldset">
                        <legend>{{ __('Assistance') }}</legend>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="assistance_received">{{ __('Assistance received this quarter') }} {!! $optional !!}</label>
                                <textarea id="assistance_received" name="assistance_received" class="form-control" rows="3" maxlength="3000"
                                          placeholder="{{ __('One line per item: type of assistance — source (Government/NGO)') }}">{{ old('assistance_received', $assistanceRecords->filter(fn ($item) => $item->received_gov || $item->received_ngo)->map(fn ($item) => $item->assistance_type . ' — ' . implode('/', array_filter([$item->received_gov ? 'Government' : null, $item->received_ngo ? 'NGO' : null])))->implode("\n")) }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="assistance_needed">{{ __('Assistance currently needed') }} {!! $optional !!}</label>
                                <textarea id="assistance_needed" name="assistance_needed" class="form-control" rows="3" maxlength="3000"
                                          placeholder="{{ __('One line per type of assistance needed') }}">{{ old('assistance_needed', $assistanceRecords->filter(fn ($item) => $item->needed_gov || $item->needed_ngo)->pluck('assistance_type')->implode("\n")) }}</textarea>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="sc-fieldset">
                        <legend>{{ __('Other Notes') }}</legend>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="other_health_concerns">{{ __('Other health concerns') }} {!! $optional !!}</label>
                                <textarea id="other_health_concerns" name="other_health_concerns" class="form-control" rows="2" maxlength="2000">{{ old('other_health_concerns') }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="notes">{{ __('Additional details') }} {!! $optional !!}</label>
                                <textarea id="notes" name="notes" class="form-control" rows="2" placeholder="{{ __('e.g. new symptoms, medicines being taken, etc.') }}">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </fieldset>

                    </div>
                    <div class="sc-dialog-foot">
                        <button type="button" class="sc-btn outline small" data-sc-dismiss>{{ __('Later') }}</button>
                        <button type="submit" class="sc-btn small"><i class="bi bi-send"></i> {{ __('Submit Health Update') }}</button>
                    </div>
                </form>
        </dialog>
    @endunless
@endsection

@push('scripts')
<script>
    const quarterlyPensionStatus = document.getElementById('quarterlyPensionStatus');
    const quarterlyPensionSourceWrap = document.getElementById('quarterlyPensionSourceWrap');
    const quarterlyPensionSource = document.getElementById('quarterlyPensionSource');

    function updateQuarterlyPensionFields() {
        const receivesPension = quarterlyPensionStatus.value === 'Oo';
        quarterlyPensionSourceWrap.classList.toggle('d-none', !receivesPension);
        quarterlyPensionSource.required = receivesPension;
        quarterlyPensionSource.disabled = !receivesPension;
    }

    if (quarterlyPensionStatus) {
        quarterlyPensionStatus.addEventListener('change', updateQuarterlyPensionFields);
        updateQuarterlyPensionFields();
    }

    // The health update pops up when it is open: once per visit, or again after a mistake in the form.
    const healthDialog = document.getElementById('healthUpdateDialog');
    if (healthDialog) {
        document.querySelectorAll('[data-open-health-update]').forEach((button) => button.addEventListener('click', () => healthDialog.showModal()));
        const seenKey = 'osca-health-update-shown:{{ $year }}-{{ $quarter }}';
        let seen = false;
        try { seen = sessionStorage.getItem(seenKey) === '1'; sessionStorage.setItem(seenKey, '1'); } catch (error) { /* private mode */ }
        if (healthDialog.dataset.autoOpen === 'always' || !seen) healthDialog.showModal();
    }

    // The treatment answer only shows for a ticked illness.
    document.querySelectorAll('[data-illness-toggle]').forEach((box) => {
        const answer = box.closest('.sc-check-row').querySelector('select');
        const update = () => answer.classList.toggle('d-none', !box.checked);
        box.addEventListener('change', update);
        update();
    });
</script>
@endpush
