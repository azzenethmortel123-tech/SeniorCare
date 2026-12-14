<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use App\Services\RequirementDocuments;
use App\Services\ServiceCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The OSCA Head sets up the services, all in pop-ups on the Services page:
 * classification (e.g. Cash Incentives) > sub-class (e.g. Provincial) > service entry.
 * A service is a regular service, or a cash age incentive with its age brackets and amounts.
 * Each requirement says whether it is required, and whether a photocopy or the original is asked for.
 */
class ServiceSetupController extends Controller
{
    private function back(string $modal, string $message)
    {
        return redirect()->route('admin.head.services')->with('success', $message)->with('reopen_modal', $modal);
    }

    private function ensureReady(): void
    {
        abort_unless(ServiceCatalog::classesReady(), 409, 'Run php artisan migrate --force on the server first.');
    }

    /** Same name, ignoring capital letters and extra spaces. */
    private static function sameName(string $name): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim($name)));
    }

    // ------------------------------------------------------------ classifications

    public function storeClass(Request $request)
    {
        $this->ensureReady();
        $data = $request->validate([
            'name_choice' => ['required', 'string', 'max:120'],
            'name_other' => ['nullable', 'required_if:name_choice,__other', 'string', 'max:120'],
            'icon' => ['nullable', Rule::in(ServiceCatalog::ICONS)],
            'description' => ['nullable', 'string', 'max:500'],
        ], ['name_other.required_if' => 'Type the name of the classification.']);
        $name = trim($data['name_choice'] === '__other' ? (string) $data['name_other'] : $data['name_choice']);
        $this->assertNewClassName($name);

        $id = DB::table('service_classifications')->insertGetId([
            'name' => $name,
            'icon' => $data['icon'] ?? (ServiceCatalog::SUGGESTED_CLASSIFICATIONS[$name] ?? 'bi-grid'),
            'description' => $data['description'] ?? null,
            'sort_order' => (int) DB::table('service_classifications')->max('sort_order') + 1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        ServiceCatalog::flush();
        app(AuditLogService::class)->log('service_class_created', 'service_classification', $id, $name, 'Added a service classification.');

        return $this->back('classModal-' . $id, "Classification \"{$name}\" added. Add its sub-classes next.");
    }

    private function assertNewClassName(string $name, ?int $ignoreId = null): void
    {
        $exists = DB::table('service_classifications')
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->get(['name'])
            ->contains(fn ($row) => self::sameName($row->name) === self::sameName($name));
        if ($name === '' || $exists) {
            throw ValidationException::withMessages(['class_name' => $name === ''
                ? 'Type the name of the classification.'
                : "\"{$name}\" already exists as a classification. Open it to add sub-classes or services."]);
        }
    }

    public function updateClass(Request $request, int $id)
    {
        $this->ensureReady();
        $class = DB::table('service_classifications')->where('id', $id)->first();
        abort_if(!$class, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'icon' => ['nullable', Rule::in(ServiceCatalog::ICONS)],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $this->assertNewClassName(trim($data['name']), $id);
        DB::table('service_classifications')->where('id', $id)->update([
            'name' => trim($data['name']),
            'icon' => $data['icon'] ?? $class->icon,
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'updated_at' => now(),
        ]);
        ServiceCatalog::flush();

        return $this->back('classModal-' . $id, 'Classification saved.');
    }

    public function destroyClass(int $id)
    {
        $this->ensureReady();
        $class = DB::table('service_classifications')->where('id', $id)->first();
        abort_if(!$class, 404);
        if (DB::table('service_subclasses')->where('classification_id', $id)->exists()) {
            return $this->back('classModal-' . $id, 'Remove or move its sub-classes first. You can also hide the classification instead.');
        }
        DB::table('service_classifications')->where('id', $id)->delete();
        ServiceCatalog::flush();
        app(AuditLogService::class)->log('service_class_deleted', 'service_classification', $id, $class->name, 'Removed an empty classification.');

        return redirect()->route('admin.head.services')->with('success', "Classification \"{$class->name}\" removed.");
    }

    // ------------------------------------------------------------ sub-classes

    public function storeSubclass(Request $request, int $classId)
    {
        $this->ensureReady();
        abort_unless(DB::table('service_classifications')->where('id', $classId)->exists(), 404);
        $data = $this->validateSubclass($request, $classId);
        $id = DB::table('service_subclasses')->insertGetId($data + [
            'classification_id' => $classId,
            'sort_order' => (int) DB::table('service_subclasses')->where('classification_id', $classId)->max('sort_order') + 1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        ServiceCatalog::flush();

        return $this->back('subclassModal-' . $id, "Sub-class \"{$data['name']}\" added. Add its services here.");
    }

    public function updateSubclass(Request $request, int $id)
    {
        $this->ensureReady();
        $sub = DB::table('service_subclasses')->where('id', $id)->first();
        abort_if(!$sub, 404);
        $data = $this->validateSubclass($request, (int) $sub->classification_id, $id);
        DB::table('service_subclasses')->where('id', $id)->update($data + ['is_active' => $request->boolean('is_active'), 'updated_at' => now()]);
        ServiceCatalog::flush();

        return $this->back('subclassModal-' . $id, 'Sub-class saved.');
    }

    public function destroySubclass(int $id)
    {
        $this->ensureReady();
        $sub = DB::table('service_subclasses')->where('id', $id)->first();
        abort_if(!$sub, 404);
        if (DB::table('osca_services')->where('subclass_id', $id)->exists()) {
            return $this->back('subclassModal-' . $id, 'This sub-class still has services. Remove them, or hide the sub-class instead.');
        }
        DB::table('service_subclasses')->where('id', $id)->delete();
        ServiceCatalog::flush();

        return $this->back('classModal-' . $sub->classification_id, "Sub-class \"{$sub->name}\" removed.");
    }

    private function validateSubclass(Request $request, int $classId, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'agency' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        $name = trim($data['name']);
        $exists = DB::table('service_subclasses')->where('classification_id', $classId)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->get(['name'])
            ->contains(fn ($row) => self::sameName($row->name) === self::sameName($name));
        if ($exists) {
            throw ValidationException::withMessages(['name' => "\"{$name}\" already exists in this classification."]);
        }

        return ['name' => $name, 'agency' => trim((string) ($data['agency'] ?? '')) ?: null, 'description' => $data['description'] ?? null];
    }

    // ------------------------------------------------------------ services

    public function storeService(Request $request)
    {
        abort_unless(ServiceCatalog::ready(), 409, 'Run the services SQL first.');
        $data = $this->validateService($request);
        $formPath = $this->storeForm($request);
        $id = DB::transaction(function () use ($data, $request, $formPath) {
            $id = DB::table('osca_services')->insertGetId($this->serviceRow($data, $request, $formPath) + [
                'status' => 'Active',
                'created_by' => session('admin_id'),
                'created_at' => now(),
            ]);
            $this->saveDetails($id, $data);

            return $id;
        });
        ServiceCatalog::flush();
        \App\Services\ApplicationDeadlines::refreshOpen();
        app(AuditLogService::class)->log('service_created', 'osca_service', $id, trim($data['title']), 'Added a service with ' . count($data['requirements'] ?? []) . ' requirement(s).');

        return $this->back(!empty($data['subclass_id']) ? 'subclassModal-' . $data['subclass_id'] : '', 'Service added. Seniors can now see it on their Services page.');
    }

    public function updateService(Request $request, int $id)
    {
        abort_unless(ServiceCatalog::ready(), 409);
        $service = DB::table('osca_services')->where('id', $id)->first();
        abort_if(!$service, 404);
        $data = $this->validateService($request, $service);
        $formPath = $this->storeForm($request);
        DB::transaction(function () use ($id, $data, $request, $formPath) {
            DB::table('osca_services')->where('id', $id)->update($this->serviceRow($data, $request, $formPath));
            DB::table('osca_service_requirements')->where('service_id', $id)->delete();
            if (Schema::hasTable('osca_service_tiers')) {
                DB::table('osca_service_tiers')->where('service_id', $id)->delete();
            }
            $this->saveDetails($id, $data);
        });
        ServiceCatalog::flush();
        // Open applications follow the new processing time.
        \App\Services\ApplicationDeadlines::refreshOpen();
        app(AuditLogService::class)->log('service_updated', 'osca_service', $id, trim($data['title']), 'Updated the service.');

        return $this->back(!empty($data['subclass_id']) ? 'subclassModal-' . $data['subclass_id'] : '', 'Service saved.');
    }

    public function destroyService(int $id)
    {
        $service = DB::table('osca_services')->where('id', $id)->first();
        abort_if(!$service, 404);
        $slugs = [ServiceCatalog::slugFor($service)];
        $used = DB::table('service_applications')->where(function ($q) use ($slugs, $service) {
            $q->whereIn('service_slug', $slugs);
            if (!empty($service->program_key)) {
                $q->orWhere('service_slug', 'like', $service->program_key . '_incentive_%');
            }
        })->exists();
        $modal = !empty($service->subclass_id) ? 'subclassModal-' . $service->subclass_id : '';
        if ($used) {
            return $this->back($modal, 'Seniors already applied for this service, so it cannot be removed. Close it instead.');
        }
        DB::transaction(function () use ($id) {
            DB::table('osca_service_requirements')->where('service_id', $id)->delete();
            if (Schema::hasTable('osca_service_tiers')) {
                DB::table('osca_service_tiers')->where('service_id', $id)->delete();
            }
            DB::table('osca_services')->where('id', $id)->delete();
        });
        ServiceCatalog::flush();
        app(AuditLogService::class)->log('service_deleted', 'osca_service', $id, $service->title, 'Removed a service.');

        return $this->back($modal, "Service \"{$service->title}\" removed.");
    }

    private function validateService(Request $request, ?object $existing = null): array
    {
        $classes = ServiceCatalog::classesReady();
        $isIncentive = $request->input('service_type') === ServiceCatalog::TYPE_AGE_INCENTIVE;
        $data = $request->validate([
            'subclass_id' => $classes ? ['required', 'integer', 'exists:service_subclasses,id'] : ['nullable'],
            'service_type' => ['nullable', Rule::in([ServiceCatalog::TYPE_STANDARD, ServiceCatalog::TYPE_AGE_INCENTIVE])],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'office' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'claim_frequency' => ['nullable', Rule::in(array_keys(ServiceCatalog::FREQUENCIES))],
            // How long the office should take, e.g. 3 days or 8 hours (blank = no deadline).
            'processing_amount' => ['nullable', 'integer', 'min:1', 'max:999'],
            'processing_unit' => ['nullable', Rule::in(['hours', 'days'])],
            'form' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
            'requirements' => ['required', 'array', 'min:1', 'max:20'],
            'requirements.*.choice' => ['nullable', 'string', 'max:255'],
            'requirements.*.label' => ['nullable', 'string', 'max:255'],
            'requirements.*.required' => ['nullable', 'in:0,1'],
            'requirements.*.copy_type' => ['nullable', Rule::in(['photocopy', 'original'])],
            'requirements.*.copies' => ['nullable', 'integer', 'min:1', 'max:10'],
            'requirements.*.accepted_ids' => ['nullable', 'array'],
            'requirements.*.ids_sent' => ['nullable', 'in:1'],
            'requirements.*.accepted_ids.*' => ['string', Rule::in(RequirementDocuments::idTypes())],
            // Cash age incentive: brackets and amounts.
            'tiers' => ['nullable', 'array', 'max:30'],
            'tiers.*.age_from' => ['nullable', 'integer', 'min:50', 'max:130'],
            'tiers.*.age_to' => ['nullable', 'integer', 'min:50', 'max:130'],
            'tiers.*.amount' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'until_age' => ['nullable', 'integer', 'min:50', 'max:130'],
            'yearly_from' => ['nullable', 'integer', 'min:50', 'max:130'],
            'yearly_amount' => ['nullable', 'required_with:yearly_from', 'numeric', 'min:0', 'max:10000000'],
            'apply_months_before' => ['nullable', 'integer', 'min:0', 'max:12'],
            // Who can apply by age.
            'age_rule' => ['nullable', Rule::in($isIncentive ? ['all', 'specific', 'range', 'brackets'] : ['all', 'specific', 'range'])],
            'flat_amount' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ], [
            'subclass_id.required' => 'Open a sub-class first, then add the service there.',
            'requirements.required' => 'Add at least one requirement.',
            'tiers.required' => 'Add at least one age bracket and its amount.',
            'form.mimes' => 'The form must be a PDF, Word file or picture.',
            'form.max' => 'The form can be up to 10 MB.',
        ]);

        // Requirement name: the chosen one, or the typed one for "Others".
        $requirements = [];
        $seen = [];
        foreach (array_values($data['requirements']) as $index => $row) {
            $choice = trim((string) ($row['choice'] ?? ''));
            $label = trim($choice === '__other' || $choice === '' ? (string) ($row['label'] ?? '') : $choice);
            if ($label === '') {
                throw ValidationException::withMessages(["requirements.{$index}.label" => 'Choose each requirement, or type it under "Others". Remove empty rows.']);
            }
            if (isset($seen[self::sameName($label)])) {
                continue;
            }
            $seen[self::sameName($label)] = true;
            // "Any valid ID": the IDs the office accepts for this service (all of them when every box is checked).
            $accepted = null;
            if ($label === RequirementDocuments::ANY_VALID_ID) {
                // The form marks that the list was shown; an older form without it means every ID.
                $sent = !empty($row['ids_sent']) ? (array) ($row['accepted_ids'] ?? []) : (array) ($row['accepted_ids'] ?? RequirementDocuments::idTypes());
                $checked = array_values(array_intersect(RequirementDocuments::idTypes(), $sent));
                if (!$checked) {
                    throw ValidationException::withMessages(["requirements.{$index}.accepted_ids" => 'Check at least one ID the office accepts for "Any valid ID".']);
                }
                $accepted = count($checked) < count(RequirementDocuments::idTypes()) ? $checked : null;
            }
            $requirements[] = [
                'label' => $label,
                'required' => ($row['required'] ?? '1') === '1',
                'copy_type' => $row['copy_type'] ?? 'photocopy',
                'copies' => (int) ($row['copies'] ?? 1) ?: 1,
                'accepted_ids' => $accepted,
            ];
        }
        $data['requirements'] = $requirements;

        $data['service_type'] = $isIncentive ? ServiceCatalog::TYPE_AGE_INCENTIVE : ServiceCatalog::TYPE_STANDARD;
        // The age rule replaces the raw rows that were posted.
        $data = $this->ageRule($request, $isIncentive) + $data;
        if ($isIncentive) {
            $data['program_key'] = $existing->program_key ?? $this->newProgramKey($data['title']);
        }

        return $data;
    }

    /**
     * Who can apply by age, and (for a cash incentive) how much:
     *  all      - any senior; an incentive gives one amount, once.
     *  specific - only at the listed ages (e.g. 80, 85); an incentive has an amount per age.
     *  range    - an age group (e.g. 70-79); an incentive gives one amount, once in that group.
     *  brackets - incentives only: an amount per bracket (85-89, 90-94 ...), optionally every year from an age.
     */
    private function ageRule(Request $request, bool $isIncentive): array
    {
        $rule = $request->input('age_rule') ?: 'all';
        if (!$isIncentive && $rule === 'brackets') {
            $rule = 'range';
        }
        // One row per age (specific), age group (range: from-to) or bracket (first age); cash rows have an amount.
        $rows = collect((array) $request->input('tiers', []))
            ->filter(fn ($tier) => isset($tier['age_from']) && $tier['age_from'] !== '' && $tier['age_from'] !== null)
            ->map(fn ($tier) => [
                'age_from' => (int) $tier['age_from'],
                'age_to' => $rule === 'range' && ($tier['age_to'] ?? '') !== '' ? (int) $tier['age_to'] : null,
                'amount' => $isIncentive ? (float) ($tier['amount'] ?? 0) : 0.0,
            ])
            ->sortBy('age_from')->unique('age_from')->values();
        $fail = fn (string $field, string $message) => throw ValidationException::withMessages([$field => $message]);

        if ($rule === 'all') {
            $flat = (float) $request->input('flat_amount', 0);
            if ($isIncentive && $flat <= 0) {
                $fail('flat_amount', 'Enter the amount of the incentive.');
            }
            $rows = collect($isIncentive ? [['age_from' => 60, 'age_to' => null, 'amount' => $flat]] : []);
        } elseif ($rows->isEmpty()) {
            $fail('tiers', match ($rule) {
                'specific' => 'Add at least one age.',
                'range' => 'Add at least one age group (from age and to age).',
                default => 'Add at least one age bracket and its amount.',
            });
        }
        if ($rule === 'range') {
            $previousEnd = null;
            foreach ($rows as $row) {
                if ($row['age_to'] === null || $row['age_to'] < $row['age_from']) {
                    $fail('tiers', "Enter the last age of the group that starts at {$row['age_from']}.");
                }
                if ($previousEnd !== null && $row['age_from'] <= $previousEnd) {
                    $fail('tiers', "The age groups overlap at {$row['age_from']}. Each age can be in one group only.");
                }
                $previousEnd = $row['age_to'];
            }
        }
        if ($isIncentive && $rule !== 'all' && $rows->contains(fn ($row) => $row['amount'] <= 0)) {
            $fail('tiers', 'Enter the amount for each row.');
        }

        return [
            'age_rule' => $rule,
            'tiers' => $rows->all(),
            'age_from' => $rule === 'range' ? $rows->min('age_from') : null,
            'age_to' => $rule === 'range' ? $rows->max('age_to') : null,
            'specific_ages' => $rule === 'specific' ? $rows->pluck('age_from')->implode(', ') : null,
            'exact_ages' => $isIncentive && $rule === 'specific',
            'until_age' => match ($rule) {
                'range' => $rows->max('age_to'),
                'brackets' => $request->filled('until_age') ? (int) $request->input('until_age') : null,
                default => null,
            },
            'yearly_from' => $isIncentive && $rule === 'brackets' && $request->filled('yearly_from') ? (int) $request->input('yearly_from') : null,
        ];
    }

    /** A key for the slugs of a new incentive ("{key}_incentive_{age}"); never reused. */
    private function newProgramKey(string $title): string
    {
        $base = Str::limit(Str::slug($title, '_'), 40, '') ?: 'incentive';
        $key = $base;
        for ($n = 2; DB::table('osca_services')->where('program_key', $key)->exists(); $n++) {
            $key = $base . '_' . $n;
        }

        return $key;
    }

    private function storeForm(Request $request): ?string
    {
        return Schema::hasColumn('osca_services', 'form_path') && $request->hasFile('form')
            ? $request->file('form')->store(ServiceFormController::FOLDER, ServiceFormController::DISK)
            : null;
    }

    private function serviceRow(array $data, Request $request, ?string $formPath): array
    {
        $row = [
            'title' => trim($data['title']),
            'description' => $data['description'] ?? null,
            'office' => trim((string) ($data['office'] ?? '')) ?: 'OSCA Office',
            'updated_at' => now(),
        ];
        $has = fn (string $column) => Schema::hasColumn('osca_services', $column);
        if ($has('subclass_id')) {
            $row['subclass_id'] = $data['subclass_id'] ?? null;
            $row['service_type'] = $data['service_type'];
            $row['source'] = trim((string) ($data['source'] ?? '')) ?: null;
            if ($has('location')) {
                $row['location'] = trim((string) ($data['location'] ?? '')) ?: null;
            }
            $incentive = $data['service_type'] === ServiceCatalog::TYPE_AGE_INCENTIVE;
            if ($incentive) {
                $row['program_key'] = $data['program_key'];
            }
            $row['until_age'] = $incentive ? ($data['until_age'] ?? null) : null;
            $row['yearly_from'] = $incentive ? ($data['yearly_from'] ?? null) : null;
            $row['yearly_amount'] = $incentive && !empty($data['yearly_from']) ? ($data['yearly_amount'] ?? 0) : null;
            $row['exact_ages'] = $incentive && $data['exact_ages'];
            $row['apply_months_before'] = $incentive ? (int) ($data['apply_months_before'] ?? 0) : 0;
            if ($has('claim_frequency')) {
                // A cash incentive is always once per age group / bracket; the limit is for regular services.
                $row['claim_frequency'] = $incentive ? 'once' : ($data['claim_frequency'] ?? 'unlimited');
            }
            if ($has('age_rule')) {
                $row['age_rule'] = $data['age_rule'];
                $row['age_from'] = $data['age_from'];
                $row['age_to'] = $data['age_to'];
                $row['specific_ages'] = $data['specific_ages'];
            }
        }
        if ($has('processing_hours')) {
            $amount = (int) ($data['processing_amount'] ?? 0);
            $row['processing_hours'] = $amount > 0 ? $amount * (($data['processing_unit'] ?? 'days') === 'hours' ? 1 : 24) : null;
        }
        if ($formPath && $has('form_path')) {
            $row['form_path'] = $formPath;
            $row['form_name'] = mb_substr($request->file('form')->getClientOriginalName(), 0, 150);
        }

        return $row;
    }

    private function saveDetails(int $serviceId, array $data): void
    {
        $hasCopy = Schema::hasColumn('osca_service_requirements', 'copy_type');
        $hasAccepted = Schema::hasColumn('osca_service_requirements', 'accepted_ids');
        foreach ($data['requirements'] as $order => $requirement) {
            DB::table('osca_service_requirements')->insert([
                'service_id' => $serviceId,
                'label' => $requirement['label'],
                'document_kind' => RequirementDocuments::kindForOption($requirement['label']),
                'is_required' => $requirement['required'],
                'sort_order' => $order,
                'created_at' => now(),
                'updated_at' => now(),
            ] + ($hasCopy ? ['copy_type' => $requirement['copy_type'], 'copies' => $requirement['copies']] : [])
              + ($hasAccepted ? ['accepted_ids' => $requirement['accepted_ids'] ? json_encode($requirement['accepted_ids']) : null] : []));
        }
        if (Schema::hasTable('osca_service_tiers')) {
            $hasTo = Schema::hasColumn('osca_service_tiers', 'age_to');
            foreach ($data['tiers'] as $tier) {
                DB::table('osca_service_tiers')->insert([
                    'service_id' => $serviceId, 'age_from' => $tier['age_from'], 'amount' => $tier['amount'],
                    'created_at' => now(), 'updated_at' => now(),
                ] + ($hasTo ? ['age_to' => $tier['age_to']] : []));
            }
        }
    }
}
