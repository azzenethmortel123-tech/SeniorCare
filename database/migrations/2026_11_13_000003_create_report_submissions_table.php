<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Record of the scheduled reports the Encoder submitted (one per report and period). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('report_submissions')) {
            return;
        }

        Schema::create('report_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('report_key', 40);
            $table->string('period', 10);
            $table->date('submitted_on');
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->string('submitted_by_name', 150)->nullable();
            $table->text('notes')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->timestamps();
            $table->unique(['report_key', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_submissions');
    }
};
