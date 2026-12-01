<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Encoder → LGU masterlist submissions. Every submission is kept with its own
 * snapshot and generated file, so a new submission never replaces an old one.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('masterlist_submissions')) {
            return;
        }

        Schema::create('masterlist_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 40)->unique();
            $table->string('title', 150);
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->string('submitted_by_name', 150);
            $table->timestamp('submitted_at')->index();
            $table->json('filters')->nullable();
            $table->unsignedInteger('senior_count');
            $table->json('senior_snapshot');
            $table->string('file_path')->nullable();
            // submitted | acknowledged | returned
            $table->string('status', 20)->default('submitted')->index();
            $table->text('encoder_remarks')->nullable();
            $table->text('lgu_remarks')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->string('reviewed_by_name', 150)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('masterlist_submissions');
    }
};
