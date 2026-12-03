<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The OSCA services seniors can apply for, all from the database, in three levels:
 * classification (service_classifications) > sub-class (service_subclasses) > service (osca_services).
 * Nothing is written in the code. Age incentives are osca_services too (service_type "age_incentive");
 * SeniorIncentives handles their brackets and claims, so all() lists only the other services.
 * A service's slug is its "slug" column when set (kept for older applications), else "service-{id}".
 */
class ServiceCatalog
{
    public const SLUG_PREFIX = 'service-';

    public const TYPE_STANDARD = 'standard';
    public const TYPE_AGE_INCENTIVE = 'age_incentive';

    /** Names offered when the OSCA Head adds a classification (any other name can be typed). */
    public const SUGGESTED_CLASSIFICATIONS = [
        'Cash Incentives & Benefits' => 'bi-cash-coin',
        'Financial Assistance' => 'bi-wallet2',
        'IDs & Certificates' => 'bi-person-vcard',
        'Health & Medical' => 'bi-heart-pulse',
        'Burial Assistance' => 'bi-flower1',
        'Livelihood & Training' => 'bi-tools',
        'Social Pension' => 'bi-bank',
        'Other Services' => 'bi-grid',
    ];

    /** Icons the Head can pick for a classification. */
    public const ICONS = [
        'bi-cash-coin', 'bi-wallet2', 'bi-person-vcard', 'bi-heart-pulse', 'bi-flower1', 'bi-tools',
        'bi-bank', 'bi-gift', 'bi-house-heart', 'bi-capsule', 'bi-people', 'bi-grid',
    ];

    /** Requirement added when a service has a downloadable form; "kung" makes it optional. */
    public const FORM_REQUIREMENT = 'Nasagutang form ng serbisyo, kung na-download mo ito';

    /** Cached per request in the container, so a new request (or test) reads fresh rows. */
    private static function memo(string $key, callable $build): array
    {
        $id = self::class . '.' . $key;
        if (!app()->bound($id)) {
            app()->instance($id, $build());
        }

        return app($id);
    }

    public static function ready(): bool
    {
        return Schema::hasTable('osca_services') && Schema::hasTable('osca_service_requirements');
    }

    /** True once the classification tables exist (run infinityfree_service_classes.sql on the host). */
    public static function classesReady(): bool
    {
        return self::ready() && Schema::hasTable('service_classifications') && Schema::hasTable('service_subclasses')
            && Schema::hasColumn('osca_services', 'subclass_id');
    }

    public static function slugFor(object $row): string
    {
        return filled($row->slug ?? null) ? $row->slug : self::SLUG_PREFIX . $row->id;
    }

    /**
     * Classifications with their sub-classes, in order: id => [id, name, icon, description, active, subclasses].
     * Hidden ones are left out unless $all.
     */
    public static function classifications(bool $all = false): array
    {
        $tree = self::memo('tree', function () {
            if (!self::classesReady()) {
                return [];
            }
            $subclasses = DB::table('service_subclasses')->orderBy('sort_order')->orderBy('name')->get()->groupBy('classification_id');
            $tree = [];
            foreach (DB::table('service_classifications')->orderBy('sort_order')->orderBy('name')->get() as $class) {
                $tree[$class->id] = [
                    'id' => (int) $class->id,
                    'name' => $class->name,
                    'icon' => $class->icon ?: 'bi-grid',
                    'description' => $class->description,
                    'active' => (bool) $class->is_active,
                    'subclasses' => collect($subclasses->get($class->id, []))->mapWithKeys(fn ($sub) => [(int) $sub->id => [
                        'id' => (int) $sub->id,
                        'name' => $sub->name,
                        'agency' => $sub->agency,
                        'description' => $sub->description,
                        'active' => (bool) $sub->is_active,
                    ]])->all(),
                ];
            }

            return $tree;
        });
        if ($all) {
            return $tree;
        }

        return collect($tree)->filter(fn ($class) => $class['active'])
            ->map(fn ($class) => ['subclasses' => array_filter($class['subclasses'], fn ($sub) => $sub['active'])] + $class)
            ->all();
    }

    /** [classification, sub-class] of a sub-class id, or [null, null]. */
    public static function locate(?int $subclassId): array
    {
        foreach (self::classifications(true) as $class) {
            if ($subclassId && isset($class['subclasses'][$subclassId])) {
                return [$class, $class['subclasses'][$subclassId]];
            }
        }

        return [null, null];
    }

    /**
     * slug => service, for every service except the age incentives: title, description, office,
     * classification_id/classification, subclass_id/subclass, form_name, requirements (labels),
     * requirement_rows, id, status. Only the ones seniors can see unless $all.
     */
    public static function all(bool $all = false): array
    {
        $services = self::memo('all', function () {
            if (!self::ready()) {
                return [];
            }
            $hasType = Schema::hasColumn('osca_services', 'service_type');
            $rows = DB::table('osca_services')
                ->when($hasType, fn ($q) => $q->where(fn ($w) => $w->whereNull('service_type')->orWhere('service_type', '!=', self::TYPE_AGE_INCENTIVE)))
                ->orderBy('title')
                ->get();
            $requirements = DB::table('osca_service_requirements')
                ->whereIn('service_id', $rows->pluck('id'))
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->groupBy('service_id');
            $services = [];
            foreach ($rows as $row) {
                $reqRows = collect($requirements->get($row->id, []))->values();
                $labels = $reqRows->pluck('label')->all();
                $form = filled($row->form_path ?? null);
                // A downloadable form adds an optional requirement: upload it filled out.
                if ($form && !in_array(self::FORM_REQUIREMENT, $labels, true)) {
                    $labels[] = self::FORM_REQUIREMENT;
                }
                [$class, $sub] = self::locate(isset($row->subclass_id) ? (int) $row->subclass_id : null);
                $services[self::slugFor($row)] = [
                    'title' => $row->title,
                    'description' => (string) $row->description,
                    'office' => $row->office ?: 'OSCA Office',
                    'location' => $row->location ?? null,
                    'classification_id' => $class['id'] ?? null,
                    'classification' => $class['name'] ?? null,
                    'subclass_id' => $sub['id'] ?? null,
                    'subclass' => $sub['name'] ?? null,
                    'form_name' => $form ? ($row->form_name ?: basename($row->form_path)) : null,
                    'age_rule' => $row->age_rule ?? 'all',
                    'age_from' => $row->age_from ?? null,
                    'age_to' => $row->age_to ?? null,
                    'specific_ages' => $row->specific_ages ?? null,
                    'age_label' => self::ageLabel($row),
                    'requirements' => $labels,
                    'requirement_rows' => $reqRows->all(),
                    'source' => 'added',
                    'id' => (int) $row->id,
                    'status' => $row->status,
                    // Seniors see it only while its classification and sub-class are shown too.
                    'visible' => $row->status === 'Active' && (!$class || ($class['active'] && $sub['active'])),
                ];
            }

            return $services;
        });

        return $all ? $services : array_filter($services, fn ($service) => $service['visible']);
    }

    public static function find(?string $slug): ?array
    {
        return $slug === null ? null : (self::all(true)[$slug] ?? null);
    }

    /**
     * What the Head chose for each requirement: label => [kind, required, copy_type, copies].
     * RequirementDocuments uses it before guessing from the words of the label.
     */
    public static function requirementMeta(): array
    {
        return self::memo('meta', function () {
            $meta = [];
            if (self::ready()) {
                $hasCopy = Schema::hasColumn('osca_service_requirements', 'copy_type');
                foreach (DB::table('osca_service_requirements')->get() as $row) {
                    $meta[trim($row->label)] = [
                        'kind' => $row->document_kind ?: null,
                        'required' => (bool) $row->is_required,
                        'copy_type' => $hasCopy ? ($row->copy_type ?: 'photocopy') : null,
                        'copies' => $hasCopy ? max(1, (int) $row->copies) : 1,
                    ];
                }
            }

            return $meta;
        });
    }

    /** Who can apply by age, in words: "All ages", "80, 85", "70-79". */
    public static function ageLabel($row): string
    {
        $row = (object) $row;

        return match ($row->age_rule ?? 'all') {
            'specific' => (string) ($row->specific_ages ?? ''),
            'range' => ($row->age_from ?? '?') . '-' . ($row->age_to ?? '?'),
            'brackets' => 'By age bracket',
            default => 'All ages',
        };
    }

    /** "photocopy, 2 kopya" / "original" for a requirement row, or null. */
    public static function copyNote($row): ?string
    {
        $row = (object) $row;
        if (empty($row->copy_type)) {
            return null;
        }
        $copies = max(1, (int) ($row->copies ?? 1));

        return $row->copy_type === 'original'
            ? 'original' . ($copies > 1 ? ", {$copies} kopya" : '')
            : 'photocopy' . ($copies > 1 ? ", {$copies} kopya" : '');
    }

    /** Requirements whose original paper has to be brought to the office. */
    public static function originalsOf(array $requirementRows): array
    {
        return collect($requirementRows)->map(fn ($row) => (object) $row)
            ->filter(fn ($row) => ($row->copy_type ?? null) === 'original')
            ->pluck('label')->values()->all();
    }

    public static function flush(): void
    {
        foreach (['all', 'meta', 'tree'] as $key) {
            app()->forgetInstance(self::class . '.' . $key);
        }
        SeniorIncentives::flush();
    }
}
