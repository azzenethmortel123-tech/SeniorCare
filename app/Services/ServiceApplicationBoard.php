<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The one Service Applications layout used by the OSCA Head, the Federation President and the
 * Barangay: a list of every service by category with Processing / Claimed / Rejected counts,
 * then "View" opens the applicants of that service (filters and stage tabs there).
 *
 * The detailed step (Received, Forwarded, Scheduled...) stays on the application itself;
 * the lists only use the three stages.
 */
class ServiceApplicationBoard
{
    public const STAGES = ['processing' => 'Processing', 'claimed' => 'Claimed', 'rejected' => 'Rejected'];

    /** Steps inside "Processing", in order, for the optional step filter. */
    public const STEPS = ['Pending', 'Received', 'Verified', 'Endorsed', 'Forwarded', "At Mayor's Office", 'Scheduled', 'Ready for Pickup'];

    public static function stageOf(?string $stepStatus): string
    {
        return match ($stepStatus) {
            'Claimed' => 'claimed',
            'Rejected' => 'rejected',
            default => 'processing',
        };
    }

    public static function applyStage($query, string $stage)
    {
        $column = 'service_applications.step_status';

        return match ($stage) {
            'claimed' => $query->where($column, 'Claimed'),
            'rejected' => $query->where($column, 'Rejected'),
            default => $query->where(fn ($q) => $q->whereNull($column)->orWhereNotIn($column, ['Claimed', 'Rejected'])),
        };
    }

    /** An old step name (?stage=Received) or outcome (?outcome=completed) as one of the three stages. */
    public static function stageFromLegacy(?string $value): ?string
    {
        return match (true) {
            $value === null || $value === '' => null,
            isset(self::STAGES[$value]) => $value,
            in_array($value, ['Claimed', 'completed'], true) => 'claimed',
            in_array($value, ['Rejected', 'rejected'], true) => 'rejected',
            default => 'processing',
        };
    }

    /**
     * service_applications, limited to a barangay and (optionally) without age incentives.
     */
    public static function base(?int $barangayId = null, bool $withIncentives = true)
    {
        $query = DB::table('service_applications');
        if ($barangayId) {
            $query->whereIn('service_applications.senior_id', DB::table('seniors')->select('id')->where('barangay_id', $barangayId));
        }

        return $withIncentives ? $query : SeniorIncentives::excludeFrom($query, 'service_applications.service_slug');
    }

    /** Limits a query to one service: a catalog slug, an incentive program key, or "all". */
    public static function forService($query, string $service)
    {
        if ($service === 'all') {
            return $query;
        }
        $program = SeniorIncentives::programs()[$service] ?? null;

        return $program
            ? $query->where('service_applications.service_slug', 'like', $program['prefix'] . '%')
            : $query->where('service_applications.service_slug', $service);
    }

    /** Title, category and office of a service key, or null when unknown. */
    public static function describe(string $service): ?array
    {
        if ($service === 'all') {
            return null;
        }
        if ($program = SeniorIncentives::programs()[$service] ?? null) {
            [$class] = ServiceCatalog::locate(isset($program['subclass_id']) ? (int) $program['subclass_id'] : null);

            return ['title' => $program['label'], 'classification' => $class['name'] ?? 'Financial Incentives', 'office' => $program['agency'], 'incentive' => true];
        }
        $info = ServiceCatalog::find($service);

        return $info ? $info + ['incentive' => false] : null;
    }

    /** processing / claimed / rejected / total of a service_applications query. */
    public static function stageCounts($query): array
    {
        $byStatus = $query->select('service_applications.step_status', DB::raw('COUNT(*) as total'))
            ->groupBy('service_applications.step_status')->pluck('total', 'step_status');
        $total = (int) $byStatus->sum();
        $claimed = (int) ($byStatus['Claimed'] ?? 0);
        $rejected = (int) ($byStatus['Rejected'] ?? 0);

        return ['processing' => $total - $claimed - $rejected, 'claimed' => $claimed, 'rejected' => $rejected, 'total' => $total];
    }

    /**
     * Every service (and age incentive when $withIncentives), in category order.
     *
     * @param  callable(string $key, bool $incentive): string  $urlFor
     */
    public static function serviceRows(callable $urlFor, ?int $barangayId = null, bool $withIncentives = true): array
    {
        $counts = [];
        foreach (self::base($barangayId, $withIncentives)->select('service_slug', 'step_status', DB::raw('COUNT(*) as total'))
            ->groupBy('service_slug', 'step_status')->get() as $row) {
            $stage = self::stageOf($row->step_status);
            $counts[(string) $row->service_slug][$stage] = ($counts[(string) $row->service_slug][$stage] ?? 0) + (int) $row->total;
        }
        $sum = function (callable $matches) use ($counts) {
            $out = ['processing' => 0, 'claimed' => 0, 'rejected' => 0];
            foreach ($counts as $slug => $byStage) {
                if ($matches((string) $slug)) {
                    foreach ($byStage as $stage => $n) {
                        $out[$stage] += $n;
                    }
                }
            }

            return $out + ['total' => array_sum($out)];
        };

        $order = array_flip(array_keys(ServiceCatalog::classifications(true)));
        $rows = [];
        foreach (ServiceCatalog::all(true) as $slug => $service) {
            $rows[] = [
                'key' => $slug,
                'title' => $service['title'],
                'category' => $service['classification'] ?? 'Other Services',
                'subclass' => $service['subclass'],
                'office' => $service['office'],
                'active' => $service['status'] === 'Active',
                'incentive' => false,
                'counts' => $sum(fn ($s) => $s === $slug),
                'url' => $urlFor($slug, false),
                'sort' => $order[$service['classification_id'] ?? -1] ?? 999,
            ];
        }
        if ($withIncentives) {
            foreach (SeniorIncentives::programs() as $key => $program) {
                [$class, $sub] = ServiceCatalog::locate(isset($program['subclass_id']) ? (int) $program['subclass_id'] : null);
                $rows[] = [
                    'key' => $key,
                    'title' => $program['label'],
                    'category' => $class['name'] ?? 'Financial Incentives',
                    'subclass' => $sub['name'] ?? null,
                    'office' => $program['agency'],
                    'active' => (bool) $program['active'],
                    'incentive' => true,
                    'counts' => $sum(fn ($s) => str_starts_with($s, $program['prefix'])),
                    'url' => $urlFor($key, true),
                    'sort' => $order[$class['id'] ?? -1] ?? 999,
                ];
            }
        }
        usort($rows, fn ($a, $b) => [$a['sort'], $a['title']] <=> [$b['sort'], $b['title']]);

        return $rows;
    }

    /**
     * Applicants of one service with the shared filters: search (name), barangay, stage, step.
     * $scope narrows the base query further (e.g. only OSCA-office services for the Encoder).
     */
    public static function applicants(Request $request, string $service, ?int $barangayId = null, bool $withIncentives = true, int $perPage = 20, ?callable $scope = null)
    {
        $stage = self::stageFromLegacy($request->input('stage'));
        $step = in_array($request->input('step'), self::STEPS, true) ? $request->input('step') : null;
        if ($step) {
            $stage = 'processing'; // a step is always inside Processing
        }
        // "priority" = DSS order (advisory); otherwise deadlines first, then newest, as before.
        $byPriority = $request->input('sort') === 'priority';
        $program = ServiceApplicationPriority::programFor($service);

        $paginator = self::forService(self::base($barangayId, $withIncentives), $service)
            ->when($scope, fn ($q) => $scope($q))
            ->leftJoin('seniors', 'service_applications.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->select('service_applications.*', 'seniors.first_name', 'seniors.last_name', 'barangays.name as barangay')
            ->when(Schema::hasColumn('seniors', 'phone'), fn ($q) => $q->addSelect('seniors.phone as contact_number'))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim((string) $request->input('search')) . '%';
                $q->where(fn ($w) => $w->where('seniors.first_name', 'like', $term)->orWhere('seniors.last_name', 'like', $term));
            })
            ->when(!$barangayId && $request->filled('barangay'), fn ($q) => $q->where('seniors.barangay_id', (int) $request->input('barangay')))
            ->when($stage, fn ($q) => self::applyStage($q, $stage))
            ->when($step, fn ($q) => $q->where('service_applications.step_status', $step))
            ->when($request->input('originals') === 'pending' && Schema::hasColumn('service_applications', 'originals_pending'),
                fn ($q) => $q->where('service_applications.originals_pending', '>', 0))
            ->tap(fn ($q) => ServiceApplicationPriority::select($q, $program))
            ->when($byPriority,
                fn ($q) => ServiceApplicationPriority::order($q),
                fn ($q) => ApplicationDeadlines::prioritize($q)->orderByDesc('service_applications.created_at'))
            ->paginate($perPage)
            ->withQueryString();

        $sections = ServiceCatalog::sections();
        $paginator->getCollection()->transform(function ($app) use ($sections, $program) {
            $app->section_name = ServiceCatalog::sectionOf($app->service_slug, $sections)['name'] ?? null;
            $app->stage = self::stageOf($app->step_status);
            $app->priority_basis = ServiceApplicationPriority::basis($app, $program);
            $app->routing = ApplicationRouting::for($app);

            return $app;
        });

        return [$paginator, $stage, $step];
    }

    /** Category names in the order the rows use. */
    public static function categories(array $rows): array
    {
        return collect($rows)->pluck('category')->filter()->unique()->values()->all();
    }
}
