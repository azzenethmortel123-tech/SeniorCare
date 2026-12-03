<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Services, part 2:
 *  - several age groups per service (e.g. 60-69, 70-79): each row of osca_service_tiers gets its last age.
 *    Regular services keep their ages and age groups in the same table (amount 0);
 *  - how often a senior can avail a service: once, once a month / quarter / year, or no limit.
 * Same as database/sql/2026_12_05_service_age_groups_and_frequency.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('osca_service_tiers') && !Schema::hasColumn('osca_service_tiers', 'age_to')) {
            Schema::table('osca_service_tiers', function (Blueprint $table) {
                $table->unsignedSmallInteger('age_to')->nullable()->after('age_from');
            });
            // An incentive saved with one age group: its row ends where the service ended.
            if (Schema::hasColumn('osca_services', 'age_rule')) {
                foreach (DB::table('osca_services')->where('age_rule', 'range')->whereNotNull('until_age')->get(['id', 'until_age']) as $service) {
                    DB::table('osca_service_tiers')->where('service_id', $service->id)->whereNull('age_to')->update(['age_to' => $service->until_age]);
                }
            }
        }
        if (Schema::hasTable('osca_services') && !Schema::hasColumn('osca_services', 'claim_frequency')) {
            Schema::table('osca_services', function (Blueprint $table) {
                $table->string('claim_frequency', 12)->default('unlimited')->after('service_type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('osca_service_tiers', 'age_to')) {
            Schema::table('osca_service_tiers', fn (Blueprint $table) => $table->dropColumn('age_to'));
        }
        if (Schema::hasColumn('osca_services', 'claim_frequency')) {
            Schema::table('osca_services', fn (Blueprint $table) => $table->dropColumn('claim_frequency'));
        }
    }
};
