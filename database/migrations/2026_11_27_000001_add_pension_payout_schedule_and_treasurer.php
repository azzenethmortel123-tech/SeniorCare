<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Payout date of a pension roster, set before the OSCA Head schedules the release:
 *  - LGU-funded: the MSWDO sets it.
 *  - DSWD / national: the MSWDO or the LGU proposes it and the other side accepts.
 * The Treasurer's Office, which holds the payroll and the funds, records when the funds were released.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('social_pension_roster_imports')) {
            Schema::table('social_pension_roster_imports', function (Blueprint $table) {
                if (!Schema::hasColumn('social_pension_roster_imports', 'payout_date')) {
                    $table->date('payout_date')->nullable();
                    $table->string('payout_time', 20)->nullable();
                    $table->string('payout_venue', 255)->nullable();
                    $table->string('payout_status', 20)->nullable();
                    $table->string('payout_proposed_by_role', 30)->nullable();
                    $table->unsignedBigInteger('payout_proposed_by')->nullable();
                    $table->timestamp('payout_proposed_at')->nullable();
                    $table->text('payout_note')->nullable();
                    $table->timestamp('payout_agreed_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('allowance_releases')) {
            Schema::table('allowance_releases', function (Blueprint $table) {
                if (!Schema::hasColumn('allowance_releases', 'funds_released_at')) {
                    $table->timestamp('funds_released_at')->nullable();
                    $table->unsignedBigInteger('funds_released_by')->nullable();
                    $table->text('treasurer_note')->nullable();
                }
            });
        }

        // admins.role is an ENUM on MySQL: add the Treasurer's Office.
        if (Schema::hasTable('admins') && in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $column = DB::selectOne("SHOW COLUMNS FROM admins WHERE Field = 'role'");
            if ($column && str_starts_with(strtolower($column->Type), 'enum(') && !str_contains(strtolower($column->Type), "'treasurer'")) {
                DB::statement("ALTER TABLE admins MODIFY role ENUM('head_admin','barangay_admin','encoder','staff','system_admin','mswdo_president','federation_president','lgu_admin','treasurer') NOT NULL");
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('social_pension_roster_imports') && Schema::hasColumn('social_pension_roster_imports', 'payout_date')) {
            Schema::table('social_pension_roster_imports', function (Blueprint $table) {
                $table->dropColumn(['payout_date', 'payout_time', 'payout_venue', 'payout_status', 'payout_proposed_by_role',
                    'payout_proposed_by', 'payout_proposed_at', 'payout_note', 'payout_agreed_at']);
            });
        }
        if (Schema::hasTable('allowance_releases') && Schema::hasColumn('allowance_releases', 'funds_released_at')) {
            Schema::table('allowance_releases', function (Blueprint $table) {
                $table->dropColumn(['funds_released_at', 'funds_released_by', 'treasurer_note']);
            });
        }
    }
};
