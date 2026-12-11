<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Payout day: who the representative is to the senior, and the name of the officer
 * who recorded the claim (marked_by alone cannot tell office and Barangay accounts apart).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('allowances')) {
            return;
        }
        Schema::table('allowances', function (Blueprint $table) {
            if (!Schema::hasColumn('allowances', 'representative_relation')) {
                $table->string('representative_relation', 80)->nullable();
            }
            if (!Schema::hasColumn('allowances', 'marked_by_name')) {
                $table->string('marked_by_name', 150)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('allowances')) {
            return;
        }
        Schema::table('allowances', function (Blueprint $table) {
            foreach (['representative_relation', 'marked_by_name'] as $column) {
                if (Schema::hasColumn('allowances', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
