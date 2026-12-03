<?php

namespace Tests\Feature;

use App\Services\DailyAutomation;
use App\Services\DatabaseBackupService;
use App\Services\SystemSettingsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DailyAutomationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        Schema::create('system_settings', function (Blueprint $t) {
            $t->id();
            $t->string('setting_key', 100)->unique();
            $t->text('setting_value')->nullable();
            $t->timestamp('updated_at')->nullable();
        });
        Schema::create('notifications', function (Blueprint $t) {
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
        Schema::create('masterlist_submissions', fn (Blueprint $t) => [$t->id(), $t->string('status')->default('submitted'), $t->timestamp('submitted_at')->nullable()]);
        Schema::create('seniors', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('barangay_id')->nullable();
            $t->string('status')->default('Approved');
            $t->boolean('active')->default(1);
            $t->boolean('is_deceased')->default(0);
            $t->date('birthdate')->nullable();
            $t->timestamps();
        });
        Schema::create('service_applications', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->string('service_slug');
            $t->string('service_name');
            $t->string('status')->default('Pending');
            $t->string('step_status')->default('Pending');
        });
        Schema::create('senior_birthday_incentives', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->date('birthday_date');
            $t->integer('year');
            $t->string('status')->default('pending');
            $t->string('incentive_type')->default('birthday_cake');
            $t->timestamps();
            $t->unique(['senior_id', 'year']);
        });
        Schema::create('events', fn (Blueprint $t) => [$t->id(), $t->date('date')]);
        Schema::create('allowances', fn (Blueprint $t) => [$t->id(), $t->string('status'), $t->timestamp('claimed_at')->nullable()]);

        $this->seedServiceSetup();
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    private function automation(): DailyAutomation
    {
        return app(DailyAutomation::class);
    }

    public function test_masterlist_reminder_only_from_the_25th_once_and_only_if_nothing_was_sent(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 10));
        $this->assertStringStartsWith('skipped', $this->automation()->masterlistReminder());

        $this->travelTo(now()->setDate(2026, 11, 25));
        $this->assertSame('reminded encoder', $this->automation()->masterlistReminder());
        $this->assertSame(1, DB::table('notifications')->where('recipient_role', 'encoder')->where('type', 'masterlist_reminder')->count());
        $this->assertStringStartsWith('skipped: already reminded', $this->automation()->masterlistReminder());

        // Next month, but the masterlist was already submitted: no reminder.
        $this->travelTo(now()->setDate(2026, 12, 26));
        DB::table('masterlist_submissions')->insert(['submitted_at' => now()->setDate(2026, 12, 3)]);
        $this->assertSame('skipped: masterlist already submitted this month', $this->automation()->masterlistReminder());
    }

    public function test_monthly_report_notice_runs_once_a_month_with_last_months_numbers(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 1)->setTime(8, 0));
        DB::table('seniors')->insert([
            ['created_at' => '2026-11-05 09:00:00'],
            ['created_at' => '2026-11-20 09:00:00'],
            ['created_at' => '2026-10-01 09:00:00'],
        ]);
        DB::table('events')->insert(['date' => '2026-11-15']);

        $result = $this->automation()->monthlyReportReady();
        $this->assertStringContainsString('2026-11', $result);

        $notice = DB::table('notifications')->where('type', 'monthly_report_ready')->first();
        $this->assertStringContainsString('2 new registration(s)', $notice->message);
        $this->assertStringContainsString('1 event(s)', $notice->message);
        $this->assertStringContainsString('month=2026-11', $notice->link);
        $this->assertStringStartsWith('skipped', $this->automation()->monthlyReportReady());
    }

    public function test_incentive_list_goes_out_once_per_month(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 1));
        DB::table('seniors')->insert([
            ['id' => 1, 'barangay_id' => 8, 'birthdate' => '1941-11-14', 'is_deceased' => 0], // turns 85: Provincial and Municipal
            ['id' => 2, 'barangay_id' => 8, 'birthdate' => '1946-11-30', 'is_deceased' => 0], // turns 80
            ['id' => 3, 'barangay_id' => 9, 'birthdate' => '1955-03-02', 'is_deceased' => 0], // not this month
            ['id' => 4, 'barangay_id' => 9, 'birthdate' => '1951-11-02', 'is_deceased' => 1], // deceased
        ]);

        $this->assertSame('2 incentive(s) to apply for', $this->automation()->monthlyIncentiveList());
        $this->assertSame(1, DB::table('notifications')->where('recipient_barangay_id', 8)->where('type', 'incentive_list_ready')->count());
        $this->assertSame(1, DB::table('notifications')->where('recipient_type', 'senior')->count(), 'One senior, told once about both programs.');
        $this->assertStringStartsWith('skipped', $this->automation()->monthlyIncentiveList());
    }

    public function test_backup_respects_the_switch_and_skips_when_mysqldump_is_missing(): void
    {
        SystemSettingsService::set('automation_backup_enabled', '0');
        $this->assertSame('skipped: turned off', $this->automation()->nightlyBackup());

        SystemSettingsService::set('automation_backup_enabled', '1');
        $this->assertSame('skipped: mysqldump not available', $this->automation()->nightlyBackup()); // tests run on SQLite
    }

    public function test_backup_pruning_keeps_the_newest_files(): void
    {
        // A throwaway folder: never touch the real backups in storage/app/private/system-backups.
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'osca-backup-test-' . uniqid();
        \Illuminate\Support\Facades\File::ensureDirectoryExists($dir);
        $service = new DatabaseBackupService($dir);
        $made = [];
        foreach (range(1, 5) as $i) {
            $name = sprintf('osca-db-2099010%d-000000-test%02d.sql', $i, $i);
            file_put_contents($dir . DIRECTORY_SEPARATOR . $name, 'x');
            touch($dir . DIRECTORY_SEPARATOR . $name, time() - (10 - $i) * 3600);
            $made[] = $name;
        }

        try {
            $this->assertSame(2, $service->prune(3));
            $left = $service->files()->map->getFilename()->filter(fn ($n) => in_array($n, $made, true))->values()->all();
            $this->assertSame([$made[4], $made[3], $made[2]], $left);
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($dir);
        }
    }

    public function test_full_run_records_results(): void
    {
        $results = $this->automation()->run();

        $this->assertSame(['secure_uploads', 'backup', 'broadcast_reminders', 'masterlist_reminder', 'monthly_report', 'incentive_list', 'pension_quarter_reminder'], array_keys($results));
        $this->assertNotNull(SystemSettingsService::get('automation_last_run_at'));
    }
}
