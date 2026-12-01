<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_pension_roster_imports', function (Blueprint $table) {
            $table->string('release_title')->nullable();
            $table->string('funding_level', 40)->nullable();
            $table->string('funding_agency', 150)->nullable();
            $table->decimal('total_budget', 12, 2)->nullable();
            $table->decimal('social_pension_monthly_amount', 10, 2)->nullable();
            $table->unsignedTinyInteger('social_pension_coverage_months')->nullable();
        });

        Schema::table('allowance_releases', function (Blueprint $table) {
            $table->unsignedBigInteger('social_pension_roster_import_id')->nullable()->unique();
            $table->unsignedBigInteger('federation_distributed_by')->nullable();
            $table->timestamp('federation_distributed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('allowance_releases', function (Blueprint $table) {
            $table->dropUnique(['social_pension_roster_import_id']);
            $table->dropColumn([
                'social_pension_roster_import_id',
                'federation_distributed_by',
                'federation_distributed_at',
            ]);
        });

        Schema::table('social_pension_roster_imports', function (Blueprint $table) {
            $table->dropColumn([
                'release_title',
                'funding_level',
                'funding_agency',
                'total_budget',
                'social_pension_monthly_amount',
                'social_pension_coverage_months',
            ]);
        });
    }
};
