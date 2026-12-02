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
        <strong><i class="bi bi-exclamation-triangle-fill me-1"></i> Paki-ayos ang mga sumusunod:</strong>
        <ul class="mb-0 mt-1 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ $formAction }}" method="POST" enctype="multipart/form-data" id="{{ $formId }}" class="osca-reg-form">
    @csrf
    <p class="text-muted small mb-3">Kaparehong format ng senior self-registration. Fields marked <span class="required-mark">*</span> are required.</p>

    <div class="osca-reg-details">
        {{-- 1. Type of registration (chosen on the previous screen) --}}
        @php
            $registrationType = $registrationType ?? 'new';
            $typeLabels = ['new' => 'Bagong OSCA member', 'transfer' => 'Transfer mula sa ibang bayan', 'existing' => 'May record na sa OSCA (may OSCA ID)'];
        @endphp
        <section class="osca-reg-section">
            <h3 class="osca-reg-title"><span class="osca-reg-step">1</span> Uri ng Registration</h3>
            <div class="osca-reg-body row g-3">
                <input type="hidden" name="registration_type" value="{{ $registrationType }}">
                <input type="hidden" name="has_osca_id" id="has_osca_id" value="{{ $registrationType === 'existing' ? '1' : '0' }}">
                <div class="col-12">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-2 px-3 border rounded bg-light">
                        <span><i class="bi bi-person-badge me-1"></i> <strong>{{ $typeLabels[$registrationType] }}</strong></span>
                        @if(!empty($chooseUrl))<a href="{{ $chooseUrl }}" class="small fw-semibold"><i class="bi bi-arrow-repeat me-1"></i>Palitan</a>@endif
                    </div>
                </div>
                @if($registrationType === 'new')
                    <div class="col-12 small text-muted">Wala pang OSCA ID. Bibigyan ng OSCA ID pagka-approve.</div>
                @elseif($registrationType === 'transfer')
                    <div class="col-12 small text-muted">Ituturing na bagong applicant at bibigyan ng bagong Bansud OSCA ID. Kunin ang lumang ID kapag naibigay na ang bago.</div>
                    <div class="col-md-6">
                        <label class="form-label" for="transferred_from">Galing sa (bayan o lungsod, probinsya) <span class="required-mark">*</span></label>
                        <input type="text" name="transferred_from" id="transferred_from" class="form-control" maxlength="255" value="{{ old('transferred_from') }}" required placeholder="Hal. Pinamalayan, Oriental Mindoro">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="transfer_osca_id_no">Dating OSCA ID No. (kung mayroon)</label>
                        <input type="text" name="transfer_osca_id_no" id="transfer_osca_id_no" class="form-control" maxlength="80" value="{{ old('transfer_osca_id_no') }}">
                    </div>
                @endif
                <div class="col-md-6" id="osca_id_group" hidden>
                    <label class="form-label" for="osca_id_no">OSCA ID No. <span class="required-mark">*</span></label>
                    <input type="text" name="osca_id_no" id="osca_id_no" class="form-control" placeholder="I-type ang OSCA ID number" value="{{ old('osca_id_no') }}">
                </div>
            </div>
        </section>

        {{-- 2. Personal --}}
        <section class="osca-reg-section">
            <h3 class="osca-reg-title"><span class="osca-reg-step">2</span> Personal na Impormasyon</h3>
            <div class="osca-reg-body row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="last_name">Apelyido <span class="required-mark">*</span></label>
                    <input type="text" name="last_name" id="last_name" class="form-control" value="{{ old('last_name') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="first_name">Pangalan <span class="required-mark">*</span></label>
                    <input type="text" name="first_name" id="first_name" class="form-control" value="{{ old('first_name') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="middle_name">Gitnang Pangalan</label>
                    <input type="text" name="middle_name" id="middle_name" class="form-control" value="{{ old('middle_name') }}">
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="birthdate">Araw ng Kapanganakan <span class="required-mark">*</span></label>
                    <input type="date" name="birthdate" id="birthdate" class="form-control" value="{{ old('birthdate') }}" max="{{ now()->toDateString() }}" required>
                    <div id="ageWarning" class="form-text text-danger" role="alert" hidden>Applicant must be 60 years old or above</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="age">Edad (auto)</label>
                    <input type="number" id="age" class="form-control bg-light" readonly tabindex="-1">
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="weight_kg">Timbang (kg) <span class="required-mark">*</span></label>
                    <input type="number" name="weight_kg" id="weight_kg" class="form-control" step="0.1" min="1" value="{{ old('weight_kg') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="height_in">Taas (in) <span class="required-mark">*</span></label>
                    <input type="number" name="height_in" id="height_in" class="form-control" step="0.1" min="1" value="{{ old('height_in') }}" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="birthplace">Lugar ng Kapanganakan <span class="required-mark">*</span></label>
                    <input type="text" name="birthplace" id="birthplace" class="form-control" value="{{ old('birthplace') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="gender">Kasarian <span class="required-mark">*</span></label>
                    <select name="gender" id="gender" class="form-select" required>
                        <option value="">-- Piliin --</option>
                        <option value="Male" @selected(old('gender') === 'Male')>Lalaki / Male</option>
                        <option value="Female" @selected(old('gender') === 'Female')>Babae / Female</option>
                    </select>
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_pwd" value="1" id="is_pwd" @checked(old('is_pwd'))>
                        <label class="form-check-label" for="is_pwd">Person with Disability (PWD)</label>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="civil_status">Katayuang Sibil <span class="required-mark">*</span></label>
                    <select name="civil_status" id="civil_status" class="form-select" required>
                        <option value="">-- Piliin --</option>
                        <option value="Single" @selected(old('civil_status') === 'Single')>Single / Walang Asawa</option>
                        <option value="Married" @selected(old('civil_status') === 'Married')>Married / May Asawa</option>
                        <option value="Widowed" @selected(old('civil_status') === 'Widowed')>Widowed / Balo</option>
                        <option value="Separated" @selected(old('civil_status') === 'Separated')>Separated / Hiwalay</option>
                    </select>
                </div>
                <div class="col-md-6" id="spouse_name_group" hidden>
                    <label class="form-label" for="spouse_name">Pangalan ng Asawa <span class="required-mark">*</span></label>
                    <input type="text" name="spouse_name" id="spouse_name" class="form-control" value="{{ old('spouse_name') }}">
                </div>
            </div>
        </section>

        {{-- 3. Tirahan --}}
        <section class="osca-reg-section">
            <h3 class="osca-reg-title"><span class="osca-reg-step">3</span> Tirahan</h3>
            <div class="osca-reg-body row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="barangay">Barangay <span class="required-mark">*</span></label>
                    @if($isBarangayLocked)
                        <div class="form-control bg-light d-flex align-items-center gap-2" id="barangay">
                            <i class="bi bi-lock-fill text-muted" aria-hidden="true"></i> {{ $lockedBarangayName }}
                        </div>
                        <div class="form-text">Awtomatikong naka-set batay sa iyong account.</div>
                    @else
                        <select name="barangay_id" id="barangay" class="form-select" required>
                            <option value="">-- Piliin ang Barangay --</option>
                            @foreach($barangays as $barangay)
                                <option value="{{ $barangay->id }}" @selected(old('barangay_id') == $barangay->id)>{{ $barangay->name }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="sitio_zone">Sitio / Zone <span class="required-mark">*</span></label>
                    <select name="sitio_zone_id" id="sitio_zone" class="form-select" required data-old="{{ old('sitio_zone_id') }}">
                        <option value="">-- Piliin ang Sitio/Zone --</option>
                        @if($isBarangayLocked)
                            @forelse($lockedSitioZones as $sitio)
                                <option value="{{ $sitio->id }}" @selected(old('sitio_zone_id') == $sitio->id)>{{ $sitio->name }}</option>
                            @empty
                                <option value="" disabled>Walang naka-rehistrong sitio/zone para sa barangay na ito.</option>
                            @endforelse
                        @endif
                    </select>
                </div>
            </div>
        </section>

        {{-- 4. Sosyo-Ekonomiko --}}
        <section class="osca-reg-section">
            <h3 class="osca-reg-title"><span class="osca-reg-step">4</span> Katayuang Sosyo-Ekonomiko</h3>
            <div class="osca-reg-body row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="annual_income">Taunang Kita <span class="required-mark">*</span></label>
                    <select name="annual_income" id="annual_income" class="form-select" required>
                        <option value="">-- Piliin --</option>
                        <option value="60,000 pababa" @selected(old('annual_income') === '60,000 pababa')>₱60,000 pababa</option>
                        <option value="60,000 pataas" @selected(old('annual_income') === '60,000 pataas')>₱60,000 pataas</option>
                    </select>
                </div>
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
                    <label class="form-label" for="education_completed">Natapos ang napiling antas? <span class="required-mark">*</span></label>
                    <select name="education_completed" id="education_completed" class="form-select">
                        <option value="">-- Piliin --</option>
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
                    <label class="form-label" for="language_used">Salitang Ginagamit</label>
                    <input type="text" name="language_used" id="language_used" class="form-control" value="{{ old('language_used') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="skills">Kasanayan / Skills</label>
                    <input type="text" name="skills" id="skills" class="form-control" value="{{ old('skills') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="mobility_status">Kalagayan sa paglalakad <span class="required-mark">*</span></label>
                    <select name="mobility_status" id="mobility_status" class="form-select" required>
                        <option value="">-- Piliin --</option>
                        @foreach(\App\Models\Senior::MOBILITY as $value => $label)
                            <option value="{{ $value }}" @selected(old('mobility_status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        {{-- 5. Pension --}}
        <section class="osca-reg-section">
            <h3 class="osca-reg-title"><span class="osca-reg-step">5</span> Pension</h3>
            <div class="osca-reg-body pb-3">
                <p class="text-muted small mb-2">Piliin ang <strong>Oo</strong> o <strong>Hindi</strong> sa bawat tanong. <span class="required-mark">*</span></p>
                <div class="osca-yesno-list">
                    @foreach([
                        'receives_pension' => ['Tumatanggap ng pension?', 'Oo', 'Hindi'],
                        'ip_status' => ['Kabilang sa Indigenous Peoples (IP)?', 'Yes', 'No'],
                        'social_pensioner' => ['Tumatanggap ng Social Pension (DSWD)?', 'Yes', 'No'],
                        'sss_gsis_pvao' => ['May pension mula sa SSS / GSIS / PVAO?', 'Yes', 'No'],
                    ] as $yesNoField => [$yesNoLabel, $yesValue, $noValue])
                        <div class="osca-yesno-row" role="radiogroup" aria-labelledby="{{ $formId }}_{{ $yesNoField }}_label">
                            <span class="osca-yesno-question" id="{{ $formId }}_{{ $yesNoField }}_label">{{ $yesNoLabel }}</span>
                            <div class="osca-yesno-options">
                                <input type="radio" class="osca-yesno-input" name="{{ $yesNoField }}" id="{{ $yesNoField }}_yes" value="{{ $yesValue }}" @checked(old($yesNoField) === $yesValue) required>
                                <label class="osca-yesno-pill" for="{{ $yesNoField }}_yes"><i class="bi bi-check-lg"></i> Oo</label>
                                <input type="radio" class="osca-yesno-input" name="{{ $yesNoField }}" id="{{ $yesNoField }}_no" value="{{ $noValue }}" @checked(old($yesNoField) === $noValue)>
                                <label class="osca-yesno-pill" for="{{ $yesNoField }}_no"><i class="bi bi-x-lg"></i> Hindi</label>
                            </div>
                        </div>
                        @if($yesNoField === 'receives_pension')
                            <div class="osca-yesno-row is-sub" id="pension_source_group" hidden>
                                <span class="osca-yesno-question">Kung Oo, mula sa: <span class="required-mark">*</span></span>
                                <div class="osca-yesno-options">
                                    @foreach(['Government', 'Private', 'Relatives'] as $source)
                                        <input type="radio" class="osca-yesno-input" name="pension_source" id="pension_source_{{ $source }}" value="{{ $source }}" @checked(old('pension_source') === $source)>
                                        <label class="osca-yesno-pill" for="pension_source_{{ $source }}">{{ $source }}</label>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 6. Account + Contact --}}
        <section class="osca-reg-section">
            <h3 class="osca-reg-title"><span class="osca-reg-step">6</span> Account at Contact</h3>
            <div class="osca-reg-body row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="username">Username <span class="required-mark">*</span></label>
                    <input type="text" name="username" id="username" class="form-control" value="{{ old('username') }}" autocomplete="off" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="password">Password <span class="required-mark">*</span></label>
                    <input type="password" name="password" id="password" class="form-control" autocomplete="new-password" minlength="8" required data-password-rules>
                    <script src="/assets/js/osca-password-rules.js"></script>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="password_confirmation">Confirm Password <span class="required-mark">*</span></label>
                    <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" autocomplete="new-password" required>
                    <div id="passwordMatchStatus" class="form-text text-danger" role="status" aria-live="polite" hidden>Hindi magkatugma ang password.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="email">Email <span class="required-mark">*</span></label>
                    <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="phone">Phone <span class="required-mark">*</span></label>
                    <input type="text" name="phone" id="phone" class="form-control" placeholder="e.g. 09123456789" value="{{ old('phone') }}" required>
                </div>
            </div>
        </section>

        {{-- 7. Larawan + Valid ID --}}
        <section class="osca-reg-section">
            <h3 class="osca-reg-title"><span class="osca-reg-step">7</span> Larawan at Valid ID</h3>
            <div class="osca-reg-body row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="id_photo">1x1 ID Picture / Selfie <span class="required-mark">*</span></label>
                    <input type="file" name="id_photo" id="id_photo" accept="image/jpeg,image/png" capture="user" class="form-control" required>
                    <div class="form-text">Malinaw na mukha, nakaharap sa camera. Ito ang magiging profile photo ng senior. JPG o PNG lamang. Max 3MB.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="valid_id_type">Uri ng valid ID <span class="required-mark">*</span></label>
                    <select name="valid_id_type" id="valid_id_type" class="form-select" required data-valid-id-type>
                        <option value="">-- Piliin --</option>
                        @foreach(\App\Services\RequirementDocuments::registrationIdTypes() as $idType)
                            <option value="{{ $idType }}" data-one-sided="{{ in_array($idType, \App\Services\RequirementDocuments::ONE_SIDED_IDS, true) ? '1' : '0' }}" @selected(old('valid_id_type') === $idType)>{{ $idType }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="valid_id_document">Valid ID (harap) <span class="required-mark">*</span></label>
                    <input type="file" name="valid_id_document" id="valid_id_document" accept="image/*,application/pdf" class="form-control" required data-valid-id-front>
                    <div class="form-text">JPG, PNG, o PDF lamang. Max 3MB.</div>
                </div>
                <div class="col-md-6" data-valid-id-back-wrap>
                    <label class="form-label" for="valid_id_back">Valid ID (likod) <span class="required-mark">*</span></label>
                    <input type="file" name="valid_id_back" id="valid_id_back" accept="image/*,application/pdf" class="form-control" data-valid-id-back>
                    <div class="form-text">Hindi na kailangan kung PDF na may dalawang side, o kung papel o booklet ang ID.</div>
                </div>
                @include('partials.valid_id_sides_script')
                <div class="col-12">
                    <div class="osca-idcheck" aria-live="polite">
                        <div class="osca-idcheck-head"><i class="bi bi-shield-check" aria-hidden="true"></i> Awtomatikong pagsusuri ng ID at mukha</div>
                        <div id="{{ $formId }}IdentityPanel"></div>
                        <div class="form-text mt-1">Tinitingnan kung tugma ang pangalan at birthday sa valid ID at binabasa ang birthday sa ID (dapat 60 pataas; hindi maipapasa kung wala pa). Ang litrato ay hindi na ikinukumpara sa ID. Ang OSCA staff pa rin ang magbe-verify ng orihinal na ID.</div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="alert alert-info mb-0">
                        <strong>Dalhin sa interview:</strong> Kahit alin sa mga sumusunod na valid ID na may malinaw na petsa ng kapanganakan: Philippine National ID (PhilSys ID/ePhilID), Philippine Passport, Driver’s License, Voter’s ID/Voter’s Certification, UMID/SSS/GSIS ID, Postal ID, PRC ID, NBI Clearance, o Police Clearance.
                    </div>
                </div>
            </div>
            <div class="osca-reg-cert">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="info_certified" value="1" id="info_certified" required @checked(old('info_certified'))>
                    <label class="form-check-label" for="info_certified">
                        <strong>Tinatanggap ko <span class="required-mark">*</span></strong> na ang lahat ng impormasyong inilagay ay totoo at wasto.
                    </label>
                </div>
                <div class="form-check mb-0 mt-2">
                    <input class="form-check-input" type="checkbox" name="privacy_consent" value="1" id="privacy_consent" required @checked(old('privacy_consent'))>
                    <label class="form-check-label" for="privacy_consent">
                        <strong>Data Privacy <span class="required-mark">*</span></strong> Ipinaliwanag sa senior at pumayag siya: pumapayag ako na kolektahin, itago at gamitin ng OSCA Bansud ang aking personal at sensitibong impormasyon (kasama ang kalusugan, ID at mga dokumento) para sa pagpaparehistro, serbisyo at benepisyo ng senior citizen, at ibahagi ito sa Barangay, MSWDO, PSWDO at NCSC para lamang dito, ayon sa Data Privacy Act of 2012 (RA 10173).
                    </label>
                </div>
            </div>
        </section>
    </div>

    <div class="osca-reg-actions mt-3 mb-4">
        @isset($cancelUrl)
            <a href="{{ $cancelUrl }}" class="btn btn-outline-secondary">Kanselahin</a>
        @endisset
        <button type="submit" class="btn btn-success px-4">
            <i class="bi bi-person-plus-fill me-1"></i> Ipagrehistro ang Senior Citizen
        </button>
    </div>
</form>

<script src="{{ asset('assets/js/osca-identity-check.js') }}"></script>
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

        function togglePensionSource() {
            const receives = form.querySelector('input[name="receives_pension"]:checked')?.value === 'Oo';
            byId('pension_source_group').hidden = !receives;
            form.querySelectorAll('input[name="pension_source"]').forEach((input) => {
                input.required = receives;
                if (!receives) input.checked = false;
            });
        }

        function checkPasswordMatch() {
            const confirm = byId('password_confirmation').value;
            byId('passwordMatchStatus').hidden = !confirm || confirm === byId('password').value;
        }

        // Sitio list follows the chosen barangay (Encoder flow).
        const barangaySelect = form.querySelector('select#barangay');
        const sitioSelect = byId('sitio_zone');
        function loadSitios() {
            const barangayId = barangaySelect.value;
            const keep = sitioSelect.dataset.old;
            sitioSelect.innerHTML = '<option value="">-- Piliin ang Sitio/Zone --</option>';
            if (!barangayId) return;
            fetch(`/get-sitios/${barangayId}`)
                .then((response) => response.json())
                .then((sitios) => {
                    sitios.forEach((sitio) => {
                        const option = new Option(sitio.name, sitio.id, false, String(sitio.id) === keep);
                        sitioSelect.appendChild(option);
                    });
                })
                .catch((error) => console.error('Error fetching sitios:', error));
        }

        byId('has_osca_id').addEventListener('change', toggleOscaInput);
        byId('birthdate').addEventListener('change', computeAge);
        byId('civil_status').addEventListener('change', toggleSpouseInput);
        byId('education_level').addEventListener('change', toggleEducationFields);
        byId('education_completed').addEventListener('change', toggleEducationFields);
        form.querySelectorAll('input[name="receives_pension"]').forEach((input) => input.addEventListener('change', togglePensionSource));
        byId('password').addEventListener('input', checkPasswordMatch);
        byId('password_confirmation').addEventListener('input', checkPasswordMatch);
        if (barangaySelect) {
            barangaySelect.addEventListener('change', () => { sitioSelect.dataset.old = ''; loadSitios(); });
            if (barangaySelect.value) loadSitios();
        }

        form.addEventListener('submit', (event) => {
            if (byId('password').value !== byId('password_confirmation').value) {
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

        // Restore conditional fields after a failed submit.
        toggleOscaInput();
        computeAge();
        toggleSpouseInput();
        toggleEducationFields();
        togglePensionSource();
    })();
</script>
