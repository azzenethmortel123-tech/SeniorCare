<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The agency's answer on a submitted incentive masterlist, per senior: approved ones get a date and can be
 * put in a payout; the others are rejected with the agency's reason.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('service_applications') && !Schema::hasColumn('service_applications', 'agency_approved_at')) {
            Schema::table('service_applications', function (Blueprint $table) {
                $table->timestamp('agency_approved_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('service_applications') && Schema::hasColumn('service_applications', 'agency_approved_at')) {
            Schema::table('service_applications', function (Blueprint $table) {
                $table->dropColumn('agency_approved_at');
            });
        }
    }
};
