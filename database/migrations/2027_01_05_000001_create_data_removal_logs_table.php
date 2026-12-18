<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data Privacy (RA 10173): each time a senior's personal data is removed upon request.
 * The log keeps only the record number, barangay, reason and who did it, never the removed data.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('data_removal_logs')) {
            return;
        }

        Schema::create('data_removal_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->string('request_reference', 120)->nullable();
            $table->text('reason');
            $table->text('removed_summary')->nullable();
            $table->unsignedBigInteger('removed_by_admin_id')->nullable();
            $table->string('removed_by_name', 150)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index('senior_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_removal_logs');
    }
};
