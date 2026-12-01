<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_pension_roster_imports', function (Blueprint $table) {
            $table->id();
            $table->string('file_name');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('status', 20)->default('preview')->index();
            $table->unsignedInteger('row_count');
            $table->unsignedInteger('matched_count');
            $table->timestamps();
        });

        Schema::create('social_pension_roster_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->constrained('social_pension_roster_imports')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->foreignId('senior_id')->nullable()->constrained('seniors')->nullOnDelete();
            $table->string('provided_osca_id', 80)->nullable();
            $table->string('first_name')->nullable();
            $table->string('middle_name')->nullable();
            $table->string('last_name')->nullable();
            $table->date('birthdate')->nullable();
            $table->string('match_method', 30)->nullable();
            $table->string('status', 20)->index();
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->unique(['import_id', 'row_number']);
            $table->index(['import_id', 'senior_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_pension_roster_entries');
        Schema::dropIfExists('social_pension_roster_imports');
    }
};
