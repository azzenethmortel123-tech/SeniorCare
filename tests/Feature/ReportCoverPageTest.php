<?php

namespace Tests\Feature;

use App\Http\Controllers\ReportCoverController;
use App\Services\SystemSettingsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class ReportCoverPageTest extends TestCase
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
        View::share('errors', new ViewErrorBag());
        foreach (['system_settings', 'barangays', 'seniors', 'events', 'allowances', 'allowance_releases', 'service_applications'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::create('system_settings', function ($t) { $t->id(); $t->string('setting_key', 100)->unique(); $t->text('setting_value')->nullable(); $t->timestamp('updated_at')->nullable(); });
        Schema::create('barangays', function ($t) { $t->increments('id'); $t->string('name'); });
        Schema::create('seniors', function ($t) {
            $t->id(); $t->string('first_name'); $t->string('middle_name')->nullable(); $t->string('last_name'); $t->date('birthdate')->nullable();
            $t->string('gender')->nullable(); $t->string('status')->nullable(); $t->unsignedInteger('barangay_id')->nullable(); $t->timestamps();
        });
        Schema::create('events', function ($t) { $t->id(); $t->string('title'); $t->date('date'); $t->string('category')->nullable(); $t->string('approval_status')->nullable(); });
        Schema::create('allowance_releases', function ($t) { $t->id(); $t->string('title'); $t->string('release_type')->nullable(); $t->string('funding_agency')->nullable(); });
        Schema::create('allowances', function ($t) { $t->id(); $t->unsignedBigInteger('allowance_release_id'); $t->date('date_released'); $t->string('status'); $t->decimal('amount', 10, 2)->nullable(); });
        Schema::create('service_applications', function ($t) { $t->id(); $t->unsignedBigInteger('senior_id'); $t->string('service_name'); $t->string('step_status'); $t->timestamps(); });

        DB::table('barangays')->insert(['id' => 1, 'name' => 'Alcadesma']);
        DB::table('seniors')->insert(['id' => 5, 'first_name' => 'Juan', 'last_name' => 'Cruz', 'barangay_id' => 1, 'status' => 'Pending', 'gender' => 'Male', 'created_at' => '2026-11-10 09:00:00', 'updated_at' => now()]);
        DB::table('events')->insert(['title' => 'General Assembly', 'date' => '2026-11-20', 'approval_status' => 'approved']);
        DB::table('allowance_releases')->insert(['id' => 3, 'title' => 'Q4 Social Pension', 'release_type' => 'pension', 'funding_agency' => 'DSWD']);
        DB::table('allowances')->insert([
            ['allowance_release_id' => 3, 'date_released' => '2026-11-15', 'status' => 'Claimed', 'amount' => 3000],
            ['allowance_release_id' => 3, 'date_released' => '2026-11-15', 'status' => 'Pending', 'amount' => 3000],
        ]);
        DB::table('service_applications')->insert(['senior_id' => 5, 'service_name' => 'Burial Assistance', 'step_status' => 'Pending', 'created_at' => '2026-11-12 10:00:00', 'updated_at' => now()]);
    }

    public function test_monthly_report_prints_a_cover_then_tables_of_the_records(): void
    {
        $page = $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1, 'full_name' => 'Ana Head'])
            ->get('/admin/reports/monthly?month=2026-11')->assertOk();

        $page->assertSee('osca-print-cover', false)
            ->assertSee('Monthly OSCA Report')
            ->assertSee('November 2026')
            ->assertSee('Prepared by:', false)
            ->assertSee('Ana Head')
            // Formal signature block and page footer on every printed report.
            ->assertSee('data-cover-signatures', false)
            ->assertSee('Reviewed by:', false)
            ->assertSee('Approved by:', false)
            ->assertSee('Page " counter(page) " of " counter(pages)', false)
            ->assertSee('OSCA Bansud · SeniorCare · Official report', false)
            ->assertSee('Cover page description')
            ->assertSee('data-cover-preview', false)
            ->assertSee('data-cover-preview-description', false)
            ->assertSee('Preview / edit cover')
            ->assertSee('table.custom-table tbody { display: table-row-group !important; }', false)
            ->assertSee('II. New Senior Citizens Registered')
            ->assertSee('Cruz, Juan')
            ->assertSee('General Assembly')
            ->assertSee('Q4 Social Pension')
            ->assertSee('₱6,000.00', false)
            ->assertSee('Burial Assistance')
            ->assertDontSee('metric-card">', false);
        $content = $page->getContent();
        $this->assertLessThan(strpos($content, 'window.print()'), strpos($content, 'data-cover-open'));
        $this->assertSame(1, substr_count($page->getContent(), 'class="osca-print-cover"'), 'One cover only, even with the report kit on the page.');
    }

    public function test_the_cover_description_is_saved_per_report_and_printed(): void
    {
        $key = ReportCoverController::keyFor('admin.reports.monthly');
        $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1])
            ->postJson('/admin/reports/cover', ['key' => $key, 'description' => 'Ulat ng OSCA para sa buwan.'])
            ->assertOk();
        $this->assertSame('Ulat ng OSCA para sa buwan.', SystemSettingsService::get($key));

        $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1])
            ->get('/admin/reports/monthly?month=2026-11')->assertSee('Ulat ng OSCA para sa buwan.');

        $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1])
            ->postJson('/admin/reports/cover', ['key' => 'mail_password', 'description' => 'x'])->assertStatus(422);
    }
}
