<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PhilHealth membership of a senior, and the recommendation to apply when they have none.
 * The PhilHealth service is read from the services the OSCA Head set up (any active service with
 * "PhilHealth" in its title), so nothing is tied to a fixed id.
 */
class PhilHealthAdvice
{
    /** Application statuses that no longer count as "already applied". */
    private const ENDED = ['Rejected', 'Cancelled', 'Canceled', 'Denied', 'Withdrawn'];

    public static function ready(): bool
    {
        return Schema::hasColumn('seniors', 'has_philhealth');
    }

    public static function label(?string $value): string
    {
        return match ($value) {
            'Yes' => 'Has PhilHealth',
            'No' => 'No PhilHealth yet',
            default => 'Not recorded',
        };
    }

    public static function badge(?string $value): string
    {
        return match ($value) {
            'Yes' => 'text-bg-success',
            'No' => 'text-bg-warning',
            default => 'text-bg-secondary',
        };
    }

    /** The PhilHealth service seniors can apply for: ['slug' => ..., 'title' => ...] or null when none is set up. */
    public static function service(): ?array
    {
        foreach (ServiceCatalog::all() as $slug => $service) {
            if (stripos($service['title'] . ' ' . $slug, 'philhealth') !== false) {
                return ['slug' => $slug, 'title' => $service['title']];
            }
        }

        return null;
    }

    /** The senior's PhilHealth application that is still being processed, if any. */
    public static function openApplication(int $seniorId): ?object
    {
        if (!Schema::hasTable('service_applications')) {
            return null;
        }
        $service = self::service();

        return DB::table('service_applications')
            ->where('senior_id', $seniorId)
            ->whereNotIn('status', self::ENDED)
            ->where(function ($q) use ($service) {
                $q->where('service_name', 'like', '%PhilHealth%');
                if ($service) {
                    $q->orWhere('service_slug', $service['slug']);
                }
            })
            ->orderByDesc('id')
            ->first(['id', 'status', 'service_name', 'applied_at', 'created_at']);
    }

    /** True when the system should recommend applying for PhilHealth. */
    public static function needs(?object $senior): bool
    {
        return $senior && self::ready() && ($senior->has_philhealth ?? null) === 'No';
    }

    /** "12-345678901-2" from any way the 12 digits were typed. */
    public static function formatNumber(?string $number): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $number);

        return strlen($digits) === 12 ? substr($digits, 0, 2) . '-' . substr($digits, 2, 9) . '-' . substr($digits, 11) : ($digits ?: null);
    }

    /** Validation rules shared by registration and the record update. */
    public static function rules(): array
    {
        return [
            'has_philhealth' => ['nullable', 'in:Yes,No'],
            'philhealth_no' => ['nullable', 'string', 'max:20', 'regex:/^\D*(\d\D*){12}$/'],
        ];
    }

    public static function messages(): array
    {
        return [
            'has_philhealth.in' => 'Choose Yes or No for PhilHealth.',
            'philhealth_no.regex' => 'The PhilHealth number has 12 digits (e.g. 12-345678901-2).',
        ];
    }
}
