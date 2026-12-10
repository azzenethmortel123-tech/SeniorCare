<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Marks a release whose day-before payout reminder already went out, so it is sent only once. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('allowance_releases') && !Schema::hasColumn('allowance_releases', 'reminder_sent_at')) {
            Schema::table('allowance_releases', function (Blueprint $table) {
                $table->timestamp('reminder_sent_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('allowance_releases', 'reminder_sent_at')) {
            Schema::table('allowance_releases', function (Blueprint $table) {
                $table->dropColumn('reminder_sent_at');
            });
        }
    }
};
