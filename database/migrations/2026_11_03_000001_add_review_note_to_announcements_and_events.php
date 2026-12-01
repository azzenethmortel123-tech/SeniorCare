<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Reason the OSCA Head gives when rejecting an announcement or event, shown to the Encoder. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['announcements', 'events'] as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'review_note')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->text('review_note')->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['announcements', 'events'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'review_note')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->dropColumn('review_note');
                });
            }
        }
    }
};
