<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('senior_health_updates', function (Blueprint $table) {
            $table->decimal('annual_income', 12, 2)->nullable();
            $table->string('receives_pension', 10)->nullable();
            $table->string('pension_source', 100)->nullable();
            $table->string('org_affiliated')->nullable();
            $table->string('org_position')->nullable();
            $table->text('medication')->nullable();
            $table->text('other_health_concerns')->nullable();
            $table->json('assistance_received')->nullable();
            $table->json('assistance_needed')->nullable();
            $table->string('review_status', 20)->default('submitted');
            $table->string('recorded_by_type', 30)->nullable();
            $table->unsignedBigInteger('recorded_by_id')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_remarks')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('senior_health_updates', function (Blueprint $table) {
            $table->dropColumn([
                'annual_income',
                'receives_pension',
                'pension_source',
                'org_affiliated',
                'org_position',
                'medication',
                'other_health_concerns',
                'assistance_received',
                'assistance_needed',
                'review_status',
                'recorded_by_type',
                'recorded_by_id',
                'reviewed_by',
                'reviewed_at',
                'review_remarks',
            ]);
        });
    }
};
