<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A registration whose name matches an existing senior (but not the birthday) is saved and
 * flagged here, so the Barangay checks at the interview that they are different people.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('seniors') && !Schema::hasColumn('seniors', 'possible_duplicate_of')) {
            Schema::table('seniors', function (Blueprint $table) {
                $table->unsignedBigInteger('possible_duplicate_of')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('seniors', 'possible_duplicate_of')) {
            Schema::table('seniors', function (Blueprint $table) {
                $table->dropIndex(['possible_duplicate_of']);
                $table->dropColumn('possible_duplicate_of');
            });
        }
    }
};
