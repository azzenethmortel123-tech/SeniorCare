<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Health referrals: when the OSCA Head issues a check-up referral letter (from the DSS health flags),
 * a record is kept and followed up. The Barangay and the senior add updates (status, remarks,
 * check-up summary, prescription) so the senior's health is monitored continuously.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('health_referrals')) {
            Schema::create('health_referrals', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('senior_id')->index();
                $table->unsignedBigInteger('barangay_id')->nullable()->index();
                $table->string('reference_no', 30)->nullable();
                $table->string('level', 20)->nullable();
                $table->text('reason')->nullable();
                $table->string('referred_to', 150)->nullable();
                $table->string('status', 30)->default('referred')->index();
                $table->unsignedBigInteger('issued_by_id')->nullable();
                $table->string('issued_by_name', 150)->nullable();
                $table->timestamp('issued_at')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('health_referral_updates')) {
            Schema::create('health_referral_updates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('health_referral_id')->index();
                $table->string('status', 30)->nullable();
                $table->text('remarks')->nullable();
                $table->date('checkup_date')->nullable();
                $table->string('author_type', 30);
                $table->unsignedBigInteger('author_id')->nullable();
                $table->string('author_name', 150)->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }

        if (!Schema::hasTable('health_referral_files')) {
            Schema::create('health_referral_files', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('health_referral_id')->index();
                $table->unsignedBigInteger('health_referral_update_id')->nullable()->index();
                $table->string('kind', 30);
                $table->string('path');
                $table->string('original_name')->nullable();
                $table->string('mime', 100)->nullable();
                $table->unsignedInteger('size')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('health_referral_files');
        Schema::dropIfExists('health_referral_updates');
        Schema::dropIfExists('health_referrals');
    }
};
