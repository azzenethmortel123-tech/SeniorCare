<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('system_activity_logs') || !Schema::hasColumn('system_activity_logs', 'target_name')) {
            return;
        }

        $driver = DB::getDriverName();
        if (!in_array($driver, ['mysql', 'sqlite'], true)) {
            throw new \RuntimeException("Widening the audit target name is not implemented for the [{$driver}] database driver.");
        }

        Schema::table('system_activity_logs', function (Blueprint $table) {
            $table->string('target_name', 255)->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        throw new \RuntimeException('This migration is forward-only to preserve audit history.');
    }
};
