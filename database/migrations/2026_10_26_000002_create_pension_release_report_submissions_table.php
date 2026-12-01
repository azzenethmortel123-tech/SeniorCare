<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pension_release_report_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('allowance_release_id')->unique()->constrained('allowance_releases')->cascadeOnDelete();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedBigInteger('submitted_to_lgu_by')->nullable();
            $table->timestamp('submitted_to_lgu_at')->nullable();
            $table->string('submission_reference')->nullable();
            $table->text('submission_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pension_release_report_submissions');
    }
};
