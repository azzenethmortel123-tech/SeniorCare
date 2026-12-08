<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The number and expiry date of a valid ID, read from the picture (and checked by the senior). The number is
 * kept in letters and digits only, so one ID number cannot be used on two accounts; an expired ID is refused.
 * expiry_reminded_at: when the senior was told the ID expires soon (once per ID).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('senior_documents')) {
            return;
        }
        Schema::table('senior_documents', function (Blueprint $table) {
            if (!Schema::hasColumn('senior_documents', 'id_number')) {
                $table->string('id_number', 40)->nullable()->after('file_path');
                $table->index('id_number');
            }
            if (!Schema::hasColumn('senior_documents', 'id_expiry')) {
                $table->date('id_expiry')->nullable()->after('id_number');
            }
            if (!Schema::hasColumn('senior_documents', 'expiry_reminded_at')) {
                $table->timestamp('expiry_reminded_at')->nullable()->after('id_expiry');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('senior_documents')) {
            return;
        }
        Schema::table('senior_documents', function (Blueprint $table) {
            if (Schema::hasColumn('senior_documents', 'id_number')) {
                $table->dropIndex(['id_number']);
                $table->dropColumn('id_number');
            }
            if (Schema::hasColumn('senior_documents', 'id_expiry')) {
                $table->dropColumn('id_expiry');
            }
            if (Schema::hasColumn('senior_documents', 'expiry_reminded_at')) {
                $table->dropColumn('expiry_reminded_at');
            }
        });
    }
};
