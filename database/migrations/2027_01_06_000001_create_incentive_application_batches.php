<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Financial incentives are applied for in bulk: the OSCA Head opens a batch (program, age brackets,
 * deadline), and seniors can only send their requirements while it is open. Each application keeps the
 * batch it was sent in; applications made before this have none.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('incentive_application_batches')) {
            Schema::create('incentive_application_batches', function (Blueprint $table) {
                $table->id();
                $table->string('program', 60)->index();
                $table->string('title', 150);
                $table->json('brackets')->nullable();
                $table->date('deadline');
                $table->text('notes')->nullable();
                $table->unsignedInteger('notified_count')->default(0);
                $table->timestamp('closed_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
        if (Schema::hasTable('service_applications') && !Schema::hasColumn('service_applications', 'application_batch_id')) {
            Schema::table('service_applications', function (Blueprint $table) {
                $table->unsignedBigInteger('application_batch_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('service_applications', 'application_batch_id')) {
            Schema::table('service_applications', function (Blueprint $table) {
                $table->dropIndex(['application_batch_id']);
                $table->dropColumn('application_batch_id');
            });
        }
        Schema::dropIfExists('incentive_application_batches');
    }
};
