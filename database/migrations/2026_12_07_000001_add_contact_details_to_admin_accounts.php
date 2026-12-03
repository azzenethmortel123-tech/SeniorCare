<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contact details of each admin, entered by the System Admin when the account is made or edited.
 * They show in the small profile box under the avatar at the upper right of the admin pages.
 * Barangay Admin accounts already have email and phone; they get an address.
 * Every admin can also upload their own photo (photo_path), shown as their avatar.
 * Same as database/sql/2026_12_07_admin_contact_details.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('admins')) {
            Schema::table('admins', function (Blueprint $table) {
                if (!Schema::hasColumn('admins', 'contact_number')) {
                    $table->string('contact_number', 50)->nullable()->after('position');
                }
                if (!Schema::hasColumn('admins', 'email')) {
                    $table->string('email')->nullable()->after('contact_number');
                }
                if (!Schema::hasColumn('admins', 'address')) {
                    $table->string('address')->nullable()->after('email');
                }
                if (!Schema::hasColumn('admins', 'photo_path')) {
                    $table->string('photo_path')->nullable()->after('address');
                }
            });
        }
        if (Schema::hasTable('barangay_admin_accounts')) {
            Schema::table('barangay_admin_accounts', function (Blueprint $table) {
                if (!Schema::hasColumn('barangay_admin_accounts', 'address')) {
                    $table->string('address')->nullable();
                }
                if (!Schema::hasColumn('barangay_admin_accounts', 'photo_path')) {
                    $table->string('photo_path')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['contact_number', 'email', 'address', 'photo_path'] as $column) {
            if (Schema::hasColumn('admins', $column)) {
                Schema::table('admins', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
        foreach (['address', 'photo_path'] as $column) {
            if (Schema::hasColumn('barangay_admin_accounts', $column)) {
                Schema::table('barangay_admin_accounts', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }
};
