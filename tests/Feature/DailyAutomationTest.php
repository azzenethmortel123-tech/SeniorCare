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

    public function test_seniors_are_told_once_when_a_saved_id_expires_within_30_days(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        Schema::table('seniors', function (Blueprint $t) {
            $t->string('first_name')->nullable();
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
        });
        Schema::create('senior_documents', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->string('doc_type');
            $t->string('file_path');
            $t->string('id_number', 40)->nullable();
            $t->date('id_expiry')->nullable();
            $t->timestamp('expiry_reminded_at')->nullable();
        });
        $ana = DB::table('seniors')->insertGetId(['first_name' => 'Ana']);
        $ben = DB::table('seniors')->insertGetId(['first_name' => 'Ben']);
        $doc = fn (int $senior, string $type, ?string $expiry) => DB::table('senior_documents')->insertGetId([
            'senior_id' => $senior, 'doc_type' => $type, 'file_path' => 'documents/x.jpg', 'id_expiry' => $expiry,
        ]);
        $soon = $doc($ana, 'Valid ID - Passport', today()->addDays(20)->toDateString());
        $later = $doc($ana, "Valid ID - Driver's License", today()->addDays(90)->toDateString());
        $none = $doc($ana, 'Valid ID - UMID', null);
        // Ben already saved a renewed passport: the old one is only marked.
        $old = $doc($ben, 'Valid ID - Passport', today()->addDays(10)->toDateString());
        $doc($ben, 'Valid ID - Passport', today()->addYears(10)->toDateString());

        $this->assertSame('1 ID expiry reminder(s)', $this->automation()->idExpiryReminders());
        $notice = DB::table('notifications')->where('recipient_type', 'senior')->get();
        $this->assertCount(1, $notice);
        $this->assertSame($ana, (int) $notice[0]->recipient_id);
        $this->assertStringContainsString('Passport', $notice[0]->message);
        $this->assertNotNull(DB::table('senior_documents')->where('id', $soon)->value('expiry_reminded_at'));
        $this->assertNotNull(DB::table('senior_documents')->where('id', $old)->value('expiry_reminded_at'));
        $this->assertNull(DB::table('senior_documents')->where('id', $later)->value('expiry_reminded_at'));
        $this->assertNull(DB::table('senior_documents')->where('id', $none)->value('expiry_reminded_at'));

        // Once per ID.
        $this->assertSame('0 ID expiry reminder(s)', $this->automation()->idExpiryReminders());
    }

    public function test_files_backup_zips_every_upload_but_never_the_backups_and_runs_weekly(): void
    {
        // Throwaway folders: never touch the real uploads or backups.
        $base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'osca-files-test-' . uniqid();
        $private = $base . '/private';
        $public = $base . '/public';
        $backups = $private . '/system-backups';
        \Illuminate\Support\Facades\File::ensureDirectoryExists($private . '/senior-files/documents/valid_ids');
        \Illuminate\Support\Facades\File::ensureDirectoryExists($public . '/osca/members');
        \Illuminate\Support\Facades\File::ensureDirectoryExists($backups);
        file_put_contents($private . '/senior-files/documents/valid_ids/umid.jpg', 'front');
        file_put_contents($public . '/osca/members/head.png', 'photo');
        file_put_contents($backups . '/osca-db-20990101-000000-aaaaaa.sql', 'old dump');
        $this->app->instance(\App\Services\FileBackupService::class, new \App\Services\FileBackupService($backups, ['private' => $private, 'public' => $public]));
        if (!\Illuminate\Support\Facades\Schema::hasTable('system_activity_logs')) {
            \Illuminate\Support\Facades\Schema::create('system_activity_logs', function ($t) {
                $t->id(); $t->unsignedBigInteger('actor_admin_id')->nullable(); $t->string('actor_name')->nullable(); $t->string('action');
                $t->string('target_type')->nullable(); $t->string('target_id')->nullable(); $t->string('target_name')->nullable();
                $t->text('description')->nullable(); $t->timestamps();
            });
        }

        try {
            $result = $this->automation()->weeklyFilesBackup();
            $this->assertStringStartsWith('created osca-files-', $result);
            $zipPath = $backups . '/' . substr($result, strlen('created '));
            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($zipPath));
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $names[] = $zip->getNameIndex($i);
            }
            $this->assertSame('front', $zip->getFromName('private/senior-files/documents/valid_ids/umid.jpg'));
            $zip->close();
            $this->assertEqualsCanonicalizing(['private/senior-files/documents/valid_ids/umid.jpg', 'public/osca/members/head.png', 'BACKUP-INFO.txt'], $names);
            $this->assertDatabaseHas('system_activity_logs', ['action' => 'automatic_files_backup']);

            // Weekly: the next day's run skips; the switch turns it off too.
            $this->assertStringStartsWith('skipped: latest files backup', $this->automation()->weeklyFilesBackup());
            SystemSettingsService::set('automation_backup_enabled', '0');
            $this->assertSame('skipped: turned off', $this->automation()->weeklyFilesBackup());
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($base);
        }
    }

    public function test_full_run_records_results(): void
    {
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'osca-files-run-' . uniqid();
        $this->app->instance(\App\Services\FileBackupService::class, new \App\Services\FileBackupService($dir . '/backups', ['private' => $dir . '/none']));

        try {
            $results = $this->automation()->run();
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($dir);
        }

        $this->assertSame(['secure_uploads', 'backup', 'files_backup', 'broadcast_reminders', 'monthly_report', 'incentive_list', 'incentive_deadline', 'incentive_corrections', 'id_expiry', 'rsvp_reminders', 'pickup_reminders', 'validation_reminder', 'access_log'], array_keys($results));
        $this->assertNotNull(SystemSettingsService::get('automation_last_run_at'));
    }
}
