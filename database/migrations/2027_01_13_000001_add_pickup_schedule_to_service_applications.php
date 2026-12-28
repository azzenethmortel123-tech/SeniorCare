<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The day and half-day (AM / PM) given to the senior to claim a ready application, so seniors do not all come at once. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('service_applications') && !Schema::hasColumn('service_applications', 'pickup_date')) {
            Schema::table('service_applications', function (Blueprint $table) {
                $table->date('pickup_date')->nullable();
                $table->string('pickup_slot', 2)->nullable();
                $table->index(['pickup_date', 'pickup_slot']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('service_applications', 'pickup_date')) {
            Schema::table('service_applications', function (Blueprint $table) {
                $table->dropIndex(['pickup_date', 'pickup_slot']);
                $table->dropColumn(['pickup_date', 'pickup_slot']);
            });
        }
    }
};
