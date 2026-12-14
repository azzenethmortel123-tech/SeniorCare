<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Processing time per service (set by the Head) and the deadline of each application,
 * so overdue applications are flagged and the most urgent are listed first.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('osca_services') && !Schema::hasColumn('osca_services', 'processing_hours')) {
            Schema::table('osca_services', function (Blueprint $table) {
                $table->unsignedInteger('processing_hours')->nullable();
            });
        }
        if (Schema::hasTable('service_applications')) {
            Schema::table('service_applications', function (Blueprint $table) {
                if (!Schema::hasColumn('service_applications', 'due_at')) {
                    $table->timestamp('due_at')->nullable()->index();
                }
                if (!Schema::hasColumn('service_applications', 'overdue_notified_at')) {
                    $table->timestamp('overdue_notified_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('osca_services', 'processing_hours')) {
            Schema::table('osca_services', fn (Blueprint $table) => $table->dropColumn('processing_hours'));
        }
        if (Schema::hasColumn('service_applications', 'due_at')) {
            Schema::table('service_applications', function (Blueprint $table) {
                $table->dropIndex(['due_at']);
                $table->dropColumn(['due_at', 'overdue_notified_at']);
            });
        }
    }
};
