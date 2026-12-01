<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('senior_archive_requests') && !Schema::hasColumn('senior_archive_requests', 'request_type')) {
            Schema::table('senior_archive_requests', function (Blueprint $table) {
                $table->string('request_type', 20)->default('archive')->after('senior_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('senior_archive_requests') && Schema::hasColumn('senior_archive_requests', 'request_type')) {
            Schema::table('senior_archive_requests', function (Blueprint $table) {
                $table->dropColumn('request_type');
            });
        }
    }
};
