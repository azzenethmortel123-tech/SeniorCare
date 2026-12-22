<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When the seniors who have not applied in an incentive batch were reminded that its deadline is near,
 * so the daily automation sends the reminder only once (moving the deadline clears it).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('incentive_application_batches') && !Schema::hasColumn('incentive_application_batches', 'deadline_reminded_at')) {
            Schema::table('incentive_application_batches', function (Blueprint $table) {
                $table->timestamp('deadline_reminded_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('incentive_application_batches') && Schema::hasColumn('incentive_application_batches', 'deadline_reminded_at')) {
            Schema::table('incentive_application_batches', function (Blueprint $table) {
                $table->dropColumn('deadline_reminded_at');
            });
        }
    }
};
