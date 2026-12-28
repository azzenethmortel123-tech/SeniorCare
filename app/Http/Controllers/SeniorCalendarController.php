<?php

namespace App\Http\Controllers;

use App\Models\SeniorIllness;
use App\Services\SeniorCalendar;
use App\Services\SystemSettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The senior's calendar ("Aking Kalendaryo") and emergency card. */
class SeniorCalendarController extends Controller
{
    public function index(Request $request)
    {
        $senior = $this->senior();
        $month = $this->month((string) $request->query('month', ''));
        $entries = SeniorCalendar::entries($senior, $month->copy()->startOfMonth()->startOfWeek(Carbon::SUNDAY), $month->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY));
        // "Coming up": the next dates outside the month on screen.
        $upcoming = SeniorCalendar::entries($senior, today(), today()->addDays(60))
            ->reject(fn ($item) => Carbon::parse($item['date'])->isSameMonth($month))->take(6);

        return view('senior.calendar', [
            'month' => $month,
            'weeks' => SeniorCalendar::month($month, $entries),
            'monthEntries' => $entries->filter(fn ($item) => Carbon::parse($item['date'])->isSameMonth($month))->groupBy('date'),
            'upcoming' => $upcoming,
            'prev' => $month->copy()->subMonthNoOverflow()->format('Y-m'),
            'next' => $month->copy()->addMonthNoOverflow()->format('Y-m'),
        ]);
    }

    /** The next six months as an .ics file: opens in the phone's calendar app. */
    public function ics()
    {
        $senior = $this->senior();
        $entries = SeniorCalendar::entries($senior, today(), today()->addMonths(6));

        return response(SeniorCalendar::ics($entries, 'OSCA SeniorCare'), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="seniorcare-kalendaryo.ics"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function emergencyCard()
    {
        return view('senior.emergency_card', self::cardData((int) session('senior_id')) + ['staff' => false]);
    }

    /** Staff print it for seniors without a phone: Encoder for any senior, Barangay for its own. */
    public function staffEmergencyCard(int $seniorId)
    {
        $query = DB::table('seniors')->where('id', $seniorId);
        if (session('role') === 'barangay_admin') {
            $barangayId = DB::table('barangay_admin_accounts')->where('id', session('admin_id'))->where('role', 'barangay_admin')
                ->where('status', 'Active')->whereNull('archived_at')->value('barangay_id');
            abort_unless($barangayId, 403);
            $query->where('barangay_id', $barangayId);
        }
        abort_unless($query->exists(), 404);

        return view('senior.emergency_card', self::cardData($seniorId) + ['staff' => true]);
    }

    public static function cardData(int $seniorId): array
    {
        $senior = DB::table('seniors')->where('id', $seniorId)->first();
        abort_unless($senior, 404);

        $health = Schema::hasTable('senior_health_profiles') ? DB::table('senior_health_profiles')->where('senior_id', $seniorId)->first() : null;
        $illnesses = Schema::hasTable('senior_illnesses')
            ? DB::table('senior_illnesses')->where('senior_id', $seniorId)->orderBy('illness_name')->pluck('illness_name')
                ->map(fn ($name) => SeniorIllness::standardList()[$name] ?? $name)->unique()->values()
            : collect();
        $barangay = $senior->barangay_id ? DB::table('barangays')->where('id', $senior->barangay_id)->value('name') : null;
        $sitio = !empty($senior->sitio_zone_id) && Schema::hasTable('sitio_zones')
            ? DB::table('sitio_zones')->where('id', $senior->sitio_zone_id)->value('name') : null;
        $photo = \App\Models\Senior::profilePhotoPath($seniorId);

        return [
            'senior' => $senior,
            'fullName' => preg_replace('/\s+/', ' ', trim("{$senior->first_name} " . ($senior->middle_name ?? '') . " {$senior->last_name}")),
            'age' => $senior->birthdate ? Carbon::parse($senior->birthdate)->age : null,
            'address' => collect([$sitio, $barangay ? 'Brgy. ' . $barangay : null, 'Bansud, Oriental Mindoro'])->filter()->implode(', '),
            'health' => $health,
            'illnesses' => $illnesses,
            'photoUrl' => $photo ? \App\Services\SeniorFiles::url($photo) : null,
            'officePhone' => SystemSettingsService::get('office_phone', ''),
            'missing' => collect([
                'blood_type' => empty($health?->blood_type) || $health->blood_type === 'Unknown',
                'contact' => empty($health?->emergency_contact_name) || empty($health?->emergency_contact_phone),
                'allergies' => !Schema::hasColumn('senior_health_profiles', 'allergies') || empty($health?->allergies),
            ])->filter()->keys()->all(),
        ];
    }

    private function senior(): object
    {
        $senior = DB::table('seniors')->where('id', (int) session('senior_id'))->first();
        abort_unless($senior, 404);

        return $senior;
    }

    private function month(string $value): Carbon
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $value, $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12) {
            $month = Carbon::create((int) $m[1], (int) $m[2], 1);
            // Two years back or ahead is enough.
            if ($month->between(today()->subYears(2), today()->addYears(2))) {
                return $month;
            }
        }

        return today()->startOfMonth();
    }
}
