<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registration-time identity checks (advisory, reviewed by staff at the interview).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seniors', function (Blueprint $table) {
            if (!Schema::hasColumn('seniors', 'id_ocr_status')) {
                // matched | partial | mismatch | unreadable | not_checked
                $table->string('id_ocr_status', 20)->nullable();
                $table->json('id_ocr_details')->nullable();
            }
            if (!Schema::hasColumn('seniors', 'face_match_status')) {
                // matched | mismatch | no_face | not_checked
                $table->string('face_match_status', 20)->nullable();
                $table->decimal('face_match_distance', 5, 4)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('seniors', function (Blueprint $table) {
            foreach (['id_ocr_status', 'id_ocr_details', 'face_match_status', 'face_match_distance'] as $column) {
                if (Schema::hasColumn('seniors', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
