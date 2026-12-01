<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = ['admins', 'barangay_admin_accounts', 'seniors'];

        foreach ($tables as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $afterColumn = Schema::hasColumn($table, 'active')
                ? 'active'
                : (Schema::hasColumn($table, 'status') ? 'status' : null);

            Schema::table($table, function (Blueprint $tableBlueprint) use ($table, $afterColumn) {
                if (!Schema::hasColumn($table, 'failed_login_attempts')) {
                    $column = $tableBlueprint->unsignedTinyInteger('failed_login_attempts')->default(0);

                    if ($afterColumn) {
                        $column->after($afterColumn);
                    }
                }

                if (!Schema::hasColumn($table, 'login_locked_until')) {
                    $tableBlueprint->dateTime('login_locked_until')->nullable()->after('failed_login_attempts');
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['admins', 'barangay_admin_accounts', 'seniors'] as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $tableBlueprint) {
                if (Schema::hasColumn($tableBlueprint->getTable(), 'login_locked_until')) {
                    $tableBlueprint->dropColumn('login_locked_until');
                }

                if (Schema::hasColumn($tableBlueprint->getTable(), 'failed_login_attempts')) {
                    $tableBlueprint->dropColumn('failed_login_attempts');
                }
            });
        }
    }
};
