<?php

namespace App\Services;

use App\Models\Senior;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Editing a senior's information (Encoder and Barangay only). Every save is
 * logged with who changed it and what changed, old → new.
 */
class SeniorInfoEdit
{
    public const LABELS = [
        'last_name' => 'Last name',
        'first_name' => 'First name',
        'middle_name' => 'Middle name',
        'birthdate' => 'Birthdate',
        'birthplace' => 'Birthplace',
        'gender' => 'Sex',
        'civil_status' => 'Civil status',
        'spouse_name' => 'Spouse name',
        'barangay_id' => 'Barangay',
        'education_level' => 'Education',
        'annual_income' => 'Annual income',
        'email' => 'Email',
        'phone' => 'Phone',
        'ip_status' => 'IP',
        'social_pensioner' => 'Social pensioner',
        'sss_gsis_pvao' => 'SSS/GSIS/PVAO',
        'is_pwd' => 'PWD',
        'remarks' => 'Remarks',
    ];

    /** Validates and saves. A Barangay cannot move a senior to another barangay. */
    public static function apply(Request $request, Senior $senior, bool $lockBarangay = false): array
    {
        $data = $request->validate([
            'last_name' => 'required|string|max:255',
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'birthdate' => 'required|date_format:Y-m-d|before_or_equal:today',
            'birthplace' => 'required|string|max:255',
            'gender' => ['required', Rule::in(['Male', 'Female'])],
            'civil_status' => 'nullable|string|max:100',
            'spouse_name' => 'nullable|string|max:255',
            'barangay_id' => $lockBarangay ? 'nullable' : 'required|exists:barangays,id',
            'education_level' => 'nullable|string|max:100',
            'annual_income' => 'nullable|string|max:255',
            'email' => ['nullable', 'email', 'max:255', Rule::unique('seniors', 'email')->ignore($senior->id)],
            'phone' => 'nullable|string|max:255',
            'ip_status' => ['nullable', Rule::in(['Yes', 'No'])],
            'social_pensioner' => ['nullable', Rule::in(['Yes', 'No'])],
            'sss_gsis_pvao' => ['nullable', Rule::in(['Yes', 'No'])],
            'is_pwd' => 'nullable|boolean',
            'remarks' => 'nullable|string|max:255',
        ]);

        if ($lockBarangay) {
            $data['barangay_id'] = $senior->barangay_id;
        }
        $data['age'] = \Carbon\Carbon::parse($data['birthdate'])->age;
        $data['is_pwd'] = $request->boolean('is_pwd');

        $changes = self::changes($senior, $data);
        $senior->update($data);

        if ($changes && Schema::hasTable('system_activity_logs')) {
            rescue(fn () => app(AuditLogService::class)->log(
                'senior_info_updated',
                'senior',
                $senior->id,
                trim($senior->first_name . ' ' . $senior->last_name),
                'Changed ' . implode('; ', $changes) . ' (' . self::roleLabel() . ')'
            ));
        }

        return $changes;
    }

    /** "Field: old → new" for every field that really changed. */
    public static function changes(Senior $senior, array $data): array
    {
        $changes = [];
        foreach (self::LABELS as $field => $label) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            $old = self::display($field, $senior->getRawOriginal($field));
            $new = self::display($field, $data[$field]);
            if ($old !== $new) {
                $changes[] = $label . ': ' . ($old === '' ? '(blank)' : $old) . ' → ' . ($new === '' ? '(blank)' : $new);
            }
        }

        return $changes;
    }

    private static function display(string $field, $value): string
    {
        if ($value === null) {
            return '';
        }

        return match ($field) {
            'birthdate' => rescue(fn () => \Carbon\Carbon::parse($value)->format('M d, Y'), (string) $value, false),
            'is_pwd' => (bool) $value ? 'Yes' : 'No',
            'barangay_id' => (string) (\Illuminate\Support\Facades\DB::table('barangays')->where('id', $value)->value('name') ?? $value),
            default => trim((string) $value),
        };
    }

    private static function roleLabel(): string
    {
        return match (session('role')) {
            'barangay_admin' => 'Barangay Admin',
            'encoder' => 'Encoder',
            default => 'Admin',
        };
    }
}
