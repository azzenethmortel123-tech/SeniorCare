<?php

namespace Tests\Feature;

use App\Services\SupportDesk;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SupportDeskTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Mail::fake();
        \Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());

        Schema::create('barangays', function ($t) { $t->id(); $t->string('name'); });
        Schema::create('seniors', function ($t) {
            $t->id();
            $t->string('first_name');
            $t->string('middle_name')->nullable();
            $t->string('last_name');
            $t->string('osca_id_no')->nullable();
            $t->string('osca_id_normalized')->nullable();
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->date('birthdate')->nullable();
            $t->unsignedBigInteger('barangay_id')->nullable();
            $t->string('username')->nullable();
            $t->string('password')->nullable();
            $t->string('status')->default('Approved');
            $t->string('account_claim_status')->default('active');
            $t->boolean('active')->default(true);
            $t->boolean('is_deceased')->default(false);
            $t->string('deactivation_reason')->nullable();
            $t->timestamp('deactivated_at')->nullable();
            $t->timestamps();
        });
        Schema::create('support_tickets', function ($t) {
            $t->id();
            $t->string('ticket_no', 20)->unique();
            $t->unsignedBigInteger('senior_id')->nullable();
            $t->string('name', 150);
            $t->string('osca_id_no', 80)->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('email')->nullable();
            $t->string('category', 30)->default('inquiry');
            $t->text('message');
            $t->string('source', 20)->default('portal');
            $t->unsignedBigInteger('application_id')->nullable();
            $t->string('status', 20)->default('open');
            $t->unsignedBigInteger('assigned_to')->nullable();
            $t->timestamp('escalated_at')->nullable();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamps();
        });
        Schema::create('support_ticket_messages', function ($t) {
            $t->id();
            $t->unsignedBigInteger('ticket_id');
            $t->string('author_type', 20);
            $t->unsignedBigInteger('author_id')->nullable();
            $t->string('author_name', 150)->nullable();
            $t->text('body');
            $t->boolean('internal')->default(false);
            $t->string('sent_via', 20)->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('service_applications', function ($t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->string('service_name');
            $t->string('status')->default('Pending');
            $t->string('step_status')->default('Pending');
            $t->timestamp('applied_at')->nullable();
            $t->timestamps();
        });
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
        Schema::create('system_settings', function ($t) {
            $t->id();
            $t->string('setting_key')->unique();
            $t->text('setting_value')->nullable();
            $t->timestamps();
        });
        Schema::create('system_activity_logs', function ($t) {
            $t->id();
            $t->unsignedBigInteger('actor_admin_id')->nullable();
            $t->string('actor_name')->nullable();
            $t->string('action');
            $t->string('target_type')->nullable();
            $t->string('target_id')->nullable();
            $t->string('target_name')->nullable();
            $t->text('description')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('account_lockouts', function ($t) {
            $t->id();
            $t->string('account_table');
            $t->unsignedBigInteger('account_id');
            $t->unsignedInteger('failed_attempts')->default(0);
            $t->timestamp('locked_until')->nullable();
            $t->timestamps();
        });
        DB::table('barangays')->insert([['id' => 1, 'name' => 'Poblacion'], ['id' => 2, 'name' => 'Bato']]);
    }

    private function senior(array $overrides = []): int
    {
        return DB::table('seniors')->insertGetId($overrides + [
            'first_name' => 'Ana', 'last_name' => 'Santos', 'osca_id_no' => 'BAN-0123', 'osca_id_normalized' => 'BAN0123',
            'email' => 'ana@example.test', 'phone' => '09171234567', 'birthdate' => '1950-01-01', 'barangay_id' => 1,
            'username' => 'ana', 'password' => Hash::make('Secret-123'),
        ]);
    }

    private function fileTicket(array $overrides = [])
    {
        return $this->postJson(route('help.store'), $overrides + [
            'name' => 'Ana Santos', 'osca_id_no' => 'ban 0123', 'phone' => '09171234567',
            'category' => 'archived', 'message' => 'Hindi ako makapasok, buhay pa po ako.', 'source' => 'archived',
        ]);
    }

    public function test_a_concern_becomes_a_ticket_with_a_random_number_linked_to_the_record(): void
    {
        $seniorId = $this->senior();

        $this->postJson(route('help.store'), ['name' => 'Ana', 'category' => 'inquiry', 'message' => 'Tanong lang po ito.'])
            ->assertStatus(422)->assertJsonValidationErrors(['osca_id_no', 'phone']);

        $response = $this->fileTicket()->assertOk();
        $ticketNo = $response->json('ticket_no');
        $this->assertMatchesRegularExpression('/^SC-[A-HJ-NP-Z2-9]{6}$/', $ticketNo);

        $ticket = DB::table('support_tickets')->first();
        $this->assertSame($seniorId, (int) $ticket->senior_id);
        $this->assertSame('ana@example.test', $ticket->email, 'Answers go to the email on the record.');
        $this->assertTrue(DB::table('notifications')->where('recipient_role', 'support_agent')->exists());
        Mail::assertSent(\App\Mail\SeniorInformationMail::class, fn ($mail) => $mail->hasTo('ana@example.test'));
        $this->assertNotSame($ticketNo, SupportDesk::newTicketNo());
    }

    public function test_tracking_shows_status_and_answers_but_not_internal_notes(): void
    {
        $this->senior();
        $ticketNo = $this->fileTicket()->json('ticket_no');
        $ticket = DB::table('support_tickets')->first();

        session(['role' => 'support_agent', 'admin_id' => 9, 'full_name' => 'Agent']);
        SupportDesk::reply($ticket, 'Internal: check with Encoder.', 'agent', null, true);
        SupportDesk::reply(DB::table('support_tickets')->first(), 'Inaasikaso na po namin.', 'agent');

        $this->get(route('help.track', ['ticket' => strtolower(str_replace('-', '', $ticketNo))]))
            ->assertOk()
            ->assertSee($ticketNo)
            ->assertSee('Inaasikaso na po namin.')
            ->assertSee('Inaasikaso')
            ->assertDontSee('Internal: check with Encoder.');
        $this->get(route('help.track', ['ticket' => 'SC-ZZZZZZ']))->assertOk()->assertSee('Walang ticket na SC-ZZZZZZ');
    }

    public function test_agent_answers_and_escalates_and_the_system_admin_restores_access(): void
    {
        $seniorId = $this->senior(['active' => 0, 'is_deceased' => 1, 'deactivation_reason' => 'Deceased']);
        $this->fileTicket();
        $id = DB::table('support_tickets')->value('id');

        $agent = fn () => $this->withoutMiddleware()->withSession(['role' => 'support_agent', 'admin_id' => 9]);
        $agent()->get(route('admin.support.index'))->assertOk()->assertSee(DB::table('support_tickets')->value('ticket_no'));
        $agent()->get(route('admin.support.show', $id))->assertOk()->assertSee('Send to System Admin')->assertDontSee('Restore account access');
        $agent()->post(route('admin.support.reply', $id), ['body' => 'Titingnan po namin.'])->assertSessionHas('success');
        $this->assertSame('in_progress', DB::table('support_tickets')->value('status'));

        $agent()->post(route('admin.support.escalate', $id), ['note' => 'Buhay pa raw; please restore.'])->assertSessionHas('success');
        $this->assertSame('escalated', DB::table('support_tickets')->value('status'));
        $this->assertTrue(DB::table('notifications')->where('recipient_role', 'system_admin')->where('type', 'support_ticket_escalated')->exists());

        $system = fn () => $this->withoutMiddleware()->withSession(['role' => 'system_admin', 'admin_id' => 1]);
        $system()->get(route('admin.system.support.show', $id))->assertOk()->assertSee('Restore account access');
        $system()->post(route('admin.system.support.restore', $id))->assertSessionHas('success');

        $senior = DB::table('seniors')->find($seniorId);
        $this->assertSame(1, (int) $senior->active);
        $this->assertSame(0, (int) $senior->is_deceased);
        $this->assertNull($senior->deactivation_reason);
        $this->assertSame('resolved', DB::table('support_tickets')->value('status'));

        $this->assertContains('admin.role:support_agent', Route::getRoutes()->getByName('admin.support.reply')->gatherMiddleware());
        $this->assertContains('admin.role:system_admin', Route::getRoutes()->getByName('admin.system.support.restore')->gatherMiddleware());
    }

    public function test_system_admin_corrects_the_record_and_emails_a_temporary_password(): void
    {
        $seniorId = $this->senior();
        $this->fileTicket(['category' => 'record']);
        $id = DB::table('support_tickets')->value('id');
        $system = fn () => $this->withoutMiddleware()->withSession(['role' => 'system_admin', 'admin_id' => 1]);

        $system()->post(route('admin.system.support.record', $id), [
            'first_name' => 'Anna', 'last_name' => 'Santos', 'birthdate' => '1950-01-02', 'barangay_id' => 2,
        ])->assertSessionHas('success');
        $senior = DB::table('seniors')->find($seniorId);
        $this->assertSame('Anna', $senior->first_name);
        $this->assertSame(2, (int) $senior->barangay_id);

        $old = $senior->password;
        $system()->post(route('admin.system.support.reset_password', $id))->assertSessionHas('success');
        $this->assertNotSame($old, DB::table('seniors')->find($seniorId)->password);
        Mail::assertSent(\App\Mail\SeniorTemporaryPasswordMail::class);
    }

    public function test_archived_senior_cannot_sign_in_and_is_offered_a_complaint(): void
    {
        $this->senior(['active' => 0, 'deactivation_reason' => 'Transferred']);

        $this->from(route('senior.login.form'))
            ->post(route('senior.login'), ['username' => 'ana', 'password' => 'Secret-123'])
            ->assertRedirect(route('senior.login.form'))
            ->assertSessionHasErrors('archived');
        $this->assertNull(session('senior_id'));

        $this->withSession(['errors' => (new \Illuminate\Support\ViewErrorBag())->put('default', new \Illuminate\Support\MessageBag(['archived' => 'x']))])
            ->get(route('senior.login.form'))
            ->assertOk()
            ->assertSee('You are no longer eligible to use SeniorCare')
            ->assertSee('data-help-category="archived"', false);
    }
}
