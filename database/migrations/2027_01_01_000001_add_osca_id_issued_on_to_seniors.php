<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The "Date Issued" printed on the senior's physical OSCA ID, shown on the digital ID too.
// Seniors whose ID was made through the system get the day it was marked ready (or the day
// its number was given); the others fill it in from their card. Additive only.
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('seniors', 'osca_id_issued_on')) {
            Schema::table('seniors', function (Blueprint $table) {
                $table->date('osca_id_issued_on')->nullable()->after('osca_id_no');
            });
        }

        if (Schema::hasTable('senior_id_handoffs')) {
            DB::table('senior_id_handoffs')
                ->select('senior_id', 'id_ready_at', 'created_at')
                ->orderBy('id')
                ->get()
                ->each(function ($handoff) {
                    $date = $handoff->id_ready_at ?? $handoff->created_at;
                    if ($date) {
                        DB::table('seniors')->where('id', $handoff->senior_id)->whereNull('osca_id_issued_on')
                            ->update(['osca_id_issued_on' => substr((string) $date, 0, 10)]);
                    }
                });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('seniors', 'osca_id_issued_on')) {
            Schema::table('seniors', function (Blueprint $table) {
                $table->dropColumn('osca_id_issued_on');
            });
        }
    }
};
