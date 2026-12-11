<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Every date an officer sets for something that is still to happen (payouts, follow-ups,
 * events, announcements, interviews) must be tomorrow or later: never past, never today.
 */
class ScheduleDatesTest extends TestCase
{
    private function as(string $role, array $extra = [])
    {
        return $this->withoutMiddleware()->withSession(['role' => $role, 'admin_id' => 1, 'account_source' => 'admins', 'admin_last_active' => time()] + $extra);
    }

    public static function scheduleForms(): array
    {
        return [
            'allowance release' => ['head_admin', '/admin/allowances/store', 'date_released'],
            'social pension release' => ['head_admin', '/admin/allowances/social-pension-roster/1/release', 'date_released'],
            'moved payout date' => ['head_admin', '/admin/allowances/release/1/payout-date', 'date_released'],
            'pension roster release' => ['head_admin', '/head_admin/pension-roster/1/release', 'date_released'],
            'no-show follow-up' => ['head_admin', '/head_admin/pension-no-show-schedules', 'scheduled_date'],
            'head announcement' => ['head_admin', '/head_admin/announcements/store', 'date'],
            'encoder announcement' => ['encoder', '/admin/encoder/announcements/store', 'date'],
            'encoder event' => ['encoder', '/admin/encoder/events/store', 'date'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('scheduleForms')]
    public function test_a_schedule_date_must_be_tomorrow_or_later(string $role, string $url, string $field): void
    {
        foreach ([now()->subDay(), now()] as $day) {
            $this->as($role)->from('/back')->post($url, [$field => $day->toDateString()])
                ->assertSessionHasErrors($field);
        }
        $this->as($role)->from('/back')->post($url, [$field => now()->addDay()->toDateString()])
            ->assertSessionDoesntHaveErrors($field);
    }

    public function test_barangay_interviews_are_ahead_and_a_death_or_move_date_is_not(): void
    {
        \Illuminate\Support\Facades\Schema::create('barangays', function ($table) { $table->id(); $table->string('name'); });
        \Illuminate\Support\Facades\Schema::create('barangay_admin_accounts', function ($table) {
            $table->id(); $table->unsignedBigInteger('barangay_id'); $table->string('role'); $table->string('status'); $table->timestamp('archived_at')->nullable();
        });
        \Illuminate\Support\Facades\DB::table('barangays')->insert(['id' => 1, 'name' => 'Poblacion']);
        \Illuminate\Support\Facades\DB::table('barangay_admin_accounts')->insert(['id' => 1, 'barangay_id' => 1, 'role' => 'barangay_admin', 'status' => 'Active']);
        $barangay = fn () => $this->as('barangay_admin', ['account_source' => 'barangay_admin'])->from('/back');

        foreach ([now()->subDay(), now()] as $day) {
            $barangay()->post('/barangay/seniors/bulk-interview', ['senior_ids' => [1], 'interview_at' => $day->format('Y-m-d\TH:i')])
                ->assertSessionHasErrors('interview_at');
        }
        $barangay()->post('/barangay/seniors/archive-requests', ['senior_ids' => [1], 'reason' => 'Deceased', 'event_date' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors('event_date');
    }
}
