<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PhilHealth membership of each senior. When a senior has none yet, the system recommends applying
 * through the PhilHealth service. The Barangay or the Encoder confirms it once OSCA has it processed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seniors', function (Blueprint $table) {
            if (!Schema::hasColumn('seniors', 'has_philhealth')) {
                $table->string('has_philhealth', 3)->nullable();
            }
            if (!Schema::hasColumn('seniors', 'philhealth_no')) {
                $table->string('philhealth_no', 20)->nullable();
            }
            if (!Schema::hasColumn('seniors', 'philhealth_updated_by')) {
                $table->string('philhealth_updated_by', 150)->nullable();
            }
            if (!Schema::hasColumn('seniors', 'philhealth_updated_at')) {
                $table->timestamp('philhealth_updated_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('seniors', function (Blueprint $table) {
            foreach (['has_philhealth', 'philhealth_no', 'philhealth_updated_by', 'philhealth_updated_at'] as $column) {
                if (Schema::hasColumn('seniors', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
