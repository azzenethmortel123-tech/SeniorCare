<?php

namespace Tests\Feature;

use App\Services\SeniorIdQr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SeniorIdQrTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('barangays', function ($t) { $t->id(); $t->string('name'); });
        Schema::create('admins', function ($t) { $t->id(); $t->string('role'); $t->boolean('active')->default(true); });
        Schema::create('barangay_admin_accounts', function ($t) {
            $t->id(); $t->unsignedBigInteger('barangay_id'); $t->string('role')->default('barangay_admin');
            $t->string('status')->default('Active'); $t->timestamp('archived_at')->nullable();
        });
        Schema::create('seniors', function ($t) {
            $t->id(); $t->unsignedBigInteger('barangay_id'); $t->string('osca_id_no')->nullable();
            $t->string('first_name'); $t->string('middle_name')->nullable(); $t->string('last_name');
            $t->date('birthdate')->nullable(); $t->string('status')->default('Approved'); $t->boolean('active')->default(true);
            $t->boolean('is_deceased')->nullable(); $t->string('deactivation_reason')->nullable();
        });
        Schema::create('senior_documents', function ($t) {
            $t->id(); $t->unsignedBigInteger('senior_id'); $t->string('doc_type'); $t->string('file_path');
        });
        Schema::create('allowance_releases', function ($t) {
            $t->id(); $t->string('title'); $t->date('date_released')->nullable(); $t->boolean('archived')->default(false);
        });
        Schema::create('allowances', function ($t) {
            $t->id(); $t->unsignedBigInteger('allowance_release_id'); $t->unsignedBigInteger('senior_id');
            $t->decimal('amount', 10, 2)->default(0); $t->string('status')->default('Not Yet Claimed');
        });

        DB::table('barangays')->insert([['id' => 4, 'name' => 'Conrazon'], ['id' => 8, 'name' => 'Poblacion']]);
        DB::table('admins')->insert([['id' => 11, 'role' => 'head_admin', 'active' => 1], ['id' => 1, 'role' => 'head_admin', 'active' => 0]]);
        DB::table('barangay_admin_accounts')->insert([['id' => 3, 'barangay_id' => 4], ['id' => 7, 'barangay_id' => 8]]);
        DB::table('seniors')->insert([
            ['id' => 9, 'barangay_id' => 4, 'osca_id_no' => '5608', 'first_name' => 'Minda', 'middle_name' => 'Tatoy', 'last_name' => 'Nisperos', 'birthdate' => '1958-04-23', 'active' => 1],
            ['id' => 10, 'barangay_id' => 4, 'osca_id_no' => '5609', 'first_name' => 'Lito', 'middle_name' => null, 'last_name' => 'Garcia', 'birthdate' => '1950-01-01', 'active' => 0],
        ]);
        DB::table('allowance_releases')->insert(['id' => 1, 'title' => 'Q1 Social Pension', 'date_released' => '2027-01-15']);
        DB::table('allowances')->insert(['allowance_release_id' => 1, 'senior_id' => 9, 'amount' => 3000]);
    }

    private function url(int $id): string
    {
        return SeniorIdQr::url(DB::table('seniors')->find($id));
    }

    public function test_anyone_sees_only_that_the_id_is_valid(): void
    {
        $this->get($this->url(9))->assertOk()
            ->assertSee('Valid OSCA ID')->assertSee('MINDA N.')->assertSee('5608')->assertSee('Conrazon')
            ->assertDontSee('Nisperos')->assertDontSee('Q1 Social Pension')->assertDontSee('1958');

        $this->get($this->url(10))->assertOk()->assertSee('ID Not Active');
    }

    public function test_a_made_up_or_old_code_is_refused(): void
    {
        $this->get('/id/9/' . str_repeat('a', 20))->assertNotFound()->assertSee('Not a Valid QR Code');
        $this->get('/id/10/' . SeniorIdQr::signature(9, '5608'))->assertNotFound();

        $old = $this->url(9);
        DB::table('seniors')->where('id', 9)->update(['osca_id_no' => '7001']); // replaced ID
        $this->get($old)->assertNotFound();
        $this->get($this->url(9))->assertOk()->assertSee('7001');
    }

    public function test_osca_staff_see_the_record_and_the_own_barangay_sees_unclaimed_pension(): void
    {
        $this->withSession(['role' => 'head_admin', 'admin_id' => 11])->get($this->url(9))->assertOk()
            ->assertSee('Nisperos, Minda Tatoy')->assertSee('Apr 23, 1958')->assertSee('Q1 Social Pension')
            ->assertSee(route('admin.seniors.show', 9), false)->assertDontSee('Open Payout Day');

        $this->withSession(['role' => 'barangay_admin', 'admin_id' => 3])->get($this->url(9))->assertOk()
            ->assertSee('Nisperos, Minda Tatoy')->assertSee('Open Payout Day')->assertSee(route('barangay.allowances.payout_day', 1), false);

        // Another barangay, or a turned-off account: only the basic details.
        $this->withSession(['role' => 'barangay_admin', 'admin_id' => 7])->get($this->url(9))->assertOk()
            ->assertSee('MINDA N.')->assertDontSee('Nisperos')->assertSee('not in your barangay');
        $this->withSession(['role' => 'head_admin', 'admin_id' => 1])->get($this->url(9))->assertOk()
            ->assertDontSee('Nisperos')->assertDontSee('not in your barangay');
    }

    public function test_the_qr_holds_the_check_link(): void
    {
        $senior = DB::table('seniors')->find(9);
        $svg = SeniorIdQr::svg($senior);
        $this->assertStringStartsWith('<svg', $svg);
        $this->assertMatchesRegularExpression('#/id/9/[a-f0-9]{20}$#', SeniorIdQr::url($senior));
        $this->assertNull(SeniorIdQr::svg((object) ['id' => 5, 'osca_id_no' => null]));
    }
}
