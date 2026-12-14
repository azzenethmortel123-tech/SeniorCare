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
        'Financial Incentives' => 'bi-cash-coin',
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

    /** True once the classification tables exist (created by the migrations). */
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
            // Ages and age groups of each service (amount 0 for regular services).
            $tiers = Schema::hasTable('osca_service_tiers')
                ? DB::table('osca_service_tiers')->whereIn('service_id', $rows->pluck('id'))->orderBy('age_from')->get()->groupBy('service_id')
                : collect();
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
                    'processing_hours' => isset($row->processing_hours) ? (int) $row->processing_hours : null,
                    'classification_id' => $class['id'] ?? null,
                    'classification' => $class['name'] ?? null,
                    'subclass_id' => $sub['id'] ?? null,
                    'subclass' => $sub['name'] ?? null,
                    'form_name' => $form ? ($row->form_name ?: basename($row->form_path)) : null,
                    'age_rule' => $row->age_rule ?? 'all',
                    'age_from' => $row->age_from ?? null,
                    'age_to' => $row->age_to ?? null,
                    'specific_ages' => $row->specific_ages ?? null,
                    'age_groups' => collect($tiers->get($row->id, []))->filter(fn ($tier) => isset($tier->age_to) && $tier->age_to !== null)
                        ->map(fn ($tier) => [(int) $tier->age_from, (int) $tier->age_to])->values()->all(),
                    'age_label' => self::ageLabel((object) ((array) $row + ['groups' => collect($tiers->get($row->id, []))->filter(fn ($tier) => isset($tier->age_to) && $tier->age_to !== null)
                        ->map(fn ($tier) => $tier->age_from . '-' . $tier->age_to)->all()])),
                    'claim_frequency' => $row->claim_frequency ?? 'unlimited',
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
     * What the Head chose for each requirement label, across all services: label => [kind, required, copy_type, copies].
     * Only a fallback for code that has no service at hand: a service's own settings are its
     * requirement_rows (RequirementDocuments::metaFromRows). Accepted IDs are never shared.
     */
    public static function requirementMeta(): array
    {
        return self::memo('meta', fn () => self::ready()
            ? \App\Services\RequirementDocuments::metaFromRows(DB::table('osca_service_requirements')->orderBy('id')->get(), false)
            : []);
    }

    /** Who can apply by age, in words: "All ages", "80, 85", "70-79". */
    public static function ageLabel($row): string
    {
        $row = (object) $row;

        return match ($row->age_rule ?? 'all') {
            'specific' => (string) ($row->specific_ages ?? ''),
            'range' => !empty($row->groups) ? implode(', ', $row->groups) : ($row->age_from ?? '?') . '-' . ($row->age_to ?? '?'),
            'brackets' => 'By age bracket',
            default => 'All ages',
        };
    }

    /** How often a senior can avail a service. */
    public const FREQUENCIES = [
        'unlimited' => 'No limit',
        'once' => 'Once only',
        'monthly' => 'Once a month',
        'quarterly' => 'Once a quarter',
        'yearly' => 'Once a year',
    ];

    /** In Tagalog, for the senior. */
    public const FREQUENCY_TL = [
        'unlimited' => 'Walang limit',
        'once' => 'Isang beses lang',
        'monthly' => 'Isang beses kada buwan',
        'quarterly' => 'Isang beses kada quarter (3 buwan)',
        'yearly' => 'Isang beses kada taon',
    ];

    /**
     * A senior's record for one service: how many times it was availed (applications not rejected),
     * how many were completed, the last one, and whether they can apply again now.
     *
     * @return array{times: int, completed: int, last: ?string, allowed: bool, next: ?\Carbon\Carbon, reason: ?string}
     */
    public static function availability(string $slug, ?string $frequency, int $seniorId): array
    {
        $rows = DB::table('service_applications')->where('senior_id', $seniorId)->where('service_slug', $slug)
            ->where(fn ($q) => $q->whereNull('step_status')->orWhere('step_status', '!=', 'Rejected'))
            ->orderByDesc('id')->get(['step_status', 'status', 'applied_at', 'created_at']);
        $date = fn ($row) => \Carbon\Carbon::parse($row->applied_at ?? $row->created_at ?? now());
        $last = $rows->first();
        $result = [
            'times' => $rows->count(),
            'completed' => $rows->filter(fn ($row) => in_array($row->step_status, ['Claimed', 'Ready for Pickup', 'Completed'], true) || $row->status === 'Completed')->count(),
            'last' => $last ? $date($last)->format('M d, Y') : null,
            'allowed' => true,
            'next' => null,
            'reason' => null,
        ];
        if (!$last) {
            return $result;
        }
        $periodStart = match ($frequency) {
            'monthly' => now()->startOfMonth(),
            'quarterly' => now()->startOfQuarter(),
            'yearly' => now()->startOfYear(),
            default => null,
        };
        if ($frequency === 'once') {
            [$result['allowed'], $result['reason']] = [false, 'Isang beses lang ito puwedeng i-avail, at na-avail mo na.'];
        } elseif ($periodStart && $date($last)->gte($periodStart)) {
            $result['allowed'] = false;
            $result['next'] = match ($frequency) {
                'monthly' => $periodStart->copy()->addMonth(),
                'quarterly' => $periodStart->copy()->addQuarter(),
                default => $periodStart->copy()->addYear(),
            };
            $result['reason'] = 'Na-avail mo na ito ngayong ' . ['monthly' => 'buwan', 'quarterly' => 'quarter', 'yearly' => 'taon'][$frequency]
                . '. Puwede ulit simula ' . $result['next']->format('M d, Y') . '.';
        }

        return $result;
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

    /**
     * Sections (classifications) for the applications list: id => [id, name, icon, slugs, prefixes, incentives].
     * slugs are the regular services in it; prefixes are the age incentive programs in it (their
     * application slugs start with the prefix). incentives is true when it holds an age incentive.
     */
    public static function sections(): array
    {
        $sections = [];
        foreach (self::classifications(true) as $class) {
            $sections[$class['id']] = ['id' => $class['id'], 'name' => $class['name'], 'icon' => $class['icon'],
                'slugs' => [], 'prefixes' => [], 'incentives' => false];
        }
        foreach (self::all(true) as $slug => $service) {
            if (isset($sections[$service['classification_id'] ?? null])) {
                $sections[$service['classification_id']]['slugs'][] = $slug;
            }
        }
        foreach (SeniorIncentives::programs() as $program) {
            [$class] = self::locate(isset($program['subclass_id']) ? (int) $program['subclass_id'] : null);
            if ($class && isset($sections[$class['id']])) {
                $sections[$class['id']]['prefixes'][] = $program['prefix'];
                $sections[$class['id']]['incentives'] = true;
            }
        }

        return $sections;
    }

    /** The section an application's service belongs to: [id, name] or null. */
    public static function sectionOf(?string $slug, ?array $sections = null): ?array
    {
        foreach ($sections ?? self::sections() as $section) {
            if (in_array($slug, $section['slugs'], true)) {
                return $section;
            }
            foreach ($section['prefixes'] as $prefix) {
                if (str_starts_with((string) $slug, $prefix)) {
                    return $section;
                }
            }
        }

        return null;
    }

    /** Keeps only applications of one section. Matches nothing for an unknown or empty section. */
    public static function applySection($query, int $sectionId, string $column = 'service_applications.service_slug')
    {
        $section = self::sections()[$sectionId] ?? null;

        return $query->where(function ($q) use ($section, $column) {
            if (!$section || ($section['slugs'] === [] && $section['prefixes'] === [])) {
                $q->whereRaw('1 = 0');

                return;
            }
            if ($section['slugs'] !== []) {
                $q->orWhereIn($column, $section['slugs']);
            }
            foreach ($section['prefixes'] as $prefix) {
                $q->orWhere($column, 'like', $prefix . '%');
            }
        });
    }

    public static function flush(): void
    {
        foreach (['all', 'meta', 'tree'] as $key) {
            app()->forgetInstance(self::class . '.' . $key);
        }
        SeniorIncentives::flush();
    }
}
