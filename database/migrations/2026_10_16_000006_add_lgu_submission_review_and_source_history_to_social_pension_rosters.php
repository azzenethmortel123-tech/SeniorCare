<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_pension_roster_imports', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
        });

        Schema::table('social_pension_roster_entries', function (Blueprint $table) {
            $table->json('source_snapshot')->nullable();
        });

        Schema::create('social_pension_roster_entry_edits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entry_id')->constrained('social_pension_roster_entries');
            $table->unsignedBigInteger('edited_by');
            $table->json('before_values');
            $table->json('after_values');
            $table->timestamps();
            $table->index(['entry_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_pension_roster_entry_edits');

        Schema::table('social_pension_roster_entries', function (Blueprint $table) {
            $table->dropColumn('source_snapshot');
        });

        Schema::table('social_pension_roster_imports', function (Blueprint $table) {
            $table->dropColumn(['submitted_at', 'reviewed_by', 'reviewed_at', 'review_note']);
        });
    }
};
