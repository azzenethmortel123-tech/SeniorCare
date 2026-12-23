<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DSS: how complete the records of living, active, approved seniors are, per barangay. The DSS ranking,
 * the incentive brackets and the SMS notices all depend on these details, so a missing one is a senior
 * who may be ranked wrongly, left out, or never texted.
 */
class DataCompleteness
{
    /** key => [label, why it matters] */
    public const FIELDS = [
        'phone' => ['Mobile number', 'SMS notices (the only way to reach seniors without an account)'],
        'birthdate' => ['Birthdate', 'Incentive brackets and the budget projection'],
        'osca_id' => ['OSCA ID number', 'Account activation and the ID QR'],
        'sitio' => ['Sitio / zone', 'Home visits and barangay lists'],
        'mobility' => ['Walking condition', 'Home-visit suggestions and the Social Pension ranking'],
        'ip' => ['IP status', 'DSS priority (verified IP first)'],
        'philhealth' => ['PhilHealth', 'PhilHealth advice and reports'],
        'pension' => ['Social Pension conditions', 'Who can apply for the DSWD Social Pension'],
    ];

    /** The fields this database can check (older databases may lack a column). */
    public static function fields(): array
    {
        $has = fn (string $column) => Schema::hasColumn('seniors', $column);
        $available = [
            'phone' => $has('phone'),
            'birthdate' => $has('birthdate'),
            'osca_id' => $has('osca_id_no'),
            'sitio' => $has('sitio_zone_id'),
            'mobility' => $has('mobility_status'),
            'ip' => $has('ip_status'),
            'philhealth' => $has('has_philhealth'),
            'pension' => PensionConditions::ready(),
        ];

        return array_intersect_key(self::FIELDS, array_filter($available));
    }

    /** What is missing for one senior row: list of field keys. */
    public static function missing(object $senior, array $fields): array
    {
        $blank = fn ($value) => $value === null || trim((string) $value) === '';
        $checks = [
            'phone' => fn () => SmsService::normalize($senior->phone ?? null) === null,
            'birthdate' => fn () => $blank($senior->birthdate ?? null),
            'osca_id' => fn () => $blank($senior->osca_id_no ?? null),
            'sitio' => fn () => empty($senior->sitio_zone_id),
            'mobility' => fn () => $blank($senior->mobility_status ?? null),
            'ip' => fn () => $blank($senior->ip_status ?? null),
            'philhealth' => fn () => ($senior->has_philhealth ?? null) === null,
            'pension' => fn () => in_array(null, PensionConditions::answers($senior), true),
        ];

        return array_values(array_filter(array_keys($fields), fn ($key) => $checks[$key]()));
    }

    /** Per barangay: members, how many have each field, and how many are fully complete. */
    public static function summary(): array
    {
        $fields = self::fields();
        $rows = [];
        $total = ['members' => 0, 'complete' => 0, 'have' => array_fill_keys(array_keys($fields), 0)];
        foreach (self::seniors($fields) as $senior) {
            $name = $senior->barangay ?: 'No barangay';
            $rows[$name] ??= ['barangay_id' => $senior->barangay_id, 'members' => 0, 'complete' => 0, 'have' => array_fill_keys(array_keys($fields), 0)];
            $missing = self::missing($senior, $fields);
            foreach ([&$rows[$name], &$total] as &$bucket) {
                $bucket['members']++;
                $bucket['complete'] += $missing ? 0 : 1;
                foreach (array_keys($fields) as $key) {
                    $bucket['have'][$key] += in_array($key, $missing, true) ? 0 : 1;
                }
            }
            unset($bucket);
        }
        ksort($rows);

        return ['fields' => $fields, 'rows' => $rows, 'total' => $total];
    }

    /** Seniors of one barangay with at least one missing detail, most missing first. */
    public static function incomplete(int $barangayId): Collection
    {
        $fields = self::fields();

        return collect(self::seniors($fields, $barangayId))
            ->map(function ($senior) use ($fields) {
                $senior->missing = self::missing($senior, $fields);

                return $senior;
            })
            ->filter(fn ($senior) => $senior->missing)
            ->sortBy([fn ($a, $b) => count($b->missing) <=> count($a->missing), ['last_name', 'asc'], ['first_name', 'asc']])
            ->values();
    }

    private static function seniors(array $fields, ?int $barangayId = null)
    {
        $columns = ['seniors.id', 'seniors.first_name', 'seniors.last_name', 'seniors.barangay_id', 'barangays.name as barangay'];
        $map = [
            'phone' => ['seniors.phone'], 'birthdate' => ['seniors.birthdate'], 'osca_id' => ['seniors.osca_id_no'],
            'sitio' => ['seniors.sitio_zone_id'], 'mobility' => ['seniors.mobility_status'], 'ip' => ['seniors.ip_status'],
            'philhealth' => ['seniors.has_philhealth'],
            'pension' => array_map(fn ($column) => 'seniors.' . $column, array_column(PensionConditions::QUESTIONS, 0)),
        ];
        foreach (array_keys($fields) as $key) {
            array_push($columns, ...$map[$key]);
        }

        $query = DB::table('seniors')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->where('seniors.status', 'Approved')
            ->when($barangayId, fn ($q) => $q->where('seniors.barangay_id', $barangayId));
        if (Schema::hasColumn('seniors', 'active')) {
            $query->where('seniors.active', 1);
        }
        if (Schema::hasColumn('seniors', 'is_deceased')) {
            $query->where(fn ($q) => $q->whereNull('seniors.is_deceased')->orWhere('seniors.is_deceased', 0));
        }

        return $query->orderBy('seniors.id')->select($columns)->cursor();
    }
}
