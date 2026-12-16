<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * DSS order for assistance service applications, with the basis shown beside each one.
 * The order follows the approved DSS rules (BeneficiaryPrioritizationService::rankApprovedSeniors):
 * verified IP first, then the oldest, then the higher saved DSS score, then whoever applied first.
 *
 * It is advisory and read-only: it only sorts and explains. It never decides eligibility, never
 * changes an application, and never touches the social pension (that list comes from the LGU).
 */
class ServiceApplicationPriority
{
    /** The DSS program that fits a service, by its category, sub-class and title; "general" otherwise. */
    public static function programFor(?string $service): string
    {
        if (!$service || $service === 'all') {
            return 'general';
        }
        $info = ServiceApplicationBoard::describe($service) ?? [];
        $text = strtolower(implode(' ', array_filter([
            $info['classification'] ?? null, $info['subclass'] ?? null, $info['title'] ?? null,
        ])));
        foreach (config('decision_support.programs', []) as $key => $program) {
            if ($key === 'general') {
                continue;
            }
            $words = array_merge(
                array_filter(explode(' ', strtolower($program['label'] ?? '')), fn ($w) => strlen($w) > 3 && $w !== 'assistance'),
                $program['assistance_terms'] ?? []
            );
            foreach ($words as $word) {
                if ($word !== '' && str_contains($text, strtolower($word))) {
                    return $key;
                }
            }
        }

        return 'general';
    }

    /** Adds the columns the basis needs (IP, birthdate, saved DSS score) to an applicants query. */
    public static function select($query, string $programKey)
    {
        foreach (['birthdate', 'ip_status', 'ip_verified_at'] as $column) {
            if (Schema::hasColumn('seniors', $column)) {
                $query->addSelect("seniors.{$column} as priority_{$column}");
            }
        }
        if (Schema::hasTable('beneficiary_priorities')) {
            $query->leftJoin('beneficiary_priorities as dss', function ($join) use ($programKey) {
                $join->on('dss.senior_id', '=', 'service_applications.senior_id')->where('dss.program_key', '=', $programKey);
            })->addSelect('dss.score as dss_score', 'dss.priority_band as dss_band', 'dss.calculated_at as dss_calculated_at');
        }

        return $query;
    }

    /** DSS order: verified IP, oldest, higher score, applied first. */
    public static function order($query)
    {
        $query->orderByRaw('CASE WHEN ' . BeneficiaryPrioritizationService::verifiedIpSql() . ' THEN 0 ELSE 1 END');
        if (Schema::hasColumn('seniors', 'birthdate')) {
            $query->orderByRaw('CASE WHEN seniors.birthdate IS NULL THEN 1 ELSE 0 END')->orderBy('seniors.birthdate');
        }
        if (Schema::hasTable('beneficiary_priorities')) {
            $query->orderByRaw('CASE WHEN dss.score IS NULL THEN 1 ELSE 0 END')->orderByDesc('dss.score');
        }

        return $query->orderBy('service_applications.created_at')->orderBy('service_applications.id');
    }

    /**
     * The basis shown beside an application, in the same order as the sort.
     *
     * @return array<int, array{label: string, tone: string}>
     */
    public static function basis(object $app, string $programKey): array
    {
        $basis = [];
        $ip = ($app->priority_ip_status ?? null) === 'Yes';
        if ($ip && !empty($app->priority_ip_verified_at)) {
            $basis[] = ['label' => 'IP (verified)', 'tone' => 'ip'];
        } elseif ($ip) {
            $basis[] = ['label' => 'IP (not yet verified)', 'tone' => 'muted'];
        }
        if (!empty($app->priority_birthdate)) {
            $basis[] = ['label' => 'Age ' . Carbon::parse($app->priority_birthdate)->age, 'tone' => 'age'];
        }
        if (isset($app->dss_score) && $app->dss_score !== null) {
            $label = config("decision_support.programs.{$programKey}.label", 'DSS');
            $basis[] = ['label' => "DSS {$app->dss_score} · " . ucfirst((string) $app->dss_band) . " ({$label})", 'tone' => 'score'];
        } else {
            $basis[] = ['label' => 'No DSS assessment', 'tone' => 'muted'];
        }

        return $basis;
    }
}
