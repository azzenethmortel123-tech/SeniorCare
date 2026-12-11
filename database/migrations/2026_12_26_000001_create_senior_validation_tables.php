<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Yearly validation: each Barangay confirms that its seniors are living and still live there
 * (asked by DSWD for the social pension). Deceased and moved seniors go on as archive requests.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('senior_validation_rounds')) {
            Schema::create('senior_validation_rounds', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('year');
                $table->string('title', 150);
                $table->date('deadline');
                $table->string('status', 20)->default('open');
                $table->unsignedBigInteger('started_by')->nullable();
                $table->string('started_by_name', 150)->nullable();
                $table->timestamp('reminded_at')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('senior_validations')) {
            Schema::create('senior_validations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('round_id');
                $table->unsignedBigInteger('senior_id');
                $table->unsignedBigInteger('barangay_id')->nullable()->index();
                $table->string('result', 20); // living, deceased, transferred, not_found
                $table->string('note', 255)->nullable();
                $table->date('event_date')->nullable();
                $table->unsignedBigInteger('archive_request_id')->nullable();
                $table->unsignedBigInteger('checked_by')->nullable();
                $table->string('checked_by_name', 150)->nullable();
                $table->timestamp('checked_at')->nullable();
                $table->timestamps();
                $table->unique(['round_id', 'senior_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('senior_validations');
        Schema::dropIfExists('senior_validation_rounds');
    }
};
