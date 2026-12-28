<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** How many "ready for pickup, not claimed yet" reminders the senior got, and when the last one went. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('service_applications') && !Schema::hasColumn('service_applications', 'pickup_reminders')) {
            Schema::table('service_applications', function (Blueprint $table) {
                $table->unsignedTinyInteger('pickup_reminders')->default(0);
                $table->timestamp('pickup_reminded_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('service_applications', 'pickup_reminders')) {
            Schema::table('service_applications', function (Blueprint $table) {
                $table->dropColumn(['pickup_reminders', 'pickup_reminded_at']);
            });
        }
    }
};
