<?php

namespace Tests\Unit;

use App\Services\BeneficiaryPrioritizationService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BeneficiaryPrioritizationServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        DB::statement('CREATE TABLE seniors (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            first_name VARCHAR(255) NULL,
            middle_name VARCHAR(255) NULL,
            last_name VARCHAR(255) NULL,
            birthdate DATE NULL,
            barangay_id INTEGER NULL,
            age INTEGER NULL,
            ip_status VARCHAR(10) NULL,
            ip_verified_at DATETIME NULL,
            annual_income VARCHAR(255) NULL,
            receives_pension VARCHAR(10) NULL,
            social_pensioner VARCHAR(10) NULL,
            sss_gsis_pvao VARCHAR(10) NULL,
            is_pwd BOOLEAN DEFAULT 0,
            is_validated BOOLEAN DEFAULT 0,
            has_illnesses VARCHAR(10) NULL,
            social_pension_frail_sickly_or_disabled BOOLEAN NULL,
            social_pension_no_permanent_income BOOLEAN NULL,
            social_pension_no_regular_family_support BOOLEAN NULL,
            social_pension_no_other_pension BOOLEAN NULL,
            social_pension_roster_verified BOOLEAN NULL,
            social_pension_verified_by INTEGER NULL,
            social_pension_verified_at DATETIME NULL,
            status VARCHAR(30) DEFAULT "Approved",
            active BOOLEAN DEFAULT 1,
            is_deceased BOOLEAN DEFAULT 0
        )');
        DB::statement('CREATE TABLE barangays (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(255) NOT NULL
        )');
        DB::statement('CREATE TABLE senior_assistances (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            senior_id INTEGER NOT NULL,
            assistance_type VARCHAR(100),
            received_gov BOOLEAN NULL,
            received_ngo BOOLEAN NULL,
            needed_gov BOOLEAN DEFAULT 0,
            needed_ngo BOOLEAN DEFAULT 0
        )');
        DB::statement('CREATE TABLE senior_illnesses (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            senior_id INTEGER NOT NULL,
            illness_name VARCHAR(150),
            treatment_status VARCHAR(20)
        )');
        DB::statement('CREATE TABLE service_applications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            senior_id INTEGER NOT NULL,
            status VARCHAR(100),
            step_status VARCHAR(100),
            applied_at DATETIME
        )');
        DB::statement('CREATE TABLE beneficiary_priorities (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            senior_id INTEGER NOT NULL,
            program_key VARCHAR(100) NOT NULL,
            score INTEGER NOT NULL DEFAULT 0,
            priority_band VARCHAR(30) NOT NULL,
            reasons TEXT NOT NULL,
            missing_data TEXT NULL,
            eligibility_status VARCHAR(20) DEFAULT "eligible",
            eligibility_reasons TEXT NULL,
            data_quality_flags TEXT NULL,
            explanation TEXT NULL,
            rule_version VARCHAR(30) NOT NULL,
            ruleset_hash VARCHAR(64) NULL,
            calculated_at DATETIME NULL,
            reviewed_by INTEGER NULL,
            reviewed_at DATETIME NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            UNIQUE (senior_id, program_key)
        )');
        DB::statement('CREATE TABLE dss_policy_approvals (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            program_key VARCHAR(100),
            ruleset_version VARCHAR(50),
            ruleset_hash VARCHAR(64),
            ruleset_payload TEXT,
            status VARCHAR(30),
            approved_by INTEGER NULL,
            notes TEXT NULL,
            approval_reference VARCHAR(255) NULL,
            approved_at DATETIME NULL,
            created_at DATETIME
        )');
        DB::statement('CREATE TABLE dss_assessment_history (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            senior_id INTEGER NOT NULL,
            program_key VARCHAR(100) NOT NULL,
            ruleset_version VARCHAR(50) NOT NULL,
            ruleset_hash VARCHAR(64) NOT NULL,
            actor_id INTEGER NULL,
            assessment_snapshot TEXT NOT NULL,
            assessed_at DATETIME NOT NULL
        )');
    }

    public function test_score_uses_current_beneficiary_fields_and_explains_result(): void
    {
        $this->approveRuleset('medical_assistance');
        DB::table('seniors')->insert([
            'id' => 1,
            'age' => 82,
            'annual_income' => '60,000 pababa',
            'receives_pension' => 'Hindi',
            'social_pensioner' => 'No',
            'sss_gsis_pvao' => 'No',
            'is_pwd' => 1,
            'has_illnesses' => 'Yes',
        ]);
        DB::table('senior_assistances')->insert([
            'senior_id' => 1,
            'assistance_type' => 'Medicine',
            'received_gov' => 0,
            'received_ngo' => 0,
            'needed_gov' => 1,
            'needed_ngo' => 0,
        ]);
        DB::table('senior_illnesses')->insert([
            'senior_id' => 1,
            'illness_name' => 'Diabetes Mellitus',
            'treatment_status' => 'Hindi',
        ]);
        DB::table('service_applications')->insert([
            'senior_id' => 1,
            'step_status' => 'Pending',
            'applied_at' => now()->subDays(31),
        ]);

        $result = app(BeneficiaryPrioritizationService::class)->calculate(1, 'medical_assistance');

        $this->assertSame(100, $result['score']);
        $this->assertSame('High', $result['priority_band']);
        $this->assertContains('Annual income matches the approved low-income category. (+25 points)', $result['reasons']);
        $this->assertContains('A need for this program is recorded without matching assistance received. (+25 points)', $result['reasons']);
        $this->assertContains('PWD status is recorded. (+10 points)', $result['reasons']);
    }

    public function test_calculate_and_store_upserts_a_program_snapshot(): void
    {
        $this->approveRuleset('general');
        DB::table('seniors')->insert([
            'id' => 1,
            'age' => 65,
            'annual_income' => '60,000 pataas',
            'receives_pension' => 'Oo',
            'social_pensioner' => 'No',
            'sss_gsis_pvao' => 'No',
            'is_pwd' => 0,
            'has_illnesses' => 'No',
            'status' => 'Approved',
        ]);

        $service = app(BeneficiaryPrioritizationService::class);
        $service->calculateAndStore(1, 'general');
        $service->calculateAndStore(1, 'general');

        $this->assertSame(1, DB::table('beneficiary_priorities')
            ->where('senior_id', 1)
            ->where('program_key', 'general')
            ->count());
    }

    public function test_aid_ranking_only_includes_active_approved_seniors_and_uses_dss_score(): void
    {
        $this->approveRuleset('medical_assistance');
        DB::table('seniors')->insert([
            [
                'id' => 1,
                'first_name' => 'Low',
                'last_name' => 'Priority',
                'age' => 65,
                'annual_income' => '60,000 pataas',
                'receives_pension' => 'Oo',
                'social_pensioner' => 'No',
                'sss_gsis_pvao' => 'No',
                'is_pwd' => 0,
                'has_illnesses' => 'No',
                'status' => 'Approved',
            ],
            [
                'id' => 2,
                'first_name' => 'High',
                'last_name' => 'Priority',
                'age' => 82,
                'annual_income' => '60,000 pababa',
                'receives_pension' => 'Hindi',
                'social_pensioner' => 'No',
                'sss_gsis_pvao' => 'No',
                'is_pwd' => 1,
                'has_illnesses' => 'Yes',
                'status' => 'Approved',
            ],
            [
                'id' => 3,
                'first_name' => 'Pending',
                'last_name' => 'Senior',
                'age' => 90,
                'annual_income' => '60,000 pababa',
                'receives_pension' => 'Hindi',
                'social_pensioner' => 'No',
                'sss_gsis_pvao' => 'No',
                'is_pwd' => 0,
                'has_illnesses' => 'No',
                'status' => 'Pending',
            ],
        ]);
        DB::table('senior_assistances')->insert([
            'senior_id' => 2,
            'assistance_type' => 'Medicine',
            'received_gov' => 0,
            'received_ngo' => 0,
            'needed_gov' => 1,
            'needed_ngo' => 0,
        ]);

        $ranking = app(BeneficiaryPrioritizationService::class)
            ->rankApprovedSeniors('medical_assistance');

        $this->assertSame([2, 1], $ranking->pluck('id')->all());
        $this->assertGreaterThan($ranking[1]->score, $ranking[0]->score);
    }

    public function test_dss_ranking_places_all_ip_seniors_first_then_orders_by_oldest_age(): void
    {
        $this->approveRuleset('general');
        DB::table('seniors')->insert([
            ['id' => 1, 'first_name' => 'Oldest Non-IP', 'last_name' => 'Senior', 'age' => 65, 'birthdate' => '1928-01-01', 'ip_status' => 'No', 'status' => 'Approved'],
            ['id' => 2, 'first_name' => 'Younger IP', 'last_name' => 'Senior', 'age' => 99, 'birthdate' => '1956-01-01', 'ip_status' => 'Yes', 'status' => 'Approved'],
            ['id' => 3, 'first_name' => 'Oldest IP', 'last_name' => 'Senior', 'age' => 65, 'birthdate' => '1944-01-01', 'ip_status' => 'Yes', 'status' => 'Approved'],
            ['id' => 4, 'first_name' => 'Younger Non-IP', 'last_name' => 'Senior', 'age' => 99, 'birthdate' => '1946-01-01', 'ip_status' => 'No', 'status' => 'Approved'],
        ]);
        DB::table('seniors')->whereIn('id', [2, 3])->update(['ip_verified_at' => now()]);

        $ranking = app(BeneficiaryPrioritizationService::class)->rankApprovedSeniors('general');

        $this->assertSame([3, 2, 1, 4], $ranking->pluck('id')->all());
    }

    public function test_unverified_ip_gets_no_priority_and_the_reason_is_shown(): void
    {
        $this->approveRuleset('general');
        DB::table('seniors')->insert([
            ['id' => 1, 'first_name' => 'Older', 'last_name' => 'Senior', 'age' => 90, 'birthdate' => '1936-01-01', 'ip_status' => 'No', 'status' => 'Approved'],
            ['id' => 2, 'first_name' => 'Claimed', 'last_name' => 'Senior', 'age' => 70, 'birthdate' => '1956-01-01', 'ip_status' => 'Yes', 'status' => 'Approved'],
            ['id' => 3, 'first_name' => 'Verified', 'last_name' => 'Senior', 'age' => 65, 'birthdate' => '1961-01-01', 'ip_status' => 'Yes', 'status' => 'Approved'],
        ]);
        DB::table('seniors')->where('id', 3)->update(['ip_verified_at' => now()]);

        $service = app(BeneficiaryPrioritizationService::class);
        $this->assertSame([3, 1, 2], $service->rankApprovedSeniors('general')->pluck('id')->all());

        $verified = $service->calculate(3, 'general');
        $this->assertStringContainsString('Verified Indigenous People', $verified['reasons'][0]);
        $this->assertStringContainsString('not yet verified', implode(' ', $service->calculate(2, 'general')['data_quality_flags']));
    }

    public function test_ayuda_recipients_follow_the_chosen_selection(): void
    {
        DB::table('seniors')->insert([
            ['id' => 1, 'first_name' => 'Oldest', 'last_name' => 'A', 'age' => 90, 'birthdate' => '1936-01-01', 'ip_status' => 'No', 'status' => 'Approved'],
            ['id' => 2, 'first_name' => 'Middle', 'last_name' => 'B', 'age' => 80, 'birthdate' => '1946-01-01', 'ip_status' => 'Yes', 'status' => 'Approved'],
            ['id' => 3, 'first_name' => 'Youngest', 'last_name' => 'C', 'age' => 65, 'birthdate' => '1961-01-01', 'ip_status' => 'Yes', 'status' => 'Approved'],
        ]);
        DB::table('seniors')->where('id', 3)->update(['ip_verified_at' => now()]);
        $service = app(BeneficiaryPrioritizationService::class);

        $this->assertSame([3, 1, 2], $service->selectAidRecipients('all')->pluck('id')->all());
        $this->assertSame([3, 1], $service->selectAidRecipients('limited', 2)->pluck('id')->all());
        $this->assertSame([3], $service->selectAidRecipients('ip_only')->pluck('id')->all());
    }

    public function test_social_pension_screening_uses_birthdate_and_requires_verified_criteria(): void
    {
        $eligibleId = DB::table('seniors')->insertGetId([
            'first_name' => 'Verified',
            'last_name' => 'Senior',
            'birthdate' => now()->subYears(65)->subDay()->toDateString(),
            'age' => 59,
            'receives_pension' => 'Hindi',
            'social_pensioner' => 'No',
            'sss_gsis_pvao' => 'No',
            'social_pension_frail_sickly_or_disabled' => 1,
            'social_pension_no_permanent_income' => 1,
            'social_pension_no_regular_family_support' => 1,
            'social_pension_no_other_pension' => 1,
            'social_pension_roster_verified' => 1,
            'social_pension_verified_by' => 1,
            'social_pension_verified_at' => now(),
        ]);
        DB::table('seniors')->insert([
            'first_name' => 'Incomplete',
            'last_name' => 'Senior',
            'birthdate' => now()->subYears(65)->subDay()->toDateString(),
            'receives_pension' => 'Hindi',
            'social_pensioner' => 'No',
            'sss_gsis_pvao' => 'No',
            'social_pension_frail_sickly_or_disabled' => 1,
            'social_pension_no_permanent_income' => 1,
            'social_pension_no_regular_family_support' => null,
            'social_pension_no_other_pension' => null,
            'social_pension_roster_verified' => null,
            'social_pension_verified_by' => null,
            'social_pension_verified_at' => null,
        ]);
        DB::table('seniors')->insert([
            'first_name' => 'Underage',
            'last_name' => 'Senior',
            'birthdate' => now()->subYears(59)->toDateString(),
            'receives_pension' => 'Hindi',
            'social_pensioner' => 'No',
            'sss_gsis_pvao' => 'No',
            'social_pension_frail_sickly_or_disabled' => 1,
            'social_pension_no_permanent_income' => 1,
            'social_pension_no_regular_family_support' => 1,
            'social_pension_no_other_pension' => 1,
            'social_pension_roster_verified' => 1,
            'social_pension_verified_by' => 1,
            'social_pension_verified_at' => now(),
        ]);

        $screened = app(BeneficiaryPrioritizationService::class)->socialPensionScreeningResults();
        $eligible = $screened->firstWhere('id', $eligibleId);
        $incomplete = $screened->firstWhere('first_name', 'Incomplete');
        $underage = $screened->firstWhere('first_name', 'Underage');

        $this->assertSame(65, $eligible->computed_age);
        $this->assertSame('eligible', $eligible->social_pension_eligibility_status);
        $this->assertSame('ineligible', $incomplete->social_pension_eligibility_status);
        $this->assertContains('Social Pension interview assessment is not verified.', $incomplete->social_pension_eligibility_reasons);
        $this->assertSame('ineligible', $underage->social_pension_eligibility_status);
        $this->assertContains('Applicant is below the Social Pension minimum age.', $underage->social_pension_eligibility_reasons);
    }

    public function test_social_pension_screening_excludes_other_pension_recipients(): void
    {
        DB::table('seniors')->insert([
            'first_name' => 'Pension',
            'last_name' => 'Recipient',
            'birthdate' => now()->subYears(70)->toDateString(),
            'receives_pension' => 'Oo',
            'social_pensioner' => 'No',
            'sss_gsis_pvao' => 'No',
            'social_pension_frail_sickly_or_disabled' => 1,
            'social_pension_no_permanent_income' => 1,
            'social_pension_no_regular_family_support' => 1,
            'social_pension_no_other_pension' => 1,
            'social_pension_roster_verified' => 1,
            'social_pension_verified_by' => 1,
            'social_pension_verified_at' => now(),
        ]);

        $candidate = app(BeneficiaryPrioritizationService::class)->socialPensionScreeningResults()->first();

        $this->assertSame('ineligible', $candidate->social_pension_eligibility_status);
        $this->assertContains('Another pension is recorded.', $candidate->social_pension_eligibility_reasons);
    }

    public function test_eligibility_is_reported_separately_from_priority_score(): void
    {
        DB::table('seniors')->insert([
            'id' => 10,
            'age' => 75,
            'annual_income' => '60,000 pataas',
            'receives_pension' => 'Oo',
            'social_pensioner' => 'No',
            'sss_gsis_pvao' => 'No',
            'is_pwd' => 0,
            'has_illnesses' => 'No',
            'status' => 'Pending',
            'active' => 1,
            'is_deceased' => 0,
        ]);

        $this->approveRuleset('general');
        $result = app(BeneficiaryPrioritizationService::class)->calculate(10, 'general');

        $this->assertSame('not_assessed', $result['eligibility_status']);
        $this->assertSame('osca-dss-v1', $result['rule_version']);
        $this->assertArrayHasKey('data_quality_flags', $result);
    }

    public function test_policy_is_review_required_until_current_exact_ruleset_is_approved(): void
    {
        $service = app(BeneficiaryPrioritizationService::class);

        $this->assertSame('review_required', $service->policyStatus('general'));
        $this->approveRuleset('general');

        $this->assertSame('approved', $service->policyStatus('general'));

        config(['decision_support.weights.low_income' => 26]);
        $this->assertSame('approved', $service->policyStatus('general'));
    }

    public function test_unknown_values_are_reported_instead_of_scored_as_negative(): void
    {
        $this->approveRuleset('general');
        DB::table('seniors')->insert([
            'id' => 50,
            'age' => 70,
            'annual_income' => 'not recorded',
            'receives_pension' => null,
            'social_pensioner' => null,
            'sss_gsis_pvao' => null,
            'is_pwd' => 0,
            'is_validated' => 0,
            'has_illnesses' => null,
        ]);

        $result = app(BeneficiaryPrioritizationService::class)->calculate(50, 'general');

        $this->assertSame(0, $result['score']);
        $this->assertContains('annual_income', $result['missing_data']);
        $this->assertContains('pension_status', $result['missing_data']);
        $this->assertContains('assistance_need', $result['missing_data']);
        $this->assertContains('health_information', $result['missing_data']);
        $this->assertContains('pwd_status', $result['missing_data']);
    }

    public function test_policy_approval_and_assessment_history_are_versioned(): void
    {
        $this->approveRuleset('general');
        DB::table('seniors')->insert([
            'id' => 60,
            'age' => 65,
            'annual_income' => '60,000 pataas',
            'receives_pension' => 'Oo',
            'social_pensioner' => 'No',
            'sss_gsis_pvao' => 'No',
            'is_pwd' => 0,
            'is_validated' => 1,
            'has_illnesses' => 'No',
        ]);

        app(BeneficiaryPrioritizationService::class)->calculateAndStore(60, 'general');
        app(BeneficiaryPrioritizationService::class)->calculateAndStore(60, 'general');

        $this->assertSame(1, DB::table('beneficiary_priorities')->where('senior_id', 60)->count());
        $this->assertSame(2, DB::table('dss_assessment_history')->where('senior_id', 60)->count());
        $this->assertSame('osca-dss-v1', DB::table('dss_assessment_history')->value('ruleset_version'));
    }

    private function approveRuleset(string $programKey): void
    {
        $service = app(BeneficiaryPrioritizationService::class);
        $payload = $service->proposedRuleset($programKey);
        DB::table('dss_policy_approvals')->insert([
            'program_key' => $programKey,
            'ruleset_version' => 'osca-dss-v1',
            'ruleset_hash' => $service->hashRulesetPayload($payload),
            'ruleset_payload' => json_encode($payload),
            'status' => 'approved',
            'approval_reference' => 'Test approval',
            'approved_at' => now(),
            'created_at' => now(),
        ]);
    }
}
