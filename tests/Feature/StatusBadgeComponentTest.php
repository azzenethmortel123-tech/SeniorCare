<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class StatusBadgeComponentTest extends TestCase
{
    public function test_each_status_gets_the_colour_of_its_meaning(): void
    {
        $cases = [
            'Approved' => 'is-success',
            'Claimed' => 'is-success',
            'Completed' => 'is-success',
            'Rejected' => 'is-danger',
            'No Show' => 'is-danger',
            'Pending' => 'is-warning',
            'For Review' => 'is-warning',
            'Not Yet Claimed' => 'is-warning',
            'not_yet_claimed' => 'is-warning',
            'Interview' => 'is-info',
            'Archived' => 'is-neutral',
            'Something Else' => 'is-neutral',
        ];

        foreach ($cases as $status => $class) {
            $html = Blade::render('<x-status-badge :status="$s" />', ['s' => $status]);
            $this->assertStringContainsString($class, $html, $status);
            $this->assertStringContainsString('osca-badge', $html);
            $this->assertStringContainsString(e($status), $html);
        }
    }

    public function test_label_and_tone_can_be_overridden(): void
    {
        $html = Blade::render('<x-status-badge status="Pending" label="Hinihintay" tone="info" class="ms-2" />');

        $this->assertStringContainsString('is-info', $html);
        $this->assertStringContainsString('Hinihintay', $html);
        $this->assertStringContainsString('ms-2', $html);
    }
}
