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

        $as()->get('/admin/system/errors')->assertOk()
            ->assertSee('Registration check failed')->assertSee('×3 in a row')->assertSee('SMTP slow to answer');
        $as()->get('/admin/system/errors?level=error')->assertOk()
            ->assertSee('Registration check failed')->assertDontSee('SMTP slow to answer');
        $as()->get('/admin/system/errors?q=smtp')->assertOk()
            ->assertSee('SMTP slow to answer')->assertDontSee('Registration check failed');
    }

    public function test_health_overview_scores_the_checks_and_lists_what_needs_attention(): void
    {
        $overview = app(SystemHealthService::class)->overview();

        $this->assertSame(8, $overview['total']);
        $this->assertSame($overview['total'] - count(array_filter($overview['tiles'], fn ($t) => !$t['ok'])), $overview['ok_count']);
        foreach ($overview['attention'] as $item) {
            $this->assertNotEmpty($item['fix']);
        }
        $this->assertArrayHasKey('pending', $overview['updates']);
    }
}
