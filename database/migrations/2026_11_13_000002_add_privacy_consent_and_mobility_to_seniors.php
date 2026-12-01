<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When the senior agreed to the Data Privacy notice (RA 10173), and whether they can walk on their own,
 * need help, or are bedridden (for house-to-house payouts and services).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('seniors')) {
            return;
        }

        Schema::table('seniors', function (Blueprint $table) {
            if (!Schema::hasColumn('seniors', 'privacy_consent_at')) {
                $table->timestamp('privacy_consent_at')->nullable();
            }
            if (!Schema::hasColumn('seniors', 'mobility_status')) {
                $table->string('mobility_status', 30)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('seniors')) {
            return;
        }

        Schema::table('seniors', function (Blueprint $table) {
            foreach (['privacy_consent_at', 'mobility_status'] as $column) {
                if (Schema::hasColumn('seniors', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
