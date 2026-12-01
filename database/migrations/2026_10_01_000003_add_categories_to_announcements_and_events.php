<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('announcements') && !Schema::hasColumn('announcements', 'category')) {
            Schema::table('announcements', function (Blueprint $table) {
                $table->string('category', 60)->nullable();
            });
        }

        if (Schema::hasTable('events') && !Schema::hasColumn('events', 'category')) {
            Schema::table('events', function (Blueprint $table) {
                $table->string('category', 60)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('events') && Schema::hasColumn('events', 'category')) {
            Schema::table('events', function (Blueprint $table) {
                $table->dropColumn('category');
            });
        }

        if (Schema::hasTable('announcements') && Schema::hasColumn('announcements', 'category')) {
            Schema::table('announcements', function (Blueprint $table) {
                $table->dropColumn('category');
            });
        }
    }
};
