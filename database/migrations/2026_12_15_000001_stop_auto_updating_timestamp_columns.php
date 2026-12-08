<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * On MariaDB/MySQL with explicit_defaults_for_timestamp off, the first NOT NULL TIMESTAMP column of a table
 * gets "ON UPDATE CURRENT_TIMESTAMP": it changes to the current time whenever the row changes. For these
 * columns that is wrong (a code's expiry was reset by a wrong try; a claim date moved on every edit), so
 * they become plain nullable TIMESTAMPs. updated_at keeps its automatic update.
 */
return new class extends Migration
{
    private const COLUMNS = [
        'otp_codes' => 'expires_at',
        'senior_account_otp_challenges' => 'expires_at',
        'activity_summaries' => 'ended_at',
        'pension_no_show_barangay_reports' => 'submitted_at',
        'pension_no_show_consolidations' => 'consolidated_at',
        'pension_no_show_follow_up_claims' => 'claimed_at',
    ];

    public function up(): void
    {
        if (!in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        foreach (self::COLUMNS as $table => $column) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
                continue;
            }
            $info = DB::selectOne(
                'SELECT extra FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
                [$table, $column]
            );
            if ($info && stripos((string) $info->extra, 'on update') !== false) {
                DB::statement("ALTER TABLE `{$table}` MODIFY `{$column}` TIMESTAMP NULL DEFAULT NULL");
            }
        }
    }

    public function down(): void
    {
        // The automatic update was a mistake; it is not put back.
    }
};
