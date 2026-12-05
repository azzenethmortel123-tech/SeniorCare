<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Records from the bulk upload come from the OSCA database, so they are verified members. Older imports
 * were saved as Pending; they become Approved. Transfers from another town keep waiting for the interview.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('seniors') || !Schema::hasColumn('seniors', 'registration_type')) {
            return;
        }

        $ids = DB::table('seniors')
            ->where('registration_type', 'import')
            ->where('status', 'Pending')
            ->where('active', 1)
            ->where(fn ($query) => $query->whereNull('is_deceased')->orWhere('is_deceased', 0))
            ->pluck('id');
        if ($ids->isEmpty()) {
            return;
        }

        DB::table('seniors')->whereIn('id', $ids)->update(['status' => 'Approved', 'is_validated' => 1, 'updated_at' => now()]);

        if (Schema::hasTable('senior_status_logs')) {
            $now = now();
            DB::table('senior_status_logs')->insert($ids->map(fn ($id) => [
                'senior_id' => $id,
                'old_status' => 'Pending',
                'new_status' => 'Approved',
                'reason' => 'Imported from the OSCA database (verified record).',
                'changed_by' => null,
                'created_at' => $now,
            ])->all());
        }
    }

    public function down(): void
    {
        // Not reversed: the Barangay may have worked on these records since.
    }
};
