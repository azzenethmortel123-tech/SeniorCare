<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('allowance_releases', function (Blueprint $table) {
            $table->string('release_type', 30)->default('aid');
            $table->string('program_key', 100)->nullable();
            $table->decimal('total_budget', 12, 2)->default(0);
            $table->unsignedInteger('beneficiary_slots')->nullable();
            $table->decimal('equal_amount', 12, 2)->default(0);
        });

        Schema::table('allowances', function (Blueprint $table) {
            $table->unsignedTinyInteger('priority_score')->nullable();
            $table->json('priority_reasons')->nullable();
            $table->unsignedInteger('priority_rank')->nullable();
        });

    }

    public function down(): void
    {
        Schema::table('allowances', function (Blueprint $table) {
            $table->dropColumn(['priority_score', 'priority_reasons', 'priority_rank']);
        });

        Schema::table('allowance_releases', function (Blueprint $table) {
            $table->dropColumn([
                'release_type',
                'program_key',
                'total_budget',
                'beneficiary_slots',
                'equal_amount',
            ]);
        });
    }
};
