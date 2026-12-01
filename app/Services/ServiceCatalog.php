<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The OSCA services seniors can apply for: the built-in ones (config/osca_services.php) and the
 * ones the OSCA Head adds (osca_services + osca_service_requirements). Incentives are separate
 * (SeniorIncentives). Added services use the slug "service-{id}".
 */
class ServiceCatalog
{
    public const SLUG_PREFIX = 'service-';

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

    /** slug => [title, description, office, requirements (labels), source, id, status]; active ones only unless $all. */
    public static function all(bool $all = false): array
    {
        $services = self::memo('all', function () {
            $services = [];
            foreach ((array) config('osca_services', []) as $slug => $service) {
                $services[$slug] = $service + ['source' => 'built-in', 'id' => null, 'status' => 'Active'];
            }

            if (self::ready()) {
                $rows = DB::table('osca_services')->orderBy('title')->get();
                $requirements = DB::table('osca_service_requirements')
                    ->whereIn('service_id', $rows->pluck('id'))
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get()
                    ->groupBy('service_id');
                foreach ($rows as $row) {
                    $services[self::SLUG_PREFIX . $row->id] = [
                        'title' => $row->title,
                        'description' => (string) $row->description,
                        'office' => $row->office ?: 'OSCA Office',
                        'requirements' => collect($requirements->get($row->id, []))->pluck('label')->all(),
                        'requirement_rows' => collect($requirements->get($row->id, []))->values()->all(),
                        'source' => 'added',
                        'id' => (int) $row->id,
                        'status' => $row->status,
                    ];
                }
            }

            return $services;
        });

        return $all ? $services : array_filter($services, fn ($service) => ($service['status'] ?? 'Active') === 'Active');
    }

    public static function find(?string $slug): ?array
    {
        return $slug === null ? null : (self::all(true)[$slug] ?? null);
    }

    /**
     * What the Head chose for each requirement of an added service: label => [kind, required].
     * RequirementDocuments uses it before guessing from the words of the label.
     */
    public static function requirementMeta(): array
    {
        return self::memo('meta', function () {
            $meta = [];
            if (self::ready()) {
                foreach (DB::table('osca_service_requirements')->get(['label', 'document_kind', 'is_required']) as $row) {
                    $meta[trim($row->label)] = ['kind' => $row->document_kind ?: null, 'required' => (bool) $row->is_required];
                }
            }

            return $meta;
        });
    }

    public static function flush(): void
    {
        app()->forgetInstance(self::class . '.all');
        app()->forgetInstance(self::class . '.meta');
    }
}
