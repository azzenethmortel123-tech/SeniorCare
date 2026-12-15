<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** The chatbot's guided answers: service requirements for anyone, request status for the signed-in senior only. */
class AssistantGuideTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('osca_services', function ($t) {
            $t->id();
            $t->string('slug')->nullable();
            $t->string('title', 150);
            $t->text('description')->nullable();
            $t->string('office', 100)->default('OSCA Office');
            $t->string('form_path')->nullable();
            $t->string('form_name', 150)->nullable();
            $t->string('status', 20)->default('Active');
            $t->timestamps();
        });
        Schema::create('osca_service_requirements', function ($t) {
            $t->id();
            $t->unsignedBigInteger('service_id');
            $t->string('label');
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('seniors', function ($t) {
            $t->id();
            $t->string('first_name')->nullable();
            $t->string('last_name')->nullable();
            $t->string('status')->default('Approved');
        });
        Schema::create('service_applications', function ($t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->string('service_name');
            $t->string('status')->nullable();
            $t->string('step_status')->nullable();
            $t->text('remarks')->nullable();
            $t->text('reject_reason')->nullable();
            $t->text('document_request')->nullable();
            $t->timestamp('document_request_fulfilled_at')->nullable();
            $t->timestamps();
        });
        Schema::create('osca_members', function ($t) {
            $t->id();
            $t->string('group_key', 40);
            $t->string('position', 150);
            $t->string('member_name', 150);
            $t->unsignedInteger('sort_order')->default(0);
            $t->string('photo_path')->nullable();
            $t->timestamp('archived_at')->nullable();
        });

        $id = DB::table('osca_services')->insertGetId(['title' => 'Burial Assistance', 'description' => 'Tulong sa pagpapalibing.', 'status' => 'Active']);
        DB::table('osca_service_requirements')->insert([
            ['service_id' => $id, 'label' => 'Death Certificate', 'sort_order' => 1],
            ['service_id' => $id, 'label' => 'Barangay Certificate', 'sort_order' => 2],
        ]);
        DB::table('osca_services')->insert(['title' => 'Hidden Service', 'status' => 'Inactive']);

        DB::table('seniors')->insert([['id' => 1, 'first_name' => 'Ana', 'last_name' => 'Cruz'], ['id' => 2, 'first_name' => 'Ben', 'last_name' => 'Reyes']]);
        DB::table('service_applications')->insert([
            ['id' => 10, 'senior_id' => 1, 'service_name' => 'Burial Assistance', 'step_status' => 'Ready for Pickup', 'document_request' => null, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 11, 'senior_id' => 2, 'service_name' => 'Medical Assistance', 'step_status' => 'Rejected', 'document_request' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function test_anyone_sees_the_active_services_and_their_requirements(): void
    {
        $services = $this->getJson('/assistant/services')->assertOk()->json('groups');
        $titles = collect($services)->pluck('services')->flatten(1)->pluck('title')->all();
        $this->assertSame(['Burial Assistance'], $titles);

        $slug = collect($services)->pluck('services')->flatten(1)->first()['slug'];
        $this->getJson('/assistant/services/' . $slug)
            ->assertOk()
            ->assertJsonPath('title', 'Burial Assistance')
            ->assertJsonPath('requirements', ['Death Certificate', 'Barangay Certificate']);
    }

    public function test_a_hidden_service_is_not_shown(): void
    {
        $this->getJson('/assistant/services/service-2')->assertNotFound();
        $this->getJson('/assistant/services/nothing-here')->assertNotFound();
    }

    public function test_status_needs_a_signed_in_senior(): void
    {
        $this->getJson('/assistant/my-requests')->assertStatus(401)->assertJsonPath('login', true);
        $this->getJson('/assistant/my-requests/10')->assertStatus(401);
    }

    public function test_a_senior_sees_only_their_own_requests_with_a_plain_explanation(): void
    {
        $this->withSession(['senior_id' => 1])->getJson('/assistant/my-requests')
            ->assertOk()
            ->assertJsonPath('registration.status', 'Approved')
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.service', 'Burial Assistance');

        $this->withSession(['senior_id' => 1])->getJson('/assistant/my-requests/10')
            ->assertOk()
            ->assertJsonPath('step', 'Ready for Pickup')
            ->assertJsonPath('progress', 4)
            ->assertJsonPath('text', 'Handa nang kunin! Pumunta sa opisina dala ang iyong valid ID o OSCA ID.');

        // Another senior's request is not found.
        $this->withSession(['senior_id' => 1])->getJson('/assistant/my-requests/11')->assertNotFound();
    }

    public function test_public_chat_answers_who_the_current_osca_head_is(): void
    {
        DB::table('osca_members')->insert([
            ['group_key' => 'office_leader', 'position' => 'OSCA Head', 'member_name' => 'Current Head', 'sort_order' => 1, 'archived_at' => null],
            ['group_key' => 'office_leader', 'position' => 'OSCA Head', 'member_name' => 'Former Head', 'sort_order' => 2, 'archived_at' => now()],
        ]);

        $this->postJson('/assistant/ask', ['question' => 'Sino ang head ng OSCA?'])
            ->assertOk()
            ->assertJsonPath('answer', 'Ayon sa kasalukuyang OSCA Bansud directory, ang OSCA Head ay Current Head.')
            ->assertJsonPath('link.url', url('osca'));
    }

    public function test_public_chat_answers_service_requirements_from_the_catalog(): void
    {
        $response = $this->postJson('/assistant/ask', ['question' => 'Ano ang requirements ng Burial Assistance?'])->assertOk();

        $this->assertStringContainsString('Mga requirement na nakalista: Death Certificate, Barangay Certificate.', $response->json('answer'));
        $response->assertJsonPath('link.url', url('services'));
    }

    public function test_public_chat_never_returns_a_personal_request_status(): void
    {
        $this->postJson('/assistant/ask', ['question' => 'Ano ang status ng application ko?'])
            ->assertOk()
            ->assertJsonPath('link.url', route('login.choice'))
            ->assertJsonPath('answer', 'Para maprotektahan ang iyong personal na impormasyon, mag-sign in sa Senior Portal para makita ang sariling registration o application status.');
    }

    public function test_public_chat_explains_that_identity_checks_precede_account_setup(): void
    {
        $response = $this->postJson('/assistant/ask', ['question' => 'How do I register online?'])->assertOk();

        $this->assertStringContainsString('live face check', $response->json('answer'));
        $this->assertStringContainsString('saka magpapatuloy sa account setup', $response->json('answer'));
    }

    public function test_public_chat_guides_generic_requirement_questions_to_the_service_list(): void
    {
        $response = $this->postJson('/assistant/ask', ['question' => 'What are the requirements?'])->assertOk();

        $this->assertStringContainsString('Nagkakaiba ang requirements depende sa serbisyo.', $response->json('answer'));
        $this->assertStringContainsString('Burial Assistance', $response->json('answer'));
        $response->assertJsonPath('link.url', url('services'));
    }

    public function test_public_chat_reads_the_question_by_its_meaning_not_a_loose_word(): void
    {
        // "Who can register" is about eligibility, not the OSCA Head.
        $this->assertStringContainsString('60 taong gulang pataas', $this->postJson('/assistant/ask', ['question' => 'Who can register in OSCA?'])->json('answer'));
        $this->assertStringContainsString('60 taong gulang pataas', $this->postJson('/assistant/ask', ['question' => 'Sino ang puwedeng magparehistro?'])->json('answer'));
        // One word of a service name is enough, and "apply" for a service is not registration.
        $this->assertStringContainsString('Death Certificate', $this->postJson('/assistant/ask', ['question' => 'Paano mag apply ng burial?'])->json('answer'));
        // Password, archived account, fees, greetings.
        $this->assertStringContainsString('Nakalimutan ang password?', $this->postJson('/assistant/ask', ['question' => 'Nakalimutan ko ang password ko'])->json('answer'));
        $this->postJson('/assistant/ask', ['question' => 'Na-archive ang account ko'])->assertJsonPath('guide', 'archived');
        $this->assertStringContainsString('Walang bayad', $this->postJson('/assistant/ask', ['question' => 'May bayad ba ang registration?'])->json('answer'));
        $this->postJson('/assistant/ask', ['question' => 'Salamat po'])->assertJsonPath('menu', true);
        // Status goes to the guided flow (sign-in first for the public).
        $this->postJson('/assistant/ask', ['question' => 'Status ng aking request'])->assertJsonPath('guide', 'status');
        // Something it does not know: says so and offers the menu.
        $this->postJson('/assistant/ask', ['question' => 'asdfgh'])->assertJsonPath('menu', true);
    }
}
