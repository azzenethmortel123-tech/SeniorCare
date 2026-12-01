<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pension_no_show_schedules')) {
            Schema::create('pension_no_show_schedules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('allowance_release_id')->unique()->constrained('allowance_releases')->cascadeOnDelete();
                $table->date('scheduled_date');
                $table->time('scheduled_time')->nullable();
                $table->string('venue', 255);
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('federation_forwarded_by')->nullable();
                $table->timestamp('federation_forwarded_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pension_no_show_schedules');
    }
};
