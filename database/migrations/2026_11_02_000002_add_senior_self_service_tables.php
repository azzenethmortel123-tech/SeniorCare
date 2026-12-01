<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Senior self-service:
 *  - Federation can ask for a missing document on a service application; the senior uploads it online.
 *  - Seniors request changes to their contact details; the Encoder approves them.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('service_applications')) {
            Schema::table('service_applications', function (Blueprint $table) {
                if (!Schema::hasColumn('service_applications', 'document_request')) {
                    $table->text('document_request')->nullable();
                }
                if (!Schema::hasColumn('service_applications', 'document_requested_at')) {
                    $table->timestamp('document_requested_at')->nullable();
                }
                if (!Schema::hasColumn('service_applications', 'document_request_fulfilled_at')) {
                    $table->timestamp('document_request_fulfilled_at')->nullable();
                }
            });
        }

        if (!Schema::hasTable('senior_profile_change_requests')) {
            Schema::create('senior_profile_change_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('senior_id')->index();
                $table->json('changes');                    // field => ['from' => old, 'to' => new]
                $table->string('status', 20)->default('pending');
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('review_notes', 500)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('senior_profile_change_requests');

        if (Schema::hasTable('service_applications')) {
            Schema::table('service_applications', function (Blueprint $table) {
                foreach (['document_request', 'document_requested_at', 'document_request_fulfilled_at'] as $column) {
                    if (Schema::hasColumn('service_applications', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
