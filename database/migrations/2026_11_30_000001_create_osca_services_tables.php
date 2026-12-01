<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Services the OSCA Head adds from the admin page. Each requirement is its own row, linked to
 * its service, with the kind of saved document that satisfies it (OSCA ID, Valid ID, ...),
 * so a senior's saved document is attached automatically when they apply.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('osca_services')) {
            Schema::create('osca_services', function (Blueprint $table) {
                $table->id();
                $table->string('title', 150);
                $table->text('description')->nullable();
                $table->string('office', 100)->default('OSCA Office');
                $table->string('status', 20)->default('Active');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('osca_service_requirements')) {
            Schema::create('osca_service_requirements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('service_id')->constrained('osca_services')->cascadeOnDelete();
                $table->string('label', 255);
                $table->string('document_kind', 40)->nullable();
                $table->boolean('is_required')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
                $table->index(['service_id', 'sort_order']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('osca_service_requirements');
        Schema::dropIfExists('osca_services');
    }
};
