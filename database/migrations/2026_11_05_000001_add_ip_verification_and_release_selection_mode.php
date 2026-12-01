<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Only IP status confirmed by the Barangay or Encoder gets IP priority, and each ayuda release records
 * how its recipients were chosen (everyone, limited slots by priority, or verified IP only).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('seniors') && !Schema::hasColumn('seniors', 'ip_verified_at')) {
            Schema::table('seniors', function (Blueprint $table) {
                $table->timestamp('ip_verified_at')->nullable();
                $table->unsignedBigInteger('ip_verified_by')->nullable();
            });
        }

        if (Schema::hasTable('allowance_releases') && !Schema::hasColumn('allowance_releases', 'selection_mode')) {
            Schema::table('allowance_releases', function (Blueprint $table) {
                $table->string('selection_mode', 20)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('seniors') && Schema::hasColumn('seniors', 'ip_verified_at')) {
            Schema::table('seniors', fn (Blueprint $table) => $table->dropColumn(['ip_verified_at', 'ip_verified_by']));
        }
        if (Schema::hasTable('allowance_releases') && Schema::hasColumn('allowance_releases', 'selection_mode')) {
            Schema::table('allowance_releases', fn (Blueprint $table) => $table->dropColumn('selection_mode'));
        }
    }
};
