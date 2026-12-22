<?php

namespace Tests\Feature;

use App\Services\BeneficiaryPrioritizationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DecisionSupportPolicyAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The page header has the notification bell.
        Schema::create('notifications', function ($t) {
            $t->id();
            $t->string('recipient_type');
            $t->string('recipient_role')->nullable();
            $t->unsignedBigInteger('recipient_id')->nullable();
            $t->unsignedBigInteger('recipient_barangay_id')->nullable();
            $t->string('type')->nullable();
            $t->string('title')->nullable();
            $t->text('message')->nullable();
            $t->text('link')->nullable();
            $t->boolean('is_read')->default(false);
            $t->timestamp('created_at')->nullable();
        });
        Schema::dropIfExists('dss_policy_approvals');
        Schema::dropIfExists('admins');
        foreach (['beneficiary_priorities', 'dss_ranking_runs', 'senior_assistances', 'seniors', 'barangays'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::create('admins', function ($table) {
            $table->increments('id');
            $table->string('username');
            $table->string('full_name')->nullable();
            $table->string('role');
            $table->boolean('active')->default(true);
        });
        Schema::create('dss_policy_approvals', function ($table) {
            $table->id();
            $table->string('program_key', 100);
            $table->string('ruleset_version', 50);
            $table->string('ruleset_hash', 64);
            $table->json('ruleset_payload')->nullable();
            $table->string('status', 30);
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->text('notes')->nullable();
            $table->string('approval_reference', 255)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'head', 'full_name' => 'Head Admin', 'role' => 'head_admin', 'active' => 1],
            ['id' => 2, 'username' => 'encoder', 'full_name' => 'Encoder', 'role' => 'encoder', 'active' => 1],
            ['id' => 3, 'username' => 'sysadmin', 'full_name' => 'System Admin', 'role' => 'system_admin', 'active' => 1],
        ]);
    }

    public function test_head_admin_can_review_policy_and_encoder_cannot(): void
    {
        $this->withSession(['admin_id' => 1, 'role' => 'head_admin'])
            ->get('http://localhost/head_admin/dss-policy')
            ->assertOk()
            ->assertSee('Decision Support (DSS)')
            ->assertSee('Policy &amp; Criteria', false)
            ->assertSee('DSS Reports')
            ->assertSee('Program eligibility is separate from priority ranking');

        $this->withSession(['admin_id' => 1, 'role' => 'head_admin'])
            ->get('http://localhost/head_admin/dss-reports')
            ->assertOk()
            ->assertSee('No active approved ruleset exists');

        $this->withSession(['admin_id' => 2, 'role' => 'encoder'])
            ->get('http://localhost/head_admin/dss-policy')
            ->assertForbidden();

        $this->withSession(['admin_id' => 2, 'role' => 'encoder'])
            ->get('http://localhost/head_admin/dss-reports')
            ->assertForbidden();

        $this->withSession(['admin_id' => 3, 'role' => 'system_admin'])
            ->get('http://localhost/head_admin/dss-policy')
            ->assertForbidden();
    }

    public function test_head_approval_saves_a_versioned_validated_ruleset_and_reference(): void
    {
        $payload = app(BeneficiaryPrioritizationService::class)->proposedRuleset('general');

        $this->withSession(['admin_id' => 1, 'role' => 'head_admin'])
            ->post('http://localhost/head_admin/dss-policy/approve', [
                'program_key' => 'general',
                'notes' => 'Approved in the local policy review meeting.',
                'approval_reference' => 'OSCA-MINUTES-2026-10',
                'policy_reviewed' => '1',
                'weights' => $payload['weights'],
                'thresholds' => $payload['thresholds'],
                'priority_bands' => $payload['priority_bands'],
                'assistance_terms_csv' => '',
                'low_income_terms_csv' => implode(', ', $payload['low_income_terms']),
                'other_income_terms_csv' => implode(', ', $payload['other_income_terms']),
            ])
            ->assertRedirect(route('admin.head.dss_policy'));

        $approval = DB::table('dss_policy_approvals')->where('program_key', 'general')->first();
        $this->assertNotNull($approval);
        $this->assertSame(1, $approval->approved_by);
        $this->assertSame('OSCA-MINUTES-2026-10', $approval->approval_reference);
        $this->assertNotNull($approval->approved_at);
        $this->assertSame('approved', app(BeneficiaryPrioritizationService::class)->policyStatus('general'));
    }

    public function test_invalid_priority_cutoffs_are_rejected_without_approval(): void
    {
        $payload = app(BeneficiaryPrioritizationService::class)->proposedRuleset('general');
        $this->withSession(['admin_id' => 1, 'role' => 'head_admin'])
            ->from('http://localhost/head_admin/dss-policy')
            ->post('http://localhost/head_admin/dss-policy/approve', [
                'program_key' => 'general',
                'notes' => 'This must fail because the bands overlap.',
                'approval_reference' => 'OSCA-MINUTES-TEST',
                'policy_reviewed' => '1',
                'weights' => $payload['weights'],
                'thresholds' => $payload['thresholds'],
                'priority_bands' => ['high' => 70, 'medium' => 80],
                'assistance_terms_csv' => '',
                'low_income_terms_csv' => implode(', ', $payload['low_income_terms']),
                'other_income_terms_csv' => implode(', ', $payload['other_income_terms']),
            ])
            ->assertSessionHasErrors('weights');

        $this->assertSame(0, DB::table('dss_policy_approvals')->count());
    }

    public function test_ranking_filters_current_assessments_and_keeps_missing_records_visible(): void
    {
        $this->createRankingTables();
        $payload = app(BeneficiaryPrioritizationService::class)->proposedRuleset('general');
        $service = app(BeneficiaryPrioritizationService::class);
        $hash = $service->hashRulesetPayload($payload);
        DB::table('dss_policy_approvals')->insert([
            'program_key' => 'general',
            'ruleset_version' => 'osca-dss-v1',
            'ruleset_hash' => $hash,
            'ruleset_payload' => json_encode($payload),
            'status' => 'approved',
            'approved_by' => 1,
            'approval_reference' => 'TEST-APPROVAL',
            'approved_at' => now(),
            'created_at' => now(),
        ]);
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Bansud']);
        DB::table('seniors')->insert([
            [
                'id' => 10,
                'first_name' => 'Incomplete',
                'last_name' => 'Record',
                'osca_id_no' => 'OSCA-10',
                'barangay_id' => 1,
                'age' => 75,
                'birthdate' => '1928-01-01',
                'ip_status' => 'No',
                'status' => 'Approved',
                'active' => 1,
                'is_deceased' => 0,
            ],
            [
                'id' => 11,
                'first_name' => 'Unassessed',
                'last_name' => 'Record',
                'osca_id_no' => 'OSCA-11',
                'barangay_id' => 1,
                'age' => 80,
                'birthdate' => '1956-01-01',
                'ip_status' => 'Yes',
                'status' => 'Approved',
                'active' => 1,
                'is_deceased' => 0,
            ],
            [
                'id' => 12,
                'first_name' => 'Inactive',
                'last_name' => 'Record',
                'osca_id_no' => 'OSCA-12',
                'barangay_id' => 1,
                'age' => 80,
                'birthdate' => null,
                'ip_status' => 'No',
                'status' => 'Approved',
                'active' => 0,
                'is_deceased' => 0,
            ],
        ]);
        DB::table('beneficiary_priorities')->insert([
            'senior_id' => 10,
            'program_key' => 'general',
            'score' => 40,
            'priority_band' => 'Medium',
            'reasons' => json_encode(['Annual income matches an approved low-income category. (+25 points)']),
            'missing_data' => json_encode(['pension_status']),
            'eligibility_status' => 'not_assessed',
            'eligibility_reasons' => json_encode(['Confirm program requirements separately.']),
            'data_quality_flags' => json_encode([]),
            'explanation' => 'Incomplete inputs may change this advisory score.',
            'rule_version' => 'osca-dss-v1',
            'ruleset_hash' => $hash,
            'calculated_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession(['admin_id' => 1, 'role' => 'head_admin'])
            ->get('http://localhost/head_admin/beneficiary-ranking?program_key=general&assessment_status=incomplete')
            ->assertOk()
            ->assertSee('Record, Incomplete')
            ->assertSee('40/100')
            ->assertSee('Program eligibility')
            ->assertDontSee('Inactive Record')
            ->assertDontSee('Unassessed Record');

        $this->withSession(['admin_id' => 1, 'role' => 'head_admin'])
            ->get('http://localhost/head_admin/beneficiary-ranking?program_key=general&assessment_status=not_assessed')
            ->assertOk()
            ->assertSee('Record, Unassessed')
            ->assertDontSee('Record, Incomplete');

        DB::table('seniors')->insert([
            'id' => 13,
            'first_name' => 'Younger',
            'last_name' => 'Record',
            'osca_id_no' => 'OSCA-13',
            'barangay_id' => 1,
            'age' => 80,
            'birthdate' => '1946-01-01',
            'ip_status' => 'No',
            'status' => 'Approved',
            'active' => 1,
            'is_deceased' => 0,
        ]);

        DB::table('seniors')->where('ip_status', 'Yes')->update(['ip_verified_at' => now()]);

        $this->withSession(['admin_id' => 1, 'role' => 'head_admin'])
            ->get('http://localhost/head_admin/beneficiary-ranking?program_key=general')
            ->assertOk()
            ->assertSeeInOrder(['Record, Unassessed', 'Record, Incomplete', 'Record, Younger'])
            ->assertSee('Verified IP seniors come first')
            ->assertSee('Verified IP (priority)');

    }

    public function test_senior_assistant_does_not_disclose_a_dss_score(): void
    {
        $this->createRankingTables();
        DB::table('seniors')->insert([
            'id' => 20,
            'first_name' => 'Senior',
            'last_name' => 'Citizen',
            'status' => 'Approved',
            'active' => 1,
            'is_deceased' => 0,
        ]);

        $this->withSession(['senior_id' => 20])
            ->postJson('http://localhost/senior/assistant/decision-support', [
                'body' => 'Please show my priority score',
            ])
            ->assertOk()
            ->assertJsonMissingPath('priority')
            ->assertJsonPath('answer', 'OSCA personnel review assistance priority assessments. This assistant cannot show a DSS score or decide eligibility. Please review the official requirements on Services or ask OSCA about your application.');
    }

    public function test_dss_report_aggregates_current_database_records_without_health_details(): void
    {
        $this->createRankingTables();
        $service = app(BeneficiaryPrioritizationService::class);
        $payload = $service->proposedRuleset('general');
        $hash = $service->hashRulesetPayload($payload);
        DB::table('dss_policy_approvals')->insert([
            'program_key' => 'general',
            'ruleset_version' => 'osca-dss-v1',
            'ruleset_hash' => $hash,
            'ruleset_payload' => json_encode($payload),
            'status' => 'approved',
            'approved_by' => 1,
            'approval_reference' => 'TEST-REPORT',
            'approved_at' => now(),
            'created_at' => now(),
        ]);
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Bansud']);
        DB::table('seniors')->insert([
            'id' => 30,
            'first_name' => 'Report',
            'last_name' => 'Senior',
            'barangay_id' => 1,
            'age' => 80,
            'status' => 'Approved',
            'active' => 1,
            'is_deceased' => 0,
        ]);
        DB::table('beneficiary_priorities')->insert([
            'senior_id' => 30,
            'program_key' => 'general',
            'score' => 80,
            'priority_band' => 'High',
            'reasons' => json_encode(['Test factor']),
            'missing_data' => json_encode([]),
            'eligibility_status' => 'not_assessed',
            'eligibility_reasons' => json_encode([]),
            'data_quality_flags' => json_encode([]),
            'explanation' => 'Advisory test snapshot',
            'rule_version' => 'osca-dss-v1',
            'ruleset_hash' => $hash,
            'calculated_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('senior_assistances')->insert([
            'senior_id' => 30,
            'assistance_type' => 'Food assistance',
            'needed_gov' => 1,
            'needed_ngo' => 0,
        ]);

        $this->withSession(['admin_id' => 1, 'role' => 'head_admin'])
            ->get('http://localhost/head_admin/dss-reports?program_key=general')
            ->assertOk()
            ->assertSee('Current assessments')
            ->assertSee('High priority')
            ->assertSee('1')
            ->assertSee('Bansud')
            ->assertSee('Food assistance')
            ->assertSee('contains no individual health details')
            ->assertDontSee('Diabetes Mellitus');
    }

    private function createRankingTables(): void
    {
        Schema::create('barangays', function ($table) {
            $table->increments('id');
            $table->string('name');
        });
        Schema::create('seniors', function ($table) {
            $table->increments('id');
            $table->string('osca_id_no')->nullable();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->unsignedInteger('barangay_id')->nullable();
            $table->unsignedInteger('age')->nullable();
            $table->date('birthdate')->nullable();
            $table->string('ip_status')->nullable();
            $table->timestamp('ip_verified_at')->nullable();
            $table->string('status');
            $table->boolean('active');
            $table->boolean('is_deceased');
            $table->string('account_claim_status')->default('active');
        });
        Schema::create('beneficiary_priorities', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('program_key', 100);
            $table->unsignedSmallInteger('score');
            $table->string('priority_band', 30);
            $table->json('reasons');
            $table->json('missing_data')->nullable();
            $table->string('eligibility_status', 20)->default('not_assessed');
            $table->json('eligibility_reasons')->nullable();
            $table->json('data_quality_flags')->nullable();
            $table->text('explanation')->nullable();
            $table->string('rule_version', 50);
            $table->string('ruleset_hash', 64)->nullable();
            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();
        });
        Schema::create('dss_ranking_runs', function ($table) {
            $table->id();
            $table->string('program_key', 100);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->unsignedInteger('beneficiary_count');
            $table->string('ruleset_version', 50);
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('senior_assistances', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('assistance_type', 100);
            $table->boolean('needed_gov')->nullable();
            $table->boolean('needed_ngo')->nullable();
        });
    }
}
