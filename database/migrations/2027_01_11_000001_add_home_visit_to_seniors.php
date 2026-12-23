<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Seniors the OSCA Head marked for a home visit on payout day (suggested by the DSS: bedridden, needs help
 * walking, repeated no-shows...). The Barangay sees the mark on Payout Day.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('seniors') && !Schema::hasColumn('seniors', 'home_visit_at')) {
            Schema::table('seniors', function (Blueprint $table) {
                $table->timestamp('home_visit_at')->nullable();
                $table->string('home_visit_by', 150)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('seniors') && Schema::hasColumn('seniors', 'home_visit_at')) {
            Schema::table('seniors', function (Blueprint $table) {
                $table->dropColumn(['home_visit_at', 'home_visit_by']);
            });
        }
    }
};
