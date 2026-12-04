<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data for the chatbot's guided answers, read straight from the system: the services grouped by
 * classification, one service's requirements, and the signed-in senior's own requests with a plain
 * Tagalog explanation of each status. No outside AI is used.
 */
class AssistantGuide
{
    /** Plain explanation of each request step, shown to the senior. */
    private const STEP_TEXT = [
        'Pending' => 'Natanggap na ang iyong request at naghihintay pang suriin ng OSCA.',
        'Verified' => 'Nasuri na ang iyong mga dokumento at tama ang mga ito.',
        'Endorsed' => 'Na-endorse na ang iyong request para sa susunod na release.',
        'Received' => 'Tinanggap na ng Federation ang iyong request at sinusuri ang mga dokumento.',
        'Forwarded' => 'Naipasa na ang iyong request sa susunod na opisina para maaprubahan.',
        "At Mayor's Office" => 'Nasa Mayor\'s Office na ang iyong request para sa pag-apruba.',
        'Ready for Pickup' => 'Handa nang kunin! Pumunta sa opisina dala ang iyong valid ID o OSCA ID.',
        'Claimed' => 'Nakuha mo na ito. Salamat po!',
        'Completed' => 'Tapos na ang iyong request.',
        'Rejected' => 'Hindi naaprubahan ang iyong request.',
        'Cancelled' => 'Kinansela ang request na ito.',
    ];

    /** The 4-step progress shown for a request (same as the senior home). */
    private const PROGRESS = ['Pending' => 1, 'Verified' => 2, 'Endorsed' => 2, 'Received' => 2, 'Forwarded' => 3, "At Mayor's Office" => 3, 'Ready for Pickup' => 4, 'Claimed' => 4, 'Completed' => 4];

    private const REGISTRATION_TEXT = [
        'Pending' => 'Naghihintay pang suriin ng iyong Barangay ang iyong registration.',
        'Interview' => 'Kailangan mo munang dumaan sa interview bago ma-approve.',
        'Approved' => 'Approved na ang iyong registration. Aktibo ang iyong account.',
        'Rejected' => 'Hindi naaprubahan ang iyong registration.',
    ];

    /** Services the senior can apply for, grouped by classification. */
    public static function services(): array
    {
        $groups = [];
        foreach (rescue(fn () => ServiceCatalog::all(), [], false) as $slug => $service) {
            $group = $service['classification'] ?: 'Other services';
            $groups[$group][] = ['slug' => (string) $slug, 'title' => $service['title']];
        }

        return collect($groups)->map(fn ($items, $name) => ['name' => $name, 'services' => $items])->values()->all();
    }

    public static function service(string $slug): ?array
    {
        $service = rescue(fn () => ServiceCatalog::find($slug), null, false);
        if (!$service || empty($service['visible'])) {
            return null;
        }

        return [
            'slug' => $slug,
            'title' => $service['title'],
            'description' => trim((string) $service['description']),
            'office' => $service['office'],
            'location' => $service['location'],
            'age' => $service['age_label'] ?? null,
            'requirements' => array_values($service['requirements']),
            'form' => $service['form_name'],
        ];
    }

    /** The senior's registration status and service requests, newest first. */
    public static function requests(int $seniorId): array
    {
        $senior = DB::table('seniors')->where('id', $seniorId)->first();
        $items = Schema::hasTable('service_applications')
            ? DB::table('service_applications')->where('senior_id', $seniorId)->orderByDesc('created_at')->limit(10)
                ->get(['id', 'service_name', 'step_status', 'status', 'created_at'])
                ->map(fn ($row) => [
                    'id' => $row->id,
                    'service' => $row->service_name,
                    'step' => self::stepOf($row),
                    'date' => $row->created_at ? \Carbon\Carbon::parse($row->created_at)->format('M d, Y') : null,
                ])->all()
            : [];

        return [
            'registration' => $senior ? [
                'status' => $senior->status,
                'text' => self::REGISTRATION_TEXT[$senior->status] ?? 'Ang status ng iyong registration ay ' . $senior->status . '.',
            ] : null,
            'items' => $items,
        ];
    }

    public static function request(int $seniorId, int $id): ?array
    {
        if (!Schema::hasTable('service_applications')) {
            return null;
        }
        $row = DB::table('service_applications')->where('senior_id', $seniorId)->where('id', $id)->first();
        if (!$row) {
            return null;
        }
        $step = self::stepOf($row);
        $notes = [];
        if ($step === 'Rejected' && filled($row->reject_reason ?? null)) {
            $notes[] = 'Dahilan: ' . $row->reject_reason;
        }
        if (filled($row->document_request ?? null) && empty($row->document_request_fulfilled_at ?? null)) {
            $notes[] = 'May hinihinging dokumento: ' . $row->document_request . '. I-upload ito sa My Applications.';
        }
        if (filled($row->remarks ?? null) && $step !== 'Rejected') {
            $notes[] = 'Paalala mula sa OSCA: ' . $row->remarks;
        }

        return [
            'id' => $row->id,
            'service' => $row->service_name,
            'step' => $step,
            'text' => self::STEP_TEXT[$step] ?? 'Ang kasalukuyang status ay ' . $step . '.',
            'progress' => self::PROGRESS[$step] ?? null,
            'notes' => $notes,
            'applied' => $row->created_at ? \Carbon\Carbon::parse($row->created_at)->format('M d, Y') : null,
            'updated' => $row->updated_at ? \Carbon\Carbon::parse($row->updated_at)->diffForHumans() : null,
        ];
    }

    private static function stepOf(object $row): string
    {
        return (string) ($row->step_status ?: ($row->status ?: 'Pending'));
    }
}
