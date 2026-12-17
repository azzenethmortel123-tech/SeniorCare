<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Senior;
use App\Services\AccountVerifications;
use App\Http\Controllers\Concerns\RegistersSeniors;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Mail\SeniorClaimVerificationCodeMail;
use Illuminate\Support\Facades\Mail;

class SeniorAccountClaimController extends Controller
{
    private const NOT_IN_SYSTEM_MESSAGE = 'Wala pa sa system ang OSCA ID na ito. Kung galing ka sa ibang bayan, bumalik at piliin ang Transfer. Kung hindi, pumunta muna sa OSCA office o sa iyong Barangay para maitala ang iyong record.';

    use RegistersSeniors;

    /** Registration starts with a choice: new OSCA member, transfer, or a record already in OSCA. */
    public const REGISTRATION_TYPES = ['new', 'transfer', 'existing'];

    public function create(Request $request)
    {
        $registrationType = $request->query('type');
        // Coming back from a failed submit or a sent verification code keeps the same form.
        if (!in_array($registrationType, self::REGISTRATION_TYPES, true)) {
            $registrationType = old('registration_type')
                ?: (session('claim_otp_sent') || old('has_osca_id') === '1' ? 'existing' : null);
        }
        if (!in_array($registrationType, self::REGISTRATION_TYPES, true)) {
            return view('senior.register_choice');
        }
        // OSCA ID searched on "May record na ako" but not in the OSCA list: the full form, keeping the ID.
        // It stays in the "May record na sa OSCA" category; the form itself works like the new-member form.
        $carriedOscaId = $registrationType === 'existing' ? session('record_claim_new_osca_id') : null;
        if ($carriedOscaId) {
            $registrationType = 'new';
        } elseif ($registrationType === 'existing' && !session('claim_otp_sent')) {
            // A record already in OSCA starts with the search: OSCA ID + birthday.
            return redirect()->to(route('senior.register.record', [], false));
        }
        $barangays = DB::table('barangays')->orderBy('name')->get(['id', 'name']);
        return view('senior.register', compact('barangays', 'registrationType', 'carriedOscaId'));
    }

    public function store(Request $request)
    {
        if ($request->input('has_osca_id') === '0' || $request->input('registration_type') === 'transfer') {
            // Came from "May record na ako sa OSCA" with an OSCA ID that is not in the list yet.
            $carriedOscaId = $request->input('registration_type') === 'new' && $request->boolean('record_member')
                && session('record_claim_new_osca_id')
                ? $this->oscaIdFromCard($request)
                : null;
            // The mobile number (or email) on the form is confirmed with a code first.
            $contactCode = RegistrationContactController::check($request, $request->input('phone'), $request->input('email'));
            $this->validateAndRegisterSenior($request, 'senior', null, null, $carriedOscaId ? ['osca_id_no' => $carriedOscaId] : []);
            if ($contactCode) {
                \App\Services\Otp::consume($contactCode);
            }

            if ($carriedOscaId) {
                session()->forget('record_claim_new_osca_id');

                return redirect()->to(route('senior.login.form', [], false))->with('status',
                    'Natanggap na ang iyong account. Ibe-verify muna ng iyong Barangay ang OSCA ID card mo bago ito maaprubahan. Puwede ka nang mag-sign in para makita ang status.');
            }

            return redirect()->to(route('senior.login.form', [], false))->with(
                'status',
                'Natanggap na ang iyong registration. Iinterbyuhin at ibe-verify ito ng iyong Barangay bago aprubahan.'
            );
        }

        if ($request->input('otp_action') === 'send') {
            return $this->requestClaimOtp($request);
        }

        $email = $this->normalizeSeniorEmail($request);
        $data = $request->validate([
            'has_osca_id' => ['required', Rule::in(['1'])],
            'osca_id_no' => ['required', 'string', 'max:80'],
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'birthdate' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'address_line' => ['required', 'string', 'max:255'],
            'barangay_id' => ['required', 'exists:barangays,id'],
            'sitio_zone_id' => [
                'nullable',
                'integer',
                Rule::exists('sitio_zones', 'id')->where(fn ($query) => $query->where('barangay_id', $request->input('barangay_id'))),
            ],
            'email' => ['nullable', 'email', 'max:255'],
            'username' => ['required', 'string', 'min:4', 'max:80', Rule::unique('seniors', 'username')],
            'password' => \App\Services\SeniorPassword::rules(),
            'info_certified' => ['required', 'accepted'],
            'claim_otp' => ['required', 'regex:/^\d{6}$/'],
            'id_photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:3072'],
        ] + \App\Services\RequirementDocuments::validIdRules($request, true)
            + (Schema::hasColumn('seniors', 'privacy_consent_at') ? ['privacy_consent' => ['required', 'accepted']] : []), \App\Services\SeniorPassword::messages() + \App\Services\RequirementDocuments::validIdMessages() + [
            'privacy_consent.accepted' => 'Kailangan ang pahintulot sa Data Privacy para maiproseso ang registration.',
            'privacy_consent.required' => 'Kailangan ang pahintulot sa Data Privacy para maiproseso ang registration.',
        ]);

        \App\Services\SeniorIdentityVerification::assertIdChecked($request, true);
        $this->ensureSeniorEmailIsAvailable($data['email'] ?? null);

        if (Carbon::parse($data['birthdate'])->age < 60) {
            throw ValidationException::withMessages([
                'birthdate' => 'Account registration is available only to people aged 60 or older.',
            ]);
        }

        $identity = [
            'has_osca_id' => true,
            'osca_id_no' => trim((string) $data['osca_id_no']),
            'first_name' => trim($data['first_name']),
            'middle_name' => trim((string) ($data['middle_name'] ?? '')),
            'last_name' => trim($data['last_name']),
            'birthdate' => $data['birthdate'],
            'address_line' => trim($data['address_line']),
            'barangay_id' => (int) $data['barangay_id'],
            'sitio_zone_id' => !empty($data['sitio_zone_id']) ? (int) $data['sitio_zone_id'] : null,
            'email' => strtolower(trim((string) ($data['email'] ?? ''))),
        ];

        $fingerprint = $this->claimFingerprint($identity);
        $payload = Crypt::encryptString(json_encode($identity, JSON_THROW_ON_ERROR));
        $candidates = $this->eligibleCandidates($identity);
        $exactMatches = $candidates->filter(fn ($senior) => $this->matchesIdentity($senior, $identity))->values();
        if ($exactMatches->count() === 1) {
            \App\Services\RequirementDocuments::assertValidIdNumbers($request, (int) $exactMatches->first()->id);
        }
        if (!$this->completeOtpClaim($data, $identity, $fingerprint, $payload, $exactMatches)) {
            throw ValidationException::withMessages([
                'claim_otp' => 'Hindi wasto o expired ang verification code. Humingi ng bagong code o makipag-ugnayan sa OSCA Bansud para sa manual verification.',
            ]);
        }
        $this->storeClaimIdentityDocuments($exactMatches->first(), $request);

        return redirect()->to(route('senior.login.form', [], false))->with(
            'status',
            'Naipadala na ang account request para sa OSCA review. Mananatiling hindi aktibo ang account hanggang maaprubahan.'
        );
    }

    public function verifyReference(Request $request)
    {
        return $this->requestClaimOtp($request);
    }

    /**
     * Early duplicate check while filling in Personal Information (the same check runs again at submit).
     * Only says whether a match exists; it never shows the other person's details.
     */
    public function checkIdentity(Request $request)
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'birthdate' => ['nullable', 'date'],
            'for' => ['nullable', 'in:senior,staff'],
        ]);

        $match = app(\App\Services\SeniorIdentityDuplicateChecker::class)->check(
            $data['first_name'],
            $data['middle_name'] ?? null,
            $data['last_name'],
            $data['birthdate'] ?? null
        );
        $forSenior = ($data['for'] ?? 'senior') !== 'staff';
        $level = $match['level'] ?? null;

        return response()->json([
            'level' => $level,
            'message' => match ($level) {
                \App\Services\SeniorIdentityDuplicateChecker::DUPLICATE => \App\Services\SeniorIdentityDuplicateChecker::duplicateMessage($forSenior),
                \App\Services\SeniorIdentityDuplicateChecker::POSSIBLE => \App\Services\SeniorIdentityDuplicateChecker::possibleMessage($forSenior),
                default => null,
            },
        ]);
    }

    public function checkOscaId(Request $request)
    {
        $data = $request->validate([
            'osca_id_no' => ['required', 'string', 'max:80'],
        ]);

        $normalizedId = $this->normalizeId($data['osca_id_no']);
        if ($normalizedId === '') {
            return response()->json([
                'exists' => false,
                'account_exists' => false,
                'message' => 'User does not exist.',
            ]);
        }

        $senior = DB::table('seniors')
            ->where(function ($query) use ($normalizedId, $data) {
                $query->where('osca_id_normalized', $normalizedId)
                    ->orWhere('osca_id_no', trim($data['osca_id_no']));
            })
            ->first(['id', 'username', 'password']);
        $exists = $senior !== null;
        $accountExists = $exists && $senior->username !== null && $senior->password !== null;
        $manualReview = $this->manualReviewEnabled();

        return response()->json([
            'exists' => $exists,
            'account_exists' => $accountExists,
            'manual_review_available' => !$exists && $manualReview,
            'message' => !$exists
                ? ($manualReview
                    ? 'Hindi makita ang OSCA ID sa kasalukuyang na-import na records. Maaari kang magpatuloy para mag-request ng manual verification sa iyong Barangay; walang bagong record o account na gagawin.'
                    : self::NOT_IN_SYSTEM_MESSAGE)
                : ($accountExists
                    ? 'Account already exist, proceed to login?'
                    : 'OSCA ID found. Continue to verify your identity.'),
        ]);
    }

    private function requestClaimOtp(Request $request)
    {
        $data = $request->validate([
            'has_osca_id' => ['required', Rule::in(['1'])],
            'osca_id_no' => ['required', 'string', 'max:80'],
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'birthdate' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'address_line' => ['required', 'string', 'max:255'],
            'barangay_id' => ['required', 'exists:barangays,id'],
            'sitio_zone_id' => [
                'nullable',
                'integer',
                Rule::exists('sitio_zones', 'id')->where(fn ($query) => $query->where('barangay_id', $request->input('barangay_id'))),
            ],
            'manual_review_only' => ['sometimes', 'boolean'],
        ]);

        if (Carbon::parse($data['birthdate'])->age < 60) {
            throw ValidationException::withMessages([
                'birthdate' => 'Account registration is available only to people aged 60 or older.',
            ]);
        }

        $identity = [
            'has_osca_id' => true,
            'osca_id_no' => trim($data['osca_id_no']),
            'first_name' => trim($data['first_name']),
            'middle_name' => trim((string) ($data['middle_name'] ?? '')),
            'last_name' => trim($data['last_name']),
            'birthdate' => $data['birthdate'],
            'address_line' => trim($data['address_line']),
            'barangay_id' => (int) $data['barangay_id'],
            'sitio_zone_id' => !empty($data['sitio_zone_id']) ? (int) $data['sitio_zone_id'] : null,
            'email' => '',
        ];
        $fingerprint = $this->claimFingerprint($identity);
        $payload = Crypt::encryptString(json_encode($identity, JSON_THROW_ON_ERROR));
        $candidates = $this->eligibleCandidates($identity);
        $exactMatches = $candidates->filter(fn ($senior) => $this->matchesIdentity($senior, $identity))->values();
        $emailAvailable = $this->otpEmailAvailable();
        if (!$emailAvailable) {
            Log::notice('OSCA account claim OTP unavailable: SMTP email is not configured.');
        }
        $otpRequestStatus = $emailAvailable
            ? 'Kung may tumutugmang record na may rehistradong email, ipinadala roon ang verification code. Kung walang code na matanggap, makipag-ugnayan sa OSCA Bansud para sa manual verification. Walang account na nagawa sa hakbang na ito.'
            : 'Hindi available ang email verification sa ngayon. Walang account na nagawa; makipag-ugnayan sa OSCA Bansud para sa manual verification.';
        $matchedSenior = $exactMatches->count() === 1
            ? Senior::query()->find($exactMatches->first()->id)
            : null;

        if ($request->boolean('manual_review_only')) {
            if (!$this->manualReviewEnabled()) {
                return response()->json([
                    'message' => self::NOT_IN_SYSTEM_MESSAGE,
                    'otp_enabled' => false,
                    'manual_review_required' => false,
                ], 422);
            }

            $email = $this->normalizeSeniorEmail($request);
            $account = $request->validate([
                'username' => ['required', 'string', 'min:4', 'max:80', Rule::unique('seniors', 'username')],
                'password' => \App\Services\SeniorPassword::rules(),
                'email' => ['required', 'email', 'max:255'],
                'phone' => ['nullable', 'string', 'max:30'],
            ], \App\Services\SeniorPassword::messages() + [
                'email.required' => 'Kailangan ang email para maabisuhan ka ng Barangay sa resulta.',
            ]);
            $this->ensureSeniorEmailIsAvailable($email ?: null);

            $this->queueManualReview($identity, $fingerprint, $payload, $candidates, [
                'username' => trim($account['username']),
                'password_hash' => Hash::make($account['password']),
                'email' => $email,
                'phone' => trim((string) ($account['phone'] ?? '')),
            ]);
            $this->emailRequester($identity['first_name'], $email, 'Natanggap ang iyong account request',
                'Natanggap ng OSCA SeniorCare ang iyong account request (OSCA ID ' . $identity['osca_id_no'] . '). Itutugma ito ng iyong Barangay sa iyong OSCA record. Makakatanggap ka ulit ng email kapag tapos na; doon pa lang magagamit ang username at password na ginawa mo.');

            return response()->json([
                'message' => 'Naipadala sa inyong Barangay para i-verify. Aabisuhan ka kapag tapos na; doon pa lang magagamit ang account.',
                'otp_enabled' => false,
                'manual_review_required' => true,
            ]);
        }

        if (!$emailAvailable || !$this->isClaimableWithOtp($matchedSenior)) {
            $this->queueManualReview($identity, $fingerprint, $payload, $candidates);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $otpRequestStatus,
                    'otp_enabled' => false,
                    'manual_review_required' => $this->manualReviewEnabled(),
                ]);
            }

            return redirect()->to(route('senior.register', [], false))->withInput(
                $request->except(['_token', 'otp_action', 'password', 'password_confirmation', 'claim_otp', 'id_photo', 'valid_id_document'])
            )->with('status', $otpRequestStatus);
        }

        $sessionHash = $this->registrationSessionHash();
        $limiterKey = 'senior-claim-otp:' . $sessionHash;
        if (RateLimiter::tooManyAttempts($limiterKey, 3)) {
            throw ValidationException::withMessages([
                'claim_otp' => 'Naabot na ang limit sa paghingi ng verification code. Subukan muli mamaya o makipag-ugnayan sa OSCA Bansud.',
            ]);
        }
        RateLimiter::hit($limiterKey, 1800);

        $code = (string) random_int(100000, 999999);
        if (!$this->sendClaimOtpEmail($matchedSenior, $code)) {
            $this->queueManualReview($identity, $fingerprint, $payload, $candidates);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $otpRequestStatus,
                    'otp_enabled' => false,
                    'manual_review_required' => $this->manualReviewEnabled(),
                ]);
            }

            return redirect()->to(route('senior.register', [], false))->with(
                'status',
                $otpRequestStatus
            );
        }

        DB::table('senior_account_otp_challenges')
            ->where('session_hash', $sessionHash)
            ->where('request_fingerprint', $fingerprint)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now(), 'updated_at' => now()]);

        DB::table('senior_account_otp_challenges')->insert([
            'senior_id' => $matchedSenior->id,
            'session_hash' => $sessionHash,
            'request_fingerprint' => $fingerprint,
            'otp_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
            'consumed_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $otpRequestStatus,
                'otp_enabled' => true,
                'manual_review_required' => false,
            ]);
        }

        return redirect()->to(route('senior.register', [], false))->withInput(
            $request->except(['_token', 'otp_action', 'password', 'password_confirmation', 'claim_otp', 'id_photo', 'valid_id_document'])
        )->with('status', $otpRequestStatus)->with('claim_otp_sent', true);
    }

    /** Head Admin and Encoder: view only. The Barangay of the senior makes the decision. */
    public function index(Request $request)
    {
        abort_unless($this->manualReviewEnabled(), 404);
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_merge(AccountVerifications::OPEN, AccountVerifications::DONE))],
            'barangay_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $barangays = DB::table('barangays')->orderBy('name')->get(['id', 'name']);
        $statuses = !empty($filters['status']) ? [$filters['status']] : AccountVerifications::OPEN;
        $claims = AccountVerifications::claims($statuses, !empty($filters['barangay_id']) ? (int) $filters['barangay_id'] : null);

        $search = mb_strtolower(trim($filters['search'] ?? ''));
        if ($search !== '') {
            $claims = $claims->filter(fn ($claim) => str_contains(mb_strtolower(implode(' ', [
                $claim->id,
                $claim->identity['first_name'],
                $claim->identity['middle_name'],
                $claim->identity['last_name'],
                $claim->identity['osca_id_no'],
                $claim->identity['birthdate'],
                $claim->identity['email'],
                $claim->identity['phone'],
                $claim->identity['address_line'],
            ])), $search))->values();
        }

        $page = LengthAwarePaginator::resolveCurrentPage();
        $claims = new LengthAwarePaginator(
            $claims->forPage($page, 20)->values(),
            $claims->count(),
            20,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
        $this->attachCandidates($claims);

        return view('admin.encoder.senior_management.account_claims', compact('claims', 'barangays', 'filters'));
    }

    /** Barangay Admin: requests of seniors in this barangay, with the records they may belong to. */
    public function barangayIndex(Request $request)
    {
        abort_unless($this->manualReviewEnabled(), 404);
        [$barangayId, $barangayName] = $this->reviewerBarangay();

        $claims = AccountVerifications::claims(AccountVerifications::OPEN, $barangayId);
        $this->attachCandidates($claims, $barangayId);
        $history = AccountVerifications::claims(AccountVerifications::DONE, $barangayId)
            ->filter(fn ($claim) => $claim->reviewed_at && Carbon::parse($claim->reviewed_at)->gte(now()->subDays(60)))
            ->take(30)
            ->values();
        $focus = (int) $request->query('claim');

        return view('barangay.account_verifications', compact('claims', 'history', 'barangayName', 'focus'));
    }

    public function barangayReview(Request $request, int $claimId)
    {
        abort_unless($this->manualReviewEnabled(), 404);
        [$barangayId] = $this->reviewerBarangay();
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'link', 'reject', 'follow_up'])],
            'senior_id' => ['nullable', 'integer', 'required_if:decision,link'],
            'review_notes' => ['nullable', 'string', 'max:1000', 'required_if:decision,reject', 'required_if:decision,follow_up'],
        ], [
            'senior_id.required_if' => 'Choose the record this request belongs to.',
            'review_notes.required_if' => 'Write a short reason; the senior will be told.',
        ]);

        $result = DB::transaction(function () use ($data, $claimId, $barangayId) {
            $claim = DB::table('senior_account_claims')->where('id', $claimId)->lockForUpdate()->first();
            abort_if(!$claim, 404);
            $identity = AccountVerifications::identity($claim);
            abort_unless((int) $identity['barangay_id'] === $barangayId, 403);
            abort_unless(in_array($claim->status, AccountVerifications::OPEN, true), 422, 'This request was already decided.');

            $seniorId = $claim->senior_id;
            $outcome = $data['decision'];
            if ($data['decision'] === 'approve') {
                abort_unless($claim->status === 'pending' && $claim->senior_id, 422);
                $senior = Senior::query()->whereKey($claim->senior_id)->lockForUpdate()->first();
                abort_unless($this->isEligibleRecord($senior) && (int) $senior->barangay_id === $barangayId, 422, 'Senior record is no longer eligible for account activation.');
                abort_unless($senior->account_claim_status === 'pending', 422);

                $senior->account_claim_status = 'active';
                $senior->save();
                $status = 'approved';
            } elseif ($data['decision'] === 'link') {
                abort_if($claim->status === 'pending', 422);
                $senior = Senior::query()->whereKey($data['senior_id'])->lockForUpdate()->first();
                if (!$this->isEligibleRecord($senior) || (int) $senior->barangay_id !== $barangayId) {
                    throw ValidationException::withMessages(['senior_id' => 'Choose an approved, active record of your barangay.']);
                }
                if (!empty($senior->username) || in_array($senior->account_claim_status, ['active', 'pending'], true)) {
                    throw ValidationException::withMessages(['senior_id' => 'This record already has an online account.']);
                }

                $email = strtolower(trim((string) $identity['email']));
                if (trim((string) $senior->email) === '' && $email !== ''
                    && !Senior::query()->whereKeyNot($senior->id)->whereRaw('LOWER(TRIM(email)) = ?', [$email])->exists()) {
                    $senior->email = $email;
                }
                if (trim((string) $senior->phone) === '' && trim((string) $identity['phone']) !== '') {
                    $senior->phone = trim((string) $identity['phone']);
                }

                // The account the senior set up in the request opens right away.
                if ($identity['username'] !== '' && $identity['password_hash'] !== '') {
                    if (Senior::query()->whereKeyNot($senior->id)->where('username', $identity['username'])->exists()) {
                        throw ValidationException::withMessages(['senior_id' => 'The username in this request is already taken. Ask the senior to send a new request.']);
                    }
                    $senior->username = $identity['username'];
                    $senior->password = $identity['password_hash'];
                    $senior->account_claim_status = 'active';
                    $senior->info_certified = true;
                    if (Schema::hasColumn('seniors', 'privacy_consent_at')) {
                        $senior->privacy_consent_at = now();
                    }
                } else {
                    $outcome = 'link_only';
                }
                $senior->save();
                $seniorId = $senior->id;
                $status = 'approved';
            } elseif ($data['decision'] === 'reject') {
                if ($claim->status === 'pending' && $claim->senior_id) {
                    $senior = Senior::query()->whereKey($claim->senior_id)->lockForUpdate()->first();
                    if ($senior && $senior->account_claim_status === 'pending') {
                        // Contact details belong to the OSCA record, so they are kept.
                        $senior->username = null;
                        $senior->password = null;
                        $senior->account_claim_status = 'unclaimed';
                        $senior->save();
                    }
                }
                $status = 'rejected';
            } else {
                $status = 'follow_up';
            }

            DB::table('senior_account_claims')->where('id', $claimId)->update([
                'senior_id' => $seniorId,
                'status' => $status,
                'reviewed_by' => session('admin_id'),
                'reviewed_at' => now(),
                'review_notes' => $data['review_notes'] ?? null,
                'updated_at' => now(),
            ]);

            return ['outcome' => $outcome, 'senior_id' => $seniorId, 'identity' => $identity];
        });

        $this->tellSeniorOfDecision($result['outcome'], $result['senior_id'], $result['identity'], $data['review_notes'] ?? null);

        $messages = [
            'approve' => 'Account activated. The senior was told.',
            'link' => 'Linked to the record and the account is now active. The senior was told.',
            'link_only' => 'Linked to the record. The senior was told to register again with the email code.',
            'reject' => 'Request rejected. The senior was told.',
            'follow_up' => 'Marked for follow-up. The senior was told.',
        ];

        return redirect()->route('barangay.account_verifications')->with('success', $messages[$result['outcome']]);
    }

    private function tellSeniorOfDecision(string $outcome, ?int $seniorId, array $identity, ?string $notes): void
    {
        [$title, $message] = match ($outcome) {
            'approve', 'link' => ['Aktibo na ang iyong account', 'Na-verify ng iyong Barangay ang iyong OSCA record. Maaari ka nang mag-log in gamit ang username at password na ginawa mo.'],
            'link_only' => ['Na-verify ang iyong OSCA record', 'Na-verify ng iyong Barangay ang iyong OSCA record. Bumalik sa Register, piliin ang "May OSCA ID na", at ipapadala ang code sa email na ito.'],
            'reject' => ['Hindi naaprubahan ang account request', 'Hindi naaprubahan ng iyong Barangay ang account request. Dahilan: ' . $notes . ' Pumunta sa Barangay o OSCA office kung may tanong.'],
            default => ['Kailangan pa ng detalye', 'May kailangan pang ayusin ang iyong Barangay bago ma-verify ang account: ' . $notes],
        };

        try {
            $recordEmail = '';
            if ($seniorId) {
                // In-app notice plus an email to the address on the record.
                Notification::notifySenior($seniorId, 'account_verification', $title, $message);
                $recordEmail = strtolower(trim((string) DB::table('seniors')->where('id', $seniorId)->value('email')));
            }

            // The email typed in the request, when it is not already the record's.
            $email = strtolower(trim((string) $identity['email']));
            if ($email !== '' && $email !== $recordEmail) {
                $this->emailRequester($identity['first_name'], $email, $title, $message);
            }
        } catch (\Throwable $exception) {
            Log::warning('Account verification notice failed: ' . $exception->getMessage());
        }
    }

    private function emailRequester(string $firstName, ?string $email, string $title, string $message): void
    {
        if (!$email) {
            return;
        }

        try {
            app(\App\Services\SeniorEmailNotificationService::class)->sendToSeniors(
                [(object) ['id' => null, 'first_name' => $firstName, 'email' => $email]],
                $title,
                $message
            );
        } catch (\Throwable $exception) {
            Log::warning('Account request email failed: ' . $exception->getMessage());
        }
    }

    /** Records each request may belong to: the suggested ones and any with the same OSCA ID. */
    private function attachCandidates(iterable $claims, ?int $barangayId = null): void
    {
        $columns = ['id', 'first_name', 'middle_name', 'last_name', 'birthdate', 'barangay_id', 'address_line', 'osca_id_no', 'email', 'status', 'account_claim_status', 'username'];
        foreach ($claims as $claim) {
            $ids = json_decode($claim->candidate_ids ?: '[]', true) ?: [];
            if ($claim->senior_id) {
                $ids[] = $claim->senior_id;
            }
            $normalizedId = $this->normalizeId($claim->identity['osca_id_no']);
            $claim->candidates = DB::table('seniors')
                ->where(function ($query) use ($ids, $normalizedId) {
                    $query->whereIn('id', $ids ?: [0]);
                    if ($normalizedId !== '') {
                        $query->orWhere('osca_id_normalized', $normalizedId);
                    }
                })
                ->when($barangayId, fn ($query) => $query->where('barangay_id', $barangayId))
                ->orderBy('last_name')
                ->limit(10)
                ->get($columns);
        }
    }

    private function reviewerBarangay(): array
    {
        $account = DB::table('barangay_admin_accounts')
            ->where('id', session('admin_id'))
            ->where('role', 'barangay_admin')
            ->where('status', 'Active')
            ->whereNull('archived_at')
            ->first(['barangay_id']);
        abort_if(!$account || !$account->barangay_id, 403, 'This account is not linked to a Barangay.');

        return [(int) $account->barangay_id, DB::table('barangays')->where('id', $account->barangay_id)->value('name') ?: 'Barangay'];
    }

    private function manualReviewEnabled(): bool
    {
        return (bool) config('osca_features.manual_account_verification', true);
    }

    private function claimFingerprint(array $identity): string
    {
        return hash_hmac(
            'sha256',
            implode('|', [
                $this->normalizeId($identity['osca_id_no']),
                $this->normalizeText($identity['first_name']),
                $this->normalizeText($identity['middle_name']),
                $this->normalizeText($identity['last_name']),
                $identity['birthdate'],
                $identity['barangay_id'],
                $identity['sitio_zone_id'],
                $this->normalizeText($identity['address_line']),
            ]),
            (string) config('app.key')
        );
    }

    private function registrationSessionHash(): string
    {
        return hash_hmac('sha256', (string) session()->token(), (string) config('app.key'));
    }

    private function isClaimableWithOtp(?Senior $senior): bool
    {
        return $this->isEligibleRecord($senior)
            && $senior->account_claim_status === 'unclaimed'
            && empty($senior->username)
            && empty($senior->password)
            && filter_var(trim((string) $senior->email), FILTER_VALIDATE_EMAIL) !== false;
    }

    /** Codes are only sent when SMTP is set up; otherwise the mailer just writes to the log. */
    private function otpEmailAvailable(): bool
    {
        return !in_array(config('mail.default'), ['log', null, ''], true);
    }

    /** Sends the code to the email already on the OSCA record, never to one typed in the form. */
    private function sendClaimOtpEmail(Senior $senior, string $code): bool
    {
        // The same code also goes by SMS to the number already on the record, when SMS is on.
        \App\Services\SmsService::toSenior($senior, 'claim_code', ['code' => $code]);

        try {
            Mail::to(trim((string) $senior->email))->send(new SeniorClaimVerificationCodeMail($senior, $code));

            return true;
        } catch (\Throwable $exception) {
            Log::warning('Account claim verification email failed for senior #' . $senior->id . ': ' . $exception->getMessage());

            return false;
        }
    }

    private function queueManualReview(array $identity, string $fingerprint, string $payload, $candidates, ?array $account = null): void
    {
        if (!$this->manualReviewEnabled()) {
            return;
        }

        $candidateIds = $candidates
            ->filter(fn ($senior) => $this->isPotentialMatch($senior, $identity))
            ->pluck('id')
            ->values()
            ->all();
        if ($account) {
            $payload = Crypt::encryptString(json_encode(array_merge($identity, $account), JSON_THROW_ON_ERROR));
        }

        $existing = DB::table('senior_account_claims')->where('request_fingerprint', $fingerprint)
            ->whereIn('status', ['pending', 'approved', 'needs_review', 'no_match', 'follow_up'])
            ->orderByDesc('id')
            ->first();
        if ($existing) {
            // The same request sent again with the account details: keep one request.
            if ($account && in_array($existing->status, ['needs_review', 'no_match', 'follow_up'], true)) {
                DB::table('senior_account_claims')->where('id', $existing->id)->update([
                    'identity_payload' => $payload,
                    'candidate_ids' => json_encode($candidateIds, JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ]);
                $this->notifyBarangayOfRequest($identity, (int) $existing->id);
            }

            return;
        }

        $claimId = DB::table('senior_account_claims')->insertGetId([
            'senior_id' => null,
            'status' => $candidateIds ? 'needs_review' : 'no_match',
            'matching_method' => 'osca_id_review',
            'identity_payload' => $payload,
            'candidate_ids' => json_encode($candidateIds, JSON_THROW_ON_ERROR),
            'request_fingerprint' => $fingerprint,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        if ($account) {
            $this->notifyBarangayOfRequest($identity, (int) $claimId);
        }
    }

    private function notifyBarangayOfRequest(array $identity, int $claimId, bool $emailVerified = false): void
    {
        if (empty($identity['barangay_id']) || !Schema::hasTable('notifications')) {
            return;
        }

        $name = AccountVerifications::fullName($identity);
        Notification::notifyBarangayAdmins(
            (int) $identity['barangay_id'],
            'account_verification',
            $emailVerified ? 'Senior account to activate' : 'Senior account to verify',
            $emailVerified
                ? "{$name} (OSCA ID {$identity['osca_id_no']}) verified the email on the record. Check and activate the account."
                : "{$name} (OSCA ID {$identity['osca_id_no']}) asked for an online account. Match the request to the record of your barangay.",
            Route::has('barangay.account_verifications') ? route('barangay.account_verifications', ['claim' => $claimId]) : null
        );
    }

    private function completeOtpClaim(array $data, array $identity, string $fingerprint, string $payload, $exactMatches): bool
    {
        if ($exactMatches->count() !== 1) {
            return false;
        }

        return DB::transaction(function () use ($data, $identity, $fingerprint, $payload, $exactMatches) {
            $challenge = DB::table('senior_account_otp_challenges')
                ->where('session_hash', $this->registrationSessionHash())
                ->where('request_fingerprint', $fingerprint)
                ->whereNull('consumed_at')
                ->where('expires_at', '>', now())
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (!$challenge) {
                return false;
            }

            if ((int) $challenge->attempts >= 5) {
                DB::table('senior_account_otp_challenges')->where('id', $challenge->id)->update([
                    'consumed_at' => now(),
                    'updated_at' => now(),
                ]);
                return false;
            }

            if (!Hash::check((string) $data['claim_otp'], $challenge->otp_hash)) {
                $attempts = (int) $challenge->attempts + 1;
                DB::table('senior_account_otp_challenges')->where('id', $challenge->id)->update([
                    'attempts' => $attempts,
                    'consumed_at' => $attempts >= 5 ? now() : null,
                    'updated_at' => now(),
                ]);
                return false;
            }

            $senior = Senior::query()->whereKey($challenge->senior_id)->lockForUpdate()->first();
            if ((int) $challenge->senior_id !== (int) $exactMatches->first()->id
                || !$this->isClaimableWithOtp($senior)) {
                DB::table('senior_account_otp_challenges')->where('id', $challenge->id)->update([
                    'consumed_at' => now(),
                    'updated_at' => now(),
                ]);
                return false;
            }

            $existing = DB::table('senior_account_claims')->where('request_fingerprint', $fingerprint)->first();
            if ($existing && in_array($existing->status, ['pending', 'approved'], true)) {
                DB::table('senior_account_otp_challenges')->where('id', $challenge->id)->update([
                    'consumed_at' => now(),
                    'updated_at' => now(),
                ]);
                return false;
            }

            $senior->username = trim($data['username']);
            $senior->password = Hash::make($data['password']);
            // The code went to the record's email; only fill it in when the record had none.
            if (trim((string) $senior->email) === '' && $identity['email'] !== '') {
                $senior->email = $identity['email'];
            }
            $senior->account_claim_status = 'pending';
            $senior->info_certified = true;
            if (Schema::hasColumn('seniors', 'privacy_consent_at')) {
                $senior->privacy_consent_at = now();
            }
            $senior->save();

            $claimId = DB::table('senior_account_claims')->insertGetId([
                'senior_id' => $senior->id,
                'status' => 'pending',
                'matching_method' => 'osca_id_otp',
                'identity_payload' => $payload,
                'candidate_ids' => json_encode([$senior->id], JSON_THROW_ON_ERROR),
                'request_fingerprint' => $fingerprint,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('senior_account_otp_challenges')->where('id', $challenge->id)->update([
                'consumed_at' => now(),
                'updated_at' => now(),
            ]);
            $this->notifyBarangayOfRequest($identity, (int) $claimId, true);

            return true;
        });
    }

    /**
     * An OSCA member not in the list yet: the OSCA ID card (front and back) is the only ID asked, and the
     * OSCA ID number is the one read from the card.
     */
    private function oscaIdFromCard(Request $request): string
    {
        $type = \App\Services\SeniorIdentityVerification::OSCA_ID_TYPE;
        if ($request->input('valid_id_type') !== $type) {
            throw ValidationException::withMessages(['valid_id_type' => 'Kunan ang iyong OSCA ID card (harap at likod).']);
        }
        $request->attributes->set('osca_id_alone', true);

        $number = preg_replace('/\D/', '', (string) $request->input('valid_id_number'));
        if ($number === '' || strlen($number) > 30) {
            throw ValidationException::withMessages(['valid_id_number' => 'Hindi nabasa ang OSCA ID number sa card. Kunan ulit nang malinaw ang harap ng OSCA ID.']);
        }
        $request->merge(['valid_id_number' => $number]);
        if (DB::table('seniors')->where('osca_id_normalized', $number)->orWhere('osca_id_no', $number)->exists()) {
            throw ValidationException::withMessages(['valid_id_number' => "May record na ang OSCA ID {$number}. Bumalik sa \"May record na ako\" at ilagay ang numerong ito kasama ang iyong birthday."]);
        }

        return $number;
    }

    private function storeClaimIdentityDocuments(Senior $senior, Request $request): void
    {
        if (Schema::hasColumn('seniors', 'id_ocr_status')) {
            foreach (app(\App\Services\SeniorIdentityVerification::class)->registrationAttributes($request) as $column => $value) {
                $senior->{$column} = $value;
            }
            $senior->save();
        }

        $senior->documents()->create([
            'doc_type' => 'ID Photo',
            'file_path' => \App\Services\SeniorFiles::store($request->file('id_photo'), 'documents/photos'),
            'uploaded_at' => now(),
        ]);

        $withIdNumber = Schema::hasColumn('senior_documents', 'id_number');
        foreach (\App\Services\RequirementDocuments::validIdUploads($request) as $field => $docType) {
            $senior->documents()->create([
                'doc_type' => $docType,
                'file_path' => \App\Services\SeniorFiles::store($request->file($field), 'documents/valid_ids'),
                'uploaded_at' => now(),
            ] + ($withIdNumber ? \App\Services\RequirementDocuments::validIdNumberOf($request, $field) : []));
        }
        \App\Services\RequirementDocuments::recordOscaIdIssued($request, (int) $senior->id);
    }

    private function eligibleCandidates(array $identity)
    {
        return Senior::query()
            ->where('birthdate', $identity['birthdate'])
            ->where('barangay_id', $identity['barangay_id'])
            ->when($identity['sitio_zone_id'], fn ($query) => $query->where('sitio_zone_id', $identity['sitio_zone_id']))
            ->where('status', 'Approved')
            ->where('active', 1)
            ->where('is_validated', 1)
            ->where('is_deceased', 0)
            ->get([
                'id', 'first_name', 'middle_name', 'last_name', 'birthdate',
                'address_line', 'barangay_id', 'sitio_zone_id', 'osca_id_no', 'has_osca_id',
                'account_claim_status', 'username', 'status', 'active',
                'is_validated', 'is_deceased',
            ]);
    }

    private function isEligibleRecord(?Senior $senior): bool
    {
        return $senior
            && $senior->status === 'Approved'
            && (bool) $senior->active
            && (bool) $senior->is_validated
            && (int) $senior->getRawOriginal('is_deceased') === 0
            && DB::table('barangays')->where('id', $senior->barangay_id)->exists()
            && $senior->barangay_id
            && $senior->birthdate
            && Carbon::parse($senior->birthdate)->age >= 60;
    }

    private function matchesIdentity(Senior $senior, array $identity): bool
    {
        if (!$this->isEligibleRecord($senior)
            || $this->normalizeText($senior->first_name) !== $this->normalizeText($identity['first_name'])
            || $this->normalizeText($senior->last_name) !== $this->normalizeText($identity['last_name'])
            || $this->normalizeText($senior->address_line) !== $this->normalizeText($identity['address_line'])) {
            return false;
        }
        if ($identity['sitio_zone_id'] && (int) $senior->sitio_zone_id !== $identity['sitio_zone_id']) {
            return false;
        }

        if ($identity['middle_name'] !== ''
            && $this->normalizeText($senior->middle_name) !== $this->normalizeText($identity['middle_name'])) {
            return false;
        }

        return !$identity['has_osca_id']
            || $this->normalizeId($senior->osca_id_no) === $this->normalizeId($identity['osca_id_no']);
    }

    private function isPotentialMatch(Senior $senior, array $identity): bool
    {
        if (!$this->isEligibleRecord($senior)
            || $this->normalizeText($senior->address_line) !== $this->normalizeText($identity['address_line'])) {
            return false;
        }
        if ($identity['sitio_zone_id'] && (int) $senior->sitio_zone_id !== $identity['sitio_zone_id']) {
            return false;
        }

        if ($identity['has_osca_id'] && $this->normalizeId($senior->osca_id_no) !== $this->normalizeId($identity['osca_id_no'])) {
            return false;
        }

        $givenName = $this->normalizeText($identity['first_name']);
        $recordName = $this->normalizeText($senior->first_name);
        $givenLast = $this->normalizeText($identity['last_name']);
        $recordLast = $this->normalizeText($senior->last_name);

        return $this->similarName($givenName, $recordName) && $this->similarName($givenLast, $recordLast);
    }

    private function similarName(string $left, string $right): bool
    {
        if ($left === $right) {
            return true;
        }
        return min(strlen($left), strlen($right)) >= 4
            && levenshtein($left, $right) <= 2;
    }

    private function normalizeId(?string $value): string
    {
        return Str::upper(preg_replace('/[^a-z0-9]/i', '', (string) $value));
    }

    private function normalizeText(?string $value): string
    {
        return preg_replace('/[^a-z0-9]/', '', Str::ascii(Str::lower(trim((string) $value))));
    }
}
