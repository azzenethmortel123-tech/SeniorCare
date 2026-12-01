<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('barangay_admin_accounts') && !Schema::hasColumn('barangay_admin_accounts', 'archived_at')) {
            Schema::table('barangay_admin_accounts', function (Blueprint $table) {
                $table->timestamp('archived_at')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('barangay_admin_accounts') && Schema::hasColumn('barangay_admin_accounts', 'archived_at')) {
            Schema::table('barangay_admin_accounts', function (Blueprint $table) {
                $table->dropColumn('archived_at');
            });
        }
    }
};
