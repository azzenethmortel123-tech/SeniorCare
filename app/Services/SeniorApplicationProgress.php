<?php

namespace App\Services;

/**
 * What a senior sees about one service or incentive application: four simple steps instead of the
 * office's own steps (Received, Forwarded, At Mayor's Office, Verified, Endorsed, ...).
 *
 *   Pending → Requirements Completed / Requirements Partial → Ready for Claim → Claimed
 *
 * The requirements part lists what was already handed in and what is still missing, even while the
 * application is Pending. The office keeps its own detailed steps; this is only how the senior sees them.
 */
class SeniorApplicationProgress
{
    public const PENDING = 'Pending';
    public const COMPLETE = 'Requirements Completed';
    public const PARTIAL = 'Requirements Partial';
    public const READY = 'Ready for Claim';
    public const CLAIMED = 'Claimed';
    public const REJECTED = 'Rejected';

    /** Office steps shown as "Ready for Claim". */
    private const READY_STEPS = ['Ready for Pickup', 'Scheduled'];

    /**
     * @return array{steps: string[], index: int|null, label: string, office_step: string,
     *               requirements: string, submitted: string[], missing: string[], rejected: bool}
     */
    public static function for(object $application, array $requirements, ?array $rows = null): array
    {
        $office = (string) ($application->step_status ?? self::PENDING);
        [$submitted, $missing] = self::requirementLists($application, $requirements, $rows);

        // Once the office accepted the papers (any step after Pending), the requirements are complete,
        // unless the Federation asked for another document that is not sent yet.
        $askedFor = trim((string) ($application->document_request ?? ''));
        $askedOpen = $askedFor !== '' && empty($application->document_request_fulfilled_at ?? null);
        if ($office !== self::PENDING) {
            $missing = [];
        }
        if ($askedOpen) {
            $missing[] = $askedFor;
        }
        $requirementsLabel = $missing ? self::PARTIAL : self::COMPLETE;

        // Social Pension ends with the approval of the DSWD, not with a claim.
        $pension = SocialPension::isSlug($application->service_slug ?? null);
        $steps = [self::PENDING, $requirementsLabel, $pension ? 'With DSWD' : self::READY, $pension ? 'Approved' : self::CLAIMED];
        [$index, $label] = match (true) {
            $pension && $office === 'Endorsed' => [2, 'With DSWD'],
            $pension && $office === 'Verified' && !$missing => [1, 'Waiting list'],
            $pension && $office === self::CLAIMED => [3, 'Approved'],
            $office === self::REJECTED => [null, self::REJECTED],
            $office === self::CLAIMED => [3, self::CLAIMED],
            in_array($office, self::READY_STEPS, true) => [2, self::READY],
            $office === self::PENDING => [0, self::PENDING],
            default => [1, $requirementsLabel],
        };

        return [
            'steps' => $steps,
            'index' => $index,
            'label' => $label,
            'office_step' => $office,
            'requirements' => $requirementsLabel,
            'submitted' => $submitted,
            'missing' => $missing,
            'rejected' => $office === self::REJECTED,
        ];
    }

    /**
     * Requirements already handed in (files sent with the application or picked from the senior's
     * documents) and the required ones still missing. A "Kung walang ..." stand-in counts for the one it replaces.
     *
     * @return array{0: string[], 1: string[]}
     */
    public static function requirementLists(object $application, array $requirements, ?array $rows = null): array
    {
        $sent = collect(RequirementDocuments::filesOf($application->requirement_file_path ?? null, $application->requirement_file_name ?? null))
            ->map(fn (array $file) => trim((string) preg_replace('/\s*\(likod\)$/u', '', $file['label'])))
            ->unique()
            ->values();
        $slots = RequirementDocuments::slots($requirements, $rows);
        $has = fn (array $slot) => $sent->contains($slot['short']);

        $submitted = [];
        $missing = [];
        foreach ($slots as $slot) {
            if ($has($slot)) {
                $submitted[] = $slot['short'];
                continue;
            }
            if ($slot['alternative_to'] !== null) {
                continue; // a stand-in that was not needed or not used
            }
            $coveredByStandIn = collect($slots)->contains(fn ($other) => $other['alternative_to'] === $slot['index'] && $has($other));
            if ($slot['required'] && !$coveredByStandIn) {
                $missing[] = $slot['short'];
            }
        }

        return [$submitted, $missing];
    }
}
