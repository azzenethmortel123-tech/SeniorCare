<?php

namespace App\Services;

/**
 * Who is responsible for a service application right now, and what happens next.
 * It only describes the existing workflow (no step is changed here):
 *  - age incentives: the Encoder verifies, the OSCA Head endorses to the funding agency, OSCA schedules
 *    the payout, then the Encoder (or the Barangay) records the claim;
 *  - Mayor's Office services (provincial_incentive_*): the Federation forwards, the Mayor's Office
 *    processes, the Federation records pickup;
 *  - services of the OSCA Office itself (e.g. ID Replacement): the Encoder receives, processes
 *    and records pickup; the Federation only views them;
 *  - every other service: the Federation receives and checks the requirements, the responsible
 *    office processes it, the Federation records pickup.
 */
class ApplicationRouting
{
    /** @return array{office: string, with: string, next: ?string, done: bool} */
    public static function for(object $application): array
    {
        $slug = (string) ($application->service_slug ?? '');
        $step = $application->step_status ?: 'Pending';
        $office = self::office($slug);

        if (in_array($step, ['Claimed', 'Rejected'], true)) {
            return ['office' => $office, 'with' => $step === 'Claimed' ? 'Completed' : 'Closed (rejected)', 'next' => null, 'done' => true];
        }

        if (SeniorIncentives::isIncentive($slug)) {
            [$with, $next] = match ($step) {
                SeniorIncentives::PENDING => ['OSCA Office (Encoder)', 'Check the requirements and verify the application'],
                SeniorIncentives::VERIFIED => ['OSCA Head', 'Submit in the masterlist to ' . $office],
                SeniorIncentives::ENDORSED => [$office, SocialPension::isSlug($slug) ? 'The agency reviews the list and approves the pensioners' : 'Funding by the agency; OSCA then schedules the payout'],
                SeniorIncentives::SCHEDULED, 'Ready for Pickup' => ['Barangay', 'Release on the payout day and record the claim'],
                default => ['OSCA Office', null],
            };

            return ['office' => $office, 'with' => $with, 'next' => $next, 'done' => false];
        }

        if (str_starts_with($slug, 'provincial_incentive_')) {
            [$with, $next] = match ($step) {
                'Pending' => ['Federation', "Forward to the Mayor's Office"],
                'Forwarded' => ['Federation', "Confirm it reached the Mayor's Office"],
                "At Mayor's Office" => ["Mayor's Office", 'Processing; the Federation marks it ready for pickup'],
                'Ready for Pickup' => ['Senior citizen', 'Claim at the ' . $office],
                default => ['Federation', null],
            };

            return ['office' => $office, 'with' => $with, 'next' => $next, 'done' => false];
        }

        if (self::isOscaOffice($slug)) {
            [$with, $next] = match ($step) {
                'Pending' => ['OSCA Office (Encoder)', 'Receive the application and check the requirements'],
                'Received', 'Forwarded' => ['OSCA Office (Encoder)', 'Processing; the Encoder marks it ready for pickup'],
                'Ready for Pickup' => ['Senior citizen', 'Claim at the ' . $office],
                default => ['OSCA Office (Encoder)', null],
            };

            return ['office' => $office, 'with' => $with, 'next' => $next, 'done' => false];
        }

        [$with, $next] = match ($step) {
            'Pending' => ['Federation', 'Receive the application and check the requirements'],
            'Received', 'Forwarded' => [$office, 'Processing; the Federation marks it ready for pickup'],
            'Ready for Pickup' => ['Senior citizen', 'Claim at the ' . $office],
            default => [$office, null],
        };

        return ['office' => $office, 'with' => $with, 'next' => $next, 'done' => false];
    }

    /**
     * Audit trail of one step of an application (beside its status log, which stays the history).
     * Never stops the step itself: a missing log table only skips the entry.
     */
    public static function audit(int $applicationId, ?string $from, string $to, ?string $note = null): void
    {
        rescue(function () use ($applicationId, $from, $to, $note) {
            $application = \Illuminate\Support\Facades\DB::table('service_applications')->where('id', $applicationId)->first();
            if (!$application) {
                return;
            }
            $route = self::for($application);
            app(AuditLogService::class)->log(
                $from === null ? 'service_application_submitted' : 'service_application_step_changed',
                'service_application',
                $applicationId,
                ApplicationTracking::number($application) . ' · ' . $application->service_name,
                ($from === null ? 'Submitted' : "{$from} → {$to}")
                    . ($route['done'] ? '' : '; now with ' . $route['with'])
                    . ($note ? '. ' . $note : '')
            );
        }, null, false);
    }

    /**
     * A regular service whose office (Services Offered) is the OSCA Office itself. These do not
     * pass through the Federation: the Encoder processes them and the Federation only views them.
     * Age incentives, Mayor's Office services and services no longer in the catalog are never OSCA-office.
     */
    public static function isOscaOffice(?string $slug): bool
    {
        if (!$slug || SeniorIncentives::isIncentive($slug) || str_starts_with($slug, 'provincial_incentive_')) {
            return false;
        }
        $service = ServiceCatalog::find($slug);

        return $service !== null && self::isOscaOfficeName($service['office'] ?? null);
    }

    /** "OSCA Office", "OSCA", "Office of Senior Citizens Affairs"... */
    public static function isOscaOfficeName(?string $office): bool
    {
        $office = strtolower(trim((string) $office));

        return $office !== '' && (str_contains($office, 'osca') || (bool) preg_match("/senior citizens?'? affairs/", $office));
    }

    /** Slugs of every OSCA-office service (active or not). */
    public static function oscaOfficeSlugs(): array
    {
        return array_values(array_filter(array_keys(ServiceCatalog::all(true)), fn ($slug) => self::isOscaOffice((string) $slug)));
    }

    /** Limits a service_applications query to OSCA-office services ($only) or to the others. */
    public static function scopeOscaOffice($query, bool $only = true)
    {
        $slugs = self::oscaOfficeSlugs();
        $column = 'service_applications.service_slug';
        if ($only) {
            return $slugs ? $query->whereIn($column, $slugs) : $query->whereRaw('1 = 0');
        }

        return $slugs ? $query->where(fn ($q) => $q->whereNull($column)->orWhereNotIn($column, $slugs)) : $query;
    }

    /** The office or agency responsible for a service (as set in Services Offered). */
    public static function office(?string $slug): string
    {
        $service = SeniorIncentives::service($slug) ?? ServiceCatalog::find($slug);
        if ($service && !empty($service['office'])) {
            return (string) $service['office'];
        }
        if ($slug && ($program = collect(SeniorIncentives::programs())->first(fn ($p) => str_starts_with($slug, $p['prefix'])))) {
            return (string) ($program['agency'] ?? 'OSCA Office');
        }

        return 'OSCA Office';
    }
}
