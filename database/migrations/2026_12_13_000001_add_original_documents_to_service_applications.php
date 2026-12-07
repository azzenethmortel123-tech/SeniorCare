<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Required originals of an application (for example a Barangay Residency with a dry seal) are handed in at
 * the office instead of uploaded. Each one is listed here with the date it was received, so the office can
 * follow up the ones still missing.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('service_applications')) {
            return;
        }
        Schema::table('service_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('service_applications', 'original_documents')) {
                // [{"label": "...", "received_at": null|"Y-m-d H:i:s", "received_by": null|admin id}]
                $table->text('original_documents')->nullable();
            }
            if (!Schema::hasColumn('service_applications', 'originals_pending')) {
                $table->unsignedSmallInteger('originals_pending')->default(0)->index();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('service_applications')) {
            return;
        }
        Schema::table('service_applications', function (Blueprint $table) {
            if (Schema::hasColumn('service_applications', 'originals_pending')) {
                $table->dropIndex(['originals_pending']);
                $table->dropColumn('originals_pending');
            }
            if (Schema::hasColumn('service_applications', 'original_documents')) {
                $table->dropColumn('original_documents');
            }
        });
    }
};
