<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('seniors', 'social_pension_no_other_pension')) {
            Schema::table('seniors', function (Blueprint $table) {
                $table->boolean('social_pension_no_other_pension')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('seniors', 'social_pension_no_other_pension')) {
            Schema::table('seniors', function (Blueprint $table) {
                $table->dropColumn('social_pension_no_other_pension');
            });
        }
    }
};
