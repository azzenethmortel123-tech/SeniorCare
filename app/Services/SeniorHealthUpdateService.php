<?php

namespace App\Services;

use App\Models\SeniorHealthUpdate;
use App\Models\SeniorIllness;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SeniorHealthUpdateService
{
    public static function currentQuarterFor(?\DateTimeInterface $date = null): int
    {
        $date ??= now();

        return (int) ceil((new \DateTimeImmutable($date->format('Y-m-d H:i:s')))->format('n') / 3);
    }

    public function submit(int $seniorId, array $data): SeniorHealthUpdate
    {
        $quarter = self::currentQuarterFor();
        $year = now()->year;

        $this->ensureNotAlreadySubmitted($seniorId, $quarter, $year);

        return DB::transaction(function () use ($seniorId, $data, $quarter, $year) {
            $healthUpdate = SeniorHealthUpdate::create([
                'senior_id' => $seniorId,
                'quarter' => $quarter,
                'year' => $year,
                'weight_kg' => $data['weight_kg'] ?? null,
                'height_in' => $data['height_in'] ?? null,
                'general_condition' => $data['general_condition'] ?? null,
                'notes' => $data['notes'] ?? null,
                'annual_income' => $data['annual_income'] ?? null,
                'receives_pension' => $data['receives_pension'] ?? null,
                'pension_source' => ($data['receives_pension'] ?? null) === 'Oo'
                    ? ($data['pension_source'] ?? null)
                    : null,
                'org_affiliated' => $data['org_affiliated'] ?? null,
                'org_position' => $data['org_position'] ?? null,
                'medication' => $data['medication'] ?? null,
                'other_health_concerns' => $data['other_health_concerns'] ?? null,
                'assistance_received' => $data['assistance_received'] ?? [],
                'assistance_needed' => $data['assistance_needed'] ?? [],
                'review_status' => 'submitted',
                'recorded_by_type' => $data['recorded_by_type'] ?? 'senior',
                'recorded_by_id' => $data['recorded_by_id'] ?? $seniorId,
                'submitted_at' => now(),
            ]);

            $this->updateSeniorProfile($seniorId, $data);
            $this->syncIllnesses($seniorId, $data['illnesses'] ?? [], $healthUpdate);
            $this->syncNewIllness($seniorId, $data['new_illness'] ?? [], $healthUpdate);

            return $healthUpdate;
        });
    }

    public function ensureNotAlreadySubmitted(int $seniorId, int $quarter, int $year): void
    {
        $alreadySubmitted = SeniorHealthUpdate::where('senior_id', $seniorId)
            ->where('quarter', $quarter)
            ->where('year', $year)
            ->exists();

        if ($alreadySubmitted) {
            throw new \RuntimeException('Naisumite mo na ang quarterly health update mo para sa Q'.$quarter.' '.$year.'.');
        }
    }

    protected function updateSeniorProfile(int $seniorId, array $data): void
    {
        $profileUpdate = array_filter([
            'weight_kg' => $data['weight_kg'] ?? null,
            'height_in' => $data['height_in'] ?? null,
            'annual_income' => $data['annual_income'] ?? null,
            'receives_pension' => $data['receives_pension'] ?? null,
            'org_affiliated' => $data['org_affiliated'] ?? null,
            'org_position' => $data['org_position'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');

        if (array_key_exists('receives_pension', $data)) {
            $profileUpdate['pension_source'] = $data['receives_pension'] === 'Oo'
                ? ($data['pension_source'] ?? null)
                : null;
        }

        if (!empty($profileUpdate)) {
            DB::table('seniors')->where('id', $seniorId)->update($profileUpdate);
        }
    }

    protected function syncIllnesses(int $seniorId, array $illnesses, SeniorHealthUpdate $healthUpdate): void
    {
        $seenIllnesses = [];

        foreach ($illnesses as $key => $data) {
            $selected = (bool) ($data['selected'] ?? $data['checked'] ?? false);
            $illnessName = $this->normalizeIllnessName((string) ($data['name'] ?? $key));
            if ($illnessName === '') {
                continue;
            }

            $normalized = strtolower($illnessName);
            if (!$selected) {
                // Unticked: the senior no longer has it, so it must not keep flagging them.
                SeniorIllness::where('senior_id', $seniorId)->get()
                    ->filter(fn ($item) => strtolower($this->normalizeIllnessName($item->illness_name)) === $normalized)
                    ->each->delete();
                continue;
            }

            if (isset($seenIllnesses[$normalized])) {
                continue;
            }

            $treated = in_array($data['treatment_status'] ?? $data['status'] ?? null, ['Oo', 'Hindi'], true)
                ? ($data['treatment_status'] ?? $data['status'])
                : 'Hindi';
            $contagion = $this->contagionData($illnessName, $treated, 'senior_illnesses');

            $existingIllness = SeniorIllness::where('senior_id', $seniorId)
                ->get()
                ->first(fn ($item) => strtolower($this->normalizeIllnessName($item->illness_name)) === $normalized);

            if ($existingIllness) {
                $existingIllness->update(array_merge(['treatment_status' => $treated], $contagion));
            } else {
                SeniorIllness::create([
                    'senior_id' => $seniorId,
                    'illness_name' => $illnessName,
                    'treatment_status' => $treated,
                    ...$contagion,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $healthUpdate->illnessSnapshots()->create([
                'illness_name' => $illnessName,
                'treatment_status' => $treated,
                ...$this->contagionData($illnessName, $treated, 'senior_health_update_illnesses'),
                'created_at' => now(),
            ]);

            $seenIllnesses[$normalized] = true;
        }
    }

    protected function syncNewIllness(int $seniorId, array $newIllnessData, SeniorHealthUpdate $healthUpdate): void
    {
        $newIllnessName = $this->normalizeIllnessName((string) ($newIllnessData['name'] ?? ''));
        if ($newIllnessName === '') {
            return;
        }

        $seenKey = strtolower($newIllnessName);

        $existingInCurrentSubmission = $healthUpdate->illnessSnapshots()
            ->whereRaw('LOWER(illness_name) = ?', [$seenKey])
            ->exists();

        if ($existingInCurrentSubmission) {
            return;
        }

        $newStatus = in_array($newIllnessData['treatment_status'] ?? null, ['Oo', 'Hindi'], true)
            ? $newIllnessData['treatment_status']
            : 'Hindi';
        $contagion = $this->contagionData($newIllnessName, $newStatus, 'senior_illnesses');

        $existingIllness = SeniorIllness::where('senior_id', $seniorId)
            ->get()
            ->first(fn ($item) => strtolower($this->normalizeIllnessName($item->illness_name)) === $seenKey);

        if ($existingIllness) {
            $existingIllness->update(array_merge(['treatment_status' => $newStatus], $contagion));
        } else {
            SeniorIllness::create([
                'senior_id' => $seniorId,
                'illness_name' => $newIllnessName,
                'treatment_status' => $newStatus,
                ...$contagion,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $healthUpdate->illnessSnapshots()->create([
            'illness_name' => $newIllnessName,
            'treatment_status' => $newStatus,
            ...$this->contagionData($newIllnessName, $newStatus, 'senior_health_update_illnesses'),
            'created_at' => now(),
        ]);
    }

    protected function contagionData(string $illnessName, string $treatmentStatus, string $table): array
    {
        $assessment = SeniorIllness::contagionAssessment($illnessName);
        if ($treatmentStatus === 'Hindi' && $assessment['contagious_if_untreated'] === true) {
            $assessment['contagious_note'] = 'Untreated: potentially contagious. ' . $assessment['contagious_note'];
        }

        return array_filter(
            $assessment,
            fn ($column) => Schema::hasColumn($table, $column),
            ARRAY_FILTER_USE_KEY
        );
    }

    protected function normalizeIllnessName(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        return trim(preg_replace('/\s+/', ' ', (string) $value));
    }
}
