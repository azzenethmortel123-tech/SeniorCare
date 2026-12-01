<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('allowance_releases', function (Blueprint $table) {
            if (!Schema::hasColumn('allowance_releases', 'funding_level')) {
                $table->string('funding_level', 40)->nullable();
            }
            if (!Schema::hasColumn('allowance_releases', 'funding_agency')) {
                $table->string('funding_agency', 150)->nullable();
            }
        });

        if (Schema::hasTable('events')) {
            Schema::table('events', function (Blueprint $table) {
                if (!Schema::hasColumn('events', 'federation_forwarded_by')) {
                    $table->unsignedBigInteger('federation_forwarded_by')->nullable();
                }
                if (!Schema::hasColumn('events', 'federation_forwarded_at')) {
                    $table->timestamp('federation_forwarded_at')->nullable();
                }
            });

            DB::table('events')
                ->where('approval_status', 'approved')
                ->where('archived', 0)
                ->whereNull('federation_forwarded_at')
                ->update([
                    'federation_forwarded_at' => DB::raw(
                        Schema::hasColumn('events', 'created_at')
                            ? 'COALESCE(created_at, CURRENT_TIMESTAMP)'
                            : 'CURRENT_TIMESTAMP'
                    ),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('allowance_releases', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('allowance_releases', 'funding_level')) {
                $columns[] = 'funding_level';
            }
            if (Schema::hasColumn('allowance_releases', 'funding_agency')) {
                $columns[] = 'funding_agency';
            }
            if ($columns) {
                $table->dropColumn($columns);
            }
        });

        if (Schema::hasTable('events')) {
            Schema::table('events', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('events', 'federation_forwarded_by')) {
                    $columns[] = 'federation_forwarded_by';
                }
                if (Schema::hasColumn('events', 'federation_forwarded_at')) {
                    $columns[] = 'federation_forwarded_at';
                }
                if ($columns) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
