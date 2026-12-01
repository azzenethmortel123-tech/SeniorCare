<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('allowances')) {
            return;
        }

        Schema::table('allowances', function (Blueprint $table) {
            if (!Schema::hasColumn('allowances', 'assistance_type')) {
                $table->string('assistance_type', 100)->nullable()->after('date_released');
            }

            if (!Schema::hasColumn('allowances', 'amount')) {
                $table->decimal('amount', 12, 2)->default(0)->after('assistance_type');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('allowances')) {
            return;
        }

        Schema::table('allowances', function (Blueprint $table) {
            if (Schema::hasColumn('allowances', 'amount')) {
                $table->dropColumn('amount');
            }

            if (Schema::hasColumn('allowances', 'assistance_type')) {
                $table->dropColumn('assistance_type');
            }
        });
    }
};
