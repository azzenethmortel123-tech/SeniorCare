<?php

namespace Tests\Feature;

use App\Services\AdminTodoList;
use App\Services\BackupDownloadReminder;
use App\Services\DatabaseBackupService;
use App\Services\FileBackupService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BackupDownloadReminderTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('system_activity_logs', function (Blueprint $t) {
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

        // A throwaway folder: never touch the real backups.
        $this->dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'osca-backup-reminder-' . uniqid();
        File::ensureDirectoryExists($this->dir);
        $this->app->instance(DatabaseBackupService::class, new DatabaseBackupService($this->dir));
        $this->app->instance(FileBackupService::class, new FileBackupService($this->dir, ['private' => $this->dir . '/none']));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    private function due(): int
    {
        session(['role' => 'system_admin', 'admin_id' => 4]);

        return (int) (app(AdminTodoList::class)->forCurrentAdmin()->firstWhere('key', 'system_backup_download')['count'] ?? 0);
    }

    public function test_the_system_admin_is_reminded_weekly_until_each_kind_of_backup_is_downloaded(): void
    {
        $this->assertSame(0, $this->due(), 'Nothing to download yet.');

        file_put_contents($this->dir . '/osca-db-20990101-000000-aaaaaa.sql', 'dump');
        file_put_contents($this->dir . '/osca-files-20990101-000000-bbbbbb.zip', 'zip');
        $this->assertSame(2, $this->due());

        $download = fn (string $name) => $this->withoutMiddleware()
            ->withSession(['role' => 'system_admin', 'admin_id' => 4, 'account_source' => 'admins'])
            ->get(route('admin.system.settings.backup.download', $name));

        $download('osca-db-20990101-000000-aaaaaa.sql')->assertOk()->assertDownload('osca-db-20990101-000000-aaaaaa.sql');
        $this->assertSame(1, $this->due(), 'The files backup is still not kept off the server.');
        $download('osca-files-20990101-000000-bbbbbb.zip')->assertOk();
        $this->assertSame(0, $this->due());
        $this->assertSame(['osca-db-20990101-000000-aaaaaa.sql', 'osca-files-20990101-000000-bbbbbb.zip'],
            collect(app(BackupDownloadReminder::class)->downloadedFiles())->sort()->values()->all());

        // A week later it is due again.
        DB::table('system_activity_logs')->update(['created_at' => now()->subDays(BackupDownloadReminder::EVERY_DAYS + 1)]);
        $this->assertSame(2, $this->due());

        // Other names are refused.
        $download('..%2F.env')->assertNotFound();
        $download('notes.txt')->assertNotFound();
    }
}
