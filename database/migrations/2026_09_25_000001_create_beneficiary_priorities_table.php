<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('beneficiary_priorities')) {
            return;
        }

        Schema::create('beneficiary_priorities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('senior_id')->constrained('seniors')->cascadeOnDelete();
            $table->string('program_key', 100);
            $table->unsignedSmallInteger('score')->default(0);
            $table->string('priority_band', 30);
            $table->json('reasons');
            $table->json('missing_data')->nullable();
            $table->string('rule_version', 30)->default('v1');
            $table->timestamp('calculated_at')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['senior_id', 'program_key']);
            $table->index(['program_key', 'score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beneficiary_priorities');
    }
};
