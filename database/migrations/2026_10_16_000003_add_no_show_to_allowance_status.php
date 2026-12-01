<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('allowances') || !Schema::hasColumn('allowances', 'status')) {
            return;
        }

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE `allowances` MODIFY `status` ENUM('Claimed', 'Not Yet Claimed', 'No Show') NULL DEFAULT 'Not Yet Claimed'");
            return;
        }

        if ($driver === 'sqlite') {
            Schema::table('allowances', function (Blueprint $table) {
                $table->string('status')->nullable()->default('Not Yet Claimed')->change();
            });
            return;
        }

        throw new \RuntimeException("Adding the No Show allowance status is not implemented for the [{$driver}] database driver.");
    }

    public function down(): void
    {
        if (!Schema::hasTable('allowances') || !Schema::hasColumn('allowances', 'status') || DB::getDriverName() !== 'mysql') {
            return;
        }

        if (DB::table('allowances')->where('status', 'No Show')->exists()) {
            throw new \RuntimeException('Cannot remove the No Show status while allowance history contains No Show records.');
        }

        DB::statement("ALTER TABLE `allowances` MODIFY `status` ENUM('Claimed', 'Not Yet Claimed') NULL DEFAULT 'Not Yet Claimed'");
    }
};
