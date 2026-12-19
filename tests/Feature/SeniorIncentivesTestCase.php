<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Tables and a senior maker shared by the incentive tests. */
abstract class SeniorIncentivesTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Mail::fake();
        \Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());

        Schema::create('barangays', function ($table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('seniors', function ($table) {
            $table->id();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('gender')->nullable();
            $table->string('email')->nullable();
            $table->string('osca_id_no')->nullable();
            $table->date('birthdate')->nullable();
            $table->integer('age')->nullable();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->string('status')->default('Approved');
            $table->boolean('active')->default(true);
            $table->boolean('is_deceased')->default(false);
        });
        Schema::create('service_applications', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('service_slug');
            $table->string('service_name');
            $table->string('status')->default('Pending');
            $table->string('step_status')->default('Pending');
            $table->string('reject_reason')->nullable();
            $table->text('requirement_file_path')->nullable();
            $table->text('requirement_file_name')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->unsignedBigInteger('payout_batch_id')->nullable();
            $table->timestamp('endorsed_at')->nullable();
            $table->string('endorsement_period')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->string('claimed_by')->nullable();
            $table->string('representative_name')->nullable();
            $table->string('representative_relation')->nullable();
            $table->timestamps();
        });
        Schema::create('incentive_payout_batches', function ($table) {
            $table->id();
            $table->string('program');
            $table->string('title');
            $table->date('payout_date');
            $table->string('payout_time')->nullable();
            $table->string('venue');
            $table->string('mode');
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        Schema::create('service_application_status_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('application_id');
            $table->string('from_step_status')->nullable();
            $table->string('to_step_status');
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('notifications', function ($table) {
            $table->id();
            $table->string('recipient_type');
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->unsignedBigInteger('recipient_barangay_id')->nullable();
            $table->string('recipient_role')->nullable();
            $table->string('type');
            $table->string('title');
            $table->text('message')->nullable();
            $table->string('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
        Schema::create('system_settings', function ($table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
        DB::table('barangays')->insert([['id' => 1, 'name' => 'Poblacion'], ['id' => 2, 'name' => 'Manihala']]);

        $this->seedServiceSetup();
    }

    /** A senior whose birthday was 3 days ago (or $daysToBirthday days away when given). */
    protected function senior(int $age, array $overrides = [], ?int $daysToBirthday = null): object
    {
        $birthdate = $daysToBirthday === null
            ? now()->subYears($age)->subDays(3)
            : now()->subYears($age + 1)->addDays($daysToBirthday);
        $id = DB::table('seniors')->insertGetId(array_merge([
            'first_name' => 'Ana',
            'last_name' => 'Santos',
            'birthdate' => $birthdate->toDateString(),
            'barangay_id' => 1,
        ], $overrides));

        return DB::table('seniors')->where('id', $id)->first();
    }
}
