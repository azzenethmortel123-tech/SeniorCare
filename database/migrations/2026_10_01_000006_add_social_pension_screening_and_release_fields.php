<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seniors', function (Blueprint $table) {
            $table->boolean('social_pension_frail_sickly_or_disabled')->nullable();
            $table->boolean('social_pension_no_permanent_income')->nullable();
            $table->boolean('social_pension_no_regular_family_support')->nullable();
            $table->unsignedBigInteger('social_pension_verified_by')->nullable();
            $table->timestamp('social_pension_verified_at')->nullable();
        });

        Schema::table('allowance_releases', function (Blueprint $table) {
            $table->decimal('social_pension_monthly_amount', 10, 2)->nullable();
            $table->unsignedSmallInteger('social_pension_coverage_months')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('allowance_releases', function (Blueprint $table) {
            $table->dropColumn([
                'social_pension_monthly_amount',
                'social_pension_coverage_months',
            ]);
        });

        Schema::table('seniors', function (Blueprint $table) {
            $table->dropColumn([
                'social_pension_frail_sickly_or_disabled',
                'social_pension_no_permanent_income',
                'social_pension_no_regular_family_support',
                'social_pension_verified_by',
                'social_pension_verified_at',
            ]);
        });
    }
};
