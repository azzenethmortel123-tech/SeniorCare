<?php

namespace App\Http\Controllers;

use App\Models\Senior;
use App\Services\AuditLogService;
use App\Services\PhilHealthAdvice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The Barangay (for its own seniors) or the Encoder records whether a senior has PhilHealth, once OSCA
 * has confirmed it. Seniors without PhilHealth are recommended to apply through the PhilHealth service.
 */
class SeniorPhilhealthController extends Controller
{
    public function update(Request $request, int $id, AuditLogService $audit)
    {
        abort_unless(PhilHealthAdvice::ready(), 409, 'Run the PhilHealth SQL (database/sql/2026_12_09_senior_philhealth.sql) first.');
        $data = $request->validate(['has_philhealth' => ['required', 'in:Yes,No']] + PhilHealthAdvice::rules(), PhilHealthAdvice::messages());

        $senior = Senior::query()->findOrFail($id);
        if (session('role') === 'barangay_admin') {
            $barangayId = DB::table('barangay_admin_accounts')->where('id', session('admin_id'))->value('barangay_id');
            abort_unless($barangayId && (int) $senior->barangay_id === (int) $barangayId, 403);
        }

        $has = $data['has_philhealth'] === 'Yes';
        DB::table('seniors')->where('id', $senior->id)->update([
            'has_philhealth' => $data['has_philhealth'],
            'philhealth_no' => $has ? PhilHealthAdvice::formatNumber($data['philhealth_no'] ?? null) : null,
            'philhealth_updated_by' => session('full_name') ?: (session('role') === 'barangay_admin' ? 'Barangay Admin' : 'Encoder'),
            'philhealth_updated_at' => now(),
        ]);

        $audit->log(
            'senior_philhealth_updated',
            'senior',
            $senior->id,
            "{$senior->last_name}, {$senior->first_name}",
            $has ? 'Recorded as a PhilHealth member.' : 'Recorded as having no PhilHealth yet.'
        );

        return back()->with('success', $has ? 'Saved: this senior has PhilHealth.' : 'Saved: no PhilHealth yet. The senior will be advised to apply.');
    }
}
