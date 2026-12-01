<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** When the LGU account confirmed it received a report sent by the Encoder, and who did. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('report_submissions')) {
            return;
        }

        Schema::table('report_submissions', function (Blueprint $table) {
            if (!Schema::hasColumn('report_submissions', 'received_at')) {
                $table->timestamp('received_at')->nullable();
            }
            if (!Schema::hasColumn('report_submissions', 'received_by_name')) {
                $table->string('received_by_name', 150)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('report_submissions')) {
            return;
        }

        Schema::table('report_submissions', function (Blueprint $table) {
            foreach (['received_at', 'received_by_name'] as $column) {
                if (Schema::hasColumn('report_submissions', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
