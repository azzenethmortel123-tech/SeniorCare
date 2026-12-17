<?php

namespace Tests\Feature;

use App\Services\SeniorDigitalId;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SeniorDigitalIdTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('barangays', fn (Blueprint $t) => [$t->id(), $t->string('name')]);
        Schema::create('sitio_zones', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('barangay_id'), $t->string('name')]);
        Schema::create('seniors', function (Blueprint $t) {
            $t->id();
            $t->string('osca_id_no')->nullable();
            $t->string('first_name');
            $t->string('middle_name')->nullable();
            $t->string('last_name');
            $t->date('birthdate')->nullable();
            $t->integer('age')->nullable();
            $t->string('gender')->nullable();
            $t->unsignedBigInteger('barangay_id')->nullable();
            $t->unsignedBigInteger('sitio_zone_id')->nullable();
            $t->string('address_line')->nullable();
            $t->string('status')->default('Approved');
            $t->boolean('active')->default(1);
            $t->boolean('is_deceased')->default(0);
            $t->date('osca_id_issued_on')->nullable();
            $t->boolean('osca_id_issued_on_to_check')->default(0);
            $t->string('account_claim_status')->default('active');
        });
        Schema::create('senior_documents', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('senior_id'), $t->string('doc_type'), $t->string('file_path')]);
        Schema::create('senior_id_handoffs', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('senior_id'), $t->timestamp('id_ready_at')->nullable(), $t->timestamps()]);
        Schema::create('barangay_admin_accounts', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('barangay_id'), $t->string('role')->default('barangay_admin'), $t->string('status')->default('Active'), $t->timestamp('archived_at')->nullable()]);
        Schema::create('system_activity_logs', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('actor_admin_id')->nullable(), $t->string('actor_name')->nullable(), $t->string('action'), $t->string('target_type')->nullable(), $t->unsignedBigInteger('target_id')->nullable(), $t->string('target_name')->nullable(), $t->text('description')->nullable(), $t->timestamp('created_at')->nullable()]);
        Schema::create('osca_members', function (Blueprint $t) {
            $t->id();
            $t->string('group_key');
            $t->string('position');
            $t->string('member_name');
            $t->timestamp('archived_at')->nullable();
        });

        DB::table('barangays')->insert(['id' => 1, 'name' => 'Poblacion']);
        DB::table('sitio_zones')->insert(['id' => 1, 'barangay_id' => 1, 'name' => 'Zone 1']);
        DB::table('osca_members')->insert([
            ['group_key' => 'office_leader', 'position' => 'OSCA Head', 'member_name' => 'Gavina C. Cay', 'archived_at' => null],
            ['group_key' => 'executive', 'position' => 'Municipal Mayor', 'member_name' => 'Old Mayor', 'archived_at' => now()],
            ['group_key' => 'executive', 'position' => 'Municipal Mayor', 'member_name' => 'Ronaldo M. Morada', 'archived_at' => null],
        ]);
        DB::table('seniors')->insert([
            ['id' => 1, 'osca_id_no' => 'BAN-0042', 'first_name' => 'Ana', 'middle_name' => 'Reyes', 'last_name' => 'Santos', 'birthdate' => '1950-03-15', 'gender' => 'Female', 'barangay_id' => 1, 'sitio_zone_id' => 1, 'address_line' => 'Purok 3', 'status' => 'Approved'],
            ['id' => 2, 'osca_id_no' => null, 'first_name' => 'Ben', 'middle_name' => null, 'last_name' => 'Cruz', 'birthdate' => '1955-01-01', 'gender' => 'Male', 'barangay_id' => 1, 'sitio_zone_id' => null, 'address_line' => null, 'status' => 'Pending'],
        ]);
        DB::table('senior_id_handoffs')->insert(['senior_id' => 1, 'created_at' => '2026-11-02 09:00:00', 'updated_at' => '2026-11-02 09:00:00']);
    }

    public function test_the_id_is_filled_from_the_senior_record(): void
    {
        $id = SeniorDigitalId::for(DB::table('seniors')->find(1));

        $this->assertSame('BAN-0042', $id['controlNo']);
        $this->assertSame('November 02, 2026', $id['dateIssued']);
        $this->assertSame('ANA REYES SANTOS', $id['name']);
        $this->assertSame('PUROK 3, ZONE 1, BRGY. POBLACION', $id['address']);
        $this->assertStringStartsWith('March 15, 1950 / ', $id['birth']);
        $this->assertSame('FEMALE', $id['sex']);
        $this->assertSame([
            ['name' => 'GAVINA C. CAY', 'position' => 'OSCA HEAD'],
            ['name' => 'HON. RONALDO M. MORADA', 'position' => 'MUNICIPAL MAYOR'],
        ], $id['officials'], 'Archived officials are skipped and the mayor gets "HON."');
    }

    public function test_no_id_until_approved_with_an_osca_number(): void
    {
        $this->assertNull(SeniorDigitalId::for(DB::table('seniors')->find(2)));

        DB::table('seniors')->where('id', 1)->update(['status' => 'Deactivated']);
        $this->assertNull(SeniorDigitalId::for(DB::table('seniors')->find(1)));
    }

    public function test_the_pop_up_shows_both_sides_or_a_not_yet_message(): void
    {
        $html = Blade::render("@include('senior.partials.digital_id', ['senior' => \$senior])", ['senior' => DB::table('seniors')->find(1)]);
        $this->assertStringContainsString('data-sid-open', $html);
        $this->assertStringContainsString('MUNICIPALITY OF BANSUD', $html);
        $this->assertStringContainsString('ANA REYES SANTOS', $html);
        $this->assertStringContainsString('PUROK 3, ZONE 1, BRGY. POBLACION', $html);
        $this->assertStringContainsString(', BANSUD, ORIENTAL MINDORO', $html);
        $this->assertStringContainsString('<span>THIS CARD IS NON-</span><span>TRANSFERABLE AND</span>', $html);
        $this->assertStringContainsString('BENEFITS AND PRIVILEGES UNDER RA 9994', $html);
        $this->assertStringContainsString('20% discount for medicines', $html);
        $this->assertStringContainsString('Persons and Corporation violating RA 9994 shall be penalized.', $html);
        $this->assertStringContainsString('HON. RONALDO M. MORADA', $html);
        $this->assertStringContainsString('data-sid-flip', $html);
        $this->assertStringContainsString('Signature/Thumbmark', $html);

        $pending = Blade::render("@include('senior.partials.digital_id', ['senior' => \$senior])", ['senior' => DB::table('seniors')->find(2)]);
        $this->assertStringContainsString('Wala pa po kayong OSCA ID', $pending);
        $this->assertStringNotContainsString('MUNICIPALITY OF BANSUD', $pending);
        $this->assertStringNotContainsString('class="sid-flip"', $pending);
    }

    public function test_date_issued_comes_from_the_card_then_the_day_the_id_was_made(): void
    {
        // Made by the system: the day it was marked ready wins over the day its number was given.
        DB::table('senior_id_handoffs')->where('senior_id', 1)->update(['id_ready_at' => '2026-11-20 10:00:00']);
        $this->assertSame('November 20, 2026', SeniorDigitalId::for(DB::table('seniors')->find(1))['dateIssued']);

        // The date written on the physical card wins.
        DB::table('seniors')->where('id', 1)->update(['osca_id_issued_on' => '2026-02-20']);
        $this->assertSame('February 20, 2026', SeniorDigitalId::for(DB::table('seniors')->find(1))['dateIssued']);

        // An existing senior with no system record has none yet.
        DB::table('senior_id_handoffs')->delete();
        DB::table('seniors')->where('id', 1)->update(['osca_id_issued_on' => null]);
        $this->assertNull(SeniorDigitalId::for(DB::table('seniors')->find(1))['dateIssued']);
    }

    public function test_encoder_or_own_barangay_records_the_date_issued_with_an_audit_entry(): void
    {
        DB::table('barangay_admin_accounts')->insert([['id' => 31, 'barangay_id' => 1], ['id' => 32, 'barangay_id' => 2]]);
        $post = fn (array $session, string $date) => $this->withoutMiddleware()->withSession($session)
            ->from('/admin/seniors/1/profile')
            ->post(route('admin.seniors.osca_id_issued', 1), ['osca_id_issued_on' => $date]);

        $post(['role' => 'encoder', 'admin_id' => 2], '2026-02-20')->assertRedirect('/admin/seniors/1/profile');
        $this->assertSame('2026-02-20', substr((string) DB::table('seniors')->where('id', 1)->value('osca_id_issued_on'), 0, 10));
        $this->assertStringContainsString('Feb 20, 2026', (string) DB::table('system_activity_logs')->where('action', 'osca_id_issued_on_updated')->value('description'));

        $this->flushSession();
        $post(['role' => 'encoder', 'admin_id' => 2], now()->addDay()->toDateString())->assertSessionHasErrors('osca_id_issued_on');
        $this->flushSession();
        // Another barangay's admin cannot reach this senior.
        $post(['role' => 'barangay_admin', 'admin_id' => 32, 'account_source' => 'barangay_admin'], '2026-01-01')->assertNotFound();
        $this->flushSession();
        $post(['role' => 'barangay_admin', 'admin_id' => 31, 'account_source' => 'barangay_admin'], '2026-01-05')->assertRedirect();
        $this->assertSame('2026-01-05', substr((string) DB::table('seniors')->where('id', 1)->value('osca_id_issued_on'), 0, 10));
    }

    public function test_a_date_given_by_the_senior_is_confirmed_or_corrected_by_the_office(): void
    {
        DB::table('barangay_admin_accounts')->insert([['id' => 31, 'barangay_id' => 1], ['id' => 32, 'barangay_id' => 2]]);
        DB::table('seniors')->where('id', 1)->update(['osca_id_issued_on' => '2026-02-20', 'osca_id_issued_on_to_check' => 1]);
        $as = fn (array $session) => $this->withoutMiddleware()->withSession($session)->from('/admin/seniors/1/profile');

        // Counted on the to-do of the Encoder and of the senior's own Barangay only.
        $todo = fn (array $session) => collect($this->withSession($session)->app->make(\App\Services\AdminTodoList::class)->forCurrentAdmin());
        session(['role' => 'encoder', 'admin_id' => 2]);
        $this->assertSame(1, $todo(['role' => 'encoder', 'admin_id' => 2])->firstWhere('key', 'encoder_issued_on_check')['count'] ?? null);

        $as(['role' => 'barangay_admin', 'admin_id' => 32])->post(route('admin.seniors.osca_id_issued', 1), ['confirm' => '1'])->assertNotFound();
        $this->flushSession();
        $as(['role' => 'barangay_admin', 'admin_id' => 31])->post(route('admin.seniors.osca_id_issued', 1), ['confirm' => '1'])
            ->assertRedirect('/admin/seniors/1/profile')->assertSessionHas('status', 'Date Issued confirmed.');
        $senior = DB::table('seniors')->find(1);
        $this->assertSame(['2026-02-20', 0], [substr((string) $senior->osca_id_issued_on, 0, 10), (int) $senior->osca_id_issued_on_to_check]);
        $this->assertStringContainsString('confirmed', (string) DB::table('system_activity_logs')->where('action', 'osca_id_issued_on_verified')->value('description'));

        // Nothing left to confirm; a correction also clears the check.
        $this->flushSession();
        $as(['role' => 'encoder', 'admin_id' => 2])->post(route('admin.seniors.osca_id_issued', 1), ['confirm' => '1'])->assertStatus(422);
        DB::table('seniors')->where('id', 1)->update(['osca_id_issued_on_to_check' => 1]);
        $this->flushSession();
        $as(['role' => 'encoder', 'admin_id' => 2])->post(route('admin.seniors.osca_id_issued', 1), ['osca_id_issued_on' => '2026-02-02'])->assertRedirect();
        $this->assertSame(0, (int) DB::table('seniors')->where('id', 1)->value('osca_id_issued_on_to_check'));
    }

    public function test_a_copy_saved_at_registration_asks_only_for_the_date(): void
    {
        DB::table('senior_id_handoffs')->delete();
        $render = fn () => Blade::render("@include('senior.partials.digital_id', ['senior' => \$senior])", ['senior' => DB::table('seniors')->find(1)]);

        // No copy yet: upload the ID with its date.
        $this->assertStringContainsString('add=osca_id', $render());

        // Saved at registration as a valid ID "Senior Citizens ID (OSCA)": only the date is asked.
        DB::table('senior_documents')->insert(['senior_id' => 1, 'doc_type' => 'Valid ID - Senior Citizens ID (OSCA)', 'file_path' => 'documents/a.jpg']);
        $html = $render();
        $this->assertStringContainsString('add=osca_date', $html);
        $this->assertStringNotContainsString('I-upload ang kopya', $html);

        $this->withSession(['senior_id' => 1, 'role' => 'senior'])
            ->post(route('senior.osca_id_date'), ['osca_id_issued_on' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors('osca_id_issued_on');
        $this->post(route('senior.osca_id_date'), ['osca_id_issued_on' => '2026-02-20'])->assertRedirect(route('senior.profile'));

        $senior = DB::table('seniors')->find(1);
        $this->assertSame(['2026-02-20', 1], [substr((string) $senior->osca_id_issued_on, 0, 10), (int) $senior->osca_id_issued_on_to_check]);
        $this->assertNotNull(DB::table('system_activity_logs')->where('action', 'osca_id_issued_on_recorded')->first());

        // Once saved, only OSCA or the Barangay changes it.
        $this->post(route('senior.osca_id_date'), ['osca_id_issued_on' => '2026-03-01']);
        $this->assertSame('2026-02-20', substr((string) DB::table('seniors')->where('id', 1)->value('osca_id_issued_on'), 0, 10));
    }

    public function test_the_date_read_from_the_osca_id_at_registration_is_saved_for_checking(): void
    {
        $request = fn (array $input) => \Illuminate\Http\Request::create('/', 'POST', $input);
        $osca = \App\Services\SeniorIdentityVerification::OSCA_ID_TYPE;

        // Another kind of ID, a future date or a birthday-like date: nothing saved.
        \App\Services\RequirementDocuments::recordOscaIdIssued($request(['valid_id_type' => 'UMID', 'valid_id_issued_on' => '2026-02-20']), 1);
        \App\Services\RequirementDocuments::recordOscaIdIssued($request(['valid_id_type' => $osca, 'valid_id_issued_on' => now()->addDay()->toDateString()]), 1);
        \App\Services\RequirementDocuments::recordOscaIdIssued($request(['valid_id_type' => $osca, 'valid_id_issued_on' => '1958-04-23']), 1);
        $this->assertNull(DB::table('seniors')->where('id', 1)->value('osca_id_issued_on'));

        \App\Services\RequirementDocuments::recordOscaIdIssued($request(['valid_id_type' => $osca, 'valid_id_issued_on' => '2026-02-20']), 1);
        $senior = DB::table('seniors')->find(1);
        $this->assertSame(['2026-02-20', 1], [substr((string) $senior->osca_id_issued_on, 0, 10), (int) $senior->osca_id_issued_on_to_check]);
        $this->assertStringContainsString('read from the OSCA ID', (string) DB::table('system_activity_logs')->where('action', 'osca_id_issued_on_recorded')->value('description'));

        // A date already recorded is kept.
        \App\Services\RequirementDocuments::recordOscaIdIssued($request(['valid_id_type' => $osca, 'valid_id_issued_on' => '2025-01-01']), 1);
        $this->assertSame('2026-02-20', substr((string) DB::table('seniors')->where('id', 1)->value('osca_id_issued_on'), 0, 10));
    }
}
