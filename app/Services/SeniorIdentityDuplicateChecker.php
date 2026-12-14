<?php

namespace App\Services;

use App\Models\Senior;
use Illuminate\Support\Str;

/**
 * Looks for an existing senior with the same name before a new registration is saved.
 *
 * - duplicate: same name and same birthday. The registration is refused.
 * - possible:  same name, but the birthday differs or one of them has no birthday. The registration
 *              goes through and is flagged so the Barangay checks it at the interview.
 *
 * Names are compared loosely: letter case, spaces ("De la Cruz" = "Dela Cruz"), accents
 * ("Peña" = "Pena") and suffixes (Jr., Sr., II, III, IV) are ignored. A first name also matches
 * when it is part of the stored first + middle name ("Maria" vs "Maria Luisa"). Rejected
 * records are skipped. The valid ID checks (ID number, ID name and birthday) still run at submit.
 */
class SeniorIdentityDuplicateChecker
{
    public const DUPLICATE = 'duplicate';
    public const POSSIBLE = 'possible';

    private const SUFFIXES = ['jr', 'sr', 'ii', 'iii', 'iv', 'v'];

    /**
     * @return array{level: string, senior: Senior}|null
     */
    public function check(string $firstName, ?string $middleName, string $lastName, ?string $birthdate = null, ?int $excludeId = null): ?array
    {
        $last = $this->joined($lastName);
        $first = $this->tokens($firstName);
        if ($last === '' || !$first) {
            return null;
        }

        $middle = $this->tokens($middleName);
        $birthdate = $this->dateOnly($birthdate);
        $possible = null;

        foreach ($this->candidates($last, $excludeId) as $senior) {
            if ($this->joined($senior->last_name) !== $last) {
                continue;
            }
            if (!$this->givenNamesMatch($first, $middle, $this->tokens($senior->first_name), $this->tokens($senior->middle_name))) {
                continue;
            }

            $storedBirthdate = $this->dateOnly($senior->birthdate);
            if ($birthdate && $storedBirthdate === $birthdate) {
                return ['level' => self::DUPLICATE, 'senior' => $senior];
            }

            // Both middle names given and different, with different birthdays: a different person.
            $storedMiddle = $this->tokens($senior->middle_name);
            $differentMiddle = $middle && $storedMiddle && $middle !== $storedMiddle;
            if ($differentMiddle && $birthdate && $storedBirthdate) {
                continue;
            }

            $possible ??= ['level' => self::POSSIBLE, 'senior' => $senior];
        }

        return $possible;
    }

    public static function duplicateMessage(bool $forSenior): string
    {
        return $forSenior
            ? 'May naka-register na pong senior na kapareho ng pangalan at kaarawan ninyo. Hindi na po kailangang mag-register ulit. Pumunta po sa OSCA office o sa inyong Barangay kung kailangan ninyo ng tulong sa account.'
            : 'A senior with the same name and birthday is already registered. Open the existing record instead of registering again.';
    }

    public static function possibleMessage(bool $forSenior): string
    {
        return $forSenior
            ? 'May naka-register na pong senior na kapareho ng pangalan ninyo pero iba ang kaarawan. Puwede po kayong magpatuloy. Titingnan ito ng Barangay sa interview para siguradong hindi kayo nadoble.'
            : 'A senior with the same name (different or missing birthday) is already registered. You can continue; the record will be flagged so the Barangay checks it at the interview.';
    }

    /** Kept for older callers: true when any non-rejected record has the same name. */
    public function nameExists(string $firstName, string $lastName, ?string $middleName): bool
    {
        return $this->check($firstName, $middleName, $lastName) !== null;
    }

    private function candidates(string $joinedLast, ?int $excludeId)
    {
        $initial = mb_substr($joinedLast, 0, 1);

        return Senior::query()
            ->where(function ($q) use ($initial) {
                $q->whereRaw('LOWER(TRIM(last_name)) LIKE ?', [$initial . '%']);
                if ($initial === 'n') {
                    $q->orWhereRaw('LOWER(TRIM(last_name)) LIKE ?', ['ñ%'])->orWhereRaw('TRIM(last_name) LIKE ?', ['Ñ%']);
                }
            })
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'Rejected'))
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->orderBy('id')
            ->get(['id', 'first_name', 'middle_name', 'last_name', 'birthdate', 'status', 'barangay_id']);
    }

    private function givenNamesMatch(array $first, array $middle, array $storedFirst, array $storedMiddle): bool
    {
        $submitted = array_filter([$first, array_merge($first, $middle)]);
        $stored = array_filter([$storedFirst, array_merge($storedFirst, $storedMiddle)]);

        foreach ($submitted as $name) {
            foreach ($stored as $storedName) {
                if ($this->containsSegment($name, $storedName) || $this->containsSegment($storedName, $name)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function containsSegment(array $needle, array $haystack): bool
    {
        if (!$needle || count($needle) > count($haystack)) {
            return false;
        }
        for ($offset = 0; $offset <= count($haystack) - count($needle); $offset++) {
            if (array_slice($haystack, $offset, count($needle)) === $needle) {
                return true;
            }
        }

        return false;
    }

    /** Lowercase ASCII words without suffixes: "Juan  Jr." -> ['juan']. */
    public function tokens(?string $name): array
    {
        $ascii = mb_strtolower(Str::ascii((string) $name));
        $ascii = preg_replace('/[^a-z0-9]+/', ' ', $ascii);
        $words = array_values(array_filter(preg_split('/\s+/', trim($ascii)) ?: [], 'strlen'));

        // Drop trailing suffixes, but never the only word.
        while (count($words) > 1 && in_array(end($words), self::SUFFIXES, true)) {
            array_pop($words);
        }

        return $words;
    }

    /** Last names compare with no spaces: "De la Cruz" and "Dela Cruz" both become "delacruz". */
    public function joined(?string $name): string
    {
        return implode('', $this->tokens($name));
    }

    private function dateOnly($date): ?string
    {
        $date = trim((string) $date);

        return preg_match('/^\d{4}-\d{2}-\d{2}/', $date) ? substr($date, 0, 10) : null;
    }
}
