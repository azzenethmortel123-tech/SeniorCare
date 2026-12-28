<?php

namespace App\Services;

/**
 * The services and incentives one senior can see, each marked eligible or not with the reason.
 * The same list for the senior portal and for the Barangay or Encoder applying for the senior.
 */
class SeniorServiceCatalog
{
    /** @return array<string, array> keyed by service slug; open incentives first */
    public static function for(?object $senior): array
    {
        $catalog = [];

        foreach (ServiceCatalog::all() as $slug => $service) {
            $entry = [
                'title' => $service['title'] ?? $slug,
                'description' => $service['description'] ?? '',
                'office' => $service['office'] ?? 'OSCA Office',
                'location' => $service['location'] ?? null,
                'processing_hours' => $service['processing_hours'] ?? null,
                'requirements' => $service['requirements'] ?? [],
                'age_rule' => $service['age_rule'] ?? 'all',
                'age_from' => $service['age_from'] ?? null,
                'age_to' => $service['age_to'] ?? null,
                'specific_ages' => $service['specific_ages'] ?? null,
                'age_groups' => $service['age_groups'] ?? [],
                'claim_frequency' => $service['claim_frequency'] ?? 'unlimited',
                'age_label' => $service['age_label'] ?? null,
                'classification_id' => $service['classification_id'] ?? null,
                'subclass_id' => $service['subclass_id'] ?? null,
                'requirement_rows' => $service['requirement_rows'] ?? [],
                'target_audience' => $service['target_audience'] ?? 'Seniors',
                'category' => $service['category'] ?? null,
                'service_id' => $service['id'] ?? null,
                'form_name' => $service['form_name'] ?? null,
                'eligible' => true,
                'ineligible_reason' => null,
            ];

            $entry['eligible'] = self::matchesAge($senior, $entry);
            if (!$entry['eligible']) {
                $entry['ineligible_reason'] = 'Para lang ito sa edad: ' . ($entry['age_label'] ?? '') . '.';
            }
            // How often it can be availed, and how many times this senior already did.
            $entry['availed'] = $senior ? ServiceCatalog::availability($slug, $entry['claim_frequency'], (int) $senior->id) : null;
            if ($entry['eligible'] && $entry['availed'] && !$entry['availed']['allowed']) {
                $entry['eligible'] = false;
                $entry['ineligible_reason'] = $entry['availed']['reason'];
            }

            $catalog[$slug] = $entry;
        }

        return SeniorIncentives::catalogFor($senior) + $catalog;
    }

    /** Age rule the OSCA Head set for the service: all ages, specific ages, or an age group. */
    public static function matchesAge(?object $senior, array $service): bool
    {
        $age = SeniorIncentives::ageOf($senior);

        return match ($service['age_rule'] ?? 'all') {
            'specific' => in_array($age, array_map('intval', preg_split('/[\s,;]+/', (string) ($service['specific_ages'] ?? ''), -1, PREG_SPLIT_NO_EMPTY)), true),
            'range' => !empty($service['age_groups'])
                ? collect($service['age_groups'])->contains(fn ($group) => $age >= $group[0] && $age <= $group[1])
                : (empty($service['age_from']) || $age >= (int) $service['age_from']) && (empty($service['age_to']) || $age <= (int) $service['age_to']),
            default => true,
        };
    }
}
