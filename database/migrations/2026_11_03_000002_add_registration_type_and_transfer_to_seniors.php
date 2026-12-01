<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How a senior joined (new member, transfer from another town, bulk import) and, for transfers,
 * the OSCA ID they brought. When that ID already belongs to another record it is kept here and
 * the record is flagged (osca_id_duplicate_of) for the Encoder to check, instead of being refused.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('seniors')) {
            return;
        }

        Schema::table('seniors', function (Blueprint $table) {
            if (!Schema::hasColumn('seniors', 'registration_type')) {
                $table->string('registration_type', 20)->nullable();
            }
            if (!Schema::hasColumn('seniors', 'transferred_from')) {
                $table->string('transferred_from')->nullable();
            }
            if (!Schema::hasColumn('seniors', 'transfer_osca_id_no')) {
                $table->string('transfer_osca_id_no', 80)->nullable();
            }
            if (!Schema::hasColumn('seniors', 'osca_id_duplicate_of')) {
                $table->unsignedBigInteger('osca_id_duplicate_of')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('seniors')) {
            return;
        }

        Schema::table('seniors', function (Blueprint $table) {
            foreach (['registration_type', 'transferred_from', 'transfer_osca_id_no', 'osca_id_duplicate_of'] as $column) {
                if (Schema::hasColumn('seniors', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
