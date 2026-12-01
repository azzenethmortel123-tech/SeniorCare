<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Incentive payouts: batches with a date and place, and on each incentive application the
 * quarter it was endorsed in, its batch, and who received it (the senior or a representative).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('incentive_payout_batches')) {
            Schema::create('incentive_payout_batches', function (Blueprint $table) {
                $table->id();
                $table->string('program', 20);
                $table->string('title', 150);
                $table->date('payout_date');
                $table->string('payout_time', 40)->nullable();
                $table->string('venue');
                $table->string('mode', 20)->default('onsite');
                $table->unsignedBigInteger('barangay_id')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('service_applications')) {
            Schema::table('service_applications', function (Blueprint $table) {
                if (!Schema::hasColumn('service_applications', 'payout_batch_id')) {
                    $table->unsignedBigInteger('payout_batch_id')->nullable()->index();
                }
                if (!Schema::hasColumn('service_applications', 'endorsed_at')) {
                    $table->timestamp('endorsed_at')->nullable();
                }
                if (!Schema::hasColumn('service_applications', 'endorsement_period')) {
                    $table->string('endorsement_period', 10)->nullable();
                }
                if (!Schema::hasColumn('service_applications', 'claimed_at')) {
                    $table->timestamp('claimed_at')->nullable();
                }
                if (!Schema::hasColumn('service_applications', 'claimed_by')) {
                    $table->string('claimed_by', 20)->nullable();
                }
                if (!Schema::hasColumn('service_applications', 'representative_name')) {
                    $table->string('representative_name', 150)->nullable();
                }
                if (!Schema::hasColumn('service_applications', 'representative_relation')) {
                    $table->string('representative_relation', 80)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('incentive_payout_batches');

        if (Schema::hasTable('service_applications')) {
            Schema::table('service_applications', function (Blueprint $table) {
                foreach (['payout_batch_id', 'endorsed_at', 'endorsement_period', 'claimed_at', 'claimed_by', 'representative_name', 'representative_relation'] as $column) {
                    if (Schema::hasColumn('service_applications', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
