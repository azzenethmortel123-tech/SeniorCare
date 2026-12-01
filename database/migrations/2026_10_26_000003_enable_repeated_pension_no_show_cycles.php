<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('pension_no_show_schedules')->exists()) {
            throw new RuntimeException(
                'Existing pension follow-up schedules require manual cycle-membership reconciliation before this migration can run.'
            );
        }

        Schema::table('pension_no_show_schedules', function (Blueprint $table) {
            $table->index('allowance_release_id', 'pns_schedules_release_idx');
        });
        Schema::table('pension_no_show_schedules', function (Blueprint $table) {
            $table->dropUnique('pension_no_show_schedules_allowance_release_id_unique');
        });

        Schema::create('pension_no_show_schedule_beneficiaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')
                ->constrained('pension_no_show_schedules')
                ->restrictOnDelete();
            $table->foreignId('allowance_id')
                ->constrained('allowances')
                ->restrictOnDelete();
            $table->unsignedBigInteger('barangay_id');
            $table->timestamps();
            $table->unique(['schedule_id', 'allowance_id'], 'pns_schedule_beneficiary_uq');
            $table->index(['schedule_id', 'barangay_id'], 'pns_schedule_beneficiary_barangay_idx');
        });

        Schema::table('pension_no_show_follow_up_claims', function (Blueprint $table) {
            $table->unique('allowance_id', 'pns_follow_up_allowance_uq');
        });
    }

    public function down(): void
    {
        if (DB::table('pension_no_show_schedule_beneficiaries')->exists()) {
            throw new RuntimeException('Pension follow-up cycle history exists; this migration cannot be rolled back safely.');
        }

        $hasMultipleSchedules = DB::table('pension_no_show_schedules')
            ->select('allowance_release_id')
            ->groupBy('allowance_release_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();
        if ($hasMultipleSchedules) {
            throw new RuntimeException('Multiple schedules exist for a release; the one-schedule index cannot be restored safely.');
        }

        Schema::table('pension_no_show_schedules', function (Blueprint $table) {
            $table->unique('allowance_release_id', 'pension_no_show_schedules_allowance_release_id_unique');
        });
        Schema::table('pension_no_show_schedules', function (Blueprint $table) {
            $table->dropIndex('pns_schedules_release_idx');
        });

        Schema::table('pension_no_show_follow_up_claims', function (Blueprint $table) {
            $table->dropUnique('pns_follow_up_allowance_uq');
        });

        Schema::dropIfExists('pension_no_show_schedule_beneficiaries');
    }
};
