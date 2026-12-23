<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The senior's rating (1 to 5) and optional comment after an application is claimed. One per application;
 * the service name and responsible office are kept so the Performance Report can group them.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('service_feedback')) {
            return;
        }
        Schema::create('service_feedback', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('service_application_id')->unique();
            $table->unsignedBigInteger('senior_id')->index();
            $table->string('service_name', 150)->nullable();
            $table->string('office', 150)->nullable();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_feedback');
    }
};
