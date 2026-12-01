<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('senior_archive_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('senior_id')->constrained('seniors')->cascadeOnDelete();
            $table->foreignId('barangay_id')->constrained('barangays')->cascadeOnDelete();
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->string('reason', 30);
            $table->string('notes')->nullable();
            $table->date('event_date')->nullable();
            $table->string('status', 30)->default('Pending');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'barangay_id']);
            $table->index(['senior_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('senior_archive_requests');
    }
};
