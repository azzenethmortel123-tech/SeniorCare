{{-- Health profile alerts, saved view and form. Shared by the admin page and the senior portal page. --}}
@if(session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">
        <strong>{{ __('Please check the following:') }}</strong>
        <ul class="mb-0 mt-2">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

@if($healthProfile?->verified_at)
    <div class="alert alert-success">
        <i class="bi bi-patch-check-fill me-1"></i>
        {{ __('Verified by OSCA on') }} {{ $healthProfile->verified_at->format('M d, Y g:i A') }}.
        @if(!$isAdmin) {{ __('Any changes you submit will need to be reviewed again.') }}@endif
    </div>
@elseif($isAdmin && ($canEdit ?? true))
    <div class="alert alert-info">Review and update the senior’s pre-filled information during the interview. You may mark it verified after review.</div>
@elseif(!$isAdmin && (!$hasSubmittedProfile || $isEditing))
    <div class="alert alert-info">{{ __('You can fill this out before your interview and keep it updated after activation. OSCA may review and verify your information during the interview.') }}</div>
@endif

@php $canEdit = $canEdit ?? true; @endphp
@if(!$canEdit && !$hasSubmittedProfile)
    <div class="alert alert-light border">
        <i class="bi bi-info-circle me-1"></i> No health profile recorded yet. The Encoder or the senior's Barangay fills it in during the interview.
    </div>
@elseif($hasSubmittedProfile && !$isEditing)
    <div class="alert alert-info">
        @if($isAdmin && !$canEdit)
            View only. Only the Encoder and the senior's Barangay can change the health profile.
        @elseif($isAdmin)
            The health profile review has been saved. This is the verified information. Select <strong>Edit Review</strong> if further changes are needed.
        @else
            {{ __('Your Health Profile has been submitted.') }} {{ __('This is the saved information. Select Edit Health Profile to make changes.') }}
        @endif
    </div>

    <section class="profile-card">
        <h2><i class="bi bi-droplet-half me-2"></i>{{ __('Health Information') }}</h2>
        <table class="table table-sm table-bordered mb-0">
            <tbody>
                <tr><th scope="row" style="width:32%">{{ __('Blood type') }}</th><td>{{ $healthProfile->blood_type ?: __('Not provided') }}</td></tr>
                <tr><th scope="row">{{ __('Maintenance medicines') }}</th><td class="text-break">{!! nl2br(e($healthProfile->maintenance_medicines ?: __('Not provided'))) !!}</td></tr>
                <tr><th scope="row">{{ __('Allergies') }}</th><td class="text-break">{!! nl2br(e(($healthProfile->allergies ?? '') ?: __('Not provided'))) !!}</td></tr>
            </tbody>
        </table>
    </section>

    <section class="profile-card">
        <h2><i class="bi bi-activity me-2"></i>{{ __('Health Conditions') }}</h2>
        @if($illnesses->isEmpty())
            <p class="mb-0 text-muted">{{ $senior->has_illnesses === 'No' ? __('No health conditions were reported.') : __('Health conditions have not been recorded.') }}</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light"><tr><th>{{ __('Condition') }}</th><th>{{ __('Treatment') }}</th></tr></thead>
                    <tbody>
                        @foreach($illnesses as $illness)
                            <tr>
                                <td>{{ $illness->illness_name }}</td>
                                <td>{{ $illness->treatment_status === 'Oo' ? __('Yes') : ($illness->treatment_status === 'Hindi' ? __('No') : __('Not recorded')) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="profile-card">
        <h2><i class="bi bi-telephone-plus me-2"></i>{{ __('Emergency Contact') }}</h2>
        <table class="table table-sm table-bordered mb-0">
            <tbody>
                <tr><th scope="row" style="width:32%">{{ __('Contact name') }}</th><td>{{ $healthProfile->emergency_contact_name ?: __('Not provided') }}</td></tr>
                <tr><th scope="row">{{ __('Relationship') }}</th><td>{{ $healthProfile->emergency_contact_relationship ?: __('Not provided') }}</td></tr>
                <tr><th scope="row">{{ __('Contact number') }}</th><td>{{ $healthProfile->emergency_contact_phone ?: __('Not provided') }}</td></tr>
            </tbody>
        </table>
    </section>

    <section class="profile-card">
        <h2><i class="bi bi-box-seam me-2"></i>{{ __('Assistance Received / Needed') }}</h2>
        <div class="table-responsive">
            <table class="table table-sm table-bordered assistance-table is-stack mb-0">
                <thead class="table-light">
                    <tr><th>{{ __('Assistance') }}</th><th>{{ __('Received: Government') }}</th><th>{{ __('Received: NGO') }}</th><th>{{ __('Needed: Government') }}</th><th>{{ __('Needed: NGO') }}</th></tr>
                </thead>
                <tbody>
                    @foreach($assistanceTypes as $type)
                        @php $assistance = $assistances->get($type); @endphp
                        <tr>
                            <th scope="row">{{ __($type) }}</th>
                            @foreach(['received_gov' => __('Received: Government'), 'received_ngo' => __('Received: NGO'), 'needed_gov' => __('Needed: Government'), 'needed_ngo' => __('Needed: NGO')] as $flag => $flagLabel)
                                <td data-label="{{ $flagLabel }}">{{ !$assistance ? __('Not recorded') : ($assistance->$flag ? __('Yes') : __('No')) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if($canEdit)
    <a class="btn btn-success btn-lg w-100 mb-4" href="{{ $isAdmin ? route('admin.health-profile.show', array_filter(['seniorId' => $senior->id, 'edit' => 1, 'frame' => ($frame ?? false) ? 1 : null])) : route('senior.health_profile', ['edit' => 1]) }}">
        <i class="bi bi-pencil-square me-1"></i> {{ $isAdmin ? __('Edit Review') : __('Edit Health Profile') }}
    </a>
    @endif
    <p class="text-muted small">{{ __('Health information is sensitive. Share it only with OSCA staff involved in your care and registration. Health conditions and contagion notes must be confirmed by a qualified health professional.') }}</p>
@else
<form method="POST" action="{{ $isAdmin ? route('admin.health-profile.update', array_filter(['seniorId' => $senior->id, 'frame' => ($frame ?? false) ? 1 : null])) : route('senior.health_profile.update') }}">
    @csrf

    <section class="profile-card">
        <h2><i class="bi bi-droplet-half me-2"></i>{{ __('Health Information') }}</h2>
        <div class="row g-3">
            <div class="col-md-4">
                <label for="blood_type" class="form-label">{{ __('Blood type') }}</label>
                <select id="blood_type" name="blood_type" class="form-select">
                    <option value="">{{ __('Not provided') }}</option>
                    @foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Unknown'] as $bloodType)
                        <option value="{{ $bloodType }}" @selected(old('blood_type', $healthProfile->blood_type ?? '') === $bloodType)>{{ $bloodType }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12">
                <label for="maintenance_medicines" class="form-label">{{ __('Maintenance medicines') }}</label>
                <textarea id="maintenance_medicines" name="maintenance_medicines" class="form-control" rows="3" maxlength="5000" placeholder="{{ __('Medicine name, dose, and schedule if known') }}">{{ old('maintenance_medicines', $healthProfile->maintenance_medicines ?? '') }}</textarea>
            </div>
            <div class="col-12">
                <label for="allergies" class="form-label">{{ __('Allergies') }}</label>
                <textarea id="allergies" name="allergies" class="form-control" rows="2" maxlength="1000" placeholder="{{ __('Medicine, food or other allergies. Write None if there is none.') }}">{{ old('allergies', $healthProfile->allergies ?? '') }}</textarea>
            </div>
        </div>
    </section>

    <section class="profile-card">
        <h2><i class="bi bi-activity me-2"></i>{{ __('Health Conditions') }}</h2>
        <p class="section-note">{{ __('Choose the condition and whether it is being treated. The contagion note is only a reminder, not a diagnosis; have a health professional confirm the condition and precautions.') }}</p>
        @php
            $currentIllnesses = $illnesses->keyBy(fn ($illness) => mb_strtolower($illness->illness_name));
        @endphp
        @foreach($illnessOptions as $illnessName => $illnessLabel)
            @php
                $illness = $currentIllnesses->get(mb_strtolower($illnessName));
                $fieldKey = 'condition_' . $loop->index;
                $assessment = \App\Models\SeniorIllness::contagionAssessment($illnessName);
                $level = $assessment['contagious_if_untreated'] === true ? 'yes' : ($assessment['contagious_if_untreated'] === null ? 'review' : 'no');
            @endphp
            <div class="illness-row">
                <div>
                    <input type="hidden" name="illnesses[{{ $fieldKey }}][illness_name]" value="{{ $illnessName }}">
                    <label class="form-check-label fw-semibold">
                        <input class="form-check-input illness-toggle me-2" type="checkbox" name="illnesses[{{ $fieldKey }}][selected]" value="1" @checked($illness || old("illnesses.$fieldKey.selected"))>
                        {{ $illnessLabel }}
                    </label>
                </div>
                <div>
                    <label class="visually-hidden" for="{{ $fieldKey }}_treatment">{{ __('Treatment status') }}: {{ $illnessLabel }}</label>
                    <select id="{{ $fieldKey }}_treatment" name="illnesses[{{ $fieldKey }}][treatment_status]" class="form-select form-select-sm treatment-select" @disabled(!$illness && !old("illnesses.$fieldKey.selected"))>
                        <option value="">{{ __('Treatment?') }}</option>
                        <option value="Oo" @selected(old("illnesses.$fieldKey.treatment_status", $illness->treatment_status ?? '') === 'Oo')>{{ __('Yes') }}</option>
                        <option value="Hindi" @selected(old("illnesses.$fieldKey.treatment_status", $illness->treatment_status ?? '') === 'Hindi')>{{ __('No') }}</option>
                    </select>
                </div>
                {{-- Seniors see a note only where there is something to watch out for; staff see every note. --}}
                @if($isAdmin || $level !== 'no')
                    <div class="illness-note" data-level="{{ $level }}">{{ __($assessment['contagious_note']) }}</div>
                @else
                    <div class="illness-note" aria-hidden="true"></div>
                @endif
            </div>
        @endforeach

        <div class="row g-2 align-items-end mt-3">
            <div class="col-md-7">
                <label for="other_illness_name" class="form-label">{{ __('Other health condition') }}</label>
                <input id="other_illness_name" name="other_illness_name" class="form-control" maxlength="50" value="{{ old('other_illness_name') }}" placeholder="{{ __('Type another condition') }}">
            </div>
            <div class="col-md-5">
                <label for="other_illness_treatment" class="form-label">{{ __('Treatment status') }}</label>
                <select id="other_illness_treatment" name="other_illness_treatment" class="form-select">
                    <option value="">{{ __('Select if a condition is entered') }}</option>
                    <option value="Oo" @selected(old('other_illness_treatment') === 'Oo')>{{ __('Yes, being treated') }}</option>
                    <option value="Hindi" @selected(old('other_illness_treatment') === 'Hindi')>{{ __('No, not being treated') }}</option>
                </select>
            </div>
            <div class="col-12"><small class="text-warning-emphasis">{{ __('An unlisted condition is marked “requires health professional assessment” in the database until it is assessed.') }}</small></div>
        </div>
    </section>

    <section class="profile-card">
        <h2><i class="bi bi-telephone-plus me-2"></i>{{ __('Emergency Contact') }}</h2>
        <div class="row g-3">
            <div class="col-md-4">
                <label for="emergency_contact_name" class="form-label">{{ __('Contact name') }}</label>
                <input id="emergency_contact_name" name="emergency_contact_name" class="form-control" maxlength="255" value="{{ old('emergency_contact_name', $healthProfile->emergency_contact_name ?? '') }}">
            </div>
            <div class="col-md-4">
                <label for="emergency_contact_relationship" class="form-label">{{ __('Relationship') }}</label>
                <input id="emergency_contact_relationship" name="emergency_contact_relationship" class="form-control" maxlength="100" value="{{ old('emergency_contact_relationship', $healthProfile->emergency_contact_relationship ?? '') }}">
            </div>
            <div class="col-md-4">
                <label for="emergency_contact_phone" class="form-label">{{ __('Contact number') }}</label>
                <input id="emergency_contact_phone" name="emergency_contact_phone" class="form-control" maxlength="50" value="{{ old('emergency_contact_phone', $healthProfile->emergency_contact_phone ?? '') }}">
            </div>
        </div>
    </section>

    <section class="profile-card">
        <h2><i class="bi bi-box-seam me-2"></i>{{ __('Assistance Received / Needed') }}</h2>
        <p class="section-note">{{ __('Same categories used by OSCA: mark if assistance was received or is still needed from government or an NGO.') }}</p>
        <div class="table-responsive">
            <table class="table table-bordered table-sm assistance-table is-stack mb-0">
                <thead class="table-light">
                    <tr>
                        <th rowspan="2">{{ __('Assistance') }}</th>
                        <th colspan="2">{{ __('Received') }}</th>
                        <th colspan="2">{{ __('Still needed') }}</th>
                    </tr>
                    <tr><th>{{ __('Government') }}</th><th>{{ __('NGO') }}</th><th>{{ __('Government') }}</th><th>{{ __('NGO') }}</th></tr>
                </thead>
                <tbody>
                    @foreach($assistanceTypes as $type)
                        @php $assistance = $assistances->get($type); @endphp
                        <tr>
                            <td>{{ __($type) }}</td>
                            @foreach(['received_gov' => __('Received: Government'), 'received_ngo' => __('Received: NGO'), 'needed_gov' => __('Needed: Government'), 'needed_ngo' => __('Needed: NGO')] as $flag => $flagLabel)
                                <td data-label="{{ $flagLabel }}"><label class="assistance-check"><input class="form-check-input" type="checkbox" name="assistances[{{ $type }}][{{ $flag }}]" value="1" @checked(old("assistances.$type.$flag", $assistance->$flag ?? false)) aria-label="{{ $flagLabel }}: {{ __($type) }}"></label></td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if($isAdmin)
        <section class="profile-card">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="verified" id="verified" value="1" @checked(old('verified', $healthProfile?->verified_at ? '1' : ''))>
                <label class="form-check-label fw-semibold" for="verified">I reviewed and verified these details during the interview</label>
            </div>
        </section>
    @endif

    <button type="submit" class="btn btn-success btn-lg w-100 mb-4">
        <i class="bi bi-save me-1"></i> {{ $isAdmin ? __('Save Review') : __('Save Health Profile') }}
    </button>
</form>

<p class="text-muted small">{{ __('Health information is sensitive. Share it only with OSCA staff involved in your care and registration. Health conditions and contagion notes must be confirmed by a qualified health professional.') }}</p>
@if($hasSubmittedProfile && (!$isAdmin || $healthProfile?->verified_at))
    <a class="btn btn-outline-secondary w-100 mb-4" href="{{ $isAdmin ? route('admin.health-profile.show', array_filter(['seniorId' => $senior->id, 'frame' => ($frame ?? false) ? 1 : null])) : route('senior.health_profile') }}">{{ __('Cancel editing') }}</a>
@endif
@endif
@if($isAdmin)
    @include('partials.health_referrals.senior_history', ['senior' => $senior])
@endif
<script>
document.querySelectorAll('.illness-toggle').forEach(toggle => {
    const treatment = toggle.closest('.illness-row').querySelector('.treatment-select');
    const syncTreatment = () => {
        treatment.disabled = !toggle.checked;
        treatment.required = toggle.checked;
        if (!toggle.checked) treatment.value = '';
    };
    toggle.addEventListener('change', syncTreatment);
    syncTreatment();
});
</script>
