<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('senior_health_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('senior_id')->unique()->constrained('seniors')->cascadeOnDelete();
            $table->string('blood_type', 10)->nullable();
            $table->text('maintenance_medicines')->nullable();
            $table->string('emergency_contact_name', 255)->nullable();
            $table->string('emergency_contact_relationship', 100)->nullable();
            $table->string('emergency_contact_phone', 50)->nullable();
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        if (Schema::hasTable('senior_illnesses')) {
            $addContagiousFlag = !Schema::hasColumn('senior_illnesses', 'contagious_if_untreated');
            $addContagiousNote = !Schema::hasColumn('senior_illnesses', 'contagious_note');

            if ($addContagiousFlag || $addContagiousNote) {
                Schema::table('senior_illnesses', function (Blueprint $table) use ($addContagiousFlag, $addContagiousNote) {
                    if ($addContagiousFlag) {
                        $table->boolean('contagious_if_untreated')->nullable()->after('treatment_status');
                    }
                    if ($addContagiousNote) {
                        $table->text('contagious_note')->default('Requires assessment by a health professional.');
                    }
                });
            }
        }

        if (Schema::hasTable('senior_health_update_illnesses')) {
            $addContagiousFlag = !Schema::hasColumn('senior_health_update_illnesses', 'contagious_if_untreated');
            $addContagiousNote = !Schema::hasColumn('senior_health_update_illnesses', 'contagious_note');

            if ($addContagiousFlag || $addContagiousNote) {
                Schema::table('senior_health_update_illnesses', function (Blueprint $table) use ($addContagiousFlag, $addContagiousNote) {
                    if ($addContagiousFlag) {
                        $table->boolean('contagious_if_untreated')->nullable()->after('treatment_status');
                    }
                    if ($addContagiousNote) {
                        $table->text('contagious_note')->default('Requires assessment by a health professional.');
                    }
                });
            }
        }

        if (Schema::hasTable('senior_illnesses')) {
            DB::table('senior_illnesses')
                ->whereIn('illness_name', [
                    'Hypertension', 'Heart Disease', 'Cerebrovascular Disease',
                    'Bronchial Asthma', 'Diabetes Mellitus', 'Kidney Disease',
                    'Peptic Ulcer', 'Arthritis', 'Visual Impairment', 'Hearing Impairment',
                ])
                ->update([
                    'contagious_if_untreated' => false,
                    'contagious_note' => 'Not contagious. Lack of treatment does not make this condition contagious.',
                ]);

            DB::table('senior_illnesses')
                ->where('illness_name', 'Pulmonary Tuberculosis')
                ->update([
                    'contagious_if_untreated' => true,
                    'contagious_note' => 'Active tuberculosis in the lungs or throat can spread through the air, especially without treatment. A health professional must confirm the diagnosis and precautions.',
                ]);

            DB::table('senior_illnesses')
                ->where('illness_name', 'HIV')
                ->update([
                    'contagious_if_untreated' => true,
                    'contagious_note' => 'HIV can be transmitted through specific bodily fluids, not casual contact. Handle confidentially and refer to a qualified health professional.',
                ]);

            DB::table('senior_illnesses')
                ->where('illness_name', 'Liver Disease')
                ->update([
                    'contagious_if_untreated' => null,
                    'contagious_note' => 'Contagiousness depends on the cause; some viral hepatitis is transmissible. Requires assessment by a health professional.',
                ]);
        }

        if (Schema::hasTable('senior_health_update_illnesses')) {
            foreach ([
                'Hypertension', 'Heart Disease', 'Cerebrovascular Disease',
                'Bronchial Asthma', 'Diabetes Mellitus', 'Kidney Disease',
                'Peptic Ulcer', 'Arthritis', 'Visual Impairment', 'Hearing Impairment',
            ] as $illness) {
                DB::table('senior_health_update_illnesses')->where('illness_name', $illness)->update([
                    'contagious_if_untreated' => false,
                    'contagious_note' => 'Not contagious. Lack of treatment does not make this condition contagious.',
                ]);
            }
            DB::table('senior_health_update_illnesses')->where('illness_name', 'Pulmonary Tuberculosis')->update([
                'contagious_if_untreated' => true,
                'contagious_note' => 'Active tuberculosis in the lungs or throat can spread through the air, especially without treatment. A health professional must confirm the diagnosis and precautions.',
            ]);
            DB::table('senior_health_update_illnesses')->where('illness_name', 'HIV')->update([
                'contagious_if_untreated' => true,
                'contagious_note' => 'HIV can be transmitted through specific bodily fluids, not casual contact. Handle confidentially and refer to a qualified health professional.',
            ]);
            DB::table('senior_health_update_illnesses')->where('illness_name', 'Liver Disease')->update([
                'contagious_if_untreated' => null,
                'contagious_note' => 'Contagiousness depends on the cause; some viral hepatitis is transmissible. Requires assessment by a health professional.',
            ]);
        }

        foreach (['senior_illnesses', 'senior_health_update_illnesses'] as $tableName) {
            if (!Schema::hasTable($tableName)
                || !Schema::hasColumn($tableName, 'contagious_if_untreated')
                || !Schema::hasColumn($tableName, 'contagious_note')) {
                continue;
            }

            DB::table($tableName)
                ->where('treatment_status', 'Hindi')
                ->where('contagious_if_untreated', true)
                ->select(['id', 'contagious_note'])
                ->orderBy('id')
                ->chunkById(100, function ($illnesses) use ($tableName) {
                    foreach ($illnesses as $illness) {
                        if (!str_starts_with($illness->contagious_note, 'Untreated:')) {
                            DB::table($tableName)->where('id', $illness->id)->update([
                                'contagious_note' => 'Untreated: potentially contagious. ' . $illness->contagious_note,
                            ]);
                        }
                    }
                });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('senior_illnesses')) {
            $columns = array_filter(
                ['contagious_if_untreated', 'contagious_note'],
                fn ($column) => Schema::hasColumn('senior_illnesses', $column)
            );
            if ($columns) {
                Schema::table('senior_illnesses', fn (Blueprint $table) => $table->dropColumn($columns));
            }
        }

        if (Schema::hasTable('senior_health_update_illnesses')) {
            $columns = array_filter(
                ['contagious_if_untreated', 'contagious_note'],
                fn ($column) => Schema::hasColumn('senior_health_update_illnesses', $column)
            );
            if ($columns) {
                Schema::table('senior_health_update_illnesses', fn (Blueprint $table) => $table->dropColumn($columns));
            }
        }

        Schema::dropIfExists('senior_health_profiles');
    }
};
