<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('senior_id_handoffs')) {
            return;
        }

        Schema::table('senior_id_handoffs', function (Blueprint $table) {
            if (!Schema::hasColumn('senior_id_handoffs', 'id_ready_at')) {
                $table->timestamp('id_ready_at')->nullable();
            }
            if (!Schema::hasColumn('senior_id_handoffs', 'collected_at')) {
                $table->timestamp('collected_at')->nullable();
            }
            if (!Schema::hasColumn('senior_id_handoffs', 'collected_by')) {
                $table->unsignedBigInteger('collected_by')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('senior_id_handoffs')) {
            return;
        }

        Schema::table('senior_id_handoffs', function (Blueprint $table) {
            $columns = array_filter(
                ['id_ready_at', 'collected_at', 'collected_by'],
                fn (string $column) => Schema::hasColumn('senior_id_handoffs', $column)
            );
            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
