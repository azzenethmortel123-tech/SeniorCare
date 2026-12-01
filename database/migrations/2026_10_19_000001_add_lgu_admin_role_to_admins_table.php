<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ADMIN_ROLES = [
        'head_admin',
        'barangay_admin',
        'encoder',
        'staff',
        'system_admin',
        'mswdo_president',
        'federation_president',
        'lgu_admin',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('admins') || !Schema::hasColumn('admins', 'role')) {
            return;
        }

        $this->updateAdminRoleEnum(self::ADMIN_ROLES);
    }

    public function down(): void
    {
        if (!Schema::hasTable('admins') || !Schema::hasColumn('admins', 'role')) {
            return;
        }

        if (DB::getDriverName() === 'mysql' || DB::getDriverName() === 'mariadb') {
            $column = DB::selectOne("SHOW COLUMNS FROM admins WHERE Field = 'role'");
            if ($column && str_contains(strtolower($column->Type), "'lgu_admin'")) {
                if (DB::table('admins')->where('role', 'lgu_admin')->exists()) {
                    throw new RuntimeException('Cannot remove the LGU role while LGU accounts still exist.');
                }

                $this->updateAdminRoleEnum(array_slice(self::ADMIN_ROLES, 0, -1));
            }
        }
    }

    private function updateAdminRoleEnum(array $roles): void
    {
        if (!in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $column = DB::selectOne("SHOW COLUMNS FROM admins WHERE Field = 'role'");
        if (!$column || (in_array('lgu_admin', $roles, true) && str_contains(strtolower($column->Type), "'lgu_admin'"))) {
            return;
        }

        $enumValues = implode(',', array_map(
            static fn (string $role): string => "'" . str_replace("'", "''", $role) . "'",
            $roles
        ));

        DB::statement("ALTER TABLE admins MODIFY role ENUM({$enumValues}) NOT NULL");
    }
};
