<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data Privacy Act: which officer opened which document of a senior, and when.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('document_access_logs')) {
            return;
        }
        Schema::create('document_access_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id')->index();
            $table->string('file_path', 255);
            $table->string('document_label', 150)->nullable();
            $table->string('viewer_role', 40);
            $table->unsignedBigInteger('viewer_id');
            $table->string('viewer_name', 190)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('viewed_at')->index();
            $table->index(['viewer_role', 'viewer_id', 'file_path'], 'document_access_viewer_file');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_access_logs');
    }
};
