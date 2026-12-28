<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who sent the application when it was not the senior: "Barangay Poblacion" or "the OSCA Office".
 * Empty when the senior applied in the portal. Lets seniors without an online account be served and tracked.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('service_applications') && !Schema::hasColumn('service_applications', 'submitted_by')) {
            Schema::table('service_applications', function (Blueprint $table) {
                $table->string('submitted_by', 120)->nullable()->after('service_name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('service_applications', 'submitted_by')) {
            Schema::table('service_applications', function (Blueprint $table) {
                $table->dropColumn('submitted_by');
            });
        }
    }
};
