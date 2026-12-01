<?php

namespace App\Services;

use App\Models\BeneficiaryPriority;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BeneficiaryPrioritizationService
{
    public const AID_MODES = ['all', 'limited', 'ip_only'];

    /** IP priority needs a status confirmed by the Barangay or Encoder, never only what was typed in the form. */
    public static function isVerifiedIp(object $senior): bool
    {
        return ($senior->ip_status ?? null) === 'Yes' && !empty($senior->ip_verified_at);
    }

    /** SQL expression that is true for a verified IP senior, for ORDER BY and counts. */
    public static function verifiedIpSql(): string
    {
        return Schema::hasColumn('seniors', 'ip_verified_at')
            ? "(seniors.ip_status = 'Yes' AND seniors.ip_verified_at IS NOT NULL)"
            : '(1 = 0)';
    }

    /** Everyone who may receive ayuda, in priority order: verified IP first, then oldest first. */
    public function aidCandidates(): Collection
    {
        return DB::table('seniors')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('seniors.status', 'Approved')
            ->where('seniors.active', 1)
            ->where('seniors.is_deceased', 0)
            ->select('seniors.*', 'barangays.name as barangay_name')
            ->orderByRaw('CASE WHEN ' . self::verifiedIpSql() . ' THEN 0 ELSE 1 END')
            ->orderByRaw('CASE WHEN seniors.birthdate IS NULL THEN 1 ELSE 0 END')
            ->orderBy('seniors.birthdate')
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name')
            ->get()
            ->values();
    }

    /** Who receives an ayuda release: everyone, the top N by priority, or verified IP seniors only. */
    public function selectAidRecipients(string $mode, ?int $slots = null): Collection
    {
        $candidates = $this->aidCandidates();

        return match ($mode) {
            'limited' => $candidates->take(max(0, (int) $slots))->values(),
            'ip_only' => $candidates->filter(fn ($senior) => self::isVerifiedIp($senior))->values(),
            default => $candidates,
        };
    }

    public function policyStatus(string $programKey): string
    {
        if (!isset(config('decision_support.programs')[$programKey])) {
            throw new \InvalidArgumentException("Unknown DSS program: {$programKey}");
        }

        return $this->activeRuleset($programKey) ? 'approved' : 'review_required';
    }

    public function rulesetHash(): string
    {
        return hash('sha256', json_encode(config('decision_support'), JSON_THROW_ON_ERROR));
    }

    public function proposedRuleset(string $programKey): array
    {
        $program = config("decision_support.programs.{$programKey}");
        if (!$program) {
            throw new \InvalidArgumentException("Unknown DSS program: {$programKey}");
        }

        return [
            'weights' => config('decision_support.weights'),
            'thresholds' => config('decision_support.thresholds'),
            'priority_bands' => config('decision_support.priority_bands'),
            'assistance_terms' => $program['assistance_terms'] ?? [],
            'low_income_terms' => config('decision_support.low_income_terms', []),
            'other_income_terms' => config('decision_support.other_income_terms', []),
        ];
    }

    public function activeRuleset(string $programKey): ?array
    {
        if (!isset(config('decision_support.programs')[$programKey])
            || !Schema::hasTable('dss_policy_approvals')
            || !Schema::hasColumn('dss_policy_approvals', 'ruleset_payload')) {
            return null;
        }

        $approval = DB::table('dss_policy_approvals')
            ->where('program_key', $programKey)
            ->orderByDesc('id')
            ->first();

        if (!$approval || $approval->status !== 'approved' || !$approval->ruleset_payload) {
            return null;
        }

        $payload = json_decode($approval->ruleset_payload, true);
        if (!is_array($payload) || !$this->validRuleset($payload, $programKey)) {
            return null;
        }

        $hash = $this->hashRulesetPayload($payload);
        if (!hash_equals((string) $approval->ruleset_hash, $hash)) {
            return null;
        }

        return [
            'payload' => $payload,
            'version' => $approval->ruleset_version,
            'hash' => $hash,
            'approval_id' => $approval->id,
        ];
    }

    public function hashRulesetPayload(array $payload): string
    {
        return hash('sha256', json_encode($this->canonicalize($payload), JSON_THROW_ON_ERROR));
    }

    public function calculate(int $seniorId, string $programKey = 'general'): array
    {
        if (!isset(config('decision_support.programs')[$programKey])) {
            throw new \InvalidArgumentException("Unknown DSS program: {$programKey}");
        }

        $activeRuleset = $this->activeRuleset($programKey);
        if (!$activeRuleset) {
            throw new \RuntimeException("DSS policy review is required for program: {$programKey}");
        }

        $senior = DB::table('seniors')->where('id', $seniorId)->first();

        if (!$senior) {
            throw (new ModelNotFoundException())->setModel('seniors', [$seniorId]);
        }

        $assistances = DB::table('senior_assistances')
            ->where('senior_id', $seniorId)
            ->get();
        $illnesses = DB::table('senior_illnesses')
            ->where('senior_id', $seniorId)
            ->get();

        $payload = $activeRuleset['payload'];
        $score = 0;
        $reasons = [];
        $missingData = [];
        $dataQualityFlags = [];
        $weights = $payload['weights'];

        $income = trim((string) ($senior->annual_income ?? ''));
        if ($income === '') {
            $missingData[] = 'annual_income';
            $dataQualityFlags[] = 'Annual income is missing.';
        } else {
            $incomeClass = $this->incomeIsLow($income, $payload);
            if ($incomeClass === true) {
                $score += $weights['low_income'];
                $reasons[] = $this->factorText('Annual income matches the approved low-income category.', $weights['low_income']);
            } elseif ($incomeClass === null) {
                $missingData[] = 'annual_income';
                $dataQualityFlags[] = 'Annual income category is not recognized by the approved ruleset.';
            }
        }

        $hasPension = $this->hasRecordedPension($senior);
        if ($hasPension === false) {
            $score += $weights['no_recorded_pension'];
            $reasons[] = $this->factorText('No pension or regular benefit is recorded.', $weights['no_recorded_pension']);
        } elseif ($hasPension === null) {
            $missingData[] = 'pension_status';
            $dataQualityFlags[] = 'Pension status is not recorded clearly enough to score.';
        }

        $programAssistances = $assistances->filter(
            fn ($assistance) => $programKey === 'general'
                || $this->matchesProgram(
                    $assistance->assistance_type ?? '',
                    $programKey,
                    $payload['assistance_terms']
                )
        );
        $unmetAssistance = false;
        $unknownAssistance = false;
        if ($assistances->isEmpty() || ($programKey !== 'general' && $programAssistances->isEmpty())) {
            $missingData[] = 'assistance_need';
            $dataQualityFlags[] = 'Assistance received/needed is not recorded for this program.';
        } else {
            foreach ($programAssistances as $assistance) {
                foreach (['gov', 'ngo'] as $source) {
                    $needed = $assistance->{'needed_' . $source} ?? null;
                    $received = $assistance->{'received_' . $source} ?? null;
                    if ($needed === null) {
                        $unknownAssistance = true;
                    } elseif ((bool) $needed && $received === null) {
                        $unknownAssistance = true;
                    } elseif ((bool) $needed && !(bool) $received) {
                        $unmetAssistance = true;
                    }
                }
            }
            if ($unknownAssistance) {
                $missingData[] = 'assistance_need';
                $dataQualityFlags[] = 'Some assistance need or receipt fields are incomplete.';
            }
        }

        if (!empty($unmetAssistance)) {
            $score += $weights['unmet_program_assistance'];
            $reasons[] = $this->factorText(
                'A need for this program is recorded without matching assistance received.',
                $weights['unmet_program_assistance']
            );
        }

        $unknownTreatment = false;
        $untreatedIllnesses = $illnesses->filter(function ($illness) use (&$unknownTreatment) {
            $status = strtolower(trim((string) ($illness->treatment_status ?? '')));
            if (in_array($status, ['hindi', 'no'], true)) {
                return true;
            }
            if (!in_array($status, ['oo', 'yes'], true)) {
                $unknownTreatment = true;
            }
            return false;
        });

        if ($untreatedIllnesses->isNotEmpty()) {
            $score += $weights['untreated_illness'];
            $reasons[] = $this->factorText('An illness without confirmed treatment is recorded.', $weights['untreated_illness']);
        }
        if ($unknownTreatment
            || (($senior->has_illnesses ?? null) === 'Yes' && $illnesses->isEmpty())
            || !in_array(($senior->has_illnesses ?? null), ['Yes', 'No'], true)
            || (($senior->has_illnesses ?? null) === 'No'
                && (!($senior->is_validated ?? false) || $illnesses->isNotEmpty()))) {
            $missingData[] = 'health_information';
            $dataQualityFlags[] = 'Health information is missing.';
        }

        if ((bool) ($senior->is_pwd ?? false)) {
            $score += $weights['pwd'];
            $reasons[] = $this->factorText('PWD status is recorded.', $weights['pwd']);
        } elseif (!($senior->is_validated ?? false)) {
            $missingData[] = 'pwd_status';
            $dataQualityFlags[] = 'PWD status has not been verified.';
        }

        $age = !empty($senior->birthdate)
            ? Carbon::parse($senior->birthdate)->age
            : $senior->age;
        if ((int) ($age ?? 0) >= $payload['thresholds']['age_minimum']) {
            $score += $weights['age_minimum'];
            $reasons[] = $this->factorText(
                'Age is ' . $payload['thresholds']['age_minimum'] . ' or above.',
                $weights['age_minimum']
            );
        } elseif ($age === null) {
            $missingData[] = 'age';
            $dataQualityFlags[] = 'Age is missing.';
        }

        if (Schema::hasTable('senior_health_profiles')) {
            $healthProfile = DB::table('senior_health_profiles')
                ->where('senior_id', $seniorId)
                ->first(['verified_at']);
            if (!$healthProfile || !$healthProfile->verified_at) {
                $dataQualityFlags[] = 'Health profile is not verified by OSCA.';
            }
        }

        if (!($senior->is_validated ?? false)) {
            $dataQualityFlags[] = 'Senior record has not been marked verified.';
        }

        $activeApplications = DB::table('service_applications')
            ->where('senior_id', $seniorId)
            ->where(function ($query) {
                $statuses = ['Pending', 'Received', 'Forwarded', "At Mayor's Office"];
                $query->whereIn('step_status', $statuses)
                    ->orWhere(function ($fallback) use ($statuses) {
                        $fallback->whereNull('step_status')
                            ->whereIn('status', $statuses);
                    });
            });
        $waitingApplications = (clone $activeApplications)
            ->whereNotNull('applied_at')
            ->where('applied_at', '<=', now()->subDays($payload['thresholds']['application_waiting_days']))
            ->exists();

        if ($waitingApplications) {
            $score += $weights['application_waiting'];
            $reasons[] = $this->factorText(
                'An active service application has been waiting at least '
                    . $payload['thresholds']['application_waiting_days'] . ' days.',
                $weights['application_waiting']
            );
        }
        if ((clone $activeApplications)->whereNull('applied_at')->exists()) {
            $missingData[] = 'application_waiting_time';
            $dataQualityFlags[] = 'An active application has no recorded application date.';
        }

        // IP is a priority group, not points: it decides the order in the ranking, not the score.
        if (self::isVerifiedIp($senior)) {
            array_unshift($reasons, 'Verified Indigenous People (IP): priority group, listed ahead of non-IP seniors.');
        } elseif (($senior->ip_status ?? null) === 'Yes') {
            $dataQualityFlags[] = 'IP status is stated but not yet verified, so no IP priority applies.';
        } elseif (empty($senior->ip_status)) {
            $dataQualityFlags[] = 'IP status is not recorded. Ask the Barangay to confirm it.';
        }

        $score = max(0, min(100, $score));
        $explanation = $reasons === []
            ? 'No approved priority factors were found in the available records.'
            : 'Priority reflects: ' . implode(' ', $reasons);
        if ($missingData !== []) {
            $explanation .= ' Some information is incomplete and may change this advisory score.';
        }
        $explanation .= ' Program eligibility must be verified separately; this recommendation is not an approval or denial.';

        return [
            'senior_id' => $seniorId,
            'program_key' => $programKey,
            'score' => $score,
            'priority_band' => $this->bandFor($score, $payload['priority_bands']),
            'reasons' => $reasons,
            'missing_data' => array_values(array_unique($missingData)),
            'eligibility_status' => 'not_assessed',
            'eligibility_reasons' => ['Program eligibility requirements are not configured in this priority ruleset. Confirm published requirements separately.'],
            'data_quality_flags' => array_values(array_unique($dataQualityFlags)),
            'explanation' => $explanation,
            'rule_version' => $activeRuleset['version'],
            'ruleset_hash' => $activeRuleset['hash'],
        ];
    }

    public function socialPensionScreeningResults(?int $barangayId = null, bool $lockForUpdate = false): Collection
    {
        $query = DB::table('seniors')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('seniors.status', 'Approved')
            ->where('seniors.active', 1)
            ->where('seniors.is_deceased', 0)
            ->when($barangayId, fn ($builder) => $builder->where('seniors.barangay_id', $barangayId))
            ->select('seniors.*', 'barangays.name as barangay_name')
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->get()->map(function ($senior) {
            $reasons = [];
            $age = $senior->birthdate
                ? Carbon::parse($senior->birthdate)->age
                : null;

            if ($age === null) {
                $reasons[] = 'Birthdate is missing.';
            } elseif ($age < (int) config('social_pension.minimum_age')) {
                $reasons[] = 'Applicant is below the Social Pension minimum age.';
            }

            if (!$senior->social_pension_verified_at || !$senior->social_pension_verified_by) {
                $reasons[] = 'Social Pension interview assessment is not verified.';
            }

            foreach ([
                'social_pension_frail_sickly_or_disabled' => 'Frailty, sickness, or disability is not confirmed.',
                'social_pension_no_permanent_income' => 'No permanent source of income is not confirmed.',
                'social_pension_no_regular_family_support' => 'No regular family support is not confirmed.',
                'social_pension_no_other_pension' => 'Absence of other pension benefits is not confirmed.',
                'social_pension_roster_verified' => 'Inclusion in the current official Social Pension beneficiary roster is not confirmed.',
            ] as $field => $reason) {
                if ($senior->{$field} === null) {
                    $reasons[] = $reason;
                } elseif (!(bool) $senior->{$field}) {
                    $reasons[] = 'A required Social Pension qualification is not met.';
                }
            }

            $pensionAnswers = [
                $senior->receives_pension ?? null,
                $senior->social_pensioner ?? null,
                $senior->sss_gsis_pvao ?? null,
            ];
            if (in_array('Oo', $pensionAnswers, true)
                || in_array('Yes', $pensionAnswers, true)) {
                $reasons[] = 'Another pension is recorded.';
            } elseif ($senior->social_pension_no_other_pension === null) {
                $reasons[] = 'Absence of other pension benefits is not confirmed.';
            } elseif (!(bool) $senior->social_pension_no_other_pension) {
                $reasons[] = 'Another pension benefit was confirmed during the interview.';
            }

            $senior->computed_age = $age;
            $senior->social_pension_eligibility_status = $reasons === [] ? 'eligible' : 'ineligible';
            $senior->social_pension_eligibility_reasons = array_values(array_unique($reasons));

            return $senior;
        });
    }

    public function eligibleSocialPensionSeniors(?int $barangayId = null, bool $lockForUpdate = false): Collection
    {
        return $this->socialPensionScreeningResults($barangayId, $lockForUpdate)
            ->filter(fn ($senior) => $senior->social_pension_eligibility_status === 'eligible')
            ->values();
    }

    public function calculateAndStore(int $seniorId, string $programKey = 'general'): array
    {
        $result = $this->calculate($seniorId, $programKey);

        $this->storeResult($result);

        return $result;
    }

    public function storeResult(array $result): void
    {
        $activeRuleset = $this->activeRuleset($result['program_key']);
        if (!$activeRuleset
            || !hash_equals($activeRuleset['hash'], $result['ruleset_hash'] ?? '')
            || $activeRuleset['version'] !== $result['rule_version']) {
            throw new \RuntimeException('Cannot store an assessment without its currently approved ruleset.');
        }

        DB::transaction(function () use ($result, $activeRuleset) {
            BeneficiaryPriority::updateOrCreate(
                [
                    'senior_id' => $result['senior_id'],
                    'program_key' => $result['program_key'],
                ],
                [
                    'score' => $result['score'],
                    'priority_band' => $result['priority_band'],
                    'reasons' => $result['reasons'],
                    'missing_data' => $result['missing_data'],
                    'eligibility_status' => $result['eligibility_status'],
                    'eligibility_reasons' => $result['eligibility_reasons'],
                    'data_quality_flags' => $result['data_quality_flags'],
                    'explanation' => $result['explanation'],
                    'rule_version' => $result['rule_version'],
                    'ruleset_hash' => $activeRuleset['hash'],
                    'calculated_at' => now(),
                ]
            );

            if (Schema::hasTable('dss_assessment_history')) {
                DB::table('dss_assessment_history')->insert([
                    'senior_id' => $result['senior_id'],
                    'program_key' => $result['program_key'],
                    'ruleset_version' => $result['rule_version'],
                    'ruleset_hash' => $activeRuleset['hash'],
                    'actor_id' => session('admin_id'),
                    'assessment_snapshot' => json_encode($result, JSON_THROW_ON_ERROR),
                    'assessed_at' => now(),
                ]);
            }
        });
    }

    public function refreshApprovedRankings(string $programKey): int
    {
        $ranked = $this->rankApprovedSeniors($programKey);

        foreach ($ranked as $senior) {
            $this->storeResult($senior->priority_result);
        }

        return $ranked->count();
    }

    public function rankApprovedSeniors(string $programKey, ?int $barangayId = null): Collection
    {
        $seniors = DB::table('seniors')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('seniors.status', 'Approved')
            ->where('seniors.active', 1)
            ->where('seniors.is_deceased', 0)
            ->when($barangayId, fn ($query) => $query->where('seniors.barangay_id', $barangayId))
            ->select('seniors.*', 'barangays.name as barangay_name')
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name')
            ->get();
        $eligibleByBarangay = $seniors
            ->groupBy(fn ($senior) => $senior->barangay_id ?? 'unassigned')
            ->map->count();

        $priorAssistanceCounts = collect();
        if ($seniors->isNotEmpty()
            && Schema::hasTable('allowances')
            && Schema::hasTable('allowance_releases')) {
            $priorAssistanceCounts = DB::table('allowances')
                ->join('allowance_releases', 'allowances.allowance_release_id', '=', 'allowance_releases.id')
                ->whereIn('allowances.senior_id', $seniors->pluck('id'))
                ->where('allowance_releases.release_type', 'aid')
                ->where('allowance_releases.program_key', $programKey)
                ->select('allowances.senior_id')
                ->selectRaw('COUNT(*) as prior_assistance_count')
                ->groupBy('allowances.senior_id')
                ->pluck('prior_assistance_count', 'senior_id');
        }

        return $seniors
            ->map(function ($senior) use ($programKey, $priorAssistanceCounts, $eligibleByBarangay) {
                $priority = $this->calculate((int) $senior->id, $programKey);

                return (object) [
                    'id' => (int) $senior->id,
                    'first_name' => $senior->first_name,
                    'middle_name' => $senior->middle_name,
                    'last_name' => $senior->last_name,
                    'ip_status' => $senior->ip_status,
                    'ip_verified_at' => $senior->ip_verified_at ?? null,
                    'priority_age' => $senior->birthdate
                        ? Carbon::parse($senior->birthdate)->age
                        : (int) ($senior->age ?? 0),
                    'barangay_id' => $senior->barangay_id,
                    'barangay_name' => $senior->barangay_name ?? 'Unassigned',
                    'eligible_in_barangay' => $eligibleByBarangay[$senior->barangay_id ?? 'unassigned'] ?? 0,
                    'score' => $priority['score'],
                    'priority_band' => $priority['priority_band'],
                    'reasons' => $priority['reasons'],
                    'missing_data' => $priority['missing_data'],
                    'eligibility_status' => $priority['eligibility_status'],
                    'eligibility_reasons' => $priority['eligibility_reasons'],
                    'data_quality_flags' => $priority['data_quality_flags'],
                    'prior_assistance_count' => (int) ($priorAssistanceCounts[$senior->id] ?? 0),
                    'priority_result' => $priority,
                ];
            })
            ->sort(function ($left, $right) {
                return (self::isVerifiedIp($right) <=> self::isVerifiedIp($left))
                    ?: ($right->priority_age <=> $left->priority_age)
                    ?: ($right->score <=> $left->score)
                    ?: strcasecmp($left->last_name, $right->last_name)
                    ?: strcasecmp($left->first_name, $right->first_name)
                    ?: ($left->id <=> $right->id);
            })
            ->values()
            ->map(function ($senior, $index) {
                $senior->rank = $index + 1;
                return $senior;
            });
    }

    private function incomeIsLow(string $income, array $ruleset): ?bool
    {
        $value = strtolower(trim((string) $income));

        foreach ($ruleset['low_income_terms'] as $term) {
            if (str_contains($value, strtolower($term))) {
                return true;
            }
        }

        foreach ($ruleset['other_income_terms'] as $term) {
            if (str_contains($value, strtolower($term))) {
                return false;
            }
        }

        return null;
    }

    private function hasRecordedPension(object $senior): ?bool
    {
        $pensionAnswer = $this->normalizeYesNo($senior->receives_pension ?? null);
        $otherPensionAnswers = [
            $this->normalizeYesNo($senior->social_pensioner ?? null),
            $this->normalizeYesNo($senior->sss_gsis_pvao ?? null),
        ];

        if ($pensionAnswer === true || in_array(true, $otherPensionAnswers, true)) {
            return true;
        }

        if ($pensionAnswer === false) {
            return false;
        }

        return ($senior->is_validated ?? false)
            && $otherPensionAnswers !== []
            && !in_array(null, $otherPensionAnswers, true)
                ? false
                : null;
    }

    private function normalizeYesNo(mixed $value): ?bool
    {
        return match (strtolower(trim((string) $value))) {
            'oo', 'yes' => true,
            'hindi', 'no' => false,
            default => null,
        };
    }

    private function matchesProgram(string $assistanceType, string $programKey, array $terms): bool
    {
        $type = strtolower($assistanceType);
        $program = strtolower($programKey);

        if ($program === 'general' || str_contains($type, str_replace('_', ' ', $program))) {
            return true;
        }

        return $terms !== [] && (bool) preg_match('/' . implode('|', array_map(
            fn ($term) => preg_quote($term, '/'),
            $terms
        )) . '/', $type);
    }

    private function bandFor(int $score, array $bands): string
    {
        return match (true) {
            $score >= $bands['high'] => 'High',
            $score >= $bands['medium'] => 'Medium',
            default => 'Low',
        };
    }

    private function factorText(string $description, int $weight): string
    {
        return "{$description} (+{$weight} points)";
    }

    private function canonicalize(array $value): array
    {
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = $this->canonicalize($item);
            }
        }

        if (!array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }

    public function validRuleset(array $payload, ?string $programKey = null): bool
    {
        $expectedWeights = array_keys(config('decision_support.weights', []));
        $weights = $payload['weights'] ?? null;
        $thresholds = $payload['thresholds'] ?? null;
        $bands = $payload['priority_bands'] ?? null;
        $terms = $payload['assistance_terms'] ?? null;
        $incomeTerms = $payload['low_income_terms'] ?? null;
        $otherIncomeTerms = $payload['other_income_terms'] ?? null;

        if (!is_array($weights)
            || array_diff($expectedWeights, array_keys($weights)) !== []
            || array_diff(array_keys($weights), $expectedWeights) !== []
            || collect($weights)->contains(fn ($weight) => !is_int($weight) || $weight < 0 || $weight > 100)) {
            return false;
        }

        if (!is_array($bands)
            || !isset($bands['high'], $bands['medium'])
            || !is_int($bands['high'])
            || !is_int($bands['medium'])
            || $bands['medium'] < 0
            || $bands['high'] < 1
            || $bands['high'] > 100
            || $bands['medium'] >= $bands['high']) {
            return false;
        }

        if (!is_array($thresholds)
            || !isset($thresholds['age_minimum'], $thresholds['application_waiting_days'])
            || !is_int($thresholds['age_minimum'])
            || $thresholds['age_minimum'] < 0
            || $thresholds['age_minimum'] > 120
            || !is_int($thresholds['application_waiting_days'])
            || $thresholds['application_waiting_days'] < 0
            || $thresholds['application_waiting_days'] > 3650) {
            return false;
        }

        if (!$this->validTerms($terms, true)
            || ($programKey !== null && $programKey !== 'general' && $terms === [])
            || !$this->validTerms($incomeTerms)
            || !$this->validTerms($otherIncomeTerms)) {
            return false;
        }

        foreach ($incomeTerms as $lowTerm) {
            foreach ($otherIncomeTerms as $otherTerm) {
                $low = strtolower($lowTerm);
                $other = strtolower($otherTerm);
                if (str_contains($low, $other) || str_contains($other, $low)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function validTerms(mixed $terms, bool $allowEmpty = false): bool
    {
        return is_array($terms)
            && count($terms) <= 30
            && ($allowEmpty || $terms !== [])
            && collect($terms)->every(fn ($term) => is_string($term)
                && trim($term) !== ''
                && strlen($term) <= 100
                && !str_contains($term, '%')
                && !str_contains($term, '_'));
    }
}
