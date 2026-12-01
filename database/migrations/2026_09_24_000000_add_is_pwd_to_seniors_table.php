<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seniors', function (Blueprint $table) {
            $table->boolean('is_pwd')->default(false)->after('sss_gsis_pvao');
        });
    }

    public function down(): void
    {
        Schema::table('seniors', function (Blueprint $table) {
            $table->dropColumn('is_pwd');
        });
    }
};
