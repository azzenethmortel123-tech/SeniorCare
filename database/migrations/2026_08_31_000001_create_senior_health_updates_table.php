<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('senior_health_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('senior_id')->constrained('seniors')->cascadeOnDelete();
            $table->unsignedTinyInteger('quarter'); // 1-4
            $table->unsignedSmallInteger('year');
            $table->decimal('weight_kg', 5, 1)->nullable();
            $table->decimal('height_in', 5, 1)->nullable();
            $table->string('general_condition', 50)->nullable(); // Maganda / Katamtaman / Kailangan ng Atensyon
            $table->text('notes')->nullable();
            $table->timestamp('submitted_at')->useCurrent();

            // isang update lang bawat quarter/year per senior
            $table->unique(['senior_id', 'quarter', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('senior_health_updates');
    }
};
