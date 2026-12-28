<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** When the office last reminded the senior of the documents still to hand in, and how many times. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('service_applications') || Schema::hasColumn('service_applications', 'documents_reminded_at')) {
            return;
        }
        Schema::table('service_applications', function (Blueprint $table) {
            $table->timestamp('documents_reminded_at')->nullable();
            $table->unsignedSmallInteger('documents_reminders')->default(0);
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('service_applications', 'documents_reminded_at')) {
            Schema::table('service_applications', function (Blueprint $table) {
                $table->dropColumn(['documents_reminded_at', 'documents_reminders']);
            });
        }
    }
};
