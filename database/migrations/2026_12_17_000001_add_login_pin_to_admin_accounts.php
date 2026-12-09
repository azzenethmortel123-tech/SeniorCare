<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The PIN of every admin account (asked after the password, and again after the screen locks when idle).
 * Only a hash is kept. Empty until the admin sets it on the next sign-in; resetting the password clears it.
 */
return new class extends Migration
{
    private const TABLES = ['admins', 'barangay_admin_accounts'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            if (!Schema::hasTable($name)) {
                continue;
            }
            Schema::table($name, function (Blueprint $table) use ($name) {
                if (!Schema::hasColumn($name, 'login_pin')) {
                    $table->string('login_pin')->nullable();
                }
                if (!Schema::hasColumn($name, 'pin_set_at')) {
                    $table->timestamp('pin_set_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            if (!Schema::hasTable($name)) {
                continue;
            }
            Schema::table($name, function (Blueprint $table) use ($name) {
                foreach (['login_pin', 'pin_set_at'] as $column) {
                    if (Schema::hasColumn($name, $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
