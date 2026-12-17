<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// A Date Issued typed in by the senior waits for the Encoder or Barangay to compare it with
// the uploaded copy of the OSCA ID. Additive only; the old value is never changed here.
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('seniors', 'osca_id_issued_on')) {
            return;
        }
        if (!Schema::hasColumn('seniors', 'osca_id_issued_on_to_check')) {
            Schema::table('seniors', function (Blueprint $table) {
                $table->boolean('osca_id_issued_on_to_check')->default(false)->after('osca_id_issued_on');
            });
        }

        // Dates the senior already gave (and no office user has corrected since) are marked for checking.
        if (Schema::hasTable('system_activity_logs')) {
            $given = DB::table('system_activity_logs')->where('action', 'osca_id_issued_on_recorded')
                ->where('target_type', 'senior')->groupBy('target_id')->selectRaw('target_id, MAX(id) as last_id')->get();
            foreach ($given as $row) {
                $correctedLater = DB::table('system_activity_logs')->where('action', 'osca_id_issued_on_updated')
                    ->where('target_type', 'senior')->where('target_id', $row->target_id)->where('id', '>', $row->last_id)->exists();
                if (!$correctedLater) {
                    DB::table('seniors')->where('id', $row->target_id)->whereNotNull('osca_id_issued_on')
                        ->update(['osca_id_issued_on_to_check' => true]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('seniors', 'osca_id_issued_on_to_check')) {
            Schema::table('seniors', function (Blueprint $table) {
                $table->dropColumn('osca_id_issued_on_to_check');
            });
        }
    }
};
