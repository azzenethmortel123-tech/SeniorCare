<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_summaries', function (Blueprint $table) {
            $table->id();
            $table->string('activity_type', 30);
            $table->unsignedBigInteger('activity_id');
            $table->string('title');
            $table->date('activity_date')->nullable();
            $table->json('summary');
            $table->timestamp('ended_at');
            $table->unsignedBigInteger('ended_by')->nullable();
            $table->timestamps();

            $table->unique(['activity_type', 'activity_id']);
            $table->index(['activity_type', 'activity_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_summaries');
    }
};
