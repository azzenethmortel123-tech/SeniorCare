<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin roles, simplified:
 *  - Staff is merged into Encoder (staff accounts become encoders).
 *  - New LGU role: Budget (views the Accounting pages, view only).
 *  - The position saved by the old account form becomes plain words (it is now a free designation).
 */
return new class extends Migration
{
    private const POSITIONS = [
        'osca_head' => 'OSCA Head',
        'job_order' => 'Job Order (JO) Personnel',
        'assistant_secretary' => 'Assistant Secretary',
        'executive' => 'Executive / Officer',
        'mswdo' => 'MSWDO Officer',
        'federation' => 'Federation President',
        'lgu_roster' => 'MSWDO Focal Person',
        'treasurer' => 'Accounting',
        'it_admin' => 'IT / System Administrator',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('admins')) {
            return;
        }

        // admins.role is an ENUM on MySQL: allow the Budget role.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $column = DB::selectOne("SHOW COLUMNS FROM admins WHERE Field = 'role'");
            if ($column && str_starts_with(strtolower($column->Type), 'enum(') && !str_contains(strtolower($column->Type), "'budget'")) {
                DB::statement("ALTER TABLE admins MODIFY role ENUM('head_admin','barangay_admin','encoder','staff','system_admin','mswdo_president','federation_president','lgu_admin','treasurer','support_agent','budget') NOT NULL");
            }
        }

        DB::table('admins')->where('role', 'staff')->update(['role' => 'encoder']);

        if (Schema::hasColumn('admins', 'position')) {
            foreach (self::POSITIONS as $key => $words) {
                DB::table('admins')->where('position', $key)->update(['position' => $words]);
            }
        }
    }

    public function down(): void
    {
        // Staff accounts cannot be told apart from encoders any more; nothing to undo safely.
    }
};
