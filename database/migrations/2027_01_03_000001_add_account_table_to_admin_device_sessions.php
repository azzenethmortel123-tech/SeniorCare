<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Signed-in devices of every admin account, not only the System Admin: the account table tells
 * an OSCA office account (admins) from a Barangay account (barangay_admin_accounts).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_device_sessions') || Schema::hasColumn('admin_device_sessions', 'account_table')) {
            return;
        }

        Schema::table('admin_device_sessions', function (Blueprint $table) {
            $table->string('account_table', 40)->default('admins')->after('admin_id');
            $table->index(['account_table', 'admin_id']);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('admin_device_sessions') || ! Schema::hasColumn('admin_device_sessions', 'account_table')) {
            return;
        }

        Schema::table('admin_device_sessions', function (Blueprint $table) {
            $table->dropIndex(['account_table', 'admin_id']);
            $table->dropColumn('account_table');
        });
    }
};
