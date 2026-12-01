<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $columns = ['recipient_scope', 'minutes', 'minutes_recorded_by', 'minutes_recorded_at', 'reminder_sent_at'];

    public function up(): void
    {
        if (!Schema::hasTable('federation_broadcasts')) {
            return;
        }

        Schema::table('federation_broadcasts', function (Blueprint $table) {
            if (!Schema::hasColumn('federation_broadcasts', 'recipient_scope')) {
                $table->string('recipient_scope', 20)->default('all')->after('recipient_count');
            }
            if (!Schema::hasColumn('federation_broadcasts', 'minutes')) {
                $table->text('minutes')->nullable();
            }
            if (!Schema::hasColumn('federation_broadcasts', 'minutes_recorded_by')) {
                $table->unsignedBigInteger('minutes_recorded_by')->nullable();
            }
            if (!Schema::hasColumn('federation_broadcasts', 'minutes_recorded_at')) {
                $table->timestamp('minutes_recorded_at')->nullable();
            }
            if (!Schema::hasColumn('federation_broadcasts', 'reminder_sent_at')) {
                $table->timestamp('reminder_sent_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('federation_broadcasts')) {
            return;
        }

        Schema::table('federation_broadcasts', function (Blueprint $table) {
            foreach ($this->columns as $column) {
                if (Schema::hasColumn('federation_broadcasts', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
