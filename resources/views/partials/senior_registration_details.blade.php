{{--
    Senior registration details — read-only.
    Mirrors the sections, order, labels, and answer choices of the senior
    self-registration form (senior/register.blade.php) so every portal shows
    a senior's record exactly as it was entered.

    Expects: $senior (Eloquent model or DB row).
--}}
@php
    $regSeniorId = $senior->id ?? null;
    $regBarangayName = data_get($senior, 'barangay.name')
        ?? data_get($senior, 'barangay_name')
        ?? ($senior->barangay_id ? \Illuminate\Support\Facades\DB::table('barangays')->where('id', $senior->barangay_id)->value('name') : null);
    $regSitioName = data_get($senior, 'sitioZone.name')
        ?? ($senior->sitio_zone_id ? \Illuminate\Support\Facades\DB::table('sitio_zones')->where('id', $senior->sitio_zone_id)->value('name') : null);
    $regDocuments = $regSeniorId
        ? \Illuminate\Support\Facades\DB::table('senior_documents')
            ->where('senior_id', $regSeniorId)
            ->whereIn('doc_type', ['ID Photo', 'Valid ID'])
            ->orderByDesc('id')
            ->get()
            ->unique('doc_type')
            ->keyBy('doc_type')
        : collect();

    $regBlank = '—';
    $regYesNo = fn ($value, $unknown = 'Walang naitalang sagot') => match (true) {
        $value === null || $value === '' => $unknown,
        in_array($value, ['Yes', 'Oo', 1, '1', true], true) => 'Oo',
        in_array($value, ['No', 'Hindi', 0, '0', false], true) => 'Hindi',
        default => $value,
    };
    $regGender = match ($senior->gender) {
        'Male', 'Lalaki' => 'Lalaki / Male',
        'Female', 'Babae' => 'Babae / Female',
        default => $senior->gender ?: $regBlank,
    };
    $regCivil = match ($senior->civil_status) {
        'Single', 'Binata', 'Dalaga' => 'Single / Walang Asawa',
        'Married', 'May asawa' => 'Married / May Asawa',
        'Widowed', 'Balo' => 'Widowed / Balo',
        'Separated' => 'Separated / Hiwalay',
        default => $senior->civil_status ?: $regBlank,
    };
    $regBirthdate = $senior->birthdate ? \Carbon\Carbon::parse($senior->birthdate) : null;
    $regAge = $regBirthdate?->age ?? $senior->age;
    $regIncome = $senior->annual_income ? '₱' . ltrim($senior->annual_income, '₱') : $regBlank;
    $regIp = match ($senior->ip_status) {
        'Yes' => 'Oo',
        'No' => 'Hindi',
        default => 'Walang naitalang sagot',
    };
    $regFile = fn ($doc) => $doc ? \App\Services\SeniorFiles::url($doc->file_path) : null;
    $regPhoto = $regDocuments->get('ID Photo');
    $regValidId = $regDocuments->get('Valid ID');
    $regPhotoIsImage = $regPhoto && preg_match('/\.(jpe?g|png|gif|webp)$/i', $regPhoto->file_path);

    $regOcrStatus = $senior->id_ocr_status ?? null;
    $regFaceStatus = $senior->face_match_status ?? null;
    $regOcrDetails = data_get($senior, 'id_ocr_details');
    $regOcrDetails = is_string($regOcrDetails) ? json_decode($regOcrDetails, true) : (array) $regOcrDetails;
    $regOcrFlag = match ($regOcrStatus) {
        'matched' => ['ok', 'bi-check-circle-fill', 'Tugma ang pangalan at birthday sa ID'],
        'partial' => ['warn', 'bi-exclamation-triangle-fill', 'Bahagyang tugma: ' . (! empty($regOcrDetails['name_match']) ? 'pangalan lang' : 'birthday lang')],
        'underage' => ['bad', 'bi-x-octagon-fill', 'Wala pang 60 ayon sa birthday sa ID'],
        'mismatch' => ['bad', 'bi-x-octagon-fill', 'Hindi tugma ang pangalan at birthday sa ID'],
        'unreadable' => ['warn', 'bi-exclamation-triangle-fill', 'Hindi mabasa ang ID'],
        default => ['muted', 'bi-dash-circle', 'Hindi awtomatikong nasuri'],
    };
    $regFaceFlag = match ($regFaceStatus) {
        'live' => ['ok', 'bi-check-circle-fill', 'Pumasa sa aliveness check ang selfie'],
        'not_live' => ['bad', 'bi-x-octagon-fill', 'Hindi pumasa sa aliveness check'],
        'uploaded' => ['muted', 'bi-image', 'In-upload na larawan (walang aliveness check)'],
        'matched' => ['ok', 'bi-check-circle-fill', 'Tugma ang selfie sa mukha sa ID'],
        'mismatch' => ['bad', 'bi-x-octagon-fill', 'Hindi tugma ang selfie sa mukha sa ID'],
        'no_face' => ['warn', 'bi-exclamation-triangle-fill', 'Walang malinaw na mukha sa selfie'],
        default => ['muted', 'bi-dash-circle', 'Hindi nasuri ang mukha'],
    };
    $regNeedsReview = \App\Services\SeniorIdentityVerification::needsReview($regOcrStatus, $regFaceStatus);
@endphp

<div class="osca-reg-details">
    <section class="osca-reg-section">
        <h3 class="osca-reg-title"><span class="osca-reg-step">1</span> Impormasyon ng OSCA ID</h3>
        <dl class="osca-reg-grid">
            <div><dt>May OSCA ID Ka Ba?</dt><dd>{{ $senior->has_osca_id === null ? $regBlank : ($senior->has_osca_id ? 'Meron' : 'Wala') }}</dd></div>
            <div><dt>OSCA ID No.</dt><dd>{{ $senior->osca_id_no ?: 'Wala pang naitalang OSCA ID' }}</dd></div>
        </dl>
    </section>

    <section class="osca-reg-section">
        <h3 class="osca-reg-title"><span class="osca-reg-step">2</span> Personal na Impormasyon</h3>
        <dl class="osca-reg-grid cols-3">
            <div><dt>Apelyido</dt><dd>{{ $senior->last_name ?: $regBlank }}</dd></div>
            <div><dt>Pangalan</dt><dd>{{ $senior->first_name ?: $regBlank }}</dd></div>
            <div><dt>Gitnang Pangalan</dt><dd>{{ $senior->middle_name ?: $regBlank }}</dd></div>
            <div><dt>Araw ng Kapanganakan</dt><dd>{{ $regBirthdate?->format('F d, Y') ?? $regBlank }}</dd></div>
            <div><dt>Edad</dt><dd>{{ $regAge !== null ? $regAge . ' taong gulang' : $regBlank }}</dd></div>
            <div><dt>Lugar ng Kapanganakan</dt><dd>{{ $senior->birthplace ?: $regBlank }}</dd></div>
            <div><dt>Timbang (kg)</dt><dd>{{ $senior->weight_kg ? rtrim(rtrim(number_format((float) $senior->weight_kg, 1), '0'), '.') . ' kg' : $regBlank }}</dd></div>
            <div><dt>Taas (in)</dt><dd>{{ $senior->height_in ? rtrim(rtrim(number_format((float) $senior->height_in, 1), '0'), '.') . ' in' : $regBlank }}</dd></div>
            <div><dt>Kasarian</dt><dd>{{ $regGender }}</dd></div>
            <div><dt>Person with Disability (PWD)</dt><dd>{{ $senior->is_pwd === null ? $regBlank : ($senior->is_pwd ? 'Oo' : 'Hindi') }}</dd></div>
            <div><dt>Kalagayan sa paglalakad</dt><dd>{{ \App\Models\Senior::MOBILITY[$senior->mobility_status ?? ''] ?? $regBlank }}</dd></div>
            <div><dt>Katayuang Sibil</dt><dd>{{ $regCivil }}</dd></div>
            <div><dt>Pangalan ng Asawa</dt><dd>{{ $senior->spouse_name ?: $regBlank }}</dd></div>
        </dl>
    </section>

    <section class="osca-reg-section">
        <h3 class="osca-reg-title"><span class="osca-reg-step">3</span> Tirahan</h3>
        <dl class="osca-reg-grid">
            <div><dt>Barangay</dt><dd>{{ $regBarangayName ?: $regBlank }}</dd></div>
            <div><dt>Sitio / Zone</dt><dd>{{ $regSitioName ?: $regBlank }}</dd></div>
            @if(! empty($senior->address_line))
                <div class="span-all"><dt>Street / address na nakatala sa OSCA</dt><dd>{{ $senior->address_line }}</dd></div>
            @endif
        </dl>
    </section>

    <section class="osca-reg-section">
        <h3 class="osca-reg-title"><span class="osca-reg-step">4</span> Katayuang Sosyo-Ekonomiko</h3>
        <dl class="osca-reg-grid">
            <div><dt>Taunang Kita</dt><dd>{{ $regIncome }}</dd></div>
            <div><dt>Educational Attainment</dt><dd>{{ $senior->education_level ?: $regBlank }}</dd></div>
            @if(! empty($senior->course_taken))
                <div><dt>Kurso / Pinakamataas na natapos</dt><dd>{{ $senior->course_taken }}</dd></div>
            @endif
            @if(! empty($senior->vocational))
                <div><dt>Vocational / Technical Course</dt><dd>{{ $senior->vocational }}</dd></div>
            @endif
            <div><dt>Salitang Ginagamit</dt><dd>{{ $senior->language_used ?: $regBlank }}</dd></div>
            <div><dt>Kasanayan / Skills</dt><dd>{{ $senior->skills ?: $regBlank }}</dd></div>
        </dl>
    </section>

    <section class="osca-reg-section">
        <h3 class="osca-reg-title"><span class="osca-reg-step">5</span> Pension</h3>
        <dl class="osca-reg-grid">
            <div><dt>Tumatanggap ng Pension?</dt><dd>{{ $senior->receives_pension ?: 'Walang naitalang sagot' }}</dd></div>
            @if($senior->receives_pension === 'Oo')
                <div><dt>Kung Oo, mula sa</dt><dd>{{ $senior->pension_source ?: $regBlank }}</dd></div>
            @endif
            <div><dt>Kabilang sa Indigenous Peoples (IP)?</dt><dd>{{ $regIp }}</dd></div>
            <div><dt>Tumatanggap ng Social Pension?</dt><dd>{{ $regYesNo($senior->social_pensioner) }}</dd></div>
            <div><dt>May pension mula sa SSS / GSIS / PVAO?</dt><dd>{{ $regYesNo($senior->sss_gsis_pvao) }}</dd></div>
        </dl>
    </section>

    <section class="osca-reg-section">
        <h3 class="osca-reg-title"><span class="osca-reg-step">6</span> Account at Contact</h3>
        <dl class="osca-reg-grid cols-3">
            <div><dt>Username</dt><dd>{{ $senior->username ?: 'Wala pang account' }}</dd></div>
            <div><dt>Email</dt><dd>{{ $senior->email ?: $regBlank }}</dd></div>
            <div><dt>Phone</dt><dd>{{ $senior->phone ?: $regBlank }}</dd></div>
        </dl>
    </section>

    <section class="osca-reg-section">
        <h3 class="osca-reg-title"><span class="osca-reg-step">7</span> Larawan at Valid ID</h3>
        <div class="osca-reg-files">
            <div class="osca-reg-file">
                <span class="osca-reg-file-label">1x1 ID Picture</span>
                @if($regPhotoIsImage)
                    <a href="{{ $regFile($regPhoto) }}" target="_blank" rel="noopener">
                        <img src="{{ $regFile($regPhoto) }}" alt="1x1 ID picture of {{ $senior->first_name }} {{ $senior->last_name }}" class="osca-reg-photo">
                    </a>
                @elseif($regPhoto)
                    <a href="{{ $regFile($regPhoto) }}" target="_blank" rel="noopener" class="osca-reg-file-link"><i class="bi bi-image"></i> Tingnan ang larawan</a>
                @else
                    <span class="osca-reg-file-missing"><i class="bi bi-person-square"></i> Walang na-upload</span>
                @endif
            </div>
            <div class="osca-reg-file">
                <span class="osca-reg-file-label">Kopya ng Valid ID</span>
                @if($regValidId)
                    <a href="{{ $regFile($regValidId) }}" target="_blank" rel="noopener" class="osca-reg-file-link"><i class="bi bi-file-earmark-person"></i> Tingnan ang Valid ID</a>
                @else
                    <span class="osca-reg-file-missing"><i class="bi bi-file-earmark-x"></i> Walang na-upload</span>
                @endif
            </div>
        </div>
        @if($regOcrStatus !== null || $regFaceStatus !== null)
            <div class="px-3 pb-3">
                <div class="osca-idcheck">
                    <div class="osca-idcheck-head"><i class="bi bi-shield-check" aria-hidden="true"></i> Awtomatikong pagsusuri noong registration</div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="osca-idflag {{ $regOcrFlag[0] }}"><i class="bi {{ $regOcrFlag[1] }}" aria-hidden="true"></i> {{ $regOcrFlag[2] }}</span>
                        <span class="osca-idflag {{ $regFaceFlag[0] }}"><i class="bi {{ $regFaceFlag[1] }}" aria-hidden="true"></i> {{ $regFaceFlag[2] }}</span>
                    </div>
                    <div class="small mt-2 {{ $regNeedsReview ? 'fw-bold' : 'text-muted' }}" style="{{ $regNeedsReview ? 'color:#92400e' : '' }}">
                        {{ $regNeedsReview
                            ? 'I-verify ang orihinal na valid ID at mukha ng senior sa interview bago i-approve.'
                            : 'Gabay lamang ito; i-verify pa rin ang orihinal na ID sa interview.' }}
                    </div>
                </div>
            </div>
        @endif
        @if(! empty($senior->info_certified))
            <p class="osca-reg-cert"><i class="bi bi-patch-check-fill"></i> Kinumpirmang totoo at wasto ang impormasyon{{ ! empty($senior->certified_at) ? ' noong ' . \Carbon\Carbon::parse($senior->certified_at)->format('F d, Y') : '' }}.</p>
        @endif
        @if(! empty($senior->privacy_consent_at))
            <p class="osca-reg-cert"><i class="bi bi-shield-check"></i> Pumayag sa Data Privacy notice (RA 10173) noong {{ \Carbon\Carbon::parse($senior->privacy_consent_at)->format('F d, Y') }}.</p>
        @endif
    </section>
</div>
