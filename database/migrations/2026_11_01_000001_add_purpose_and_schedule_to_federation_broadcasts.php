<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('federation_broadcasts')) {
            return;
        }

        Schema::table('federation_broadcasts', function (Blueprint $table) {
            if (!Schema::hasColumn('federation_broadcasts', 'purpose')) {
                $table->string('purpose', 40)->nullable()->after('sent_by');
            }
            if (!Schema::hasColumn('federation_broadcasts', 'event_date')) {
                $table->date('event_date')->nullable()->after('message');
            }
            if (!Schema::hasColumn('federation_broadcasts', 'event_time')) {
                $table->time('event_time')->nullable()->after('event_date');
            }
            if (!Schema::hasColumn('federation_broadcasts', 'venue')) {
                $table->string('venue', 150)->nullable()->after('event_time');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('federation_broadcasts')) {
            return;
        }

        Schema::table('federation_broadcasts', function (Blueprint $table) {
            foreach (['purpose', 'event_date', 'event_time', 'venue'] as $column) {
                if (Schema::hasColumn('federation_broadcasts', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
