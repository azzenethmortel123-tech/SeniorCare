<?php

namespace App\Services;

use App\Models\Senior;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Finds records that would make the LGU return a masterlist, before the Encoder submits it.
 * "Error" issues must be fixed (or knowingly accepted) before submitting; "warning" issues are
 * worth fixing but do not block.
 */
class MasterlistDataCheck
{
    public const CHECKS = [
        'no_barangay' => ['error', 'No barangay', 'Cannot be listed under the right barangay.'],
        'duplicate' => ['error', 'Possible duplicate record', 'Same name and birthday. Check if it is the same person.'],
        'birthdate' => ['error', 'No birthday or under 60', 'A correct birthday is needed for age and eligibility.'],
        'no_osca_id' => ['warning', 'Approved but no OSCA ID', 'Issue the OSCA ID before submitting.'],
        'no_sitio' => ['warning', 'No sitio / zone', 'Helps the barangay locate the senior.'],
        'no_sex' => ['warning', 'No sex recorded', 'Needed for the counts by sex in LGU reports.'],
        'pension_unanswered' => ['warning', 'Missing IP / pension answers', 'A Yes/No question is unanswered (IP, Social Pension, SSS/GSIS/PVAO).'],
        'bad_email' => ['warning', 'Invalid email format', 'The senior will not receive email notifications.'],
    ];

    /**
     * @param  Collection<int, Senior>  $seniors  with the barangay relation loaded
     * @return array{issues: array<string, array{severity: string, label: string, hint: string, seniors: array}>, errors: int, warnings: int, affected: int, checked: int}
     */
    public function check(Collection $seniors): array
    {
        $found = array_fill_keys(array_keys(self::CHECKS), []);
        $affected = [];
        $add = function (string $key, Senior $senior) use (&$found, &$affected) {
            $found[$key][$senior->id] = [
                'id' => $senior->id,
                'name' => trim("{$senior->last_name}, {$senior->first_name} " . ($senior->middle_name ?? '')),
                'barangay' => $senior->barangay?->name ?? '—',
            ];
            $affected[$senior->id] = true;
        };

        foreach ($seniors as $senior) {
            if (!$senior->barangay_id) {
                $add('no_barangay', $senior);
            }
            if (!$senior->birthdate || $senior->birthdate->age < 60) {
                $add('birthdate', $senior);
            }
            if ($senior->status === 'Approved' && blank($senior->osca_id_no)) {
                $add('no_osca_id', $senior);
            }
            if (!$senior->sitio_zone_id) {
                $add('no_sitio', $senior);
            }
            if (blank($senior->gender)) {
                $add('no_sex', $senior);
            }
            foreach (['ip_status', 'social_pensioner', 'sss_gsis_pvao'] as $question) {
                if ($senior->{$question} === null || $senior->{$question} === '') {
                    $add('pension_unanswered', $senior);
                    break;
                }
            }
            if (filled($senior->email) && !filter_var($senior->email, FILTER_VALIDATE_EMAIL)) {
                $add('bad_email', $senior);
            }
        }

        // Same name + birthday more than once
        $seniors
            ->filter(fn (Senior $senior) => $senior->birthdate)
            ->groupBy(fn (Senior $senior) => Str::lower(Str::squish($senior->last_name . '|' . $senior->first_name)) . '|' . $senior->birthdate->toDateString())
            ->filter(fn ($group) => $group->count() > 1)
            ->flatten()
            ->each(fn (Senior $senior) => $add('duplicate', $senior));

        $issues = [];
        foreach (self::CHECKS as $key => [$severity, $label, $hint]) {
            if ($found[$key]) {
                $issues[$key] = ['severity' => $severity, 'label' => $label, 'hint' => $hint, 'seniors' => array_values($found[$key])];
            }
        }

        return [
            'issues' => $issues,
            'errors' => collect($issues)->where('severity', 'error')->sum(fn ($issue) => count($issue['seniors'])),
            'warnings' => collect($issues)->where('severity', 'warning')->sum(fn ($issue) => count($issue['seniors'])),
            'affected' => count($affected),
            'checked' => $seniors->count(),
        ];
    }
}
