{{--
    Senior registration form used by admin portals (Encoder, Barangay Admin).
    Same sections, field order, labels, and choices as the senior
    self-registration form (senior/register.blade.php), so every record is
    captured in one format no matter who encodes it.

    Params:
      $formAction          POST URL
      $formId              form element id
      $barangays           (optional) collection for the barangay dropdown
      $lockedBarangayName  (optional) when set, barangay is fixed (Barangay Admin)
      $lockedSitioZones    (optional) sitios of the locked barangay
      $cancelUrl           (optional) back link
--}}
@php
    $isBarangayLocked = isset($lockedBarangayName);
    $educationLevels = ['Elementary', 'Junior High School', 'Senior High School', 'College', 'Vocational/Technical', "Master's", 'Doctorate'];
@endphp

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong><i class="bi bi-exclamation-triangle-fill me-1"></i> Please fix the following:</strong>
        <ul class="mb-0 mt-1 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ $formAction }}" method="POST" enctype="multipart/form-data" id="{{ $formId }}" class="osca-reg-form">
    @csrf
    <p class="text-muted small mb-3">Same format as the senior self-registration. Fields marked <span class="required-mark">*</span> are required.</p>

    <div class="osca-reg-details">
        {{-- 1. Type of registration (chosen on the previous screen) --}}
        @php
            $registrationType = $registrationType ?? 'new';
            $typeLabels = ['new' => 'New OSCA member', 'transfer' => 'Transfer from another town', 'existing' => 'Already has an OSCA record (with OSCA ID)'];
        @endphp
        <section class="osca-reg-section">
            <h3 class="osca-reg-title"><span class="osca-reg-step">1</span> Registration Type</h3>
            <div class="osca-reg-body row g-3">
                <input type="hidden" name="registration_type" value="{{ $registrationType }}">
                <input type="hidden" name="has_osca_id" id="has_osca_id" value="{{ $registrationType === 'existing' ? '1' : '0' }}">
                <div class="col-12">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-2 px-3 border rounded bg-light">
                        <span><i class="bi bi-person-badge me-1"></i> <strong>{{ $typeLabels[$registrationType] }}</strong></span>
                        @if(!empty($chooseUrl))<a href="{{ $chooseUrl }}" class="small fw-semibold"><i class="bi bi-arrow-repeat me-1"></i>Change</a>@endif
                    </div>
                </div>
                @if($registrationType === 'new')
                    <div class="col-12 small text-muted">No OSCA ID yet. An OSCA ID is issued once approved.</div>
                @elseif($registrationType === 'transfer')
                    <div class="col-12 small text-muted">Treated as a new applicant and given a new Bansud OSCA ID. Collect the old ID once the new one is issued.</div>
                    <div class="col-12">
                        <div class="border rounded p-2 bg-light d-flex flex-wrap align-items-center gap-2">
                            <span class="small fw-semibold"><i class="bi bi-printer me-1"></i> Transfer form (print with the registration form):</span>
                            @include('partials.category_forms', ['category' => 'transfer_in'])
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="transferred_from">Transferred from (town or city, province) <span class="required-mark">*</span></label>
                        <input type="text" name="transferred_from" id="transferred_from" class="form-control" maxlength="255" value="{{ old('transferred_from') }}" required placeholder="e.g. Pinamalayan, Oriental Mindoro">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="transfer_osca_id_no">Previous OSCA ID No. (if any)</label>
                        <input type="text" name="transfer_osca_id_no" id="transfer_osca_id_no" class="form-control" maxlength="80" value="{{ old('transfer_osca_id_no') }}">
                    </div>
                @endif
                <div class="col-md-6" id="osca_id_group" hidden>
                    <label class="form-label" for="osca_id_no">OSCA ID No. <span class="required-mark">*</span></label>
                    <input type="text" name="osca_id_no" id="osca_id_no" class="form-control" placeholder="Enter the OSCA ID number" value="{{ old('osca_id_no') }}">
                </div>
            </div>
        </section>

        {{-- 2. Personal --}}
        <section class="osca-reg-section">
            <h3 class="osca-reg-title"><span class="osca-reg-step">2</span> Personal Information</h3>
            <div class="osca-reg-body row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="last_name">Last Name <span class="required-mark">*</span></label>
                    <input type="text" name="last_name" id="last_name" class="form-control" value="{{ old('last_name') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="first_name">First Name <span class="required-mark">*</span></label>
                    <input type="text" name="first_name" id="first_name" class="form-control" value="{{ old('first_name') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="middle_name">Middle Name</label>
                    <input type="text" name="middle_name" id="middle_name" class="form-control" value="{{ old('middle_name') }}">
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="birthdate">Date of Birth <span class="required-mark">*</span></label>
                    <input type="date" name="birthdate" id="birthdate" class="form-control" value="{{ old('birthdate') }}" max="{{ now()->toDateString() }}" required>
                    <div id="ageWarning" class="form-text text-danger" role="alert" hidden>Applicant must be 60 years old or above</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="age">Age (auto)</label>
                    <input type="number" id="age" class="form-control bg-light" readonly tabindex="-1">
                </div>
                <div class="col-12" id="{{ $formId }}DuplicateNote" role="status" aria-live="polite" hidden>
                    <div class="alert mb-0 d-flex gap-2 align-items-start py-2">
                        <i class="bi mt-1"></i><span data-duplicate-text></span>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="weight_kg">Weight (kg) <span class="required-mark">*</span></label>
                    <input type="number" name="weight_kg" id="weight_kg" class="form-control" step="0.1" min="1" value="{{ old('weight_kg') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="height_in">Height (in) <span class="required-mark">*</span></label>
                    <input type="number" name="height_in" id="height_in" class="form-control" step="0.1" min="1" value="{{ old('height_in') }}" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="birthplace">Place of Birth <span class="required-mark">*</span></label>
                    <input type="text" name="birthplace" id="birthplace" class="form-control" value="{{ old('birthplace') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="gender">Sex <span class="required-mark">*</span></label>
                    <select name="gender" id="gender" class="form-select" required>
                        <option value="">-- Select --</option>
                        <option value="Male" @selected(old('gender') === 'Male')>Male</option>
                        <option value="Female" @selected(old('gender') === 'Female')>Female</option>
                    </select>
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_pwd" value="1" id="is_pwd" @checked(old('is_pwd'))>
                        <label class="form-check-label" for="is_pwd">Person with Disability (PWD)</label>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="civil_status">Civil Status <span class="required-mark">*</span></label>
                    <select name="civil_status" id="civil_status" class="form-select" required>
                        <option value="">-- Select --</option>
                        <option value="Single" @selected(old('civil_status') === 'Single')>Single</option>
                        <option value="Married" @selected(old('civil_status') === 'Married')>Married</option>
                        <option value="Widowed" @selected(old('civil_status') === 'Widowed')>Widowed</option>
                        <option value="Separated" @selected(old('civil_status') === 'Separated')>Separated</option>
                    </select>
                </div>
                <div class="col-md-6" id="spouse_name_group" hidden>
                    <label class="form-label" for="spouse_name">Spouse's Name <span class="required-mark">*</span></label>
                    <input type="text" name="spouse_name" id="spouse_name" class="form-control" value="{{ old('spouse_name') }}">
                </div>
            </div>
        </section>

        {{-- 3. Tirahan --}}
        <section class="osca-reg-section">
            <h3 class="osca-reg-title"><span class="osca-reg-step">3</span> Address</h3>
            <div class="osca-reg-body row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="barangay">Barangay <span class="required-mark">*</span></label>
                    @if($isBarangayLocked)
                        <div class="form-control bg-light d-flex align-items-center gap-2" id="barangay">
                            <i class="bi bi-lock-fill text-muted" aria-hidden="true"></i> {{ $lockedBarangayName }}
                        </div>
                        <div class="form-text">Set automatically from your account.</div>
                    @else
                        <select name="barangay_id" id="barangay" class="form-select" required>
                            <option value="">-- Select Barangay --</option>
                            @foreach($barangays as $barangay)
                                <option value="{{ $barangay->id }}" @selected(old('barangay_id') == $barangay->id)>{{ $barangay->name }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="sitio_zone">Sitio / Zone <span class="required-mark">*</span></label>
                    <select name="sitio_zone_id" id="sitio_zone" class="form-select" required data-old="{{ old('sitio_zone_id') }}">
                        <option value="">-- Select Sitio/Zone --</option>
                        @if($isBarangayLocked)
                            @forelse($lockedSitioZones as $sitio)
                                <option value="{{ $sitio->id }}" @selected(old('sitio_zone_id') == $sitio->id)>{{ $sitio->name }}</option>
                            @empty
                                <option value="" disabled>No sitio/zone is registered for this barangay.</option>
                            @endforelse
                        @endif
                    </select>
                    <div id="sitioLoadNote" class="form-text text-danger" role="alert" hidden></div>
                </div>
            </div>
        </section>

        {{-- 4. Sosyo-Ekonomiko --}}
        <section class="osca-reg-section">
            <h3 class="osca-reg-title"><span class="osca-reg-step">4</span> Socio-Economic Status</h3>
            <div class="osca-reg-body row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="education_level">Educational Attainment <span class="required-mark">*</span></label>
                    <select name="education_level" id="education_level" class="form-select" required>
                        <option value="">-- Select --</option>
                        @foreach($educationLevels as $level)
                            <option value="{{ $level }}" @selected(old('education_level') === $level)>{{ $level === "Master's" ? 'Master’s' : $level }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6" id="education_completion_group" hidden>
                    <label class="form-label" for="education_completed">Completed this level? <span class="required-mark">*</span></label>
                    <select name="education_completed" id="education_completed" class="form-select">
                        <option value="">-- Select --</option>
                        <option value="1" @selected(old('education_completed') === '1')>Yes, completed</option>
                        <option value="0" @selected(old('education_completed') === '0')>No, not completed</option>
                    </select>
                </div>
                <div class="col-md-6" id="education_detail_group" hidden>
                    <label class="form-label" for="course_taken"><span id="education_detail_label">Course / Program</span> <span class="required-mark">*</span></label>
                    <input type="text" name="course_taken" id="course_taken" class="form-control" value="{{ old('course_taken') }}">
                </div>
                <div class="col-md-6" id="vocational_group" hidden>
                    <label class="form-label" for="vocational">Vocational / Technical Course <span class="required-mark">*</span></label>
                    <input type="text" name="vocational" id="vocational" class="form-control" value="{{ old('vocational') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="language_used">Language / Dialect</label>
                    <input type="text" name="language_used" id="language_used" class="form-control" value="{{ old('language_used') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="skills">Skills</label>
                    <input type="text" name="skills" id="skills" class="form-control" value="{{ old('skills') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="mobility_status">Mobility <span class="required-mark">*</span></label>
                    <select name="mobility_status" id="mobility_status" class="form-select" required>
                        <option value="">-- Select --</option>
                        @foreach(\App\Models\Senior::MOBILITY_EN as $value => $label)
                            <option value="{{ $value }}" @selected(old('mobility_status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        {{-- 5. IP and PhilHealth (the Barangay asks about pension and income at the interview) --}}
        <section class="osca-reg-section">
            <h3 class="osca-reg-title"><span class="osca-reg-step">5</span> IP and PhilHealth</h3>
            <div class="osca-reg-body pb-3">
                <p class="text-muted small mb-2">Choose <strong>Yes</strong> or <strong>No</strong> for each question. <span class="required-mark">*</span></p>
                <div class="osca-yesno-list">
                    @foreach([
                        'ip_status' => ['Member of Indigenous Peoples (IP)?', 'Yes', 'No'],
                        'has_philhealth' => ['Has PhilHealth?', 'Yes', 'No'],
                    ] as $yesNoField => [$yesNoLabel, $yesValue, $noValue])
                        <div class="osca-yesno-row" role="radiogroup" aria-labelledby="{{ $formId }}_{{ $yesNoField }}_label">
                            <span class="osca-yesno-question" id="{{ $formId }}_{{ $yesNoField }}_label">{{ $yesNoLabel }}</span>
                            <div class="osca-yesno-options">
                                <input type="radio" class="osca-yesno-input" name="{{ $yesNoField }}" id="{{ $yesNoField }}_yes" value="{{ $yesValue }}" @checked(old($yesNoField) === $yesValue) required>
                                <label class="osca-yesno-pill" for="{{ $yesNoField }}_yes"><i class="bi bi-check-lg"></i> Yes</label>
                                <input type="radio" class="osca-yesno-input" name="{{ $yesNoField }}" id="{{ $yesNoField }}_no" value="{{ $noValue }}" @checked(old($yesNoField) === $noValue)>
                                <label class="osca-yesno-pill" for="{{ $yesNoField }}_no"><i class="bi bi-x-lg"></i> No</label>
                            </div>
                        </div>
                        @if($yesNoField === 'has_philhealth')
                            <div class="osca-yesno-row is-sub" data-philhealth-no {{ old('has_philhealth') === 'Yes' ? '' : 'hidden' }}>
                                <label class="osca-yesno-question" for="{{ $formId }}_philhealth_no">PhilHealth number <span class="text-muted fw-normal">(optional, 12 digits)</span></label>
                                <input type="text" id="{{ $formId }}_philhealth_no" name="philhealth_no" value="{{ old('philhealth_no') }}" class="form-control" inputmode="numeric" maxlength="20" placeholder="12-345678901-2" style="max-width: 240px">
                            </div>
                            <script>
                                (() => {
                                    const box = document.currentScript.previousElementSibling;
                                    const form = box.closest('form');
                                    const sync = () => { const yes = form.querySelector('input[name="has_philhealth"]:checked')?.value === 'Yes'; box.hidden = !yes; if (!yes) box.querySelector('input').value = ''; };
                                    form.querySelectorAll('input[name="has_philhealth"]').forEach((input) => input.addEventListener('change', sync));
                                })();
                            </script>
                        @endif
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 6. Account + Contact --}}
        <section class="osca-reg-section">
            <h3 class="osca-reg-title"><span class="osca-reg-step">6</span> Account and Contact</h3>
            <div class="osca-reg-body row g-3">
                {{-- Encoded from a printed form: an online account only when the senior agrees. --}}
                <div class="col-12">
                    <div class="form-check p-3 border rounded-3" style="background:var(--os-forest-soft, #f4faf5)">
                        <input type="hidden" name="account_choice" value="1">
                        <input class="form-check-input ms-0 me-2" type="checkbox" name="account_consent" value="1" id="account_consent" @checked(old('account_consent', '1'))>
                        <label class="form-check-label" for="account_consent">
                            <strong>Pumayag ang senior na gawan siya ng online account</strong>
                            <span class="d-block small text-muted">Uncheck if the senior does not want an account yet. The record is still saved; email and phone become optional, and the senior can create an account later with "Existing OSCA record".</span>
                        </label>
                    </div>
                </div>
                <div class="col-md-4" data-account-field>
                    <label class="form-label" for="username">Username <span class="required-mark">*</span></label>
                    <input type="text" name="username" id="username" class="form-control" value="{{ old('username') }}" autocomplete="off" required>
                </div>
                <div class="col-md-4" data-account-field>
                    <label class="form-label" for="password">Password <span class="required-mark">*</span></label>
                    <input type="password" name="password" id="password" class="form-control" autocomplete="new-password" minlength="8" required data-password-rules>
                    <script src="/assets/js/osca-password-rules.js"></script>
                </div>
                <div class="col-md-4" data-account-field>
                    <label class="form-label" for="password_confirmation">Confirm Password <span class="required-mark">*</span></label>
                    <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" autocomplete="new-password" required>
                    <div id="passwordMatchStatus" class="form-text text-danger" role="status" aria-live="polite" hidden>Passwords do not match.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="email">Email <span class="text-muted small">(optional)</span></label>
                    <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="phone">Phone <span class="required-mark" data-account-mark>*</span></label>
                    <input type="text" name="phone" id="phone" class="form-control" placeholder="e.g. 09123456789" value="{{ old('phone') }}" required>
                </div>
            </div>
            <script>
                (function () {
                    const consent = document.getElementById('account_consent');
                    function sync() {
                        const on = consent.checked;
                        document.querySelectorAll('[data-account-field]').forEach(field => {
                            field.hidden = !on;
                            field.querySelectorAll('input').forEach(input => { input.disabled = !on; input.required = on; });
                        });
                        document.querySelectorAll('[data-account-mark]').forEach(mark => { mark.hidden = !on; });
                        document.getElementById('phone').required = on;
                    }
                    consent.addEventListener('change', sync);
                    sync();
                })();
            </script>
        </section>

        {{-- 7. Larawan + Valid ID --}}
        <section class="osca-reg-section">
            <h3 class="osca-reg-title"><span class="osca-reg-step">7</span> Photo and Valid ID</h3>
            <div class="osca-reg-body row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="id_photo">1x1 ID Picture / Selfie <span class="required-mark">*</span></label>
                    <input type="file" name="id_photo" id="id_photo" accept="image/jpeg,image/png" capture="user" class="form-control" required>
                    <div class="form-text">Clear face, looking at the camera. This becomes the senior's profile photo. JPG or PNG only. Max 3MB.</div>
                </div>
                @include('partials.valid_id_fields', ['field' => 'col-md-6', 'control' => 'form-control', 'hint' => 'form-text'])
                <div class="col-12">
                    <div class="osca-idcheck" aria-live="polite">
                        <div class="osca-idcheck-head"><i class="bi bi-shield-check" aria-hidden="true"></i> Automatic ID check</div>
                        <div id="{{ $formId }}IdentityPanel"></div>
                        <div class="form-text mt-1">Checks that the name and birthday match the valid ID and reads the birthday on the ID (must be 60 or older; cannot be submitted otherwise). The photo is no longer compared with the ID. OSCA staff still verify the original ID.</div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="alert alert-info mb-0">
                        <strong>Bring to the interview:</strong> Any of these valid IDs showing a clear date of birth: Philippine National ID (PhilSys ID/ePhilID), Philippine Passport, Driver’s License, Voter’s ID/Voter’s Certification, UMID/SSS/GSIS ID, Postal ID, PRC ID, NBI Clearance, or Police Clearance.
                    </div>
                </div>
            </div>
            <div class="osca-reg-cert">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="info_certified" value="1" id="info_certified" required @checked(old('info_certified'))>
                    <label class="form-check-label" for="info_certified">
                        <strong>I certify <span class="required-mark">*</span></strong> that all information entered is true and correct.
                    </label>
                </div>
                <div class="form-check mb-0 mt-2">
                    <input class="form-check-input" type="checkbox" name="privacy_consent" value="1" id="privacy_consent" required @checked(old('privacy_consent'))>
                    <label class="form-check-label" for="privacy_consent">
                        <strong>Data Privacy <span class="required-mark">*</span></strong> Explained to the senior, who agreed: I allow OSCA Bansud to collect, keep and use my personal and sensitive information (including health, ID and documents) for senior citizen registration, services and benefits, and to share it with the Barangay, MSWDO, PSWDO and NCSC for these purposes only, under the Data Privacy Act of 2012 (RA 10173).</label>
                </div>
            </div>
        </section>
    </div>

    <div class="osca-reg-actions mt-3 mb-4">
        @isset($cancelUrl)
            <a href="{{ $cancelUrl }}" class="btn btn-outline-secondary">Kanselahin</a>
        @endisset
        <button type="submit" class="btn btn-success px-4">
            <i class="bi bi-person-plus-fill me-1"></i> Register Senior Citizen
        </button>
    </div>
</form>

<script src="{{ asset('assets/js/osca-identity-check.js') }}?v={{ @filemtime(public_path('assets/js/osca-identity-check.js')) ?: 1 }}"></script>
<script>
    (() => {
        const form = document.getElementById(@json($formId));
        if (!form) return;
        const byId = (id) => document.getElementById(id);

        // OSCA ID number only when "Meron".
        function toggleOscaInput() {
            const hasId = byId('has_osca_id').value === '1';
            byId('osca_id_group').hidden = !hasId;
            byId('osca_id_no').required = hasId;
        }

        // Age is computed from the birthdate, same as the senior form.
        function computeAge() {
            const value = byId('birthdate').value;
            if (!value) { byId('age').value = ''; byId('ageWarning').hidden = true; return; }
            const today = new Date();
            const birth = new Date(value);
            let age = today.getFullYear() - birth.getFullYear();
            const monthDiff = today.getMonth() - birth.getMonth();
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) age--;
            byId('age').value = age;
            byId('ageWarning').hidden = age >= 60;
        }

        // Spouse name only (and required) when married.
        function toggleSpouseInput() {
            const married = byId('civil_status').value === 'Married';
            byId('spouse_name_group').hidden = !married;
            byId('spouse_name').required = married;
            if (!married) byId('spouse_name').value = '';
        }

        // Same rules as senior/register: completion question, then course or grade, plus vocational.
        function toggleEducationFields() {
            const level = byId('education_level').value;
            const completion = byId('education_completed');
            const detail = byId('course_taken');
            const vocational = byId('vocational');
            const selected = Boolean(level);
            const notCompleted = completion.value === '0';
            const showDetail = selected && (notCompleted || (level === 'College' && completion.value === '1'));
            const showVocational = selected && level === 'Vocational/Technical';

            byId('education_completion_group').hidden = !selected;
            completion.required = selected;
            byId('education_detail_group').hidden = !showDetail;
            detail.required = showDetail;
            byId('education_detail_label').textContent = notCompleted ? 'Highest year / grade level completed' : 'Course / Program';
            byId('vocational_group').hidden = !showVocational;
            vocational.required = showVocational;
            if (!selected) completion.value = '';
            if (!showDetail) detail.value = '';
            if (!showVocational) vocational.value = '';
        }

        function checkPasswordMatch() {
            const confirm = byId('password_confirmation').value;
            byId('passwordMatchStatus').hidden = !confirm || confirm === byId('password').value;
        }

        // Sitio list follows the chosen barangay (Encoder flow). The browser can
        // bring back the chosen barangay (Back button, restored tab) without the
        // sitio options, so the list is checked again on page show and when the
        // Sitio field is touched. Only the newest request may fill the list.
        const barangaySelect = form.querySelector('select#barangay');
        const sitioSelect = byId('sitio_zone');
        const sitioNote = byId('sitioLoadNote');
        const sitiosUrlTemplate = @json(route('get.sitios', ['barangay_id' => '__BARANGAY__'], false));
        let sitioRequestId = 0;
        let sitioLoadedFor = null;
        let sitioLoadingFor = null;
        function setSitioNote(message) {
            if (!sitioNote) return;
            sitioNote.textContent = message || '';
            sitioNote.hidden = !message;
        }
        function loadSitios(attempt = 1) {
            const barangayId = barangaySelect.value;
            const keep = sitioSelect.dataset.old;
            const requestId = ++sitioRequestId;
            sitioLoadedFor = null;
            sitioLoadingFor = barangayId || null;
            sitioSelect.innerHTML = '<option value="">-- Select Sitio/Zone --</option>';
            setSitioNote('');
            if (!barangayId) { sitioLoadingFor = null; return; }
            sitioSelect.options[0].text = '-- Loading sitios... --';
            fetch(sitiosUrlTemplate.replace('__BARANGAY__', encodeURIComponent(barangayId)), {
                cache: 'no-store', credentials: 'same-origin', headers: { 'Accept': 'application/json' },
            })
                .then((response) => {
                    if (!response.ok) throw new Error('Sitio list request failed: ' + response.status);
                    return response.json();
                })
                .then((sitios) => {
                    if (requestId !== sitioRequestId) return;
                    if (!Array.isArray(sitios)) throw new Error('Sitio list is not a list');
                    sitios.forEach((sitio) => {
                        const option = new Option(sitio.name, sitio.id, false, String(sitio.id) === keep);
                        sitioSelect.appendChild(option);
                    });
                    sitioSelect.options[0].text = sitios.length
                        ? '-- Select Sitio/Zone --'
                        : '-- No sitio/zone is registered for this barangay --';
                    sitioLoadedFor = barangayId;
                    sitioLoadingFor = null;
                })
                .catch((error) => {
                    if (requestId !== sitioRequestId) return;
                    if (attempt < 2) {
                        setTimeout(() => { if (requestId === sitioRequestId) loadSitios(attempt + 1); }, 800);
                        return;
                    }
                    sitioLoadingFor = null;
                    sitioSelect.options[0].text = '-- Could not load sitios. Tap to try again --';
                    setSitioNote('Could not load the sitio list. Check the connection, then tap Sitio / Zone again.');
                    console.error('Error fetching sitios:', error);
                });
        }
        function ensureSitios() {
            const barangayId = barangaySelect.value;
            if (!barangayId || sitioLoadingFor === barangayId) return;
            if (sitioLoadedFor === barangayId) return;
            loadSitios();
        }

        byId('has_osca_id').addEventListener('change', toggleOscaInput);
        byId('birthdate').addEventListener('change', computeAge);
        byId('civil_status').addEventListener('change', toggleSpouseInput);
        byId('education_level').addEventListener('change', toggleEducationFields);
        byId('education_completed').addEventListener('change', toggleEducationFields);
        byId('password').addEventListener('input', checkPasswordMatch);
        byId('password_confirmation').addEventListener('input', checkPasswordMatch);
        if (barangaySelect) {
            barangaySelect.addEventListener('change', () => { sitioSelect.dataset.old = ''; loadSitios(); });
            ['focus', 'mousedown', 'touchstart'].forEach((evt) => {
                sitioSelect.addEventListener(evt, ensureSitios, { passive: true });
            });
            window.addEventListener('pageshow', ensureSitios);
            window.addEventListener('load', () => setTimeout(ensureSitios, 0));
            if (barangaySelect.value) loadSitios();
        }

        form.addEventListener('submit', (event) => {
            if (!byId('password').disabled && byId('password').value !== byId('password_confirmation').value) {
                event.preventDefault();
                byId('passwordMatchStatus').hidden = false;
                byId('password_confirmation').focus();
            }
        });

        window.OscaIdentity && window.OscaIdentity.attachRegistrationCheck({
            form,
            photoInput: byId('id_photo'),
            idInput: byId('valid_id_document'),
            panel: byId(@json($formId . 'IdentityPanel')),
            person: () => ({
                firstName: byId('first_name').value,
                lastName: byId('last_name').value,
                birthdate: byId('birthdate').value,
            }),
        });

        // Early duplicate check: shows as soon as the name and birthday are filled in.
        const duplicateNote = byId(@json($formId . 'DuplicateNote'));
        let duplicateTimer = null;
        let duplicateSequence = 0;
        async function checkDuplicate() {
            const payload = {
                first_name: byId('first_name').value.trim(),
                middle_name: byId('middle_name').value.trim(),
                last_name: byId('last_name').value.trim(),
                birthdate: byId('birthdate').value,
                for: 'staff',
            };
            const sequence = ++duplicateSequence;
            if (!payload.first_name || !payload.last_name) { duplicateNote.hidden = true; return; }
            try {
                const response = await fetch(@json(route('senior.register.check-identity', [], false)), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': form.querySelector('[name="_token"]')?.value || '',
                    },
                    body: JSON.stringify(payload),
                });
                if (!response.ok || sequence !== duplicateSequence) return;
                const result = await response.json();
                const isDuplicate = result.level === 'duplicate';
                duplicateNote.hidden = !result.level;
                if (!result.level) return;
                duplicateNote.querySelector('.alert').className = 'alert mb-0 d-flex gap-2 align-items-start py-2 ' + (isDuplicate ? 'alert-danger' : 'alert-warning');
                duplicateNote.querySelector('.bi').className = 'bi mt-1 ' + (isDuplicate ? 'bi-person-x-fill' : 'bi-people-fill');
                duplicateNote.querySelector('[data-duplicate-text]').textContent = result.message;
            } catch (error) {
                // The submit check still runs.
            }
        }
        ['first_name', 'middle_name', 'last_name', 'birthdate'].forEach((id) => {
            byId(id).addEventListener('change', () => {
                clearTimeout(duplicateTimer);
                duplicateTimer = setTimeout(checkDuplicate, 300);
            });
        });

        // Restore conditional fields after a failed submit.
        toggleOscaInput();
        computeAge();
        toggleSpouseInput();
        toggleEducationFields();
        if (byId('first_name').value && byId('last_name').value) checkDuplicate();
    })();
</script>
