<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which IDs a "valid ID" requirement of a service accepts (chosen in Add service). Empty means every valid ID,
 * so services made before this keep working the same.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('osca_service_requirements') && !Schema::hasColumn('osca_service_requirements', 'accepted_ids')) {
            Schema::table('osca_service_requirements', function (Blueprint $table) {
                $table->text('accepted_ids')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('osca_service_requirements', 'accepted_ids')) {
            Schema::table('osca_service_requirements', function (Blueprint $table) {
                $table->dropColumn('accepted_ids');
            });
        }
    }
};
