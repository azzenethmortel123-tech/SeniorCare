<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class PensionNoShowCycleMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('testing', config('app.env'));
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertSame('', config('database.connections.sqlite.url'));

        Schema::disableForeignKeyConstraints();
        foreach ([
            'pension_no_show_schedule_beneficiaries',
            'pension_no_show_follow_up_claims',
            'pension_no_show_schedules',
            'allowances',
            'allowance_releases',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        Schema::create('allowance_releases', function (Blueprint $table) {
            $table->id();
        });
        Schema::create('allowances', function (Blueprint $table) {
            $table->id();
        });
        Schema::create('pension_no_show_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('allowance_release_id')
                ->unique('pension_no_show_schedules_allowance_release_id_unique')
                ->constrained('allowance_releases')
                ->cascadeOnDelete();
            $table->date('scheduled_date');
            $table->string('venue');
            $table->timestamps();
        });
        Schema::create('pension_no_show_follow_up_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('pension_no_show_schedules');
            $table->foreignId('allowance_id')->constrained('allowances')->restrictOnDelete();
            $table->unsignedBigInteger('senior_id');
            $table->unsignedBigInteger('barangay_id');
            $table->decimal('amount', 12, 2);
            $table->timestamp('claimed_at');
            $table->timestamps();
            $table->unique(['schedule_id', 'allowance_id']);
        });
    }

    public function test_migration_refuses_legacy_schedules_before_changing_schema(): void
    {
        $releaseId = DB::table('allowance_releases')->insertGetId([]);
        $this->insertSchedule($releaseId);

        try {
            $this->cycleMigration()->up();
            $this->fail('The migration should refuse schedules without cycle-membership history.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('manual cycle-membership reconciliation', $exception->getMessage());
        }

        $this->assertFalse(Schema::hasTable('pension_no_show_schedule_beneficiaries'));
        $this->assertTrue($this->hasIndex(
            'pension_no_show_schedules',
            'pension_no_show_schedules_allowance_release_id_unique',
            true
        ));
    }

    public function test_migration_preserves_release_foreign_key_and_prevents_cross_cycle_duplicate_claims(): void
    {
        $releaseId = DB::table('allowance_releases')->insertGetId([]);
        $this->cycleMigration()->up();

        $this->assertTrue($this->hasIndex('pension_no_show_schedules', 'pns_schedules_release_idx', false));
        $this->assertFalse($this->hasIndex(
            'pension_no_show_schedules',
            'pension_no_show_schedules_allowance_release_id_unique',
            true
        ));
        $this->assertTrue(collect(Schema::getForeignKeys('pension_no_show_schedules'))->contains(
            fn (array $foreignKey) => $foreignKey['columns'] === ['allowance_release_id']
                && $foreignKey['foreign_table'] === 'allowance_releases'
        ));
        $this->assertCount(2, Schema::getForeignKeys('pension_no_show_schedule_beneficiaries'));

        $firstScheduleId = $this->insertSchedule($releaseId);
        $secondScheduleId = $this->insertSchedule($releaseId);
        $allowanceId = DB::table('allowances')->insertGetId([]);
        DB::table('pension_no_show_follow_up_claims')->insert($this->claimRow($firstScheduleId, $allowanceId));

        try {
            DB::table('pension_no_show_follow_up_claims')->insert($this->claimRow($secondScheduleId, $allowanceId));
            $this->fail('An allowance already settled in a prior cycle must not be claimable again.');
        } catch (QueryException) {
            $this->assertSame(
                1,
                DB::table('pension_no_show_follow_up_claims')->where('allowance_id', $allowanceId)->count()
            );
        }
    }

    public function test_rollback_refuses_to_drop_recorded_cycle_membership(): void
    {
        $releaseId = DB::table('allowance_releases')->insertGetId([]);
        $this->cycleMigration()->up();
        $scheduleId = $this->insertSchedule($releaseId);
        $allowanceId = DB::table('allowances')->insertGetId([]);
        DB::table('pension_no_show_schedule_beneficiaries')->insert([
            'schedule_id' => $scheduleId,
            'allowance_id' => $allowanceId,
            'barangay_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $this->cycleMigration()->down();
            $this->fail('The migration must not remove recorded cycle membership.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('history exists', $exception->getMessage());
        }

        $this->assertSame(1, DB::table('pension_no_show_schedule_beneficiaries')->count());
        $this->assertTrue(Schema::hasTable('pension_no_show_schedule_beneficiaries'));
    }

    private function cycleMigration()
    {
        return require database_path('migrations/2026_10_26_000003_enable_repeated_pension_no_show_cycles.php');
    }

    private function hasIndex(string $table, string $name, bool $unique): bool
    {
        return collect(Schema::getIndexes($table))->contains(
            fn (array $index) => $index['name'] === $name && $index['unique'] === $unique
        );
    }

    private function insertSchedule(int $releaseId): int
    {
        return DB::table('pension_no_show_schedules')->insertGetId([
            'allowance_release_id' => $releaseId,
            'scheduled_date' => '2026-11-10',
            'venue' => 'OSCA Hall',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function claimRow(int $scheduleId, int $allowanceId): array
    {
        return [
            'schedule_id' => $scheduleId,
            'allowance_id' => $allowanceId,
            'senior_id' => 1,
            'barangay_id' => 1,
            'amount' => 1000,
            'claimed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
