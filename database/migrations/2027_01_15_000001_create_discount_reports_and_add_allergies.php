<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Discount reports: a senior reports a business that did not give the senior citizen discount,
 * VAT exemption or priority (RA 9994); the OSCA follows it up. Also allergies on the health
 * profile, for the emergency card.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('discount_reports')) {
            Schema::create('discount_reports', function (Blueprint $table) {
                $table->id();
                $table->string('tracking_no', 20)->unique();
                $table->unsignedBigInteger('senior_id')->index();
                $table->string('business_name', 150);
                $table->string('business_type', 40);
                $table->string('business_address', 255)->nullable();
                $table->date('incident_date');
                $table->string('issue', 30);
                $table->decimal('amount', 12, 2)->nullable();
                $table->text('details')->nullable();
                $table->string('receipt_path')->nullable();
                $table->string('submitted_by', 190)->nullable();
                // submitted, in_review, resolved, closed
                $table->string('status', 12)->default('submitted')->index();
                $table->text('office_note')->nullable();
                $table->string('handled_by_name', 150)->nullable();
                $table->timestamp('handled_at')->nullable();
                $table->timestamps();
            });
        }
        if (Schema::hasTable('senior_health_profiles') && !Schema::hasColumn('senior_health_profiles', 'allergies')) {
            Schema::table('senior_health_profiles', function (Blueprint $table) {
                $table->text('allergies')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('discount_reports');
        if (Schema::hasColumn('senior_health_profiles', 'allergies')) {
            Schema::table('senior_health_profiles', fn (Blueprint $table) => $table->dropColumn('allergies'));
        }
    }
};
