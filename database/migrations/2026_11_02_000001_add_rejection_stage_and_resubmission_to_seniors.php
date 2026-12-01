<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A rejection is either "returned" (from Pending: wrong or missing details, may be resubmitted)
 * or a final rejection after the interview (resubmission only when an admin allows it).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('seniors')) {
            return;
        }

        $hasReason = Schema::hasColumn('seniors', 'reject_reason');
        Schema::table('seniors', function (Blueprint $table) use ($hasReason) {
            if (!Schema::hasColumn('seniors', 'reject_stage')) {
                $column = $table->string('reject_stage', 20)->nullable();
                if ($hasReason) {
                    $column->after('reject_reason');
                }
            }
            if (!Schema::hasColumn('seniors', 'resubmission_allowed')) {
                $table->boolean('resubmission_allowed')->default(false)->after('reject_stage');
            }
        });

        // Existing rejections came after an interview under the old flow, and could be reopened.
        DB::table('seniors')->where('status', 'Rejected')->whereNull('reject_stage')->update([
            'reject_stage' => 'interview',
            'resubmission_allowed' => true,
        ]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('seniors')) {
            return;
        }

        Schema::table('seniors', function (Blueprint $table) {
            foreach (['resubmission_allowed', 'reject_stage'] as $column) {
                if (Schema::hasColumn('seniors', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
