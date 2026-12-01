<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('barangay_admin_accounts') && !Schema::hasColumn('barangay_admin_accounts', 'role')) {
            Schema::table('barangay_admin_accounts', function (Blueprint $table) {
                $table->enum('role', ['head_admin', 'barangay_admin', 'encoder', 'staff', 'system_admin'])
                    ->default('barangay_admin')
                    ->after('brgy_staff_name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('barangay_admin_accounts') && Schema::hasColumn('barangay_admin_accounts', 'role')) {
            Schema::table('barangay_admin_accounts', function (Blueprint $table) {
                $table->dropColumn('role');
            });
        }
    }
};
