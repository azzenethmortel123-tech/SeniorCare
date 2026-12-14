<?php

namespace Tests\Feature;

use App\Services\SeniorIdentityDuplicateChecker;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Registration finds the same person early: same name + birthday blocks, same name only warns. */
class SeniorDuplicateCheckTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('seniors', fn (Blueprint $t) => [$t->id(), $t->string('first_name'), $t->string('middle_name')->nullable(),
            $t->string('last_name'), $t->date('birthdate')->nullable(), $t->string('status')->nullable(), $t->unsignedBigInteger('barangay_id')->nullable()]);

        DB::table('seniors')->insert([
            ['id' => 1, 'first_name' => 'Juan', 'middle_name' => 'Santos', 'last_name' => 'Dela Cruz', 'birthdate' => '1950-03-04', 'status' => 'Approved'],
            ['id' => 2, 'first_name' => 'Maria Luisa', 'middle_name' => null, 'last_name' => 'Peña', 'birthdate' => '1955-07-08', 'status' => 'Pending'],
            ['id' => 3, 'first_name' => 'Pedro', 'middle_name' => null, 'last_name' => 'Reyes', 'birthdate' => '1949-01-01', 'status' => 'Rejected'],
            ['id' => 4, 'first_name' => 'Rosa', 'middle_name' => null, 'last_name' => 'Garcia', 'birthdate' => null, 'status' => 'Approved'],
        ]);
    }

    private function level(string $first, ?string $middle, string $last, ?string $birthdate): ?string
    {
        return app(SeniorIdentityDuplicateChecker::class)->check($first, $middle, $last, $birthdate)['level'] ?? null;
    }

    public function test_same_name_and_birthday_is_a_duplicate_even_when_written_differently(): void
    {
        $this->assertSame('duplicate', $this->level('Juan', 'Santos', 'Dela Cruz', '1950-03-04'));
        $this->assertSame('duplicate', $this->level('JUAN', null, 'De la  Cruz', '1950-03-04'));
        $this->assertSame('duplicate', $this->level('Juan Jr.', null, 'Delacruz', '1950-03-04'));
        $this->assertSame('duplicate', $this->level('Maria', null, 'Pena', '1955-07-08'));
        $this->assertSame('duplicate', $this->level('Luisa', null, 'PEÑA', '1955-07-08'));
    }

    public function test_same_name_with_another_or_missing_birthday_is_only_possible(): void
    {
        $this->assertSame('possible', $this->level('Juan', null, 'Dela Cruz', '1960-01-01'));
        $this->assertSame('possible', $this->level('Rosa', null, 'Garcia', '1952-02-02'));
        $this->assertSame('possible', $this->level('Juan', 'Santos', 'Dela Cruz', null));
    }

    public function test_different_people_and_rejected_records_do_not_match(): void
    {
        // Both middle names given and different, and different birthdays.
        $this->assertNull($this->level('Juan', 'Ramos', 'Dela Cruz', '1960-01-01'));
        $this->assertNull($this->level('Jose', null, 'Dela Cruz', '1950-03-04'));
        $this->assertNull($this->level('Pedro', null, 'Reyes', '1949-01-01'));
    }

    public function test_early_check_endpoint_answers_without_showing_the_other_record(): void
    {
        $this->postJson(route('senior.register.check-identity'), [
            'first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'birthdate' => '1950-03-04',
        ])->assertOk()->assertJson(['level' => 'duplicate', 'message' => SeniorIdentityDuplicateChecker::duplicateMessage(true)])
            ->assertDontSee('Santos');

        $this->postJson(route('senior.register.check-identity'), [
            'first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'birthdate' => '1960-01-01', 'for' => 'staff',
        ])->assertOk()->assertJson(['level' => 'possible', 'message' => SeniorIdentityDuplicateChecker::possibleMessage(false)]);

        $this->postJson(route('senior.register.check-identity'), [
            'first_name' => 'Ana', 'last_name' => 'Bago', 'birthdate' => '1950-03-04',
        ])->assertOk()->assertJson(['level' => null]);
    }
}
