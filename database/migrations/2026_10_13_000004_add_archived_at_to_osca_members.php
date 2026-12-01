<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('osca_members') && !Schema::hasColumn('osca_members', 'archived_at')) {
            Schema::table('osca_members', function (Blueprint $table) {
                $table->timestamp('archived_at')->nullable()->index();
            });
        }

        if (Schema::hasTable('osca_members')) {
            DB::table('osca_members')->where('position', 'MSWDO')->update([
                'position' => 'Municipal Social Welfare and Development Officer',
            ]);
            DB::table('osca_members')->where('position', 'Focal Person for Senior Citizen')->update([
                'position' => 'Senior Citizens Focal Person',
            ]);
            DB::table('osca_members')->where('position', 'Asst. Secretary')->update([
                'position' => 'Assistant Secretary',
            ]);
            DB::table('osca_members')->where('position', 'Job Order')->update([
                'position' => 'Job Order Staff',
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('osca_members') && Schema::hasColumn('osca_members', 'archived_at')) {
            Schema::table('osca_members', function (Blueprint $table) {
                $table->dropColumn('archived_at');
            });
        }
    }
};
