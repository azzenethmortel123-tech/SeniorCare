<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pension_no_show_follow_up_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('pension_no_show_schedules');
            $table->foreignId('allowance_id')->constrained('allowances')->restrictOnDelete();
            $table->unsignedBigInteger('senior_id');
            $table->unsignedBigInteger('barangay_id');
            $table->decimal('amount', 12, 2);
            $table->string('representative_name')->nullable();
            $table->timestamp('claimed_at');
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamps();
            $table->unique(['schedule_id', 'allowance_id']);
            $table->index(['schedule_id', 'barangay_id']);
        });

        Schema::create('pension_no_show_barangay_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('pension_no_show_schedules');
            $table->unsignedBigInteger('barangay_id');
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();
            $table->unique(['schedule_id', 'barangay_id']);
        });

        Schema::create('pension_no_show_report_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('pension_no_show_barangay_reports');
            $table->foreignId('allowance_id')->constrained('allowances')->restrictOnDelete();
            $table->string('outcome', 20);
            $table->timestamps();
            $table->unique(['report_id', 'allowance_id']);
            $table->index('outcome');
        });

        Schema::create('pension_no_show_consolidations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->unique()->constrained('pension_no_show_schedules');
            $table->json('included_report_ids');
            $table->json('report_snapshot');
            $table->unsignedBigInteger('consolidated_by')->nullable();
            $table->timestamp('consolidated_at');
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
        Schema::dropIfExists('pension_no_show_consolidations');
        Schema::dropIfExists('pension_no_show_report_items');
        Schema::dropIfExists('pension_no_show_barangay_reports');
        Schema::dropIfExists('pension_no_show_follow_up_claims');
    }
};
