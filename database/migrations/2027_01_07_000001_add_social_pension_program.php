<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DSWD Social Pension as one of the Financial Incentives programs: applied for in batches like the age
 * incentives, but with a number of slots from the DSWD. Amount and requirements are ordinary rows, so the
 * OSCA Head can change them in the service setup.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('incentive_application_batches') && !Schema::hasColumn('incentive_application_batches', 'slots')) {
            Schema::table('incentive_application_batches', function (Blueprint $table) {
                $table->unsignedInteger('slots')->nullable();
            });
        }
        if (!Schema::hasTable('osca_service_tiers') || !Schema::hasColumn('osca_services', 'program_key')
            || DB::table('osca_services')->where('program_key', 'social_pension')->exists()) {
            return;
        }

        $now = now();
        $stamps = ['created_at' => $now, 'updated_at' => $now];
        $classificationId = DB::table('service_classifications')->where('code', 'cash')->value('id');
        $subclassId = $classificationId ? DB::table('service_subclasses')->insertGetId([
            'classification_id' => $classificationId, 'name' => 'DSWD', 'agency' => 'DSWD',
            'description' => 'Buwanang Social Pension ng DSWD para sa mga senior na 60 pataas na pasok sa apat na kondisyon.',
            'sort_order' => 4, 'is_active' => true,
        ] + $stamps) : null;

        $serviceId = DB::table('osca_services')->insertGetId([
            'subclass_id' => $subclassId, 'title' => 'DSWD Social Pension', 'service_type' => 'age_incentive', 'program_key' => 'social_pension',
            'source' => 'Department of Social Welfare and Development',
            'description' => 'Buwanang tulong para sa senior na mahina, may sakit o may kapansanan, at walang ibang pension, regular na kita at regular na suporta ng pamilya.',
            'exact_ages' => false, 'apply_months_before' => 0, 'age_rule' => 'brackets', 'office' => 'OSCA Office', 'status' => 'Active',
        ] + $stamps);
        DB::table('osca_service_tiers')->insert(['service_id' => $serviceId, 'age_from' => 60, 'amount' => 1000] + $stamps);
        foreach ([
            ['OSCA ID o Birth Certificate', 'OSCA ID', 'photocopy'],
            ['Certificate of Indigency mula sa Barangay', 'Certificate of Indigency', 'original'],
            // No document kind: it needs the calendar of this month, so an old picture is never reused.
            ['Larawan ng buong katawan na may hawak na kalendaryo ng kasalukuyang buwan at taon', null, 'photocopy'],
        ] as $order => [$label, $kind, $copy]) {
            DB::table('osca_service_requirements')->insert([
                'service_id' => $serviceId, 'label' => $label, 'document_kind' => $kind, 'is_required' => true,
                'copy_type' => $copy, 'copies' => 1, 'sort_order' => $order,
            ] + $stamps);
        }
    }

    public function down(): void
    {
        // The program row stays: applications may already use it.
        if (Schema::hasColumn('incentive_application_batches', 'slots')) {
            Schema::table('incentive_application_batches', fn (Blueprint $table) => $table->dropColumn('slots'));
        }
    }
};
