<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('events') && !Schema::hasColumn('events', 'archived')) {
            Schema::table('events', function (Blueprint $table) {
                $table->boolean('archived')->default(false)->after('date');
                $table->index(['archived', 'date']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('events') && Schema::hasColumn('events', 'archived')) {
            Schema::table('events', function (Blueprint $table) {
                $table->dropIndex(['archived', 'date']);
                $table->dropColumn('archived');
            });
        }
    }
};
