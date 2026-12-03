<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SearchSuggestTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('barangays', function ($table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('barangay_admin_accounts', function ($table) {
            $table->id();
            $table->unsignedBigInteger('barangay_id');
            $table->string('role')->default('barangay_admin');
            $table->string('status')->default('Active');
            $table->timestamp('archived_at')->nullable();
        });
        Schema::create('seniors', function ($table) {
            $table->id();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('osca_id_no')->nullable();
            $table->string('status')->default('Approved');
            $table->unsignedBigInteger('barangay_id')->nullable();
        });
        DB::table('barangays')->insert([['id' => 1, 'name' => 'Alcadesma'], ['id' => 2, 'name' => 'Bato']]);
        DB::table('barangay_admin_accounts')->insert(['id' => 7, 'barangay_id' => 2]);
        DB::table('seniors')->insert([
            ['first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'osca_id_no' => '1001', 'barangay_id' => 1],
            ['first_name' => 'Juana', 'last_name' => 'Reyes', 'osca_id_no' => '1002', 'barangay_id' => 2],
            ['first_name' => 'Pedro', 'last_name' => 'Juarez', 'osca_id_no' => '2001', 'barangay_id' => 2],
        ]);
    }

    public function test_suggestions_narrow_while_typing_and_open_the_record(): void
    {
        $head = $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1]);
        $this->assertSame([], $head->getJson(route('admin.search.seniors', ['q' => 'J']))->json(), 'One letter is not enough.');

        $rows = $head->getJson(route('admin.search.seniors', ['q' => 'Ju']))->assertOk()->json();
        $this->assertCount(3, $rows);
        $rows = $head->getJson(route('admin.search.seniors', ['q' => 'Juana']))->json();
        $this->assertSame(['Reyes, Juana'], array_column($rows, 'label'));
        $this->assertSame(route('admin.seniors.show', 2, false), $rows[0]['url']);
        $this->assertStringContainsString('OSCA ID 1002', $rows[0]['sub']);
        $this->assertSame(['Juarez, Pedro'], array_column($head->getJson(route('admin.search.seniors', ['q' => '2001']))->json(), 'label'));
    }

    public function test_barangay_admin_only_sees_their_own_seniors(): void
    {
        $rows = $this->withoutMiddleware()->withSession(['role' => 'barangay_admin', 'admin_id' => 7])
            ->getJson(route('admin.search.seniors', ['q' => 'Ju']))->json();
        $this->assertSame(['Juarez, Pedro', 'Reyes, Juana'], collect($rows)->pluck('label')->sort()->values()->all());
        $this->assertSame(route('barangay.seniors.show', 3, false), collect($rows)->firstWhere('label', 'Juarez, Pedro')['url']);
    }
}
