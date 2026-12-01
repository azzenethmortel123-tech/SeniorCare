<?php

namespace App\Services;

use App\Models\Senior;

class SeniorIdentityDuplicateChecker
{
    public function nameExists(string $firstName, string $lastName, ?string $middleName): bool
    {
        $normalize = static function (?string $name): array {
            $normalized = mb_strtolower((string) $name);
            $normalized = preg_replace('/[^\pL\pN]+/u', ' ', $normalized);

            return array_values(array_filter(preg_split('/\s+/u', trim($normalized)) ?: []));
        };

        $containsNameSegment = static function (array $name, array $storedName): bool {
            if (!$name || count($name) > count($storedName)) {
                return false;
            }

            for ($offset = 0; $offset <= count($storedName) - count($name); $offset++) {
                if (array_slice($storedName, $offset, count($name)) === $name) {
                    return true;
                }
            }

            return false;
        };

        $submittedGivenNames = array_filter([
            $normalize($firstName),
            $normalize($firstName . ' ' . (string) $middleName),
        ]);
        $normalizedLastName = $normalize($lastName);

        return Senior::query()
            ->whereRaw('LOWER(TRIM(COALESCE(last_name, \'\'))) = ?', [
                mb_strtolower(trim($lastName)),
            ])
            ->get(['first_name', 'middle_name', 'last_name'])
            ->contains(function (Senior $senior) use ($normalize, $containsNameSegment, $submittedGivenNames, $normalizedLastName) {
                if ($normalize($senior->last_name) !== $normalizedLastName) {
                    return false;
                }

                $storedGivenNames = array_filter([
                    $normalize($senior->first_name),
                    $normalize($senior->first_name . ' ' . (string) $senior->middle_name),
                ]);

                foreach ($submittedGivenNames as $submittedName) {
                    foreach ($storedGivenNames as $storedName) {
                        if ($containsNameSegment($submittedName, $storedName)
                            || $containsNameSegment($storedName, $submittedName)) {
                            return true;
                        }
                    }
                }

                return false;
            });
    }
}
