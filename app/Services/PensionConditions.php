<?php

namespace App\Services;

use App\Models\Senior;
use Illuminate\Support\Facades\Schema;

/**
 * The four DSWD Social Pension conditions (RA 11916). The Barangay asks them at the interview;
 * seniors no longer answer pension or income questions when they register.
 * They are only for the DSWD Social Pension, not for the age-based incentives.
 */
class PensionConditions
{
    /** Form field => [column, question, the answer that meets the condition]. */
    public const QUESTIONS = [
        'frail' => ['social_pension_frail_sickly_or_disabled', 'Is the senior frail, sickly, or a person with disability?', 'Yes'],
        'has_pension' => ['social_pension_no_other_pension', 'Does the senior have a pension from SSS, GSIS, PVAO, AFP/PNP or a private company?', 'No'],
        'has_income' => ['social_pension_no_permanent_income', 'Does the senior have a regular income?', 'No'],
        'has_support' => ['social_pension_no_regular_family_support', 'Does the senior get regular support from family?', 'No'],
    ];

    public static function ready(): bool
    {
        return Schema::hasColumns('seniors', [...array_column(self::QUESTIONS, 0), 'social_pension_verified_by', 'social_pension_verified_at']);
    }

    public static function rules(): array
    {
        $rules = ['pension_conditions' => 'required|array'];
        foreach (array_keys(self::QUESTIONS) as $field) {
            $rules["pension_conditions.{$field}"] = 'required|in:Yes,No';
        }

        return $rules;
    }

    public static function messages(): array
    {
        return [
            'pension_conditions.required' => 'Answer the four Social Pension questions.',
            'pension_conditions.*.required' => 'Answer all four Social Pension questions.',
            'pension_conditions.*.in' => 'Choose Yes or No for each Social Pension question.',
        ];
    }

    /** Puts the answers on the record (the caller saves). */
    public static function fill(Senior $senior, array $answers, ?int $adminId): void
    {
        foreach (self::QUESTIONS as $field => [$column, , $meets]) {
            $senior->{$column} = $answers[$field] === $meets;
        }
        $senior->social_pension_verified_by = $adminId;
        $senior->social_pension_verified_at = now();
        // "Pension from other sources" on the masterlist, its filters and exports.
        $senior->sss_gsis_pvao = $answers['has_pension'];
    }

    /** @return array<string, ?string> field => Yes, No or null when not answered yet */
    public static function answers(object $senior): array
    {
        $answers = [];
        foreach (self::QUESTIONS as $field => [$column, , $meets]) {
            $value = $senior->{$column} ?? null;
            $answers[$field] = $value === null ? null : ((bool) $value ? $meets : ($meets === 'Yes' ? 'No' : 'Yes'));
        }

        return $answers;
    }

    /** How many of the four are met; null until all are answered. */
    public static function met(object $senior): ?int
    {
        $values = array_map(fn ($question) => $senior->{$question[0]} ?? null, self::QUESTIONS);

        return in_array(null, $values, true) ? null : count(array_filter($values));
    }
}
