<?php

namespace Tests\Feature;

use App\Services\SystemHealthService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class SystemHealthPagesTest extends TestCase
{
    private string $log;
    private ?string $original = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNotificationsTable(); // the System Admin header has the notification bell
        View::share('errors', new ViewErrorBag());
        $this->log = storage_path('logs/laravel.log');
        $this->original = File::exists($this->log) ? File::get($this->log) : null;
        $base = base_path();
        File::put($this->log, implode("\n", [
            '[2026-12-01 08:00:00] local.INFO: Daily automation ran',
            '[2026-12-01 09:00:00] local.WARNING: SMTP slow to answer',
            '[2026-12-01 10:00:00] local.ERROR: Registration check failed in ' . $base . '/app/Http/Foo.php {"exception":"[object]"}',
            '#0 stack trace line',
            '[2026-12-01 10:00:05] local.ERROR: Registration check failed in ' . $base . '/app/Http/Foo.php {"exception":"[object]"}',
            '[2026-12-01 10:00:09] local.ERROR: Registration check failed in ' . $base . '/app/Http/Foo.php {"exception":"[object]"}',
        ]) . "\n");
    }

    protected function tearDown(): void
    {
        $this->original === null ? File::delete($this->log) : File::put($this->log, $this->original);
        parent::tearDown();
    }

    public function test_log_entries_are_grouped_counted_and_paths_hidden(): void
    {
        $log = app(SystemHealthService::class)->logEntries();

        $this->assertSame(['error' => 3, 'warning' => 1, 'info' => 1], $log['counts']);
        $this->assertCount(3, $log['entries']);
        $first = $log['entries'][0];
        $this->assertSame('error', $first['group']);
        $this->assertSame(3, $first['repeat'], 'Three identical errors in a row are one row, x3.');
        $this->assertStringContainsString('[osca]/app/Http/Foo.php', $first['message']);
        $this->assertStringNotContainsString(base_path(), $first['message']);
    }

    public function test_error_log_page_filters_by_level_and_search(): void
    {
        $as = fn () => $this->withoutMiddleware()->withSession(['role' => 'system_admin', 'admin_id' => 1]);

        $as()->get('/admin/system/errors')->assertOk()->assertSee('data-osca-bell', false)
            ->assertSee('Registration check failed')->assertSee('×3 in a row')->assertSee('SMTP slow to answer');
        $as()->get('/admin/system/errors?level=error')->assertOk()
            ->assertSee('Registration check failed')->assertDontSee('SMTP slow to answer');
        $as()->get('/admin/system/errors?q=smtp')->assertOk()
            ->assertSee('SMTP slow to answer')->assertDontSee('Registration check failed');
    }

    public function test_scheduler_heartbeat_shows_whether_the_cron_runs(): void
    {
        $file = storage_path(SystemHealthService::HEARTBEAT_FILE);
        File::delete($file);
        $health = app(SystemHealthService::class);
        $this->assertFalse($health->scheduler()['ok'], 'No heartbeat yet: the cron is not running.');

        SystemHealthService::beat();
        $this->assertTrue($health->scheduler()['ok']);

        touch($file, now()->subMinutes(10)->getTimestamp());
        clearstatcache();
        $this->assertFalse($health->scheduler()['ok'], 'A heartbeat older than 5 minutes means the cron stopped.');
        File::delete($file);

        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())->map(fn ($e) => $e->description);
        $this->assertContains('scheduler-heartbeat', $events->all());
    }

    public function test_live_check_command_reports_failures_with_the_fix(): void
    {
        config(['app.env' => 'production', 'app.debug' => true, 'app.url' => 'http://osca.example']);
        $this->artisan('osca:live-check')
            ->expectsOutputToContain('Set APP_DEBUG=false')
            ->expectsOutputToContain('APP_URL must start with https://')
            ->assertExitCode(1);

        $deploy = app(SystemHealthService::class)->deployment();
        $this->assertArrayHasKey('missing_extensions', $deploy);
        $this->assertNotNull($deploy['commit'], 'The deployed commit is read from .git without a shell.');
    }

    public function test_health_overview_scores_the_checks_and_lists_what_needs_attention(): void
    {
        $overview = app(SystemHealthService::class)->overview();

        $this->assertSame(10, $overview['total']);
        $this->assertSame($overview['total'] - count(array_filter($overview['tiles'], fn ($t) => !$t['ok'])), $overview['ok_count']);
        foreach ($overview['attention'] as $item) {
            $this->assertNotEmpty($item['fix']);
        }
        $this->assertArrayHasKey('pending', $overview['updates']);
    }

    public function test_system_admin_clears_the_error_log_and_a_copy_is_kept(): void
    {
        $previous = storage_path('logs/laravel.previous.log');
        $keptPrevious = File::exists($previous) ? File::get($previous) : null;
        \Illuminate\Support\Facades\Schema::create('system_activity_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('actor_admin_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('action');
            $table->string('target_type')->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_name')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        $as = fn () => $this->withoutMiddleware()->withSession(['role' => 'system_admin', 'admin_id' => 1, 'full_name' => 'System Admin']);

        try {
            $as()->get('/admin/system/errors')->assertOk()->assertSee('Clear log')->assertSee('Clear the error log?');
            $as()->post(route('admin.system.errors.clear'))->assertRedirect(route('admin.system.errors'))->assertSessionHas('success');

            $this->assertSame('', File::get($this->log));
            $this->assertStringContainsString('Registration check failed', File::get($previous));
            $this->assertSame([], app(SystemHealthService::class)->logEntries()['entries']);
            $this->assertTrue(\Illuminate\Support\Facades\DB::table('system_activity_logs')->where('action', 'cleared_error_log')->exists());
        } finally {
            $keptPrevious === null ? File::delete($previous) : File::put($previous, $keptPrevious);
        }
    }
}
