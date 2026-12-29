<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The admin's own birthday, set in their profile box: from 60, the box points them to their senior record. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['admins', 'barangay_admin_accounts'] as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'birthdate')) {
                Schema::table($table, fn (Blueprint $t) => $t->date('birthdate')->nullable());
            }
        }
    }

    public function down(): void
    {
        foreach (['admins', 'barangay_admin_accounts'] as $table) {
            if (Schema::hasColumn($table, 'birthdate')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('birthdate'));
            }
        }
    }
};
