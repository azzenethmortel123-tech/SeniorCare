<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('allowance_releases', 'ruleset_hash')) {
            Schema::table('allowance_releases', function (Blueprint $table) {
                $table->string('ruleset_hash', 64)->nullable();
            });
        }

        if (Schema::hasTable('beneficiary_selection_audits')
            && !Schema::hasColumn('beneficiary_selection_audits', 'ruleset_hash')) {
            Schema::table('beneficiary_selection_audits', function (Blueprint $table) {
                $table->string('ruleset_hash', 64)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('beneficiary_selection_audits')
            && Schema::hasColumn('beneficiary_selection_audits', 'ruleset_hash')) {
            Schema::table('beneficiary_selection_audits', function (Blueprint $table) {
                $table->dropColumn('ruleset_hash');
            });
        }

        if (Schema::hasColumn('allowance_releases', 'ruleset_hash')) {
            Schema::table('allowance_releases', function (Blueprint $table) {
                $table->dropColumn('ruleset_hash');
            });
        }
    }
};
