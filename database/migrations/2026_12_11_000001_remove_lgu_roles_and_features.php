<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The system now has only OSCA Head, Encoder, Federation President, Barangay Admin, System Admin and the
 * seniors. The LGU accounts (MSWDO, MSWDO Focal Person, Accounting, Budget) are removed with the tables
 * only they used. The pension roster stays (the Encoder uploads it now).
 */
return new class extends Migration
{
    private const LGU_ROLES = ['mswdo_president', 'lgu_admin', 'treasurer', 'budget'];

    private const TABLES = ['masterlist_submissions', 'senior_list_reports', 'report_submissions', 'mswdo_announcements'];

    private const NOTIFICATION_TYPES = [
        'masterlist_submitted', 'masterlist_reviewed', 'masterlist_reminder', 'senior_list_report', 'mswdo_announcement',
        'pension_payout_proposed', 'pension_payout_agreed', 'pension_funds_released',
    ];

    public function up(): void
    {
        if (Schema::hasTable('notifications')) {
            if (Schema::hasColumn('notifications', 'recipient_role')) {
                DB::table('notifications')->whereIn('recipient_role', self::LGU_ROLES)->delete();
            }
            DB::table('notifications')->whereIn('type', self::NOTIFICATION_TYPES)->delete();
        }

        if (Schema::hasTable('admins')) {
            DB::table('admins')->whereIn('role', self::LGU_ROLES)->delete();
            DB::table('admins')->whereIn('role', ['staff', 'support_agent'])->update(['role' => 'encoder']);

            // admins.role is an ENUM on MySQL: keep only the roles that are left.
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                $column = DB::selectOne("SHOW COLUMNS FROM admins WHERE Field = 'role'");
                $others = DB::table('admins')->whereNotIn('role', ['head_admin', 'barangay_admin', 'encoder', 'system_admin', 'federation_president'])->exists();
                if ($column && str_starts_with(strtolower($column->Type), 'enum(') && !$others) {
                    DB::statement("ALTER TABLE admins MODIFY role ENUM('head_admin','barangay_admin','encoder','system_admin','federation_president') NOT NULL");
                }
            }
        }

        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void
    {
        // The removed accounts and tables cannot be brought back from here.
    }
};
