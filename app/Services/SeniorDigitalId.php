<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The senior's digital OSCA ID (front and back of the Bansud OSCA ID card), filled from their record.
 * Shown only to an approved, active senior who already has an OSCA ID number.
 */
class SeniorDigitalId
{
    public const BENEFITS = [
        'free medical/dental, diagnostic & laboratory service in all government facilities',
        '20% discount for medicines',
        '20% discount in hotels, restaurants & recreation centers',
        '20% discount in theaters, cinema houses and concert halls',
        '20% discount in medical/dental services, diagnostic & laboratory fees in private facilities',
        '20% discount in fare for domestic air, sea travel and public land transportation',
        '5% discount in basic necessities and prime commodities',
        '12% VAT-exemption on the purchase of goods & services which are entitled to the 20% discount',
        '5% discount for the monthly utilization of water and electricity, provided that the water and electricity meter bases are under the name of the senior citizens',
    ];

    /** Optional municipal seal; place the file at public/assets/img/bansud-seal.png to show it. */
    public const SEAL_PATH = 'assets/img/bansud-seal.png';

    public static function eligible(object $senior): bool
    {
        return filled($senior->osca_id_no ?? null)
            && ($senior->status ?? null) === 'Approved'
            && (int) ($senior->active ?? 1) === 1
            && empty($senior->is_deceased);
    }

    public static function for(object $senior): ?array
    {
        if (!self::eligible($senior)) {
            return null;
        }

        $birthdate = !empty($senior->birthdate) ? rescue(fn () => Carbon::parse($senior->birthdate), null, false) : null;
        $barangay = data_get($senior, 'barangay.name')
            ?? (!empty($senior->barangay_id) ? DB::table('barangays')->where('id', $senior->barangay_id)->value('name') : null);
        $sitio = data_get($senior, 'sitioZone.name')
            ?? (!empty($senior->sitio_zone_id) && Schema::hasTable('sitio_zones') ? DB::table('sitio_zones')->where('id', $senior->sitio_zone_id)->value('name') : null);
        if ($sitio && $barangay && strcasecmp(trim($sitio), trim($barangay)) === 0) {
            $sitio = null;
        }
        $street = trim((string) ($senior->address_line ?? ''));
        $address = collect([$street, $sitio, $barangay ? 'Brgy. ' . $barangay : null])
            ->filter(fn ($part) => filled($part))
            ->unique()
            ->implode(', ');

        $issuedAt = self::issuedOn($senior);

        return [
            'controlNo' => $senior->osca_id_no,
            'dateIssued' => $issuedAt ? Carbon::parse($issuedAt)->format('F d, Y') : null,
            'name' => mb_strtoupper(trim(implode(' ', array_filter([$senior->first_name ?? '', $senior->middle_name ?? '', $senior->last_name ?? ''])))),
            'address' => mb_strtoupper($address),
            'birth' => $birthdate ? $birthdate->format('F d, Y') . ' / ' . $birthdate->age : (filled($senior->age ?? null) ? (string) $senior->age : null),
            'sex' => match (strtolower((string) ($senior->gender ?? ''))) {
                'male', 'lalaki' => 'MALE',
                'female', 'babae' => 'FEMALE',
                default => mb_strtoupper((string) ($senior->gender ?? '')),
            },
            'photo' => ($path = \App\Models\Senior::profilePhotoPath($senior->id)) ? SeniorFiles::url($path) : null,
            'initials' => mb_strtoupper(mb_substr((string) ($senior->first_name ?? ''), 0, 1) . mb_substr((string) ($senior->last_name ?? ''), 0, 1)),
            'officials' => [
                self::official('office_leader', '%OSCA Head%', 'OSCA HEAD'),
                self::official('executive', '%Mayor%', 'MUNICIPAL MAYOR', 'HON. '),
            ],
            'seal' => file_exists(public_path(self::SEAL_PATH)) ? asset(self::SEAL_PATH) : null,
        ];
    }

    /**
     * The "Date Issued" on the physical card: the saved date, else the day the system made the ID
     * (marked ready for pickup, or its number given). Null when nobody has recorded it yet.
     */
    public static function issuedOn(object $senior): ?string
    {
        if (!empty($senior->osca_id_issued_on)) {
            return (string) $senior->osca_id_issued_on;
        }
        if (!Schema::hasTable('senior_id_handoffs')) {
            return null;
        }
        $handoff = DB::table('senior_id_handoffs')->where('senior_id', $senior->id)->orderBy('id')->first();

        return $handoff ? ($handoff->id_ready_at ?? $handoff->created_at ?? null) : null;
    }

    /** Name block under the benefits list, e.g. ['name' => 'HON. RONALDO M. MORADA', 'position' => 'MUNICIPAL MAYOR']. */
    private static function official(string $group, string $position, string $fallbackTitle, string $prefix = ''): array
    {
        $row = Schema::hasTable('osca_members')
            ? DB::table('osca_members')
                ->where('group_key', $group)
                ->where('position', 'like', $position)
                ->whereNull('archived_at')
                ->orderBy('id')
                ->first(['member_name', 'position'])
            : null;
        $name = trim((string) ($row->member_name ?? ''));

        return [
            'name' => $name !== '' ? mb_strtoupper((str_starts_with(mb_strtoupper($name), 'HON') ? '' : $prefix) . $name) : null,
            'position' => mb_strtoupper(trim((string) ($row->position ?? '')) ?: $fallbackTitle),
        ];
    }
}
