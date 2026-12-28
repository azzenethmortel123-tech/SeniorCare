<?php

namespace App\Http\Controllers;

use App\Models\Senior;
use App\Models\SeniorHealthProfile;
use App\Models\SeniorIllness;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HealthProfileController extends Controller
{
    private const ASSISTANCE_TYPES = [
        'Medicine',
        'Hospitalization',
        'Shelter',
        'Subsistence-food',
        'Livelihood',
        'Wheelchair',
        'Crutches',
        'Cane',
        'Prosthesis',
        'Hearing Aid',
    ];

    public function showMine()
    {
        $senior = Senior::findOrFail(session('senior_id'));

        return $this->showProfile($senior, false);
    }

    public function updateMine(Request $request)
    {
        $senior = Senior::findOrFail(session('senior_id'));

        return $this->saveProfile($request, $senior, false);
    }

    public function showForAdmin(int $seniorId)
    {
        return $this->showProfile($this->adminSenior($seniorId), true);
    }

    public function updateForAdmin(Request $request, int $seniorId)
    {
        abort_unless(self::canEdit(), 403, 'Only the Encoder and the Barangay can change a health profile.');

        return $this->saveProfile($request, $this->adminSenior($seniorId), true);
    }

    /** Only the Encoder and the Barangay change a senior's health profile; the Head Admin views it. */
    public static function canEdit(): bool
    {
        return in_array(session('role'), ['encoder', 'barangay_admin'], true);
    }

    /** A Barangay admin may only open seniors of its own barangay. */
    private function adminSenior(int $seniorId): Senior
    {
        $query = Senior::query();
        if (session('role') === 'barangay_admin') {
            $barangayId = DB::table('barangay_admin_accounts')
                ->where('id', session('admin_id'))
                ->where('role', 'barangay_admin')
                ->where('status', 'Active')
                ->whereNull('archived_at')
                ->value('barangay_id');
            abort_unless($barangayId, 403, 'This account is not linked to a Barangay.');
            $query->where('barangay_id', $barangayId);
        }

        return $query->findOrFail($seniorId);
    }

    private function showProfile(Senior $senior, bool $isAdmin)
    {
        $healthProfile = $senior->healthProfile;
        $hasSubmittedProfile = $healthProfile !== null;
        $hasApprovedReview = $isAdmin && $healthProfile?->verified_at !== null;
        $canEdit = !$isAdmin || self::canEdit();
        $isEditing = $canEdit && (!$hasSubmittedProfile
            || ($isAdmin && !$hasApprovedReview)
            || request()->boolean('edit')
            || session()->has('_old_input'));
        $illnesses = $senior->illnesses()->orderBy('illness_name')->get();
        $illnessOptions = SeniorIllness::standardList();

        foreach ($illnesses as $illness) {
            if (!in_array($illness->illness_name, $illnessOptions, true)) {
                $illnessOptions[$illness->illness_name] = $illness->illness_name;
            }
        }

        $assistanceTypes = self::ASSISTANCE_TYPES;
        $assistances = $senior->assistances()->get()->keyBy('assistance_type');

        $view = $isAdmin && session('role') === 'barangay_admin' ? 'barangay.health_profile' : 'health.health_profile';

        return view($view, compact(
            'canEdit',
            'senior',
            'healthProfile',
            'hasSubmittedProfile',
            'isEditing',
            'illnesses',
            'illnessOptions',
            'assistanceTypes',
            'assistances',
            'isAdmin'
        ));
    }

    private function saveProfile(Request $request, Senior $senior, bool $isAdmin)
    {
        $validated = $request->validate([
            'blood_type' => 'nullable|in:A+,A-,B+,B-,AB+,AB-,O+,O-,Unknown',
            'maintenance_medicines' => 'nullable|string|max:5000',
            'allergies' => 'nullable|string|max:1000',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_relationship' => 'nullable|string|max:100',
            'emergency_contact_phone' => 'nullable|string|max:50',
            'illnesses' => 'nullable|array|max:30',
            'illnesses.*.illness_name' => 'required|string|max:50',
            'illnesses.*.selected' => 'nullable|boolean',
            'illnesses.*.treatment_status' => 'nullable|in:Oo,Hindi',
            'other_illness_name' => 'nullable|string|max:50',
            'other_illness_treatment' => 'nullable|in:Oo,Hindi',
            'assistances' => 'nullable|array',
            'assistances.*.received_gov' => 'nullable|boolean',
            'assistances.*.received_ngo' => 'nullable|boolean',
            'assistances.*.needed_gov' => 'nullable|boolean',
            'assistances.*.needed_ngo' => 'nullable|boolean',
            'verified' => 'nullable|boolean',
        ]);

        $selectedIllnesses = $this->selectedIllnesses($validated);
        foreach ($selectedIllnesses as $illness) {
            if (empty($illness['treatment_status'])) {
                $errorKey = $illness['field_key']
                    ? "illnesses.{$illness['field_key']}.treatment_status"
                    : 'other_illness_treatment';
                throw ValidationException::withMessages([
                    $errorKey => "Piliin kung ginagamot ang {$illness['illness_name']}.",
                ]);
            }
        }

        DB::transaction(function () use ($validated, $senior, $isAdmin, $selectedIllnesses) {
            $profile = SeniorHealthProfile::firstOrNew(['senior_id' => $senior->id]);
            $profile->fill([
                'blood_type' => $validated['blood_type'] ?? null,
                'maintenance_medicines' => $validated['maintenance_medicines'] ?? null,
            ] + (\Illuminate\Support\Facades\Schema::hasColumn('senior_health_profiles', 'allergies') ? ['allergies' => $validated['allergies'] ?? null] : []) + [
                'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,
                'emergency_contact_relationship' => $validated['emergency_contact_relationship'] ?? null,
                'emergency_contact_phone' => $validated['emergency_contact_phone'] ?? null,
            ]);

            if ($isAdmin) {
                $profile->verified_by = !empty($validated['verified']) ? session('admin_id') : null;
                $profile->verified_at = !empty($validated['verified']) ? now() : null;
            } else {
                $profile->verified_by = null;
                $profile->verified_at = null;
            }
            $profile->save();

            $senior->illnesses()->delete();
            foreach ($selectedIllnesses as $illnessData) {
                $assessment = SeniorIllness::contagionAssessment($illnessData['illness_name']);
                $note = $assessment['contagious_note'];
                if ($illnessData['treatment_status'] === 'Hindi' && $assessment['contagious_if_untreated'] === true) {
                    $note = 'Untreated: potentially contagious. ' . $note;
                }

                $senior->illnesses()->create([
                    'illness_name' => $illnessData['illness_name'],
                    'treatment_status' => $illnessData['treatment_status'],
                    'contagious_if_untreated' => $assessment['contagious_if_untreated'],
                    'contagious_note' => $note,
                ]);
            }
            $senior->has_illnesses = count($selectedIllnesses) > 0 ? 'Yes' : 'No';
            $senior->save();

            $senior->assistances()->delete();
            foreach (self::ASSISTANCE_TYPES as $type) {
                $flags = $validated['assistances'][$type] ?? [];
                $receivedGov = !empty($flags['received_gov']);
                $receivedNgo = !empty($flags['received_ngo']);
                $neededGov = !empty($flags['needed_gov']);
                $neededNgo = !empty($flags['needed_ngo']);

                if ($receivedGov || $receivedNgo || $neededGov || $neededNgo) {
                    $senior->assistances()->create([
                        'assistance_type' => $type,
                        'received_gov' => $receivedGov,
                        'received_ngo' => $receivedNgo,
                        'needed_gov' => $neededGov,
                        'needed_ngo' => $neededNgo,
                    ]);
                }
            }
        });

        // Recorded in the senior's "Activity & Changes" with who made the change.
        if ($isAdmin && \Illuminate\Support\Facades\Schema::hasTable('system_activity_logs')) {
            rescue(fn () => app(\App\Services\AuditLogService::class)->log(
                'health_profile_updated',
                'senior',
                $senior->id,
                trim($senior->first_name . ' ' . $senior->last_name),
                'Health profile updated'
                    . (!empty($validated['verified']) ? ' and marked verified' : '')
                    . ' (' . (session('role') === 'barangay_admin' ? 'Barangay Admin' : 'Encoder') . ').'
            ));
        }

        $route = $isAdmin
            ? ['admin.health-profile.show', array_filter(['seniorId' => $senior->id, 'frame' => request()->boolean('frame') ? 1 : null])]
            : ['senior.health_profile'];
        $message = $isAdmin
            ? 'Health profile reviewed and updated.'
            : 'Na-save ang iyong Health Profile. Maaari mo itong baguhin anumang oras.';

        return redirect()->route(...$route)->with('status', $message);
    }

    private function selectedIllnesses(array $validated): array
    {
        $selected = [];
        foreach ($validated['illnesses'] ?? [] as $key => $data) {
            if (!empty($data['selected'])) {
                $name = trim(preg_replace('/\s+/', ' ', $data['illness_name']));
                $selected[mb_strtolower($name)] = [
                    'illness_name' => $name,
                    'treatment_status' => $data['treatment_status'] ?? null,
                    'field_key' => $key,
                ];
            }
        }

        $otherName = trim(preg_replace('/\s+/', ' ', $validated['other_illness_name'] ?? ''));
        if ($otherName !== '') {
            $selected[mb_strtolower($otherName)] = [
                'illness_name' => $otherName,
                'treatment_status' => $validated['other_illness_treatment'] ?? null,
                'field_key' => null,
            ];
        }

        return $selected;
    }
}
