<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A late settlement by a representative keeps who they are to the senior and the signed
// authorization (with their ID) as proof, the same as a claim on the payout day. Additive only.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pension_no_show_follow_up_claims', function (Blueprint $table) {
            if (!Schema::hasColumn('pension_no_show_follow_up_claims', 'representative_relation')) {
                $table->string('representative_relation', 80)->nullable()->after('representative_name');
            }
            if (!Schema::hasColumn('pension_no_show_follow_up_claims', 'proof_document_path')) {
                $table->string('proof_document_path')->nullable()->after('representative_relation');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pension_no_show_follow_up_claims', function (Blueprint $table) {
            foreach (['proof_document_path', 'representative_relation'] as $column) {
                if (Schema::hasColumn('pension_no_show_follow_up_claims', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
