<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Forms the System Admin uploads for printing (e.g. the Senior Registration Form). They are listed in
 * the admins' Forms Library together with the downloadable forms of the services.
 * Same as database/sql/2026_12_06_printable_forms.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('printable_forms')) {
            return;
        }
        Schema::create('printable_forms', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('category', 20)->default('other');
            $table->text('description')->nullable();
            $table->string('file_path');
            $table->string('file_name', 150);
            $table->unsignedInteger('file_size')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
            $table->index(['category', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('printable_forms');
    }
};
