<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Senior;
use App\Services\RequirementDocuments;
use App\Services\SeniorFiles;
use App\Services\SeniorPassword;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * "May record na ako sa OSCA": the senior types the OSCA ID and birthday.
 * - Found: the record is shown, the senior corrects what is wrong and creates the account. Active right away.
 * - Not in the list: the full registration form, keeping the OSCA ID. Active right away.
 * No admin approval: the Barangay and the Encoder are only told what happened.
 */
class SeniorRecordClaimController extends Controller
{
    /** How long the found record stays open for the review step. */
    private const MINUTES = 30;

    /** Fields the senior may correct on the review step, with their labels for the admin notice. */
    private const EDITABLE = [
        'last_name' => 'Last name',
        'first_name' => 'First name',
        'middle_name' => 'Middle name',
        'gender' => 'Sex',
        'civil_status' => 'Civil status',
        'barangay_id' => 'Barangay',
        'sitio_zone_id' => 'Sitio / Zone',
        'address_line' => 'Street / Purok',
        'phone' => 'Phone',
        'email' => 'Email',
    ];

    public function show()
    {
        return view('senior.register_record');
    }

    public function find(Request $request)
    {
        $request->merge(['osca_id_no' => preg_replace('/\s+/', '', (string) $request->input('osca_id_no'))]);
        $data = $request->validate([
            'osca_id_no' => ['required', 'string', 'max:30', 'regex:/^[0-9]+$/'],
            'birthdate' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], [
            'osca_id_no.required' => 'Ilagay ang iyong OSCA ID number.',
            'osca_id_no.regex' => 'Numero lang ang OSCA ID (walang letra o simbolo).',
            'birthdate.required' => 'Ilagay ang iyong petsa ng kapanganakan.',
        ]);

        $normalized = self::normalizeId($data['osca_id_no']);
        $senior = $normalized === '' ? null : Senior::query()
            ->where(fn ($q) => $q->where('osca_id_normalized', $normalized)->orWhere('osca_id_no', trim($data['osca_id_no'])))
            ->first();

        // Not in the OSCA list yet: register with the full form, keeping this OSCA ID.
        if (!$senior) {
            session(['record_claim_new_osca_id' => trim($data['osca_id_no'])]);

            return redirect()->to(route('senior.register', ['type' => 'existing'], false));
        }

        if (!$senior->birthdate || Carbon::parse($senior->birthdate)->toDateString() !== $data['birthdate']) {
            return back()->withInput()->withErrors(['birthdate' => 'Hindi tugma ang OSCA ID at ang petsa ng kapanganakan sa record. Pakisuri, o pindutin ang "Need help?" sa ibaba.']);
        }
        if (!$senior->active || (int) $senior->getRawOriginal('is_deceased') === 1) {
            return back()->withInput()->withErrors(['osca_id_no' => 'Hindi na aktibo ang record na ito. Pindutin ang "Need help?" kung sa tingin mo ay mali ito.']);
        }
        if (!self::claimable($senior)) {
            return back()->withInput()->with('has_account', true)
                ->withErrors(['osca_id_no' => 'May account na ang OSCA ID na ito. Mag-sign in na lang.']);
        }

        session(['record_claim' => ['senior_id' => $senior->id, 'expires' => now()->addMinutes(self::MINUTES)->timestamp]]);

        return redirect()->to(route('senior.register.record.review', [], false));
    }

    public function review()
    {
        $senior = $this->claimedSenior();
        if (!$senior) {
            return redirect()->to(route('senior.register.record', [], false))
                ->withErrors(['osca_id_no' => 'Natapos na ang oras. Ilagay ulit ang OSCA ID at petsa ng kapanganakan.']);
        }

        $barangays = DB::table('barangays')->orderBy('name')->get(['id', 'name']);
        $sitios = DB::table('sitio_zones')->orderBy('name')->get(['id', 'name', 'barangay_id']);

        return view('senior.register_record_review', compact('senior', 'barangays', 'sitios'));
    }

    public function save(Request $request)
    {
        $senior = $this->claimedSenior();
        if (!$senior) {
            return redirect()->to(route('senior.register.record', [], false))
                ->withErrors(['osca_id_no' => 'Natapos na ang oras. Ilagay ulit ang OSCA ID at petsa ng kapanganakan.']);
        }

        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'last_name' => ['required', 'string', 'max:255'],
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'string', 'max:20'],
            'civil_status' => ['nullable', 'string', 'max:50'],
            'barangay_id' => ['required', 'exists:barangays,id'],
            'sitio_zone_id' => ['nullable', 'integer', Rule::exists('sitio_zones', 'id')->where(fn ($q) => $q->where('barangay_id', $request->input('barangay_id')))],
            'address_line' => ['nullable', 'string', 'max:255'],
            // Email is optional (most seniors have none); then the phone is needed for codes and password resets.
            'phone' => ['required_without:email', 'nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('seniors', 'email')->ignore($senior->id)],
            'username' => ['required', 'string', 'min:4', 'max:80', Rule::unique('seniors', 'username')->ignore($senior->id)],
            'password' => SeniorPassword::rules(),
            'info_certified' => ['accepted'],
            'privacy_consent' => ['accepted'],
            'id_photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:3072'],
        ] + RequirementDocuments::validIdRules($request, true), SeniorPassword::messages() + RequirementDocuments::validIdMessages() + [
            'id_photo.required' => 'Kumuha o mag-upload ng 1x1 picture o selfie.',
            'phone.required_without' => 'Ilagay ang numero ng telepono (o email) para sa code at pag-reset ng password.',
            'email.unique' => 'Ginagamit na ng ibang account ang email na ito.',
            'username.unique' => 'May gumagamit na ng username na ito. Pumili ng iba.',
            'info_certified.accepted' => 'Pakikumpirma na tama ang impormasyon.',
            'privacy_consent.accepted' => 'Kailangan ang pahintulot sa Data Privacy.',
        ]);

        // The name may only be corrected (a typo), not replaced: the ID check compares the ID with the
        // name on this form, so a new name would let someone else's ID open this senior's record.
        self::assertNameIsOnlyCorrected($senior, $data);
        // The valid ID is photographed with the camera and has to pass the check.
        \App\Services\SeniorIdentityVerification::assertIdChecked($request, true);
        // One ID number, one senior; an expired ID is refused.
        RequirementDocuments::assertValidIdNumbers($request, $senior->id);
        // The mobile number (or email) given here is confirmed with a code.
        $contactCode = RegistrationContactController::check($request, $data['phone'] ?? null, $data['email']);

        $changes = [];
        DB::transaction(function () use ($senior, $data, $request, &$changes) {
            $fresh = Senior::query()->whereKey($senior->id)->lockForUpdate()->first();
            if (!$fresh || !self::claimable($fresh)) {
                throw ValidationException::withMessages(['username' => 'May account na ang record na ito. Mag-sign in na lang.']);
            }

            foreach (self::EDITABLE as $field => $label) {
                if (!array_key_exists($field, $data) || !Schema::hasColumn('seniors', $field)) {
                    continue;
                }
                $new = is_string($data[$field]) ? trim($data[$field]) : $data[$field];
                $new = $new === '' ? null : $new;
                $old = $fresh->{$field};
                if ((string) self::canonical($field, $old) !== (string) $new) {
                    $changes[$label] = [self::describe($field, $old), self::describe($field, $new)];
                    $fresh->{$field} = $new;
                }
            }

            $fresh->username = trim($data['username']);
            $fresh->password = Hash::make($data['password']);
            $fresh->account_claim_status = 'active';
            $fresh->info_certified = true;
            if (Schema::hasColumn('seniors', 'certified_at')) {
                $fresh->certified_at = now()->toDateString();
            }
            if (Schema::hasColumn('seniors', 'privacy_consent_at')) {
                $fresh->privacy_consent_at = now();
            }
            // Results of the automatic ID / selfie check on this page, shown to the admins with the record.
            if (Schema::hasColumn('seniors', 'id_ocr_status')) {
                foreach (app(\App\Services\SeniorIdentityVerification::class)->registrationAttributes($request) as $column => $value) {
                    $fresh->{$column} = $value;
                }
            }
            $fresh->save();

            // An older request for this record waiting for the Barangay is no longer needed.
            if (Schema::hasTable('senior_account_claims')) {
                DB::table('senior_account_claims')->where('senior_id', $fresh->id)
                    ->whereIn('status', ['pending', 'needs_review', 'no_match', 'follow_up'])
                    ->update(['status' => 'reviewed', 'updated_at' => now()]);
            }
        });

        if ($contactCode) {
            \App\Services\Otp::consume($contactCode);
        }
        $senior->refresh();
        // Into My Documents (no duplicates), so the senior does not upload them again when applying.
        foreach (['id_photo' => 'ID Photo'] + RequirementDocuments::validIdUploads($request) as $field => $docType) {
            $file = $request->file($field);
            if ($file) {
                $path = SeniorFiles::store($file, $field === 'id_photo' ? 'documents/photos' : 'documents/valid_ids');
                $number = RequirementDocuments::validIdNumberOf($request, $field);
                if (!RequirementDocuments::addToLibrary($senior->id, $docType, $path, $file, null, $number['id_number'] ?? null, $number['id_expiry'] ?? null)) {
                    \Illuminate\Support\Facades\Storage::disk(SeniorFiles::DISK)->delete($path);
                }
            }
        }
        RequirementDocuments::recordOscaIdIssued($request, (int) $senior->id);
        $this->tellAdmins($senior, $changes);
        session()->forget('record_claim');

        return redirect()->to(route('senior.login.form', [], false))->with('status',
            'Handa na ang iyong account. Mag-sign in gamit ang username at password na ginawa mo.');
    }

    /**
     * First and last name: the same, or a small correction (up to 2 letters, spaces and case ignored).
     * A bigger change is done at the Barangay or OSCA office.
     */
    public static function assertNameIsOnlyCorrected(Senior $senior, array $data): void
    {
        $names = app(\App\Services\SeniorIdentityDuplicateChecker::class);
        $errors = [];
        foreach (['first_name' => 'pangalan', 'last_name' => 'apelyido'] as $field => $label) {
            $old = $names->joined($senior->{$field});
            $new = $names->joined($data[$field] ?? '');
            if ($old !== '' && $old !== $new && levenshtein($old, $new) > 2) {
                $errors[$field] = "Maliit na pagtatama lang ng {$label} ang puwede rito. Para palitan ang {$label}, pumunta sa inyong Barangay o sa OSCA office dala ang valid ID.";
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** A record can get an online account once: no username yet, or still waiting for the old Barangay activation. */
    public static function claimable(Senior $senior): bool
    {
        return in_array($senior->account_claim_status, ['unclaimed', 'pending'], true)
            || ($senior->username === null && $senior->password === null);
    }

    public static function normalizeId(?string $value): string
    {
        return Str::upper(preg_replace('/[^a-z0-9]/i', '', (string) $value));
    }

    private function claimedSenior(): ?Senior
    {
        $claim = session('record_claim');
        if (!is_array($claim) || ($claim['expires'] ?? 0) < now()->timestamp) {
            return null;
        }
        $senior = Senior::query()->find($claim['senior_id'] ?? 0);

        return $senior && $senior->active && self::claimable($senior) ? $senior : null;
    }

    /** Older records spell some values in Tagalog; the form uses the English value. */
    private static function canonical(string $field, $value)
    {
        $map = [
            'gender' => ['Lalaki' => 'Male', 'Babae' => 'Female'],
            'civil_status' => ['Single / Walang Asawa' => 'Single', 'Married / May Asawa' => 'Married', 'Widowed / Balo' => 'Widowed',
                'Separated / Hiwalay' => 'Separated', 'May asawa' => 'Married', 'Balo' => 'Widowed', 'Binata' => 'Single', 'Dalaga' => 'Single'],
        ];
        $value = $value === '' ? null : $value;

        return $map[$field][$value] ?? $value;
    }

    private static function describe(string $field, $value): string
    {
        if ($value === null || $value === '') {
            return '(blank)';
        }
        if ($field === 'barangay_id') {
            return (string) (DB::table('barangays')->where('id', $value)->value('name') ?? $value);
        }
        if ($field === 'sitio_zone_id') {
            return (string) (DB::table('sitio_zones')->where('id', $value)->value('name') ?? $value);
        }

        return (string) $value;
    }

    /** No approval needed: the Barangay (old and new, if it changed) and the Encoder are told. */
    private function tellAdmins(Senior $senior, array $changes): void
    {
        $name = trim($senior->last_name . ', ' . $senior->first_name);
        $title = 'New record uploaded: online account created';
        $message = "{$name} (OSCA ID {$senior->osca_id_no}) created an online account from the OSCA record.";
        $message .= $changes
            ? ' Corrected by the senior: ' . collect($changes)->map(fn ($pair, $label) => "{$label}: {$pair[0]} → {$pair[1]}")->implode('; ') . '.'
            : ' No details were changed.';

        $barangays = array_filter([(int) $senior->barangay_id]);
        if (isset($changes['Barangay'])) {
            $oldId = DB::table('barangays')->where('name', $changes['Barangay'][0])->value('id');
            if ($oldId) {
                $barangays[] = (int) $oldId;
            }
        }
        foreach (array_unique($barangays) as $barangayId) {
            Notification::notifyBarangayAdmins($barangayId, 'record_account_created', $title, $message,
                route('barangay.seniors'));
        }
        Notification::notifyAdminsForRole('encoder', 'record_account_created', $title, $message,
            \Illuminate\Support\Facades\Route::has('admin.encoder.senior_management.show') ? route('admin.encoder.senior_management.show', $senior->id) : null);
    }
}
