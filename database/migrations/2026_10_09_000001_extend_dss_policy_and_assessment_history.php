<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dss_policy_approvals', function (Blueprint $table) {
            if (!Schema::hasColumn('dss_policy_approvals', 'ruleset_payload')) {
                $table->json('ruleset_payload')->nullable();
            }
            if (!Schema::hasColumn('dss_policy_approvals', 'approval_reference')) {
                $table->string('approval_reference', 255)->nullable();
            }
            if (!Schema::hasColumn('dss_policy_approvals', 'approved_at')) {
                $table->timestamp('approved_at')->nullable();
            }
        });

        Schema::table('beneficiary_priorities', function (Blueprint $table) {
            if (!Schema::hasColumn('beneficiary_priorities', 'explanation')) {
                $table->text('explanation')->nullable();
            }
            if (!Schema::hasColumn('beneficiary_priorities', 'ruleset_hash')) {
                $table->string('ruleset_hash', 64)->nullable();
            }
        });

        if (!Schema::hasTable('dss_assessment_history')) {
            Schema::create('dss_assessment_history', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('senior_id');
                $table->string('program_key', 100);
                $table->string('ruleset_version', 50);
                $table->string('ruleset_hash', 64);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->json('assessment_snapshot');
                $table->timestamp('assessed_at')->useCurrent();
                $table->index(
                    ['senior_id', 'program_key', 'assessed_at'],
                    'dss_assessment_history_lookup'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dss_assessment_history');

        Schema::table('beneficiary_priorities', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('beneficiary_priorities', 'explanation')) {
                $columns[] = 'explanation';
            }
            if (Schema::hasColumn('beneficiary_priorities', 'ruleset_hash')) {
                $columns[] = 'ruleset_hash';
            }
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('dss_policy_approvals', function (Blueprint $table) {
            $columns = [];
            foreach (['ruleset_payload', 'approval_reference', 'approved_at'] as $column) {
                if (Schema::hasColumn('dss_policy_approvals', $column)) {
                    $columns[] = $column;
                }
            }
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
