<?php

namespace Tests\Feature;

use App\Services\ReportCalendar;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportCalendarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Storage::fake('local');

        Schema::create('report_submissions', function ($table) {
            $table->id();
            $table->string('report_key');
            $table->string('period');
            $table->date('submitted_on');
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->string('submitted_by_name')->nullable();
            $table->text('notes')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->string('received_by_name')->nullable();
            $table->timestamps();
            $table->unique(['report_key', 'period']);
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
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('system_settings', function ($table) {
            $table->id();
            $table->string('setting_key')->unique();
            $table->text('setting_value')->nullable();
            $table->timestamps();
        });
        Schema::create('system_activity_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('actor_admin_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('actor_role')->nullable();
            $table->string('action');
            $table->string('target_type')->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_name')->nullable();
            $table->text('description')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });
    }

    private function encoder()
    {
        return $this->withoutMiddleware()->withSession(['admin_id' => 1, 'role' => 'encoder', 'full_name' => 'Encoder']);
    }

    public function test_periods_follow_the_frequency(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 13));

        $this->assertSame('2026-11', ReportCalendar::period('monthly')[0]);
        $this->assertSame('2026-Q4', ReportCalendar::period('quarterly')[0]);
        $this->assertSame('2026', ReportCalendar::period('annually')[0]);
        $this->assertSame('2026-12-31', ReportCalendar::period('quarterly')[2]->toDateString());
    }

    public function test_due_soon_and_last_period_missing_need_attention(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 25));
        DB::table('report_submissions')->insert([
            ['report_key' => 'accomplishment', 'period' => '2026-10', 'submitted_on' => '2026-10-30'],
            ['report_key' => 'accomplishment', 'period' => '2026-11', 'submitted_on' => '2026-11-20'],
        ]);

        $rows = ReportCalendar::rows();

        $this->assertNotNull($rows['accomplishment']->submission);
        $this->assertFalse($rows['accomplishment']->previous_missing);
        $this->assertTrue($rows['pmrf']->previous_missing);
        $this->assertFalse($rows['masterlist']->due_soon);
        // Last quarter's supplies, PMRF and PSWDO list, and last year's masterlist.
        $this->assertSame(4, ReportCalendar::attentionCount());
    }

    public function test_encoder_records_a_submission_with_its_received_copy_once(): void
    {
        $post = fn () => $this->encoder()->post(route('admin.encoder.report_calendar.store'), [
            'report_key' => 'incentive_75',
            'period' => '2026-Q4',
            'submitted_on' => now()->toDateString(),
            'notes' => 'Received by PSWDO',
            'received_copy' => UploadedFile::fake()->create('received.pdf', 20, 'application/pdf'),
        ]);

        $post()->assertSessionHas('success');
        $post()->assertSessionHas('error');

        $row = DB::table('report_submissions')->first();
        $this->assertSame(1, DB::table('report_submissions')->count());
        Storage::disk('local')->assertExists($row->file_path);

        $this->encoder()->delete(route('admin.encoder.report_calendar.destroy', $row->id))->assertSessionHas('success');
        Storage::disk('local')->assertMissing($row->file_path);
    }

    public function test_office_reports_go_to_the_lgu_with_the_file_and_the_lgu_marks_them_received(): void
    {
        $send = fn (array $extra = []) => $this->encoder()->post(route('admin.encoder.report_calendar.store'), [
            'report_key' => 'supplies', 'period' => '2026-Q4', 'submitted_on' => now()->toDateString(),
        ] + $extra);

        $send()->assertSessionHasErrors('received_copy');
        $send(['received_copy' => UploadedFile::fake()->create('supplies.xlsx', 20)])->assertSessionHas('success');
        $this->assertSame('lgu_admin', DB::table('notifications')->where('type', 'osca_report')->value('recipient_role'));

        // A report that is only recorded (PhilHealth) is not in the LGU's inbox.
        $this->encoder()->post(route('admin.encoder.report_calendar.store'), [
            'report_key' => 'pmrf', 'period' => '2026-Q4', 'submitted_on' => now()->toDateString(),
        ])->assertSessionHas('success');
        $this->assertSame(['supplies'], ReportCalendar::forLgu()->pluck('report_key')->all());

        $id = DB::table('report_submissions')->where('report_key', 'supplies')->value('id');
        $lgu = $this->withoutMiddleware()->withSession(['admin_id' => 8, 'role' => 'lgu_admin', 'full_name' => 'LGU Bansud']);
        $lgu->get(route('admin.lgu.osca_reports.download', $id))->assertOk();
        $lgu->post(route('admin.lgu.osca_reports.receive', $id))->assertSessionHas('success');

        $this->assertSame('LGU Bansud', DB::table('report_submissions')->where('id', $id)->value('received_by_name'));
        $this->assertSame('encoder', DB::table('notifications')->where('type', 'osca_report')->orderByDesc('id')->value('recipient_role'));
        $this->encoder()->delete(route('admin.encoder.report_calendar.destroy', $id))->assertSessionHas('error');
        $this->assertSame(1, DB::table('report_submissions')->where('id', $id)->count());
    }

    public function test_the_lgu_cannot_receive_a_report_not_sent_to_it(): void
    {
        $id = DB::table('report_submissions')->insertGetId(['report_key' => 'pmrf', 'period' => '2026-Q4', 'submitted_on' => now()->toDateString()]);

        $this->withoutMiddleware()->withSession(['admin_id' => 8, 'role' => 'lgu_admin'])
            ->post(route('admin.lgu.osca_reports.receive', $id))->assertNotFound();
    }

    public function test_period_and_report_are_checked(): void
    {
        $this->encoder()->post(route('admin.encoder.report_calendar.store'), [
            'report_key' => 'unknown', 'period' => 'Q4', 'submitted_on' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors(['report_key', 'period', 'submitted_on']);
    }

    public function test_monthly_masterlist_reminder_can_be_turned_off(): void
    {
        $this->assertTrue(ReportCalendar::monthlyMasterlistReminderOn());
        \App\Services\SystemSettingsService::set('automation_masterlist_reminder_enabled', '0');

        $this->assertFalse(ReportCalendar::monthlyMasterlistReminderOn());
    }
}
