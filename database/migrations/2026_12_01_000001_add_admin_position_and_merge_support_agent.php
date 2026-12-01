<?php

use App\Services\AdminPositions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin accounts get their position in the municipality (the role follows from it),
 * and Support Agent accounts become System Admin accounts: the help desk is theirs now.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('admins')) {
            return;
        }
        if (!Schema::hasColumn('admins', 'position')) {
            Schema::table('admins', function (Blueprint $table) {
                $table->string('position', 60)->nullable()->after('role');
            });
        }

        DB::table('admins')->where('role', 'support_agent')->update(['role' => 'system_admin']);

        foreach (array_keys(AdminPositions::ROLE_LABELS) as $role) {
            DB::table('admins')->where('role', $role)->whereNull('position')
                ->update(['position' => AdminPositions::defaultFor($role)]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('admins') && Schema::hasColumn('admins', 'position')) {
            Schema::table('admins', function (Blueprint $table) {
                $table->dropColumn('position');
            });
        }
    }
};
