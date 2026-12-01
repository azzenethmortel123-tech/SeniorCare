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
                throw new RuntimeException('Cannot enforce unique OSCA IDs while normalized duplicate values exist in seniors.osca_id_no. Resolve the duplicate IDs and rerun this migration.');
            }
            if ($normalized !== '') {
                $normalizedIds[$normalized] = true;
            }
        }

        Schema::table('seniors', function (Blueprint $table) {
            $table->string('address_line')->nullable();
            $table->string('account_claim_status', 20)->default('active');

            $table->string('birthplace')->nullable()->change();
            $table->string('gender')->nullable()->change();
            $table->string('civil_status')->nullable()->change();
            $table->unsignedBigInteger('sitio_zone_id')->nullable()->change();
            $table->decimal('weight_kg', 5, 2)->nullable()->change();
            $table->decimal('height_in', 5, 2)->nullable()->change();
            $table->string('annual_income')->nullable()->change();
            $table->string('education_level')->nullable()->change();
            $table->boolean('has_osca_id')->nullable()->default(null)->change();
            $table->string('has_illnesses')->nullable()->default(null)->change();
            $table->string('ip_status')->nullable()->default(null)->change();
            $table->string('social_pensioner')->nullable()->default(null)->change();
            $table->string('sss_gsis_pvao')->nullable()->default(null)->change();
            $table->boolean('is_pwd')->nullable()->default(null)->change();
            $table->boolean('is_deceased')->nullable()->default(null)->change();
            $table->string('email')->nullable()->change();
            $table->string('phone')->nullable()->change();
            $table->string('username')->nullable()->change();
            $table->string('password')->nullable()->change();
        });

        DB::table('seniors')
            ->whereNull('username')
            ->orWhereNull('password')
            ->update(['account_claim_status' => 'unclaimed']);

        Schema::table('seniors', function (Blueprint $table) {
            $table->unique('osca_id_no', 'seniors_osca_id_no_unique');
        });

        Schema::create('senior_account_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('senior_id')->nullable()->constrained('seniors')->nullOnDelete();
            $table->string('status', 30);
            $table->string('matching_method', 30)->nullable();
            $table->longText('identity_payload');
            $table->json('candidate_ids')->nullable();
            $table->char('request_fingerprint', 64)->index();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index('senior_id');
        });

        Schema::create('senior_import_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_role', 40);
            $table->string('file_name', 255);
            $table->char('file_hash', 64);
            $table->unsignedInteger('imported_count')->default(0);
            $table->unsignedInteger('duplicate_count')->default(0);
            $table->unsignedInteger('invalid_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->json('row_results')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['actor_id', 'created_at']);
        });
    }

    public function down(): void
    {
        if (DB::table('seniors')->whereNotNull('address_line')->exists()
            || DB::table('seniors')->where('account_claim_status', '<>', 'active')->exists()) {
            throw new RuntimeException('Cannot roll back reference-based accounts while imported reference data or non-active claims exist.');
        }

        Schema::dropIfExists('senior_import_logs');
        Schema::dropIfExists('senior_account_claims');

        Schema::table('seniors', function (Blueprint $table) {
            $table->dropUnique('seniors_osca_id_no_unique');
            $table->dropColumn(['address_line', 'account_claim_status']);

            $table->string('birthplace')->nullable(false)->change();
            $table->string('gender')->nullable(false)->change();
            $table->string('civil_status')->nullable(false)->change();
            $table->unsignedBigInteger('sitio_zone_id')->nullable(false)->change();
            $table->decimal('weight_kg', 5, 2)->nullable(false)->change();
            $table->decimal('height_in', 5, 2)->nullable(false)->change();
            $table->string('annual_income')->nullable(false)->change();
            $table->string('education_level')->nullable(false)->change();
            $table->boolean('has_osca_id')->nullable(false)->default(0)->change();
            $table->string('has_illnesses')->nullable(false)->default('No')->change();
            $table->string('ip_status')->nullable(false)->default('No')->change();
            $table->string('social_pensioner')->nullable(false)->default('No')->change();
            $table->string('sss_gsis_pvao')->nullable(false)->default('No')->change();
            $table->boolean('is_pwd')->nullable(false)->default(false)->change();
            $table->boolean('is_deceased')->nullable(false)->default(false)->change();
            $table->string('email')->nullable(false)->change();
            $table->string('phone')->nullable(false)->change();
            $table->string('username')->nullable(false)->change();
            $table->string('password')->nullable(false)->change();
        });
    }
};
