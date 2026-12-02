<?php

namespace App\Http\Controllers;

use App\Services\SystemSettingsService;
use Illuminate\Http\Request;

/** Saves the description printed on the cover page of a report, one per report page. */
class ReportCoverController extends Controller
{
    /** Setting key for a report page, or null when the page is not a report. */
    public static function keyFor(?string $routeName): ?string
    {
        if (!$routeName || !preg_match('/^[a-z0-9_.]{1,80}$/i', $routeName)) {
            return null;
        }

        return 'report_cover.' . $routeName;
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:100', 'regex:/^report_cover\.[a-z0-9_.]+$/i'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        SystemSettingsService::set($data['key'], trim((string) ($data['description'] ?? '')));

        return response()->json(['saved' => true]);
    }
}
