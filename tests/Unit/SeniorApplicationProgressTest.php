<?php

namespace Tests\Unit;

use App\Services\SeniorApplicationProgress as Progress;
use Tests\TestCase;

class SeniorApplicationProgressTest extends TestCase
{
    private const REQUIREMENTS = ['OSCA ID', 'Barangay Certificate', 'Birth Certificate (PSA)'];

    private function app(string $status, array $sent, array $extra = []): object
    {
        return (object) ($extra + [
            'step_status' => $status,
            'requirement_file_path' => json_encode(array_map(fn ($name) => 'files/' . $name, $sent)),
            'requirement_file_name' => json_encode(array_map(fn ($name) => $name . ': photo.jpg', $sent)),
        ]);
    }

    public function test_while_pending_the_handed_in_and_missing_requirements_are_listed(): void
    {
        $p = Progress::for($this->app('Pending', ['OSCA ID', 'Barangay Certificate']), self::REQUIREMENTS);

        $this->assertSame(0, $p['index']);
        $this->assertSame('Pending', $p['label']);
        $this->assertSame(Progress::PARTIAL, $p['requirements']);
        $this->assertSame(['OSCA ID', 'Barangay Certificate'], $p['submitted']);
        $this->assertSame(['Birth Certificate'], $p['missing']);
        $this->assertSame(['Pending', Progress::PARTIAL, Progress::READY, Progress::CLAIMED], $p['steps']);

        $all = Progress::for($this->app('Pending', ['OSCA ID', 'Barangay Certificate', 'Birth Certificate']), self::REQUIREMENTS);
        $this->assertSame(Progress::COMPLETE, $all['requirements']);
        $this->assertSame([], $all['missing']);
    }

    public function test_office_steps_become_the_four_simple_steps(): void
    {
        foreach (['Received', 'Forwarded', "At Mayor's Office", 'Verified', 'Endorsed'] as $step) {
            $p = Progress::for($this->app($step, ['OSCA ID']), self::REQUIREMENTS);
            $this->assertSame(1, $p['index'], $step);
            $this->assertSame(Progress::COMPLETE, $p['label'], $step);
        }
        $this->assertSame(Progress::READY, Progress::for($this->app('Ready for Pickup', []), self::REQUIREMENTS)['label']);
        $this->assertSame(Progress::READY, Progress::for($this->app('Scheduled', []), self::REQUIREMENTS)['label']);
        $this->assertSame(3, Progress::for($this->app('Claimed', []), self::REQUIREMENTS)['index']);
        $this->assertTrue(Progress::for($this->app('Rejected', []), self::REQUIREMENTS)['rejected']);
    }

    public function test_a_document_asked_by_the_federation_makes_the_requirements_partial(): void
    {
        $p = Progress::for($this->app('Received', ['OSCA ID'], ['document_request' => 'Medical certificate', 'document_request_fulfilled_at' => null]), self::REQUIREMENTS);
        $this->assertSame(Progress::PARTIAL, $p['label']);
        $this->assertSame(['Medical certificate'], $p['missing']);

        $sent = Progress::for($this->app('Received', ['OSCA ID'], ['document_request' => 'Medical certificate', 'document_request_fulfilled_at' => '2026-12-05']), self::REQUIREMENTS);
        $this->assertSame(Progress::COMPLETE, $sent['label']);
    }
}
