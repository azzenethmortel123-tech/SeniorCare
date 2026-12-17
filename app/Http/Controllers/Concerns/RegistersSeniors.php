<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Senior;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use App\Mail\SeniorRegistrationWelcomeMail;
use App\Services\SeniorIdentityDuplicateChecker;
use App\Services\SeniorIdentityVerification;
use Illuminate\Support\Facades\Schema;

/**
 * Single source of truth for "register a senior" validation + saving.
 *
 * Used by encoder- and barangay-assisted registration. Public account
 * registration is reference-based and does not create a seniors row.
 *
 * Keeping this in one place means all three entry points always agree on
 * field names/values (has_osca_id, gender, civil_status, receives_pension,
 * etc.) instead of drifting out of sync with each other.
 */
trait RegistersSeniors
{
    /**
     * @param  string       $registeredByType  'senior' | 'encoder' | 'barangay_admin'
     * @param  int|null     $registeredById    admin_id of the encoder/barangay admin, or null for self
     * @param  int|null     $forcedBarangayId  when set (Barangay Admin), overrides whatever barangay_id was submitted
     * @param  array        $options           ['osca_id_no' => '...']: a senior who already holds this OSCA ID but is
     *                                         not in the imported list. Saved with the ID and active right away;
     *                                         the Barangay and the Encoder are only told.
     */
    protected function validateAndRegisterSenior(
        Request $request,
        string $registeredByType,
        ?int $registeredById = null,
        ?int $forcedBarangayId = null,
        array $options = []
    ): Senior {
        $listedOscaId = trim((string) ($options['osca_id_no'] ?? ''));
        $email = $this->normalizeSeniorEmail($request);
        $rules = [
            'has_osca_id'      => 'required|in:0,1',
            'osca_id_no'       => 'nullable|string|max:255',
            'last_name'        => 'required|string|max:255',
            'first_name'       => 'required|string|max:255',
            'middle_name'      => 'nullable|string|max:255',
            'birthdate'        => 'required|date_format:Y-m-d|after:1900-01-01|before_or_equal:today',
            'birthplace'       => 'required|string|max:255',
            'gender'           => ['required', Rule::in(['Male', 'Female', 'Lalaki', 'Babae'])],
            'civil_status'     => ['required', Rule::in([
                'Single', 'Married', 'Widowed', 'Separated',
                'Binata', 'Dalaga', 'May asawa', 'Balo',
                'Single / Walang Asawa', 'Married / May Asawa',
                'Widowed / Balo', 'Separated / Hiwalay'
            ])],
            'spouse_name'      => 'nullable|string|max:255',
            'ip_status'        => 'required|in:Yes,No',
            'social_pensioner' => 'required|in:Yes,No',
            'sss_gsis_pvao'    => 'required|in:Yes,No',
            'has_philhealth'   => 'nullable|in:Yes,No',
            'philhealth_no'    => ['nullable', 'string', 'max:20', 'regex:/^\D*(\d\D*){12}$/'],
            'is_pwd'           => 'nullable|boolean',
            'remarks'          => 'nullable|string|max:255',
            'weight_kg'        => 'required|numeric|min:1|max:300',
            'height_in'        => 'required|numeric|min:1|max:100',
            'sitio_zone_id'    => 'required|exists:sitio_zones,id',
            'address_line'     => 'nullable|string|max:255',
            'annual_income'    => 'required|string',
            'education_level'  => 'required|string',
            'course_taken'     => 'nullable|string|max:255',
            'vocational'       => 'nullable|string|max:255',
            'language_used'    => 'nullable|string|max:255',
            'skills'           => 'nullable|string|max:255',
            'receives_pension' => 'required|in:Oo,Hindi',
            'pension_source'   => 'nullable|string|max:255',
            // Optional: most seniors have no email; the phone gets the codes and notices.
            'email'            => 'nullable|email|max:255',
            'phone'            => 'required|string|max:255',
            'username'         => 'required|string|max:255|unique:seniors,username',
            'password'         => \App\Services\SeniorPassword::rules(),
            'info_certified'   => 'accepted',
            'id_photo'         => 'required|image|mimes:jpg,jpeg,png|max:3072',
            'valid_id_document'=> 'required|file|mimes:pdf,jpg,jpeg,png|max:3072',
        ];

        // Encoded by the Barangay or the Encoder (e.g. from a printed form): an online account only
        // when the senior agrees; without one, email and phone are optional.
        // (The form sends account_choice with the checkbox; without it an account is made, as before.)
        $withAccount = $registeredByType === 'senior' || !$request->has('account_choice') || $request->boolean('account_consent');
        if (!$withAccount) {
            $rules['email'] = 'nullable|email|max:255';
            $rules['phone'] = 'nullable|string|max:255';
            $rules['username'] = 'nullable';
            $rules['password'] = 'nullable';
            $request->merge(['username' => null, 'password' => null, 'password_confirmation' => null]);
        }

        // Kind of valid ID, its back, and a second ID when the first is a secondary one.
        $rules = array_merge($rules, \App\Services\RequirementDocuments::validIdRules($request, $registeredByType === 'senior'));

        // Data Privacy consent and mobility, once the columns exist (hosts without artisan add them by SQL).
        if (Schema::hasColumn('seniors', 'privacy_consent_at')) {
            $rules['privacy_consent'] = 'accepted';
        }
        if (Schema::hasColumn('seniors', 'mobility_status')) {
            $rules['mobility_status'] = ['required', Rule::in(array_keys(Senior::MOBILITY))];
        }

        // Barangay is locked (Barangay Admin flow) vs picked from a dropdown (self/Encoder flow)
        if ($forcedBarangayId === null) {
            $rules['barangay_id'] = 'required|exists:barangays,id';
        }

        // Seniors give their street / purok; a barangay with no listed sitio needs no sitio choice.
        if ($registeredByType === 'senior') {
            $rules['address_line'] = 'required|string|max:255';
        }
        $chosenBarangay = $forcedBarangayId ?? $request->input('barangay_id');
        // The sitio has to be one of the chosen barangay's sitios.
        $sitioInBarangay = Rule::exists('sitio_zones', 'id')->where(fn ($q) => $q->where('barangay_id', $chosenBarangay));
        $rules['sitio_zone_id'] = ['required', $sitioInBarangay];
        if ($chosenBarangay && !DB::table('sitio_zones')->where('barangay_id', $chosenBarangay)->exists()) {
            $rules['sitio_zone_id'] = ['nullable', $sitioInBarangay];
        }

        // Admin portals use the same form as senior self-registration, so the
        // same rules apply no matter who encodes the record.
        $rules['education_level'] = ['required', Rule::in([
            'Elementary',
            'Junior High School',
            'Senior High School',
            'College',
            'Vocational/Technical',
            "Master's",
            'Doctorate',
        ])];
        $rules['education_completed'] = 'required|in:0,1';
        $rules['spouse_name'] = $request->civil_status === 'Married'
            ? 'required|string|max:255'
            : 'nullable|string|max:255';

        if ($request->education_completed === '0' || (
            $request->education_level === 'College' && $request->education_completed === '1'
        )) {
            $rules['course_taken'] = 'required|string|max:255';
        }
        if ($request->education_level === 'Vocational/Technical') {
            $rules['vocational'] = 'required|string|max:255';
        }
        if ($request->receives_pension === 'Oo') {
            $rules['pension_source'] = ['required', Rule::in(['Government', 'Private', 'Relatives'])];
        }

        if ($request->has_osca_id == '1') {
            // OSCA ID: numbers only, and not already used by another record.
            $request->merge(['osca_id_no' => preg_replace('/\s+/', '', (string) $request->input('osca_id_no'))]);
            $rules['osca_id_no'] = ['required', 'string', 'max:30', 'regex:/^[0-9]+$/',
                function (string $attribute, $value, \Closure $fail) {
                    $normalized = strtoupper(preg_replace('/[^a-z0-9]/i', '', (string) $value));
                    if ($normalized !== '' && Senior::query()->where('osca_id_normalized', $normalized)->exists()) {
                        $fail('This OSCA ID is already used by another senior record.');
                    }
                }];
        }

        // Transfer from another town: a new applicant here. The old OSCA ID, if they still have it, is only recorded.
        $isTransfer = $request->input('registration_type') === 'transfer';
        if ($isTransfer) {
            $rules['transfer_osca_id_no'] = 'nullable|string|max:80';
            $rules['transferred_from'] = 'required|string|max:255';
        }

        $request->validate($rules, \App\Services\SeniorPassword::messages() + [
            'username.unique' => 'This username is already registered. Please choose another username.',
            'email.unique' => 'This email address is already registered. Please use another email address.',
            'birthdate.before_or_equal' => 'The birthday cannot be in the future.',
            'birthdate.after' => 'Please check the year of the birthday.',
            'osca_id_no.regex' => 'The OSCA ID must contain numbers only.',
            'sitio_zone_id.exists' => 'Choose a sitio / zone of the selected barangay.',
            'course_taken.required' => 'Please enter the course/program or highest year/grade completed.',
            'vocational.required' => 'Please enter the vocational/technical course.',
            'spouse_name.required' => 'Please enter the spouse name for a married applicant.',
            'pension_source.required' => 'Please select the pension source.',
            'address_line.required' => 'Ilagay ang iyong street, purok o house number.',
            'transferred_from.required' => 'Ilagay kung saang bayan o lungsod ka galing.',
        ] + \App\Services\RequirementDocuments::validIdMessages() + [
            'privacy_consent.accepted' => 'Kailangan ang pahintulot sa Data Privacy para maiproseso ang registration.',
            'mobility_status.required' => 'Piliin ang kalagayan sa paglalakad.',
            'receives_pension.required' => 'Pakisagot kung tumatanggap ng pension (Oo o Hindi).',
            'ip_status.required' => 'Pakisagot kung kabilang sa Indigenous Peoples (Oo o Hindi).',
            'social_pensioner.required' => 'Pakisagot kung tumatanggap ng Social Pension (Oo o Hindi).',
            'sss_gsis_pvao.required' => 'Pakisagot kung may pension mula sa SSS / GSIS / PVAO (Oo o Hindi).',
            'philhealth_no.regex' => 'Ang PhilHealth number ay may 12 digits (hal. 12-345678901-2).',
        ]);

        $this->ensureSeniorEmailIsAvailable($email);
        // One ID number, one senior; an expired ID is refused.
        \App\Services\RequirementDocuments::assertValidIdNumbers($request, null, $registeredByType !== 'senior');
        // A senior registering on their own photographs the valid ID, and it has to pass the check.
        if ($registeredByType === 'senior') {
            SeniorIdentityVerification::assertIdChecked($request, true);
        }

        $age = Carbon::parse($request->birthdate)->age;
        if ($age < 60) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'birthdate' => 'Applicant must be 60 years old or above',
            ]);
        }
        // The birthday read from the valid ID also has to be 60 or above.
        if (SeniorIdentityVerification::idShowsUnderage($request)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'valid_id_document' => 'Ayon sa birthday sa valid ID, wala pang 60 taong gulang ang aplikante. 60 pataas lang ang puwedeng mag-register. Kung mali ang pagbasa, mag-upload ng mas malinaw na litrato ng ID.',
            ]);
        }

        // Same name + same birthday is refused. Same name only is saved but flagged for the interview.
        $identityMatch = app(SeniorIdentityDuplicateChecker::class)->check(
            (string) $request->first_name,
            $request->middle_name,
            (string) $request->last_name,
            $request->birthdate
        );
        if ($identityMatch && $identityMatch['level'] === SeniorIdentityDuplicateChecker::DUPLICATE) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'last_name' => SeniorIdentityDuplicateChecker::duplicateMessage($registeredByType === 'senior'),
            ]);
        }

        $senior = new Senior();
        $senior->has_osca_id   = (int) $request->has_osca_id;
        $senior->osca_id_no    = $request->has_osca_id == '1' ? $request->osca_id_no : null;
        $senior->osca_id_normalized = $senior->osca_id_no
            ? strtoupper(preg_replace('/[^a-z0-9]/i', '', $senior->osca_id_no))
            : null;

        if (Schema::hasColumn('seniors', 'registration_type')) {
            $senior->registration_type = $isTransfer ? 'transfer' : ($request->has_osca_id == '1' ? null : 'new');
        }
        if ($isTransfer && Schema::hasColumn('seniors', 'transfer_osca_id_no')) {
            // OSCA Bansud treats a transfer as a new applicant: a new OSCA ID is issued after approval
            // and the old one is collected. The old ID number is kept only as a record.
            $senior->has_osca_id = 0;
            $senior->osca_id_no = null;
            $senior->osca_id_normalized = null;
            $senior->transfer_osca_id_no = trim((string) $request->input('transfer_osca_id_no')) ?: null;
            $senior->transferred_from = trim((string) $request->input('transferred_from'));
        }

        $senior->last_name     = $request->last_name;
        $senior->first_name    = $request->first_name;
        $senior->middle_name   = $request->middle_name;
        $senior->birthdate     = $request->birthdate;
        $senior->age           = $age;
        $senior->birthplace    = $request->birthplace;
        $senior->gender        = $request->gender;
        $senior->civil_status  = $request->civil_status;
        $senior->spouse_name   = in_array($request->civil_status, ['Married', 'Married / May Asawa', 'May asawa'], true)
            ? $request->spouse_name
            : null;
        $senior->weight_kg     = $request->weight_kg;
        $senior->height_in     = $request->height_in;

        $senior->barangay_id   = $forcedBarangayId ?? $request->barangay_id;
        $senior->sitio_zone_id = $request->sitio_zone_id ?: null;
        if (Schema::hasColumn('seniors', 'address_line')) {
            $senior->address_line = $request->filled('address_line') ? trim((string) $request->address_line) : null;
        }

        $senior->annual_income   = $request->annual_income;
        $senior->education_level = $request->education_level;
        $senior->course_taken = $request->course_taken;
        if ($request->education_completed !== '0'
            && !($request->education_level === 'College' && $request->education_completed === '1')) {
            $senior->course_taken = null;
        }
        $senior->vocational      = $request->education_level === 'Vocational/Technical' ? $request->vocational : null;
        $senior->language_used   = $request->language_used;
        $senior->skills          = $request->skills;

        $senior->receives_pension = $request->receives_pension;
        $senior->pension_source   = $request->receives_pension === 'Oo'
            ? $request->pension_source
            : null;

        $senior->ip_status        = $request->input('ip_status');
        $senior->social_pensioner = $request->input('social_pensioner');
        $senior->sss_gsis_pvao    = $request->input('sss_gsis_pvao');
        if (\App\Services\PhilHealthAdvice::ready() && $request->filled('has_philhealth')) {
            $senior->has_philhealth = $request->input('has_philhealth');
            $senior->philhealth_no = $request->input('has_philhealth') === 'Yes'
                ? \App\Services\PhilHealthAdvice::formatNumber($request->input('philhealth_no'))
                : null;
        }
        $senior->is_pwd           = (bool) $request->boolean('is_pwd');
        $senior->is_validated     = false;
        $senior->is_deceased      = false;
        $senior->remarks          = $request->remarks;

        $senior->email    = $request->filled('email') ? $request->email : null;
        $senior->phone     = $request->filled('phone') ? $request->phone : null;
        $senior->username = $withAccount ? $request->username : null;
        $senior->password = $withAccount ? Hash::make($request->password) : null;

        $senior->org_affiliated = null;
        $senior->org_position = null;
        $senior->org_officer_name = null;
        $senior->org_officer_position = null;

        $senior->info_certified = 1;
        $senior->certified_at   = now()->toDateString();
        if (Schema::hasColumn('seniors', 'privacy_consent_at')) {
            $senior->privacy_consent_at = now();
        }
        if (Schema::hasColumn('seniors', 'mobility_status')) {
            $senior->mobility_status = $request->input('mobility_status');
        }

        $senior->registered_by_type = $registeredByType;
        $senior->registered_by_id   = $registeredById;

        $senior->status        = 'Pending';
        $senior->active        = 1;
        if ($listedOscaId !== '') {
            $senior->has_osca_id = 1;
            $senior->osca_id_no = $listedOscaId;
            $senior->osca_id_normalized = strtoupper(preg_replace('/[^a-z0-9]/i', '', $listedOscaId));
            // Not in the imported list: the Barangay checks the card first; until then it stays Pending.
            if (Schema::hasColumn('seniors', 'registration_type')) {
                $senior->registration_type = 'not_in_list';
            }
        }
        $senior->has_illnesses = null;
        if ($identityMatch && Schema::hasColumn('seniors', 'possible_duplicate_of')) {
            $senior->possible_duplicate_of = $identityMatch['senior']->id;
        }

        // Advisory ID/face check results from the form, reviewed by staff at the interview.
        if (Schema::hasColumn('seniors', 'id_ocr_status')) {
            foreach (app(SeniorIdentityVerification::class)->registrationAttributes($request) as $column => $value) {
                $senior->{$column} = $value;
            }
        }

        $senior->save();

        // Files are saved right after the record, before email and notices, so a mail problem cannot lose them.
        if ($request->hasFile('id_photo')) {
            $photoPath = \App\Services\SeniorFiles::store($request->file('id_photo'), 'documents/photos');
            $senior->documents()->create([
                'doc_type'    => 'ID Photo',
                'file_path'   => $photoPath,
                'uploaded_at' => now(),
            ]);
        }

        // Saved as "Valid ID - <kind>" (and backs, and a second secondary ID), so My Documents reuses them.
        $withIdNumber = Schema::hasColumn('senior_documents', 'id_number');
        foreach (\App\Services\RequirementDocuments::validIdUploads($request) as $field => $docType) {
            // The OSCA ID card of a member not in the list goes into the "OSCA ID" folder, front and back.
            if ($listedOscaId !== '' && str_starts_with($docType, 'Valid ID - ' . SeniorIdentityVerification::OSCA_ID_TYPE)) {
                $docType = 'OSCA ID' . (str_ends_with($docType, \App\Services\RequirementDocuments::BACK_SUFFIX) ? \App\Services\RequirementDocuments::BACK_SUFFIX : '');
            }
            $senior->documents()->create([
                'doc_type'    => $docType,
                'file_path'   => \App\Services\SeniorFiles::store($request->file($field), 'documents/valid_ids'),
                'uploaded_at' => now(),
            ] + ($withIdNumber ? \App\Services\RequirementDocuments::validIdNumberOf($request, $field) : []));
        }
        \App\Services\RequirementDocuments::recordOscaIdIssued($request, (int) $senior->id);


        try {
            // The welcome email talks about the interview; a card from "not in the list" is only verified.
            if ($listedOscaId === '' && $senior->email) {
                Mail::to($senior->email)->send(new SeniorRegistrationWelcomeMail($senior));
            }
        } catch (\Throwable $e) {
            Log::warning('Hindi naipadala ang registration welcome email sa senior #' . $senior->id . ': ' . $e->getMessage());
        }
        if ($listedOscaId === '') {
            \App\Services\SmsService::toSenior($senior, 'registration_welcome');
        }

        // Who encoded it, and whether the senior agreed to an online account (Data Privacy record).
        if ($registeredByType !== 'senior') {
            rescue(fn () => app(\App\Services\AuditLogService::class)->log(
                $withAccount ? 'senior_account_created_by_admin' : 'senior_encoded_without_account',
                'senior', $senior->id, trim("{$senior->first_name} {$senior->last_name}"),
                $withAccount ? 'Encoded the record and created an online account; the senior agreed.' : 'Encoded the record without an online account (the senior did not ask for one).'
            ), null, false);
        }

        $notificationLink = $senior->barangay_id
            ? route('barangay.seniors', ['status' => 'Pending'])
            : route('admin.head.seniors');

        if ($listedOscaId !== '') {
            $notice = "{$senior->last_name}, {$senior->first_name} (OSCA ID {$listedOscaId}) registered online with an OSCA ID that was not in the imported list. Check the OSCA ID card and verify the record; it stays Pending until then.";
            if ($senior->barangay_id) {
                \App\Models\Notification::notifyBarangayAdmins((int) $senior->barangay_id, 'record_account_created',
                    'OSCA ID card to verify', $notice, route('barangay.seniors', ['status' => 'Pending']));
            }
            \App\Models\Notification::notifyAdminsForRole('encoder', 'record_account_created',
                'OSCA ID card to verify', $notice, null);
        } elseif ($senior->barangay_id) {
            \App\Models\Notification::notifyBarangayAdmins(
                (int) $senior->barangay_id,
                'new_registration',
                $isTransfer ? 'New transfer registration' : 'Bagong Senior Registration',
                $isTransfer
                    ? "{$senior->last_name}, {$senior->first_name} transferred from {$senior->transferred_from} and applies as a new member. Schedule the interview."
                    : "{$senior->last_name}, {$senior->first_name} ay bagong nag-apply bilang senior citizen. I-schedule ang interview sa barangay.",
                $notificationLink
            );
        } else {
            \App\Models\Notification::notifyAdminsForRole(
                'head_admin',
                'new_registration',
                'Senior Registration without Barangay',
                "{$senior->last_name}, {$senior->first_name} ay nag-apply ngunit walang barangay na naka-assign.",
                $notificationLink
            );
        }

        return $senior;
    }

    protected function normalizeSeniorEmail(Request $request): string
    {
        $email = strtolower(trim((string) $request->input('email', '')));
        $request->merge(['email' => $email]);

        return $email;
    }

    protected function ensureSeniorEmailIsAvailable(?string $email): void
    {
        if (!$email || !Senior::query()->whereRaw('LOWER(TRIM(email)) = ?', [$email])->exists()) {
            return;
        }

        throw \Illuminate\Validation\ValidationException::withMessages([
            'email' => 'This email address is already registered. Please use another email address.',
        ]);
    }
}
