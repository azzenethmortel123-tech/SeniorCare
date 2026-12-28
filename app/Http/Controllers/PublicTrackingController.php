<?php

namespace App\Http\Controllers;

use App\Services\ApplicationRouting;
use App\Services\ApplicationTracking;
use App\Services\PickupSchedule;
use App\Services\SeniorApplicationProgress;
use App\Services\SeniorIncentives;
use App\Services\ServiceCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Status of an application without logging in, for a senior or family without an account: the
 * tracking number (printed on the slip) plus the senior's birthdate. Only the simple steps are shown,
 * never personal details (initials only). Wrong tries are limited per tracking number and per device.
 */
class PublicTrackingController extends Controller
{
    private const MAX_TRIES = 5;

    public function form(Request $request)
    {
        app()->setLocale('tl');

        return view('track', ['number' => (string) $request->query('no', ''), 'result' => null]);
    }

    public function check(Request $request)
    {
        app()->setLocale('tl');
        $data = $request->validate([
            'tracking' => 'required|string|max:40',
            'birthdate' => 'required|date|before:today',
        ], [
            'tracking.required' => 'Ilagay ang tracking number.',
            'birthdate.required' => 'Ilagay ang birthday ng senior.',
            'birthdate.date' => 'Hindi tamang petsa ang birthday.',
            'birthdate.before' => 'Hindi tamang petsa ang birthday.',
        ]);

        $parsed = ApplicationTracking::parse($data['tracking']);
        $key = 'public-track:' . ($parsed[0] ?? 'x');
        if (RateLimiter::tooManyAttempts($key, self::MAX_TRIES)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->withInput()->withErrors(['tracking' => "Masyadong maraming maling subok. Subukan ulit pagkalipas ng {$minutes} minuto."]);
        }

        $application = ApplicationTracking::find($data['tracking']);
        $birthdate = $application ? \Illuminate\Support\Facades\DB::table('seniors')->where('id', $application->senior_id)->value('birthdate') : null;
        if (!$application || !$birthdate || !Carbon::parse($birthdate)->isSameDay(Carbon::parse($data['birthdate']))) {
            RateLimiter::hit($key, 3600);

            return back()->withInput()->withErrors(['tracking' => 'Walang nakitang aplikasyon na tugma sa tracking number at birthday. Tingnan ulit ang papel (slip) o magtanong sa Barangay o OSCA.']);
        }
        RateLimiter::clear($key);

        $service = SeniorIncentives::service($application->service_slug) ?? ServiceCatalog::find($application->service_slug) ?? [];
        $progress = SeniorApplicationProgress::for($application, $service['requirements'] ?? []);
        $initials = collect([$application->first_name, $application->last_name])
            ->map(fn ($name) => mb_strtoupper(mb_substr(trim((string) $name), 0, 1)) . '.')->implode(' ');

        return view('track', [
            'number' => ApplicationTracking::number($application),
            'result' => (object) [
                'tracking' => ApplicationTracking::number($application),
                'service' => $application->service_name,
                'initials' => $initials,
                'progress' => $progress,
                'office' => ApplicationRouting::office($application->service_slug),
                'filed' => Carbon::parse($application->applied_at ?? $application->created_at),
                'updated' => Carbon::parse($application->updated_at ?? $application->created_at),
                'pickup' => $application->step_status === 'Ready for Pickup' ? PickupSchedule::tagalog($application) : null,
                'reason' => $application->step_status === 'Rejected' ? ($application->reject_reason ?? null) : null,
            ],
        ]);
    }
}
