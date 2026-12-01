<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $normalizedIds = [];
        foreach (DB::table('seniors')->whereNotNull('osca_id_no')->pluck('osca_id_no') as $id) {
            $normalized = strtoupper(preg_replace('/[^a-z0-9]/i', '', (string) $id));
            if ($normalized !== '' && isset($normalizedIds[$normalized])) {
                throw new RuntimeException('Cannot enforce normalized OSCA ID uniqueness because duplicate identifiers exist in seniors.osca_id_no.');
            }
            if ($normalized !== '') {
                $normalizedIds[$normalized] = true;
            }
        }

        Schema::table('seniors', function (Blueprint $table) {
            $table->string('osca_id_normalized', 80)->nullable()->unique();
            $table->char('reference_identity_hash', 64)->nullable()->unique();
        });

        foreach (DB::table('seniors')->whereNotNull('osca_id_no')->get(['id', 'osca_id_no']) as $senior) {
            $normalized = strtoupper(preg_replace('/[^a-z0-9]/i', '', (string) $senior->osca_id_no));
            if ($normalized !== '') {
                DB::table('seniors')->where('id', $senior->id)->update(['osca_id_normalized' => $normalized]);
            }
        }
    }

    public function down(): void
    {
        if (DB::table('seniors')->whereNotNull('reference_identity_hash')->exists()) {
            throw new RuntimeException('Cannot remove senior import duplicate keys while imported reference identities exist.');
        }

        Schema::table('seniors', function (Blueprint $table) {
            $table->dropUnique('seniors_osca_id_normalized_unique');
            $table->dropUnique('seniors_reference_identity_hash_unique');
            $table->dropColumn(['osca_id_normalized', 'reference_identity_hash']);
        });
    }
};
