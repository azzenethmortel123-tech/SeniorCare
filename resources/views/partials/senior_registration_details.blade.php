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
    $regDocuments = $regSeniorId && \Illuminate\Support\Facades\Schema::hasTable('senior_documents')
        ? \Illuminate\Support\Facades\DB::table('senior_documents')
            ->where('senior_id', $regSeniorId)
            ->orderBy('id')
            ->get()
            ->filter(fn ($document) => filled($document->file_path))
            ->values()
        : collect();
    $regSubmittedDocuments = \App\Services\RequirementDocuments::pairSides($regDocuments);
    $regRegistrationTypes = [
        'new' => 'New OSCA member',
        'transfer' => 'Transfer from another town',
        'existing' => 'Existing OSCA record',
        'import' => 'Imported OSCA record',
    ];
    $regValidIdDocuments = $regSubmittedDocuments->filter(
        fn ($document) => in_array(
            \App\Services\RequirementDocuments::kindOfDocType((string) $document->doc_type),
            ['OSCA ID', 'Valid ID'],
            true
        )
    )->values();

    $regBlank = '—';
    $regYesNo = fn ($value, $unknown = 'No answer recorded') => match (true) {
        $value === null || $value === '' => $unknown,
        in_array($value, ['Yes', 'Oo', 1, '1', true], true) => 'Yes',
        in_array($value, ['No', 'Hindi', 0, '0', false], true) => 'No',
        default => $value,
    };
    $regGender = match ($senior->gender) {
        'Male', 'Lalaki' => 'Male',
        'Female', 'Babae' => 'Female',
        default => $senior->gender ?: $regBlank,
    };
    $regCivil = match ($senior->civil_status) {
        'Single', 'Binata', 'Dalaga' => 'Single',
        'Married', 'May asawa' => 'Married',
        'Widowed', 'Balo' => 'Widowed',
        'Separated' => 'Separated',
        default => $senior->civil_status ?: $regBlank,
    };
    $regBirthdate = $senior->birthdate ? \Carbon\Carbon::parse($senior->birthdate) : null;
    $regAge = $regBirthdate?->age ?? $senior->age;
    $regIncome = $senior->annual_income ? '₱' . str_replace(['pababa', 'pataas'], ['and below', 'and above'], ltrim($senior->annual_income, '₱')) : $regBlank;
    $regIp = match ($senior->ip_status) {
        'Yes' => 'Yes',
        'No' => 'No',
        default => 'No answer recorded',
    };
    $regFile = fn ($doc) => $doc ? \App\Services\SeniorFiles::url($doc->file_path) : null;
    $regPhoto = $regDocuments->where('doc_type', 'ID Photo')->sortByDesc('id')->first();
    $regPhotoIsImage = $regPhoto && preg_match('/\.(jpe?g|png|gif|webp)$/i', $regPhoto->file_path);

    $regOcrStatus = $senior->id_ocr_status ?? null;
    $regFaceStatus = $senior->face_match_status ?? null;
    $regOcrDetails = data_get($senior, 'id_ocr_details');
    $regOcrDetails = is_string($regOcrDetails) ? json_decode($regOcrDetails, true) : (array) $regOcrDetails;
    $regOcrFlag = match ($regOcrStatus) {
        'matched' => ['ok', 'bi-check-circle-fill', 'Name and birthday match the ID'],
        'partial' => ['warn', 'bi-exclamation-triangle-fill', 'Partial match: ' . (! empty($regOcrDetails['name_match']) ? 'name only' : 'birthday only')],
        'underage' => ['bad', 'bi-x-octagon-fill', 'Under 60 based on the birthday on the ID'],
        'mismatch' => ['bad', 'bi-x-octagon-fill', 'Name and birthday do not match the ID'],
        'unreadable' => ['warn', 'bi-exclamation-triangle-fill', 'ID could not be read'],
        default => ['muted', 'bi-dash-circle', 'Not checked automatically'],
    };
    $regFaceFlag = match ($regFaceStatus) {
        'live' => ['ok', 'bi-check-circle-fill', 'Selfie passed the liveness check'],
        'not_live' => ['bad', 'bi-x-octagon-fill', 'Did not pass the liveness check'],
        'uploaded' => ['muted', 'bi-image', 'Uploaded photo (no liveness check)'],
        'matched' => ['ok', 'bi-check-circle-fill', 'Selfie matches the face on the ID'],
        'mismatch' => ['bad', 'bi-x-octagon-fill', 'Selfie does not match the face on the ID'],
        'no_face' => ['warn', 'bi-exclamation-triangle-fill', 'No clear face in the selfie'],
        default => ['muted', 'bi-dash-circle', 'Face not checked'],
    };
    $regNeedsReview = \App\Services\SeniorIdentityVerification::needsReview($regOcrStatus, $regFaceStatus);
@endphp

<div class="osca-reg-details">
    <section class="osca-reg-section">
        <h3 class="osca-reg-title"><span class="osca-reg-step">1</span> OSCA ID Information</h3>
        <dl class="osca-reg-grid">
            @if($senior->registration_type)
                <div><dt>Registration Type</dt><dd>{{ $regRegistrationTypes[$senior->registration_type] ?? $senior->registration_type }}</dd></div>
            @endif
            <div><dt>Has an OSCA ID?</dt><dd>{{ $senior->has_osca_id === null ? $regBlank : ($senior->has_osca_id ? 'Yes' : 'No') }}</dd></div>
            <div><dt>OSCA ID No.</dt><dd>{{ $senior->osca_id_no ?: 'No OSCA ID recorded yet' }}</dd></div>
            @if($senior->transferred_from)
                <div><dt>Transferred from</dt><dd>{{ $senior->transferred_from }}</dd></div>
            @endif
            @if($senior->transfer_osca_id_no)
                <div><dt>Previous OSCA ID No.</dt><dd>{{ $senior->transfer_osca_id_no }}</dd></div>
            @endif
        </dl>
    </section>

    <section class="osca-reg-section">
        <h3 class="osca-reg-title"><span class="osca-reg-step">2</span> Personal Information</h3>
        <dl class="osca-reg-grid cols-3">
            <div><dt>Last Name</dt><dd>{{ $senior->last_name ?: $regBlank }}</dd></div>
            <div><dt>First Name</dt><dd>{{ $senior->first_name ?: $regBlank }}</dd></div>
            <div><dt>Middle Name</dt><dd>{{ $senior->middle_name ?: $regBlank }}</dd></div>
            <div><dt>Date of Birth</dt><dd>{{ $regBirthdate?->format('F d, Y') ?? $regBlank }}</dd></div>
            <div><dt>Age</dt><dd>{{ $regAge !== null ? $regAge . ' years old' : $regBlank }}</dd></div>
            <div><dt>Place of Birth</dt><dd>{{ $senior->birthplace ?: $regBlank }}</dd></div>
            <div><dt>Weight (kg)</dt><dd>{{ $senior->weight_kg ? rtrim(rtrim(number_format((float) $senior->weight_kg, 1), '0'), '.') . ' kg' : $regBlank }}</dd></div>
            <div><dt>Height (in)</dt><dd>{{ $senior->height_in ? rtrim(rtrim(number_format((float) $senior->height_in, 1), '0'), '.') . ' in' : $regBlank }}</dd></div>
            <div><dt>Sex</dt><dd>{{ $regGender }}</dd></div>
            <div><dt>Person with Disability (PWD)</dt><dd>{{ $senior->is_pwd === null ? $regBlank : ($senior->is_pwd ? 'Yes' : 'No') }}</dd></div>
            <div><dt>Mobility</dt><dd>{{ \App\Models\Senior::MOBILITY_EN[$senior->mobility_status ?? ''] ?? $regBlank }}</dd></div>
            <div><dt>Civil Status</dt><dd>{{ $regCivil }}</dd></div>
            <div><dt>Spouse's Name</dt><dd>{{ $senior->spouse_name ?: $regBlank }}</dd></div>
        </dl>
    </section>

    <section class="osca-reg-section">
        <h3 class="osca-reg-title"><span class="osca-reg-step">3</span> Address</h3>
        <dl class="osca-reg-grid">
            <div><dt>Barangay</dt><dd>{{ $regBarangayName ?: $regBlank }}</dd></div>
            <div><dt>Sitio / Zone</dt><dd>{{ $regSitioName ?: $regBlank }}</dd></div>
            @if(! empty($senior->address_line))
                <div class="span-all"><dt>Street / address on OSCA record</dt><dd>{{ $senior->address_line }}</dd></div>
            @endif
        </dl>
    </section>

    <section class="osca-reg-section">
        <h3 class="osca-reg-title"><span class="osca-reg-step">4</span> Socio-Economic Status</h3>
        <dl class="osca-reg-grid">
            @if($senior->annual_income)
                <div><dt>Annual Income</dt><dd>{{ $regIncome }}</dd></div>
            @endif
            <div><dt>Educational Attainment</dt><dd>{{ $senior->education_level ?: $regBlank }}</dd></div>
            @if(! empty($senior->course_taken))
                <div><dt>Course / Highest level completed</dt><dd>{{ $senior->course_taken }}</dd></div>
            @endif
            @if(! empty($senior->vocational))
                <div><dt>Vocational / Technical Course</dt><dd>{{ $senior->vocational }}</dd></div>
            @endif
            <div><dt>Language / Dialect</dt><dd>{{ $senior->language_used ?: $regBlank }}</dd></div>
            <div><dt>Skills</dt><dd>{{ $senior->skills ?: $regBlank }}</dd></div>
        </dl>
    </section>

    <section class="osca-reg-section">
        <h3 class="osca-reg-title"><span class="osca-reg-step">5</span> IP, PhilHealth and Pension</h3>
        <dl class="osca-reg-grid">
            <div><dt>Member of Indigenous Peoples (IP)?</dt><dd>{{ $regIp }}</dd></div>
            <div><dt>Has PhilHealth?</dt><dd>{{ $regYesNo($senior->has_philhealth ?? null) }}{{ !empty($senior->philhealth_no) ? ' · ' . $senior->philhealth_no : '' }}</dd></div>
            {{-- Answers from older registrations, kept as recorded. --}}
            @if(filled($senior->receives_pension))
                <div><dt>Receives a Pension?</dt><dd>{{ $regYesNo($senior->receives_pension) }}{{ $senior->receives_pension === 'Oo' && $senior->pension_source ? ' · ' . $senior->pension_source : '' }}</dd></div>
            @endif
            @if(filled($senior->social_pensioner))
                <div><dt>Receives Social Pension?</dt><dd>{{ $regYesNo($senior->social_pensioner) }}</dd></div>
            @endif
            @if(filled($senior->sss_gsis_pvao))
                <div><dt>Has a pension from SSS / GSIS / PVAO?</dt><dd>{{ $regYesNo($senior->sss_gsis_pvao) }}</dd></div>
            @endif
        </dl>
        @if(\App\Services\PensionConditions::ready())
            @php
                $regConditions = \App\Services\PensionConditions::answers($senior);
                $regConditionsMet = \App\Services\PensionConditions::met($senior);
            @endphp
            <h4 class="osca-reg-subtitle" style="margin:0;padding:12px 16px 4px;font-size:.85rem;font-weight:800;">DSWD Social Pension conditions
                <span style="font-weight:400;">· {{ $regConditionsMet === null ? 'asked by the Barangay at the interview' : "meets {$regConditionsMet} of 4" . (!empty($senior->social_pension_verified_at) ? ', answered ' . \Carbon\Carbon::parse($senior->social_pension_verified_at)->format('M d, Y') : '') }}</span></h4>
            <dl class="osca-reg-grid">
                @foreach(\App\Services\PensionConditions::QUESTIONS as $regField => $regQuestion)
                    <div><dt>{{ $regQuestion[1] }}</dt><dd>{{ $regConditions[$regField] ?? 'Not answered yet' }}</dd></div>
                @endforeach
            </dl>
        @endif
    </section>

    <section class="osca-reg-section">
        <h3 class="osca-reg-title"><span class="osca-reg-step">6</span> Account and Contact</h3>
        <dl class="osca-reg-grid cols-3">
            <div><dt>Username</dt><dd>{{ $senior->username ?: 'No account yet' }}</dd></div>
            <div><dt>Email</dt><dd>{{ $senior->email ?: $regBlank }}</dd></div>
            <div><dt>Phone</dt><dd>{{ $senior->phone ?: $regBlank }}</dd></div>
        </dl>
    </section>

    <section class="osca-reg-section">
        <h3 class="osca-reg-title"><span class="osca-reg-step">7</span> Photo and Valid ID</h3>
        <div class="osca-reg-files">
            <div class="osca-reg-file">
                <span class="osca-reg-file-label">1x1 ID Picture</span>
                @if($regPhotoIsImage)
                    <a href="{{ $regFile($regPhoto) }}" target="_blank" rel="noopener">
                        <img src="{{ $regFile($regPhoto) }}" alt="1x1 ID picture of {{ $senior->first_name }} {{ $senior->last_name }}" class="osca-reg-photo">
                    </a>
                @elseif($regPhoto)
                    <a href="{{ $regFile($regPhoto) }}" target="_blank" rel="noopener" class="osca-reg-file-link"><i class="bi bi-image"></i> View photo</a>
                @else
                    <span class="osca-reg-file-missing"><i class="bi bi-person-square"></i> Not uploaded</span>
                @endif
            </div>
            <div class="osca-reg-file">
                <span class="osca-reg-file-label">Valid ID copy</span>
                @forelse($regValidIdDocuments as $regValidId)
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ $regFile($regValidId) }}" target="_blank" rel="noopener" class="osca-reg-file-link">
                            <i class="bi bi-file-earmark-person"></i> View {{ $regValidId->doc_type }}
                        </a>
                        @if($regValidId->back)
                            <a href="{{ $regFile($regValidId->back) }}" target="_blank" rel="noopener" class="osca-reg-file-link">
                                <i class="bi bi-file-earmark-person"></i> View back
                            </a>
                        @endif
                    </div>
                @empty
                    <span class="osca-reg-file-missing"><i class="bi bi-file-earmark-x"></i> Not uploaded</span>
                @endforelse
            </div>
        </div>
        @if($regOcrStatus !== null || $regFaceStatus !== null)
            <div class="px-3 pb-3">
                <div class="osca-idcheck">
                    <div class="osca-idcheck-head"><i class="bi bi-shield-check" aria-hidden="true"></i> Automatic check at registration</div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="osca-idflag {{ $regOcrFlag[0] }}"><i class="bi {{ $regOcrFlag[1] }}" aria-hidden="true"></i> {{ $regOcrFlag[2] }}</span>
                        <span class="osca-idflag {{ $regFaceFlag[0] }}"><i class="bi {{ $regFaceFlag[1] }}" aria-hidden="true"></i> {{ $regFaceFlag[2] }}</span>
                    </div>
                    <div class="small mt-2 {{ $regNeedsReview ? 'fw-bold' : 'text-muted' }}" style="{{ $regNeedsReview ? 'color:var(--os-warning-ink, #92400e)' : '' }}">
                        {{ $regNeedsReview
                            ? 'Verify the original valid ID and the senior\'s face at the interview before approving.'
                            : 'This is only a guide; still verify the original ID at the interview.' }}
                    </div>
                </div>
            </div>
        @endif
        @if(! empty($senior->info_certified))
            <p class="osca-reg-cert"><i class="bi bi-patch-check-fill"></i> Certified the information as true and correct{{ ! empty($senior->certified_at) ? ' on ' . \Carbon\Carbon::parse($senior->certified_at)->format('F d, Y') : '' }}.</p>
        @endif
        @if(! empty($senior->privacy_consent_at))
            <p class="osca-reg-cert"><i class="bi bi-shield-check"></i> Agreed to the Data Privacy notice (RA 10173) on {{ \Carbon\Carbon::parse($senior->privacy_consent_at)->format('F d, Y') }}.</p>
        @endif
    </section>

    {{-- 8. Services and incentives this senior availed: how many times, how many completed, the last one. --}}
    @php
        $regAvailed = $regSeniorId && \Illuminate\Support\Facades\Schema::hasTable('service_applications')
            ? \Illuminate\Support\Facades\DB::table('service_applications')->where('senior_id', $regSeniorId)
                ->selectRaw("service_name, COUNT(*) as times, SUM(CASE WHEN step_status IN ('Claimed', 'Ready for Pickup', 'Completed') OR status = 'Completed' THEN 1 ELSE 0 END) as completed, SUM(CASE WHEN step_status = 'Rejected' THEN 1 ELSE 0 END) as rejected, MAX(COALESCE(applied_at, created_at)) as last_at")
                ->groupBy('service_name')->orderByDesc('last_at')->get()
            : collect();
    @endphp
    <section class="osca-reg-section">
        <h3 class="osca-reg-title"><span class="osca-reg-step">8</span> Services Availed</h3>
        <div class="osca-reg-body p-3">
            @if($regAvailed->isEmpty())
                <p class="text-muted small mb-0">No services or incentives availed yet.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Service / incentive</th><th class="text-center">Times availed</th><th class="text-center">Completed</th><th class="text-center">Rejected</th><th>Last</th></tr></thead>
                        <tbody>
                            @foreach($regAvailed as $row)
                                <tr>
                                    <td>{{ $row->service_name }}</td>
                                    <td class="text-center fw-semibold">{{ $row->times - $row->rejected }}</td>
                                    <td class="text-center">{{ (int) $row->completed }}</td>
                                    <td class="text-center">{{ (int) $row->rejected }}</td>
                                    <td>{{ $row->last_at ? \Carbon\Carbon::parse($row->last_at)->format('M d, Y') : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <section class="osca-reg-section osca-reg-section--documents">
        <h3 class="osca-reg-title"><span class="osca-reg-step">9</span> Documents Submitted</h3>
        <div class="osca-reg-body p-3">
            @if($regSubmittedDocuments->isEmpty())
                <p class="text-muted small mb-0">No documents uploaded yet.</p>
            @else
                <div class="d-grid gap-2">
                    @foreach($regSubmittedDocuments as $document)
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border rounded-3 p-2">
                            <div>
                                <strong>{{ $document->doc_type ?: 'Document' }}</strong>
                                @if(!empty($document->id_number))
                                    <span class="text-muted small"> · ID No. {{ $document->id_number }}</span>
                                @endif
                                @if(!empty($document->id_expiry))
                                    <span class="text-muted small"> · Expires {{ \Carbon\Carbon::parse($document->id_expiry)->format('M d, Y') }}</span>
                                @endif
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ $regFile($document) }}" target="_blank" rel="noopener" class="osca-reg-file-link">
                                    <i class="bi bi-box-arrow-up-right"></i> {{ basename($document->file_path) }}
                                </a>
                                @if($document->back)
                                    <a href="{{ $regFile($document->back) }}" target="_blank" rel="noopener" class="osca-reg-file-link">
                                        <i class="bi bi-box-arrow-up-right"></i> Back: {{ basename($document->back->file_path) }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</div>
