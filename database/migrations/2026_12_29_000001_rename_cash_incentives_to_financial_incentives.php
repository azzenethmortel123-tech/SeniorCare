<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The age incentives sit under Services as "Financial Incentives". Renames the default
 * "Cash Incentives & Benefits" classification, unless the Head already renamed it or the name is taken.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('service_classifications')
            || DB::table('service_classifications')->where('name', 'Financial Incentives')->exists()) {
            return;
        }
        DB::table('service_classifications')->where('name', 'Cash Incentives & Benefits')
            ->update(['name' => 'Financial Incentives', 'updated_at' => now()]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('service_classifications')
            || DB::table('service_classifications')->where('name', 'Cash Incentives & Benefits')->exists()) {
            return;
        }
        DB::table('service_classifications')->where('name', 'Financial Incentives')
            ->update(['name' => 'Cash Incentives & Benefits', 'updated_at' => now()]);
    }
};
