<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** When the senior last answered the health check that pops up after signing in. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('seniors') && !Schema::hasColumn('seniors', 'health_check_at')) {
            Schema::table('seniors', fn (Blueprint $table) => $table->timestamp('health_check_at')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('seniors') && Schema::hasColumn('seniors', 'health_check_at')) {
            Schema::table('seniors', fn (Blueprint $table) => $table->dropColumn('health_check_at'));
        }
    }
};
