<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ArchiveBrowserTest extends TestCase
{
    public function test_archive_browser_lists_records_with_filters_and_view_pop_up(): void
    {
        $html = Blade::render("@include('partials.archive_browser', ['records' => \$records, 'filters' => \$filters])", [
            'records' => [
                ['type' => 'Announcement', 'title' => 'Libreng check-up', 'details' => 'Medical mission', 'location' => 'Covered court', 'date' => '2026-09-10', 'status' => 'Archived', 'extra' => ['Audience' => 'Seniors'], 'links' => []],
                ['type' => 'Allowance Release', 'title' => 'Q3 Social Pension', 'details' => null, 'location' => 'Panglahatan (Lahat)', 'date' => '2026-08-01', 'status' => 'Archived', 'extra' => [], 'links' => [['Print', 'https://example.test/print/1', 'bi-printer']]],
            ],
            'filters' => [
                ['key' => 'all', 'label' => 'Lahat ng Archived', 'count' => 2, 'icon' => 'bi-archive-fill', 'tone' => 'green'],
                ['key' => 'Announcement', 'label' => 'Announcements', 'count' => 1, 'icon' => 'bi-megaphone-fill', 'tone' => 'gold'],
            ],
        ]);

        $this->assertStringContainsString('osca-stat-grid', $html);
        $this->assertStringContainsString('data-archive-filter="Announcement"', $html);
        $this->assertStringContainsString('Libreng check-up', $html);
        $this->assertStringContainsString('data-type="Allowance Release"', $html);
        $this->assertStringContainsString('https://example.test/print/1', $html);
        $this->assertStringContainsString('<dialog class="archive-dialog"', $html);
    }

    public function test_empty_archive_shows_a_friendly_message(): void
    {
        $html = Blade::render("@include('partials.archive_browser', ['records' => [], 'filters' => [['key' => 'all', 'label' => 'Lahat', 'count' => 0, 'icon' => 'bi-archive', 'tone' => 'green']]])");

        $this->assertStringContainsString('No archived records yet.', $html);
    }
}
