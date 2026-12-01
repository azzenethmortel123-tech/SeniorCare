<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('seniors', 'social_pension_roster_verified')) {
            Schema::table('seniors', function (Blueprint $table) {
                $table->boolean('social_pension_roster_verified')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('seniors', 'social_pension_roster_verified')) {
            Schema::table('seniors', function (Blueprint $table) {
                $table->dropColumn('social_pension_roster_verified');
            });
        }
    }
};
