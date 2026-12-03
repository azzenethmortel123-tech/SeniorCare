<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Services live only in the database, in three levels:
 * classification (Cash Incentives) > sub-class (Provincial) > service entry (Provincial Age Incentive).
 * An age incentive keeps its age brackets and amounts in osca_service_tiers, so the OSCA Head can change
 * them. Requirements say whether a photocopy or the original is needed.
 * The first run fills in what used to be written in the code (5 classifications, the 3 incentives,
 * ID Replacement) as ordinary rows the Head can edit or remove. Same as infinityfree_service_classes.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('service_classifications')) {
            Schema::create('service_classifications', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->unique();
                $table->string('code', 30)->nullable();
                $table->string('icon', 60)->default('bi-grid');
                $table->text('description')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('service_subclasses')) {
            Schema::create('service_subclasses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('classification_id')->index();
                $table->string('name', 120);
                $table->text('description')->nullable();
                $table->string('agency', 120)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['classification_id', 'name']);
            });
        }
        if (Schema::hasTable('osca_services')) {
            Schema::table('osca_services', function (Blueprint $table) {
                $add = fn (string $column, callable $define) => Schema::hasColumn('osca_services', $column) ? null : $define();
                $add('subclass_id', fn () => $table->unsignedBigInteger('subclass_id')->nullable()->index()->after('id'));
                $add('slug', fn () => $table->string('slug', 80)->nullable()->unique()->after('subclass_id'));
                $add('service_type', fn () => $table->string('service_type', 20)->default('standard')->after('slug'));
                $add('program_key', fn () => $table->string('program_key', 60)->nullable()->unique()->after('service_type'));
                $add('source', fn () => $table->string('source')->nullable()->after('office'));
                $add('location', fn () => $table->string('location', 255)->nullable()->after('source'));
                $add('until_age', fn () => $table->unsignedSmallInteger('until_age')->nullable());
                $add('yearly_from', fn () => $table->unsignedSmallInteger('yearly_from')->nullable());
                $add('yearly_amount', fn () => $table->decimal('yearly_amount', 12, 2)->nullable());
                $add('exact_ages', fn () => $table->boolean('exact_ages')->default(false));
                $add('apply_months_before', fn () => $table->unsignedTinyInteger('apply_months_before')->default(0));
                // Who can apply by age: all, specific ages, an age group (from-to), or brackets (incentives).
                $add('age_rule', fn () => $table->string('age_rule', 12)->default('all'));
                $add('age_from', fn () => $table->unsignedSmallInteger('age_from')->nullable());
                $add('age_to', fn () => $table->unsignedSmallInteger('age_to')->nullable());
                $add('specific_ages', fn () => $table->string('specific_ages', 120)->nullable());
            });
        }
        if (!Schema::hasTable('osca_service_tiers')) {
            Schema::create('osca_service_tiers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('service_id')->index();
                $table->unsignedSmallInteger('age_from');
                $table->decimal('amount', 12, 2)->default(0);
                $table->timestamps();
                $table->unique(['service_id', 'age_from']);
            });
        }
        if (Schema::hasTable('osca_service_requirements')) {
            Schema::table('osca_service_requirements', function (Blueprint $table) {
                if (!Schema::hasColumn('osca_service_requirements', 'copy_type')) {
                    $table->string('copy_type', 12)->default('photocopy')->after('is_required');
                }
                if (!Schema::hasColumn('osca_service_requirements', 'copies')) {
                    $table->unsignedTinyInteger('copies')->default(1)->after('copy_type');
                }
            });
        }

        if (Schema::hasTable('osca_services') && DB::table('service_classifications')->count() === 0) {
            $this->seed();
        }
    }

    /** What used to be written in the code, saved as ordinary rows. */
    private function seed(): void
    {
        $now = now();
        $classes = [
            ['cash', 'Cash Incentives & Benefits', 'bi-cash-coin', 'Perang natatanggap ng senior mula sa Municipal, Provincial at National (ECAP) na programa.'],
            ['financial', 'Financial Assistance', 'bi-wallet2', null],
            ['ids', 'IDs & Certificates', 'bi-person-vcard', null],
            ['health', 'Health & Medical', 'bi-heart-pulse', null],
            ['other', 'Other Services', 'bi-grid', null],
        ];
        $classId = [];
        foreach ($classes as $order => [$code, $name, $icon, $description]) {
            $classId[$code] = DB::table('service_classifications')->insertGetId([
                'name' => $name, 'code' => $code, 'icon' => $icon, 'description' => $description,
                'sort_order' => $order + 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        $sub = function (string $code, string $name, ?string $agency, ?string $description, int $order) use ($classId, $now) {
            return DB::table('service_subclasses')->insertGetId([
                'classification_id' => $classId[$code], 'name' => $name, 'agency' => $agency, 'description' => $description,
                'sort_order' => $order, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        };
        $provincial = $sub('cash', 'Provincial', 'PSWDO', 'Galing sa Provincial Government of Oriental Mindoro, para sa mga senior na 85 pataas.', 1);
        $municipal = $sub('cash', 'Municipal', 'MSWDO', 'Galing sa Munisipyo ng Bansud, para sa mga senior na 85 pataas.', 2);
        $national = $sub('cash', 'ECAP (National)', 'NCSC', 'Expanded Centenarians Act: galing sa National Commission of Senior Citizens, sa edad 80, 85, 90, 95 at 100.', 3);
        $oscaId = $sub('ids', 'OSCA ID', 'OSCA Office', null, 1);

        $service = function (int $subclassId, array $fields, array $tiers, array $requirements) use ($now) {
            $id = DB::table('osca_services')->insertGetId($fields + [
                'subclass_id' => $subclassId, 'office' => 'OSCA Office', 'status' => 'Active',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($tiers as $age => $amount) {
                DB::table('osca_service_tiers')->insert(['service_id' => $id, 'age_from' => $age, 'amount' => $amount, 'created_at' => $now, 'updated_at' => $now]);
            }
            foreach ($requirements as $order => [$label, $kind, $required, $copyType, $copies]) {
                DB::table('osca_service_requirements')->insert([
                    'service_id' => $id, 'label' => $label, 'document_kind' => $kind, 'is_required' => $required,
                    'copy_type' => $copyType, 'copies' => $copies, 'sort_order' => $order, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        };
        $alternative = "Kung walang Birth Certificate, isa sa mga ito: Baptismal, Marriage Contract, Voter's ID / Certification, PhilHealth, kahit anong dokumento o ID, o Birth Certificate ng panganay na anak";
        $service($provincial, [
            'title' => 'Provincial Age Incentive', 'service_type' => 'age_incentive', 'program_key' => 'provincial',
            'source' => 'Provincial Government of Oriental Mindoro',
            'description' => 'One-time na cash incentive sa bawat age bracket: 85-89, 90-94, 95-99, at 100.',
            'until_age' => 100, 'exact_ages' => false, 'apply_months_before' => 0, 'age_rule' => 'brackets',
        ], [85 => 2000, 90 => 3000, 95 => 10000, 100 => 50000], [
            ['OSCA ID', 'OSCA ID', true, 'photocopy', 1],
            ['Birth Certificate (PSA)', 'Birth Certificate', true, 'photocopy', 1],
            ['Barangay Residency (nakalagay ang bilang ng taon ng paninirahan sa Barangay)', 'Certificate of Residency', true, 'original', 1],
            [$alternative, 'Valid ID', false, 'photocopy', 1],
        ]);
        $service($municipal, [
            'title' => 'Municipal Age Incentive', 'service_type' => 'age_incentive', 'program_key' => 'municipal',
            'source' => 'Municipality of Bansud',
            'description' => 'One-time na cash incentive sa bawat age bracket mula 85, at taon-taon mula 101.',
            'yearly_from' => 101, 'yearly_amount' => 2000, 'exact_ages' => false, 'apply_months_before' => 0, 'age_rule' => 'brackets',
        ], [85 => 1000, 90 => 2000, 95 => 3000, 96 => 4000, 97 => 5000, 98 => 6000, 99 => 7000, 100 => 20000], [
            ['OSCA ID', 'OSCA ID', true, 'photocopy', 2],
            ['Birth Certificate (PSA)', 'Birth Certificate', true, 'photocopy', 2],
            ['Barangay Residency (nakalagay na Filipino resident at ang bilang ng taon ng paninirahan sa Barangay)', 'Certificate of Residency', true, 'original', 2],
            [$alternative, 'Valid ID', false, 'photocopy', 2],
        ]);
        $service($national, [
            'title' => 'National Cash Gift (ECAP)', 'service_type' => 'age_incentive', 'program_key' => 'national',
            'source' => 'National Commission of Senior Citizens',
            'description' => 'Cash gift sa eksaktong edad 80, 85, 90, 95 at 100. Puwedeng mag-apply hanggang 6 na buwan bago ang birthday.',
            'exact_ages' => true, 'apply_months_before' => 6, 'age_rule' => 'specific',
        ], [80 => 10000, 85 => 10000, 90 => 10000, 95 => 10000, 100 => 100000], [
            ['Accomplished ECAP application form (mula sa OSCA o NCSC website)', null, true, 'original', 1],
            ['PSA Birth Certificate o PhilSys / National ID', 'Birth Certificate', true, 'photocopy', 1],
            ['2x2 ID Picture', '2x2 ID Picture', true, 'photocopy', 1],
            ['Whole-body picture na naka-print sa A4 bond paper', 'Whole-body Picture', true, 'original', 1],
        ]);
        $service($oscaId, [
            'title' => 'ID Replacement', 'slug' => 'id_replacement', 'service_type' => 'standard',
            'description' => 'Request a replacement for a lost or damaged OSCA ID.',
        ], [], [
            ['Affidavit of Loss', null, true, 'original', 1],
            ['Barangay Certificate', null, true, 'original', 1],
            ['1x1 ID Picture', 'ID Photo', true, 'photocopy', 1],
        ]);

        // Services the Head added before: into a "General" sub-class of their old category.
        $old = DB::table('osca_services')->whereNull('subclass_id')->get(['id', 'category']);
        $general = [];
        foreach ($old as $row) {
            $code = isset($classId[$row->category ?? '']) ? $row->category : 'other';
            $general[$code] ??= $sub($code, 'General', null, null, 99);
            DB::table('osca_services')->where('id', $row->id)->update(['subclass_id' => $general[$code]]);
        }
    }

    public function down(): void
    {
        // The rows the first run added (they cannot stay without their sub-class and age columns).
        if (Schema::hasColumn('osca_services', 'program_key')) {
            $seeded = DB::table('osca_services')->whereIn('program_key', ['provincial', 'municipal', 'national'])->orWhere('slug', 'id_replacement')->pluck('id');
            DB::table('osca_service_requirements')->whereIn('service_id', $seeded)->delete();
            DB::table('osca_services')->whereIn('id', $seeded)->delete();
        }
        Schema::dropIfExists('osca_service_tiers');
        Schema::dropIfExists('service_subclasses');
        Schema::dropIfExists('service_classifications');
        if (Schema::hasTable('osca_services')) {
            Schema::table('osca_services', function (Blueprint $table) {
                foreach (['subclass_id', 'slug', 'service_type', 'program_key', 'source', 'until_age', 'yearly_from', 'yearly_amount', 'exact_ages', 'apply_months_before', 'age_rule', 'age_from', 'age_to', 'specific_ages', 'location'] as $column) {
                    if (Schema::hasColumn('osca_services', $column)) {
                        if (in_array($column, ['slug', 'program_key'], true)) {
                            $table->dropUnique('osca_services_' . $column . '_unique');
                        }
                        $table->dropColumn($column);
                    }
                }
            });
        }
        if (Schema::hasTable('osca_service_requirements')) {
            Schema::table('osca_service_requirements', function (Blueprint $table) {
                foreach (['copy_type', 'copies'] as $column) {
                    if (Schema::hasColumn('osca_service_requirements', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
