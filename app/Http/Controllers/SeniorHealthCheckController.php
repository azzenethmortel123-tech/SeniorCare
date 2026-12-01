<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Senior;
use App\Models\SeniorIllness;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Saves the health check that pops up after a senior signs in. */
class SeniorHealthCheckController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'illnesses' => 'nullable|array|max:40',
            'illnesses.*.name' => 'required|string|max:50',
            'illnesses.*.selected' => 'nullable|boolean',
            'illnesses.*.treatment_status' => 'nullable|in:Oo,Hindi',
            'other_illness_name' => 'nullable|string|max:50',
            'other_illness_treatment' => 'nullable|in:Oo,Hindi',
            'no_illness' => 'nullable|boolean',
            'mobility_status' => [Schema::hasColumn('seniors', 'mobility_status') ? 'required' : 'nullable', Rule::in(array_keys(\App\Models\Senior::MOBILITY))],
        ], ['mobility_status.required' => __('Choose how well you can walk.')]);

        $selected = collect($data['illnesses'] ?? [])
            ->filter(fn ($illness) => !empty($illness['selected']))
            ->map(fn ($illness) => ['name' => trim($illness['name']), 'treatment_status' => $illness['treatment_status'] ?? null]);
        $other = trim(preg_replace('/\s+/', ' ', $data['other_illness_name'] ?? ''));
        if ($other !== '') {
            $selected->push(['name' => $other, 'treatment_status' => $data['other_illness_treatment'] ?? null]);
        }
        $selected = $selected->unique(fn ($illness) => mb_strtolower($illness['name']))->values();

        if ($selected->isEmpty() && empty($data['no_illness'])) {
            throw ValidationException::withMessages(['illnesses' => __('Choose your illnesses, or tick "I have no illness".')]);
        }
        foreach ($selected as $illness) {
            if (empty($illness['treatment_status'])) {
                throw ValidationException::withMessages(['illnesses' => __('Answer if :name is being treated.', ['name' => $illness['name']])]);
            }
        }

        $senior = Senior::findOrFail(session('senior_id'));
        $contagiousUntreated = [];
        DB::transaction(function () use ($senior, $selected, &$contagiousUntreated) {
            $senior->illnesses()->delete();
            foreach ($selected as $illness) {
                $assessment = SeniorIllness::contagionAssessment($illness['name']);
                $untreatedContagious = $illness['treatment_status'] === 'Hindi' && $assessment['contagious_if_untreated'] === true;
                $senior->illnesses()->create([
                    'illness_name' => $illness['name'],
                    'treatment_status' => $illness['treatment_status'],
                    'contagious_if_untreated' => $assessment['contagious_if_untreated'],
                    'contagious_note' => ($untreatedContagious ? 'Untreated: potentially contagious. ' : '') . $assessment['contagious_note'],
                ]);
                if ($illness['treatment_status'] === 'Hindi' && $assessment['contagious_if_untreated'] !== false) {
                    $contagiousUntreated[] = $illness['name'];
                }
            }
            $senior->has_illnesses = $selected->isEmpty() ? 'No' : 'Yes';
            $senior->health_check_at = now();
            if (!empty($data['mobility_status'])) {
                $senior->mobility_status = $data['mobility_status'];
            }
            $senior->save();
        });

        if ($contagiousUntreated) {
            // Names stay out of the notice: the details are on the Head-only Health Monitoring page.
            Notification::notifyAdminsForRole(
                'head_admin',
                'health_priority_flag',
                'Priority health check-up',
                "{$senior->last_name}, {$senior->first_name} reported an untreated illness that needs priority review. See Health Monitoring.",
                route('admin.reports.health', ['level' => 'urgent'])
            );
        }

        return back()->with('success', __('Thank you. Your health information was saved.'));
    }
}
