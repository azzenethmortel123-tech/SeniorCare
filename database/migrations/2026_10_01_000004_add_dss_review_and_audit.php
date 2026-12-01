<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('beneficiary_priorities', function (Blueprint $table) {
            if (!Schema::hasColumn('beneficiary_priorities', 'eligibility_status')) {
                $table->string('eligibility_status', 20)->default('eligible');
            }
            if (!Schema::hasColumn('beneficiary_priorities', 'eligibility_reasons')) {
                $table->json('eligibility_reasons')->nullable();
            }
            if (!Schema::hasColumn('beneficiary_priorities', 'data_quality_flags')) {
                $table->json('data_quality_flags')->nullable();
            }
        });

        Schema::table('allowance_releases', function (Blueprint $table) {
            if (!Schema::hasColumn('allowance_releases', 'approval_status')) {
                $table->string('approval_status', 30)->default('pending_review');
            }
            if (!Schema::hasColumn('allowance_releases', 'approved_by')) {
                $table->unsignedBigInteger('approved_by')->nullable();
            }
            if (!Schema::hasColumn('allowance_releases', 'approved_at')) {
                $table->timestamp('approved_at')->nullable();
            }
            if (!Schema::hasColumn('allowance_releases', 'selection_override_reason')) {
                $table->text('selection_override_reason')->nullable();
            }
            if (!Schema::hasColumn('allowance_releases', 'ruleset_version')) {
                $table->string('ruleset_version', 50)->nullable();
            }
            if (!Schema::hasColumn('allowance_releases', 'ruleset_hash')) {
                $table->string('ruleset_hash', 64)->nullable();
            }
        });

        Schema::table('allowances', function (Blueprint $table) {
            if (!Schema::hasColumn('allowances', 'data_quality_flags')) {
                $table->json('data_quality_flags')->nullable();
            }
        });

        if (!Schema::hasTable('beneficiary_selection_audits')) {
            Schema::create('beneficiary_selection_audits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('allowance_release_id')->constrained('allowance_releases')->cascadeOnDelete();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('action', 40);
                $table->text('reason')->nullable();
                $table->json('selection_snapshot');
                $table->string('ruleset_version', 50);
                $table->string('ruleset_hash', 64);
                $table->timestamp('created_at')->useCurrent();
                $table->index(['allowance_release_id', 'created_at'], 'beneficiary_selection_audit_lookup');
            });
        }

        if (!Schema::hasTable('dss_policy_approvals')) {
            Schema::create('dss_policy_approvals', function (Blueprint $table) {
                $table->id();
                $table->string('program_key', 100);
                $table->string('ruleset_version', 50);
                $table->string('ruleset_hash', 64);
                $table->string('status', 30);
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['program_key', 'ruleset_version', 'created_at'], 'dss_policy_approvals_lookup');
            });
        }

        if (!Schema::hasTable('dss_ranking_runs')) {
            Schema::create('dss_ranking_runs', function (Blueprint $table) {
                $table->id();
                $table->string('program_key', 100);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->unsignedInteger('beneficiary_count');
                $table->string('ruleset_version', 50);
                $table->timestamp('created_at')->useCurrent();
                $table->index(['program_key', 'created_at'], 'dss_ranking_runs_lookup');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('beneficiary_selection_audits');
        Schema::dropIfExists('dss_policy_approvals');
        Schema::dropIfExists('dss_ranking_runs');

        Schema::table('allowances', function (Blueprint $table) {
            $table->dropColumn('data_quality_flags');
        });

        Schema::table('allowance_releases', function (Blueprint $table) {
            $table->dropColumn([
                'approval_status',
                'approved_by',
                'approved_at',
                'selection_override_reason',
                'ruleset_version',
                'ruleset_hash',
            ]);
        });

        Schema::table('beneficiary_priorities', function (Blueprint $table) {
            $table->dropColumn(['eligibility_status', 'eligibility_reasons', 'data_quality_flags']);
        });
    }
};
