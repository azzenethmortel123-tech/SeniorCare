<?php

namespace App\Http\Controllers;

use App\Services\PensionConditions;
use App\Services\SeniorIncentives;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use App\Http\Controllers\Concerns\RegistersSeniors;
use App\Models\Senior;
use App\Models\SeniorArchiveRequest;
use App\Models\SeniorStatusLog;
use App\Models\Notification;
use App\Services\SeniorApprovalCheck;
use App\Mail\SeniorStatusChangedMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Services\SocialPensionRosterService;

class BarangayController extends Controller
{
    use RegistersSeniors;

    /**
     * Ang eksaktong dahilan na naka-save sa `deactivation_reason` kapag
     * na-archive ang isang senior. Ginagamit din ito para i-detect kung
     * "archived" (deceased/transferred) ang isang record, hindi lang
     * basta-basta deactivated.
     */
    public const REASON_DECEASED    = 'Deceased';
    public const REASON_TRANSFERRED = 'Transferred';

    private function isArchivedReason(?string $reason): bool
    {
        $normalized = strtolower(trim((string) ($reason ?? '')));

        if ($normalized === '') {
            return false;
        }

        return str_contains($normalized, 'deceased')
            || str_contains($normalized, 'pumanaw')
            || str_contains($normalized, 'namatay')
            || str_contains($normalized, 'transfer')
            || str_contains($normalized, 'lumipat');
    }

    private function barangayContext(): array
    {
        $account = DB::table('barangay_admin_accounts')
            ->where('id', session('admin_id'))
            ->where('role', 'barangay_admin')
            ->where('status', 'Active')
            ->whereNull('archived_at')
            ->first(['barangay_id']);
        abort_if(!$account || !$account->barangay_id, 403, 'This account is not linked to a Barangay.');

        $barangayId = (int) $account->barangay_id;
        $barangayName = DB::table('barangays')->where('id', $barangayId)->value('name') ?: 'Barangay';

        return [$barangayId, $barangayName];
    }

    private function pensionBarangayContext(): array
    {
        $account = DB::table('barangay_admin_accounts')
            ->where('id', session('admin_id'))
            ->where('role', 'barangay_admin')
            ->where('status', 'Active')
            ->whereNull('archived_at')
            ->first(['barangay_id']);
        abort_if(!$account || !$account->barangay_id, 403, 'This account is not assigned to a Barangay.');

        $barangay = DB::table('barangays')->where('id', $account->barangay_id)->first(['name']);

        return [(int) $account->barangay_id, $barangay->name ?? 'Barangay'];
    }

    /**
     * Isang senior ay itinuturing na "naka-archive" kapag active=0 AT ang
     * dahilan ng pag-deactivate ay Deceased o Transferred (hindi basta
     * generic deactivation).
     */
    private function scopeNotArchived($query)
    {
        // Itago sa working list ang mga naka-archive na (active=0 + Deceased/Transferred).
        return $query->where(function ($q) {
            $q->where('active', 1)
              ->orWhere(function ($sub) {
                  $sub->where('active', 0)
                      ->where(function ($nested) {
                          $nested->whereRaw('LOWER(COALESCE(deactivation_reason, "")) NOT LIKE ?', ['%' . strtolower(self::REASON_DECEASED) . '%'])
                              ->whereRaw('LOWER(COALESCE(deactivation_reason, "")) NOT LIKE ?', ['%' . strtolower(self::REASON_TRANSFERRED) . '%'])
                              ->whereRaw('LOWER(COALESCE(deactivation_reason, "")) NOT LIKE ?', ['%transfer%'])
                              ->whereRaw('LOWER(COALESCE(deactivation_reason, "")) NOT LIKE ?', ['%lumipat%'])
                              ->whereRaw('LOWER(COALESCE(deactivation_reason, "")) NOT LIKE ?', ['%pumanaw%'])
                              ->whereRaw('LOWER(COALESCE(deactivation_reason, "")) NOT LIKE ?', ['%namatay%']);
                      });
              });
        });
    }

    private function scopeArchivedOnly($query)
    {
        return $query->where('active', 0)
            ->where(function ($q) {
                $q->whereRaw('LOWER(COALESCE(deactivation_reason, "")) LIKE ?', ['%' . strtolower(self::REASON_DECEASED) . '%'])
                  ->orWhereRaw('LOWER(COALESCE(deactivation_reason, "")) LIKE ?', ['%' . strtolower(self::REASON_TRANSFERRED) . '%'])
                  ->orWhereRaw('LOWER(COALESCE(deactivation_reason, "")) LIKE ?', ['%transfer%'])
                  ->orWhereRaw('LOWER(COALESCE(deactivation_reason, "")) LIKE ?', ['%lumipat%'])
                  ->orWhereRaw('LOWER(COALESCE(deactivation_reason, "")) LIKE ?', ['%deceased%'])
                  ->orWhereRaw('LOWER(COALESCE(deactivation_reason, "")) LIKE ?', ['%namatay%'])
                  ->orWhereRaw('LOWER(COALESCE(deactivation_reason, "")) LIKE ?', ['%pumanaw%']);
            });
    }

    public function registerSenior()
    {
        [$barangayId, $barangayName] = $this->barangayContext();
        // A Barangay registers new members and transfers; records with an OSCA ID are added by the Encoder.
        $registrationType = request()->query('type', old('registration_type'));
        $registrationType = in_array($registrationType, ['new', 'transfer'], true) ? $registrationType : null;
        abort_if(!$barangayId, 403, 'This account is not linked to a Barangay.');

        $sitioZonesForLocked = DB::table('sitio_zones')
            ->where('barangay_id', $barangayId)
            ->orderBy('name')
            ->get();

        return view('barangay.register_senior', [
            'barangays'           => collect(),
            'lockedBarangayId'    => $barangayId,
            'lockedBarangayName'  => $barangayName,
            'sitioZonesForLocked' => $sitioZonesForLocked,
            'registrationType'    => $registrationType,
        ]);
    }

    public function storeSenior(Request $request)
    {
        [$barangayId] = $this->barangayContext();
        abort_if(!$barangayId, 403, 'This account is not linked to a Barangay.');
        if ($request->input('has_osca_id') === '1' && $request->input('registration_type') !== 'transfer') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'has_osca_id' => 'Records that already have an OSCA ID are added by the OSCA Encoder.',
            ]);
        }

        $senior = $this->validateAndRegisterSenior(
            $request,
            'barangay_admin',
            session('admin_id'),
            (int) $barangayId
        );

        return redirect()
            ->route('barangay.seniors')
            ->with('success', 'Registered ' . $senior->first_name . ' ' . $senior->last_name . ' successfully.');
    }

    public function dashboard()
    {
        [$barangayId, $barangayName] = $this->barangayContext();
        abort_if(!$barangayId, 403, 'This account is not linked to a Barangay.');

        $dashboardSummary = app(\App\Services\SeniorDashboardSummary::class)->build(
            (int) $barangayId,
            true
        );

        $urgentHealth = \App\Services\HeadDashboardData::urgentHealth((int) $barangayId);

        return view('barangay.barangay_dashboard', compact('dashboardSummary', 'barangayName', 'urgentHealth'));
    }

    /** Seniors of this Barangay with an untreated illness: those who need action now first. */
    public function healthFlags(\App\Services\SeniorHealthFlags $healthFlags)
    {
        [$barangayId, $barangayName] = $this->barangayContext();
        abort_if(!$barangayId, 403, 'This account is not linked to a Barangay.');

        $level = in_array(request('level'), [\App\Services\SeniorHealthFlags::URGENT, \App\Services\SeniorHealthFlags::CHECK_UP], true)
            ? request('level') : null;
        $all = $healthFlags->flagged(['barangay_id' => (int) $barangayId]);
        $flagged = $level ? $all->where('level', $level)->values() : $all;

        return view('barangay.health_flags', compact('barangayName', 'all', 'flagged', 'level'));
    }
    public function showSenior(int $id)
    {
        [$barangayId, $barangayName] = $this->barangayContext();

        // Barangay admins may only open records from their own barangay.
        $senior = Senior::with(['barangay', 'sitioZone'])
            ->where('barangay_id', $barangayId)
            ->findOrFail($id);

        return view('barangay.senior_show', \App\Services\SeniorProfileData::for($senior));
    }

    /** Adds a document to one of the barangay's own seniors (imported seniors without an account too). */
    public function uploadSeniorDocument(Request $request, int $id)
    {
        [$barangayId] = $this->barangayContext();
        abort_if(!$barangayId, 403, 'This account is not linked to a Barangay.');
        $senior = Senior::where('barangay_id', $barangayId)->findOrFail($id);

        $message = \App\Services\SeniorDocumentUpload::store($request, $senior, 'The Barangay');

        return redirect()->route('barangay.seniors.show', $senior->id)->with('success', $message);
    }

    public function editSenior(int $id)
    {
        [$barangayId] = $this->barangayContext();
        $senior = Senior::with('barangay')->where('barangay_id', $barangayId)->findOrFail($id);

        return view('barangay.senior_edit', compact('senior'));
    }

    public function updateSenior(Request $request, int $id)
    {
        [$barangayId] = $this->barangayContext();
        $senior = Senior::where('barangay_id', $barangayId)->findOrFail($id);
        $changes = \App\Services\SeniorInfoEdit::apply($request, $senior, lockBarangay: true);

        return redirect()
            ->route('barangay.seniors.show', $senior->id)
            ->with('success', $changes
                ? 'Updated the information of ' . $senior->first_name . '.'
                : 'No changes to save for ' . $senior->first_name . '.');
    }

    public function printRegistrationForm(int $id)
    {
        [$barangayId, $barangayName] = $this->barangayContext();
        $senior = Senior::with(['barangay', 'sitioZone'])
            ->where('barangay_id', $barangayId)
            ->findOrFail($id);

        return view('barangay.senior_print', compact('senior', 'barangayName'));
    }

        public function seniors(Request $request)
    {
        [$barangayId, $barangayName] = $this->barangayContext();

        $sitioZones = DB::table('sitio_zones')
            ->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId))
            ->orderBy('name')
            ->get();

        $rawStatusCounts = DB::table('seniors')
            ->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId))
            ->where('active', 1)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');
        $mainStatuses = ['Pending', 'Interview', 'Approved', 'Rejected'];
        $statusCounts = collect($mainStatuses)
            ->mapWithKeys(fn ($status) => [$status => (int) ($rawStatusCounts[$status] ?? 0)]);
        $statusCounts['Total'] = (int) $rawStatusCounts->sum();
        $statusCounts['Other'] = $statusCounts['Total'] - $statusCounts->only($mainStatuses)->sum();

        $sitioCounts = DB::table('seniors')
            ->when($barangayId, fn ($q) => $q->where('seniors.barangay_id', $barangayId))
            ->where('seniors.active', 1)
            ->select('sitio_zone_id', DB::raw('count(*) as total'))
            ->groupBy('sitio_zone_id')
            ->pluck('total', 'sitio_zone_id');

        $activeSitio = $request->input('sitio', 'all');
        $search = trim((string) $request->input('q', ''));
        $statusFilter = $request->input('status', 'all');

        $query = Senior::query()
            ->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId))
            ->when($activeSitio !== 'all', fn ($q) => $q->where('sitio_zone_id', $activeSitio))
            ->when($search !== '', function ($q) use ($search) {
                $term = '%' . $search . '%';
                $q->where(function ($searchQuery) use ($term) {
                    $searchQuery->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('middle_name', 'like', $term)
                        ->orWhere('osca_id_no', 'like', $term)
                        ->orWhere('osca_no', 'like', $term)
                        ->orWhere('phone', 'like', $term);
                });
            })
            ->when($request->input('birthday') === 'today', fn ($q) => $q->whereMonth('birthdate', today()->month)->whereDay('birthdate', today()->day))
            ->when($request->input('issued') === 'check' && \Illuminate\Support\Facades\Schema::hasColumn('seniors', 'osca_id_issued_on_to_check'),
                fn ($q) => $q->where('osca_id_issued_on_to_check', true))
            ->when($request->input('ip') === 'review', fn ($q) => $q->where('status', 'Approved')->where(fn ($ip) => $ip->whereNull('ip_status')->orWhere('ip_status', '')
                ->orWhere(fn ($sub) => $sub->where('ip_status', 'Yes')->whereNull('ip_verified_at'))))
            ->when(in_array($statusFilter, ['Pending', 'Interview', 'Approved', 'Rejected'], true), fn ($q) => $q->where('status', $statusFilter))
            ->when($statusFilter === 'Other', fn ($q) => $q->where(fn ($sub) => $sub->whereNull('status')
                ->orWhereNotIn('status', ['Pending', 'Interview', 'Approved', 'Rejected'])))
            ->when(in_array($request->input('gender'), ['Male', 'Female'], true), fn ($q) => $q->where('gender', $request->input('gender')))
            ->when(in_array($request->input('is_pwd'), ['0', '1'], true), fn ($q) => $q->where('is_pwd', (int) $request->input('is_pwd')))
            ->when(\App\Services\PhilHealthAdvice::ready() && in_array($request->input('has_philhealth'), ['Yes', 'No'], true), fn ($q) => $q->where('has_philhealth', $request->input('has_philhealth')))
            ->when(\App\Services\PhilHealthAdvice::ready() && $request->input('has_philhealth') === 'none', fn ($q) => $q->where(fn ($w) => $w->whereNull('has_philhealth')->orWhere('has_philhealth', '')))
            ->when($request->input('pension_check') === 'none' && PensionConditions::ready(), fn ($q) => $q->where('status', 'Approved')
                ->where(fn ($w) => $w->whereNull('social_pensioner')->orWhere('social_pensioner', '!=', 'Yes'))
                ->where(function ($w) {
                    foreach (array_column(PensionConditions::QUESTIONS, 0) as $column) {
                        $w->orWhereNull($column);
                    }
                }))
            ->when($request->filled('age_group'), function ($q) use ($request) {
                $ageSql = 'COALESCE(TIMESTAMPDIFF(YEAR, birthdate, CURDATE()), age)';
                match ($request->input('age_group')) {
                    '60-69' => $q->whereRaw("{$ageSql} BETWEEN 60 AND 69"),
                    '70-79' => $q->whereRaw("{$ageSql} BETWEEN 70 AND 79"),
                    '80-89' => $q->whereRaw("{$ageSql} BETWEEN 80 AND 89"),
                    '90+' => $q->whereRaw("{$ageSql} >= 90"),
                    default => null,
                };
            });

        $query = $this->scopeNotArchived($query);

        $seniors = $query->orderBy('last_name')
            ->paginate(15)
            ->withQueryString();

        return view('barangay.seniors', compact(
            'seniors', 'barangayName', 'sitioZones', 'activeSitio', 'statusCounts', 'sitioCounts', 'search', 'statusFilter'
        ));
    }

    /**
     * Registration flow (Barangay decides):
     *   Pending   -> Interview, or Returned (wrong or missing details; may be resubmitted)
     *   Interview -> Approved or Rejected (final, unless an admin allows a resubmission)
     *   Rejected  -> Pending only when resubmission is allowed
     *   Approved  -> locked. A death or transfer goes through an archive report instead.
     */
    public function updateRegistrationStatus(Request $request, int $id)
    {
        [$barangayId] = $this->barangayContext();
        abort_if(!$barangayId, 403, 'This account is not linked to a Barangay.');

        $data = $request->validate([
            'status' => ['required', 'in:Pending,Interview,Returned,Approved,Rejected'],
            'remarks' => [
                \Illuminate\Validation\Rule::requiredIf(
                    fn () => in_array($request->input('status'), ['Returned', 'Approved', 'Rejected'], true)
                ),
                'nullable',
                'string',
                'max:1000',
            ],
        ], [
            'remarks.required' => 'Enter the reason or remarks.',
        ]);
        $action = $data['status'];
        // The Social Pension conditions are asked at the interview, so they come with the approval.
        $conditions = null;
        if ($action === 'Approved' && PensionConditions::ready()
            && Senior::where('id', $id)->where('barangay_id', $barangayId)->value('status') === 'Interview') {
            $conditions = $request->validate(PensionConditions::rules(), PensionConditions::messages())['pension_conditions'];
        }
        $remarks = trim((string) ($data['remarks'] ?? ''));
        $idConfirmed = $request->boolean('id_verified');
        $approvalProblems = [];

        $cardVerified = false;
        $senior = DB::transaction(function () use ($id, $barangayId, $action, $remarks, $idConfirmed, $conditions, &$approvalProblems, &$cardVerified) {
            $senior = Senior::query()
                ->where('id', $id)
                ->where('barangay_id', $barangayId)
                ->lockForUpdate()
                ->firstOrFail();

            // An OSCA ID card that was not in the imported list needs no interview: the Barangay checks the card.
            $cardCheck = ($senior->registration_type ?? null) === 'not_in_list' && !empty($senior->osca_id_no);
            $allowed = match ($senior->status) {
                'Pending' => in_array($action, $cardCheck ? ['Approved', 'Returned'] : ['Interview', 'Returned'], true),
                'Interview' => in_array($action, ['Approved', 'Rejected'], true),
                'Rejected' => $action === 'Pending' && (bool) $senior->resubmission_allowed,
                default => false,
            };
            if (!$allowed) {
                return null;
            }

            if ($action === 'Approved') {
                $check = app(SeniorApprovalCheck::class);
                $approvalProblems = $check->blockers($senior);
                if ($check->needsIdConfirmation($senior) && !$idConfirmed) {
                    $approvalProblems[] = 'The automatic check could not confirm the ID. Tick the box to confirm that you checked the original ID.';
                }
                if ($approvalProblems) {
                    return null;
                }
            }

            $oldStatus = $senior->status;
            if ($action === 'Interview') {
                $senior->status = 'Interview';
                $senior->interview_at = now();
            } elseif ($action === 'Approved') {
                $senior->status = 'Approved';
                $senior->is_validated = true;
                $senior->active = true;
                if ($conditions) {
                    PensionConditions::fill($senior, $conditions, (int) session('admin_id'));
                }
                $senior->reject_reason = null;
                $senior->reject_stage = null;
                $senior->resubmission_allowed = false;
            } elseif ($action === 'Returned' || $action === 'Rejected') {
                $senior->status = 'Rejected';
                $senior->active = false;
                $senior->reject_reason = $remarks;
                $senior->reject_stage = $action === 'Returned' ? 'pending' : 'interview';
                $senior->resubmission_allowed = $action === 'Returned';
            } else { // resubmitted: back to Pending
                $senior->status = 'Pending';
                $senior->active = true;
                $senior->reject_reason = null;
                $senior->reject_stage = null;
                $senior->resubmission_allowed = false;
            }
            $senior->save();
            $barangayName = DB::table('barangays')->where('id', $barangayId)->value('name') ?: 'the Barangay';
            $name = "{$senior->last_name}, {$senior->first_name}";

            SeniorStatusLog::create([
                'senior_id' => $senior->id,
                'old_status' => $oldStatus,
                'new_status' => match ($action) {
                    'Returned' => 'Returned',
                    'Pending' => 'Resubmitted',
                    default => $senior->status,
                },
                'reason' => ($remarks !== '' ? $remarks : null)
                    . ($action === 'Approved' && $idConfirmed ? ' (Original ID checked by the Barangay.)' : ''),
                'changed_by' => session('admin_id'),
                'created_at' => now(),
            ]);

            if ($action === 'Approved' && $cardCheck) {
                $cardVerified = true;
                Notification::notifyAdminsForRole(
                    'head_admin',
                    'osca_card_verified',
                    'OSCA ID card verified by Barangay',
                    "{$name} (OSCA ID {$senior->osca_id_no}) from {$barangayName}: the OSCA ID card was checked and the record is now Approved. It was not in the imported list. Remarks: {$remarks}",
                    route('admin.head.seniors')
                );
                Notification::notifySenior(
                    (int) $senior->id,
                    'registration_approved',
                    'Na-verify na ang iyong OSCA ID',
                    'Na-verify na ng iyong Barangay ang iyong OSCA ID card. Aktibo na ang iyong account at puwede ka nang mag-apply ng mga serbisyo. Remarks: ' . $remarks,
                    email: !empty($senior->email)
                );
            } elseif ($action === 'Approved') {
                Notification::notifyAdminsForRole(
                    'head_admin',
                    'senior_ready_for_id',
                    'Barangay-Validated Senior Ready for OSCA ID',
                    "{$name} has completed the interview and Barangay validation. Remarks: {$remarks}",
                    route('admin.head.senior_id_issuance')
                );
                Notification::notifyAdminsForRole(
                    'federation_president',
                    'senior_registration_approved',
                    'Senior Registration Approved by Barangay',
                    "{$name} from {$barangayName} has been approved. Remarks: {$remarks}",
                    route('admin.federation.dashboard')
                );
                Notification::notifySenior(
                    (int) $senior->id,
                    'registration_approved',
                    'Registration Approved',
                    'Your Barangay has completed your interview and validated your registration. OSCA will issue your ID next. Remarks: ' . $remarks,
                    email: false
                );
            } elseif ($action === 'Returned') {
                Notification::notifySenior(
                    (int) $senior->id,
                    'registration_returned',
                    'Ibinalik ang iyong registration',
                    "May kulang o mali sa iyong registration: {$remarks}. Ayusin ito at bumalik sa Barangay para maipasa muli.",
                    email: false
                );
            } elseif ($action === 'Rejected') {
                Notification::notifyAdminsForRole(
                    'head_admin',
                    'senior_registration_rejected',
                    'Senior Registration Rejected by Barangay',
                    "{$name} registration was rejected after the interview. Remarks: {$remarks}",
                    route('admin.head.seniors')
                );
                Notification::notifyAdminsForRole(
                    'federation_president',
                    'senior_registration_rejected',
                    'Senior Registration Rejected by Barangay',
                    "{$name} registration was rejected after the interview. Remarks: {$remarks}",
                    route('admin.federation.dashboard')
                );
                Notification::notifySenior(
                    (int) $senior->id,
                    'registration_rejected',
                    'Registration Rejected',
                    'Hindi naaprubahan ang iyong registration matapos ang interview. Dahilan: ' . $remarks,
                    email: false
                );
            }

            return $senior;
        });

        if ($approvalProblems) {
            return back()->withErrors(['status' => "This senior cannot be approved yet:\n• " . implode("\n• ", $approvalProblems)]);
        }

        if (!$senior) {
            return back()->withErrors(['status' => 'This registration cannot move to that status. Approved records are locked; for a death or transfer, send an archive report.']);
        }

        if ($cardVerified) {
            // The usual "approved" email says OSCA will issue the ID; this senior already has one.
            rescue(fn () => app(\App\Services\AuditLogService::class)->log(
                'osca_card_verified', 'senior', $senior->id, trim("{$senior->first_name} {$senior->last_name}"),
                "The Barangay checked the OSCA ID card (OSCA ID {$senior->osca_id_no}, not in the imported list) and approved the record. Remarks: {$remarks}"
            ), null, false);
        } elseif ($action !== 'Pending') {
            $this->emailRegistrationStatus($senior, $action, $remarks !== '' ? $remarks : null);
        }

        $label = match ($action) {
            'Interview' => 'moved to Interview',
            'Returned' => 'returned for correction',
            'Approved' => 'approved',
            'Rejected' => 'rejected',
            default => 'resubmitted (Pending)',
        };

        return back()->with('success', "{$senior->first_name} {$senior->last_name}'s registration was {$label}.");
    }

    /**
     * Emails the senior about a registration decision, using the wording in System Settings → Messages.
     * A mail problem never undoes the decision; it is only logged.
     */
    private function emailRegistrationStatus(Senior $senior, string $status, ?string $reason = null): void
    {
        \App\Services\SmsService::toSenior($senior, match ($status) {
            'Interview' => 'status_interview', 'Approved' => 'status_approved', 'Returned' => 'status_returned', default => 'status_rejected',
        }, ['reason' => (string) $reason]);

        if (empty($senior->email)) {
            return;
        }

        try {
            Mail::to($senior->email)->send(new SeniorStatusChangedMail($senior, $status, $reason));
        } catch (\Throwable $exception) {
            Log::warning("Registration status email to senior #{$senior->id} failed: " . $exception->getMessage());
        }
    }

    /** After a final rejection, the Barangay may allow the senior to apply again. */
    public function allowResubmission(Request $request, int $id)
    {
        [$barangayId] = $this->barangayContext();
        $data = $request->validate(['remarks' => 'required|string|max:1000'], ['remarks.required' => 'Enter why the resubmission is allowed.']);

        $senior = DB::transaction(function () use ($id, $barangayId, $data) {
            $senior = Senior::query()->where('id', $id)->where('barangay_id', $barangayId)->lockForUpdate()->firstOrFail();
            if ($senior->status !== 'Rejected' || $senior->resubmission_allowed) {
                return null;
            }

            $senior->resubmission_allowed = true;
            $senior->save();
            SeniorStatusLog::create([
                'senior_id' => $senior->id,
                'old_status' => 'Rejected',
                'new_status' => 'Resubmission allowed',
                'reason' => trim($data['remarks']),
                'changed_by' => session('admin_id'),
                'created_at' => now(),
            ]);
            Notification::notifySenior(
                (int) $senior->id,
                'registration_resubmission_allowed',
                'Puwede ka nang mag-apply muli',
                'Pinayagan ng Barangay ang muling pagpasa ng iyong registration. Pumunta sa Barangay dala ang mga kailangang dokumento.'
            );

            return $senior;
        });

        if (!$senior) {
            return back()->withErrors(['status' => 'Not needed: the record is not rejected, or resubmission is already allowed.']);
        }

        return back()->with('success', "{$senior->first_name} {$senior->last_name} may now resubmit.");
    }

    /** The four Social Pension conditions of an approved senior: first answer, or a change in their situation. */
    public function updatePensionConditions(Request $request, int $id)
    {
        [$barangayId] = $this->barangayContext();
        abort_if(!$barangayId, 403, 'This account is not linked to a Barangay.');
        abort_unless(PensionConditions::ready(), 503, 'This is not available yet.');
        $answers = $request->validate(PensionConditions::rules(), PensionConditions::messages())['pension_conditions'];

        $senior = Senior::query()->where('id', $id)->where('barangay_id', $barangayId)->where('status', 'Approved')->firstOrFail();
        $before = PensionConditions::answers($senior);
        PensionConditions::fill($senior, $answers, (int) session('admin_id'));
        $senior->save();

        $met = PensionConditions::met($senior);
        $changes = collect(PensionConditions::QUESTIONS)
            ->map(fn ($question, $field) => "{$question[1]} " . ($before[$field] ?? 'Not answered') . " → {$answers[$field]}")
            ->implode('; ');
        rescue(fn () => app(\App\Services\AuditLogService::class)->log(
            'social_pension_conditions', 'senior', $senior->id, trim("{$senior->first_name} {$senior->last_name}"),
            "The Barangay answered the Social Pension conditions (meets {$met} of 4). {$changes}"
        ), null, false);

        return back()->with('success', "Social Pension conditions of {$senior->first_name} {$senior->last_name} were saved. Meets {$met} of 4.");
    }

    /** Moves several Pending registrations to Interview at once, optionally telling each senior the schedule. */
    public function bulkSetInterview(Request $request)
    {
        [$barangayId] = $this->barangayContext();
        abort_if(!$barangayId, 403, 'This account is not linked to a Barangay.');

        $data = $request->validate([
            'senior_ids' => 'required|array|min:1|max:200',
            'senior_ids.*' => 'integer',
            'interview_at' => 'nullable|date|after_or_equal:tomorrow',
            'interview_place' => 'nullable|string|max:150',
        ], [
            'senior_ids.required' => 'Select at least one senior.',
            'interview_at.after_or_equal' => 'The interview date cannot be in the past.',
        ]);

        $schedule = !empty($data['interview_at']) ? \Illuminate\Support\Carbon::parse($data['interview_at']) : null;
        $moved = DB::transaction(function () use ($data, $barangayId, $schedule) {
            $seniors = Senior::query()
                ->whereIn('id', array_unique(array_map('intval', $data['senior_ids'])))
                ->where('barangay_id', $barangayId)
                ->where('status', 'Pending')
                ->lockForUpdate()
                ->get();

            foreach ($seniors as $senior) {
                $senior->status = 'Interview';
                $senior->interview_at = $schedule ?? now();
                $senior->save();

                SeniorStatusLog::create([
                    'senior_id' => $senior->id,
                    'old_status' => 'Pending',
                    'new_status' => 'Interview',
                    'reason' => null,
                    'changed_by' => session('admin_id'),
                    'created_at' => now(),
                ]);

                if ($schedule) {
                    Notification::notifySenior(
                        (int) $senior->id,
                        'interview_scheduled',
                        'Naka-schedule ang iyong interview',
                        'Interview sa ' . $schedule->format('M d, Y g:i A')
                            . (!empty($data['interview_place']) ? ' · ' . $data['interview_place'] : '')
                            . '. Dalhin ang iyong valid ID at mga dokumento.'
                    );
                }
            }

            return $seniors;
        });
        $moved->each(fn (Senior $senior) => $this->emailRegistrationStatus($senior, 'Interview'));
        $moved = $moved->count();

        $skipped = count(array_unique($data['senior_ids'])) - $moved;
        $message = "{$moved} registration(s) moved to Interview.";
        if ($skipped > 0) {
            $message .= " {$skipped} skipped because they are no longer Pending.";
        }

        return back()->with('success', $message);
    }

    public function members(Request $request)
    {
        [$barangayId, $barangayName] = $this->barangayContext();

        $memberSummary = [
            'total' => DB::table('seniors')->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId))->count(),
            'approved' => DB::table('seniors')->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId))->where('status', 'Approved')->count(),
            'pending' => DB::table('seniors')->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId))->where('status', 'Pending')->count(),
            'active' => DB::table('seniors')->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId))->where('active', 1)->where('is_deceased', 0)->count(),
            'interview' => DB::table('seniors')->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId))->where('status', 'Interview')->count(),
            'rejected' => DB::table('seniors')->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId))->where('status', 'Rejected')->count(),
            'inactive' => DB::table('seniors')->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId))->where('active', 0)->where('is_deceased', 0)->count(),
            'deceased' => DB::table('seniors')->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId))->where('is_deceased', 1)->count(),
        ];

        $members = Senior::query()
            ->leftJoin('sitio_zones', 'seniors.sitio_zone_id', '=', 'sitio_zones.id')
            ->when($barangayId, fn ($q) => $q->where('seniors.barangay_id', $barangayId))
            ->where(function ($q) {
                $q->where('seniors.active', 1)
                    ->orWhereNull('seniors.active');
            })
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->q . '%';
                $q->where(function ($search) use ($term) {
                    $search->where('seniors.first_name', 'like', $term)
                        ->orWhere('seniors.last_name', 'like', $term);
                });
            })
            ->select('seniors.id', 'seniors.first_name', 'seniors.last_name', 'sitio_zones.name as sitio_name')
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name')
            ->paginate(20)
            ->withQueryString();

        return view('barangay.members', compact('members', 'barangayName', 'memberSummary'));
    }

    public function allowances(Request $request, SocialPensionRosterService $pensionRoster)
    {
        [$barangayId, $barangayName] = $this->pensionBarangayContext();
        $request->validate([
            'release_id' => 'nullable|integer|min:1',
        ]);

        $releaseScope = function ($query) use ($barangayId) {
            $query->where(function ($scope) use ($barangayId) {
                $scope->whereNull('allowance_releases.barangay_id')
                    ->orWhere('allowance_releases.barangay_id', $barangayId);
            })->where(function ($scope) use ($barangayId) {
                // A Barangay sees a list only when one of its seniors is on it.
                $scope->whereExists(fn ($exists) => $exists->from('allowances')
                    ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
                    ->whereColumn('allowances.allowance_release_id', 'allowance_releases.id')
                    ->where('seniors.barangay_id', $barangayId));
            })->where(function ($scope) {
                $scope->whereNull('allowance_releases.social_pension_roster_import_id')
                    ->orWhereNotNull('allowance_releases.federation_distributed_at');
            });
        };

        $releases = DB::table('allowance_releases')
            ->leftJoin('barangays', 'allowance_releases.barangay_id', '=', 'barangays.id')
            ->where('allowance_releases.archived', 0)
            ->where($releaseScope)
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->q . '%';
                $q->where(function ($search) use ($term) {
                    $search->where('allowance_releases.title', 'like', $term)
                        ->orWhere('barangays.name', 'like', $term);
                });
            })
            ->select(
                'allowance_releases.id',
                'allowance_releases.title',
                'allowance_releases.release_type',
                'allowance_releases.date_released',
                'allowance_releases.remarks',
                'allowance_releases.funding_level',
                'allowance_releases.funding_agency',
                'barangays.name as barangay_name'
            )
            ->selectSub(function ($query) use ($barangayId) {
                $query->from('allowances')->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
                    ->whereColumn('allowances.allowance_release_id', 'allowance_releases.id')
                    ->where('seniors.active', 1)->where('seniors.is_deceased', 0)
                    ->where('seniors.barangay_id', $barangayId)->selectRaw('count(*)');
            }, 'eligible_count')
            ->selectSub(function ($query) use ($barangayId) {
                $query->from('allowances')->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
                    ->whereColumn('allowances.allowance_release_id', 'allowance_releases.id')
                    ->where('allowances.status', 'Claimed')->where('seniors.barangay_id', $barangayId)->selectRaw('count(*)');
            }, 'claimed_count')
            ->orderByDesc('allowance_releases.date_released')
            ->paginate(20)
            ->withQueryString();

        $activePensionRoster = $pensionRoster->activeRoster($barangayId);
        $selectedRelease = null;
        $beneficiaries = collect();
        if ($request->filled('release_id')) {
            $selectedRelease = DB::table('allowance_releases')
                ->leftJoin('barangays', 'allowance_releases.barangay_id', '=', 'barangays.id')
                ->select('allowance_releases.*', 'barangays.name as barangay_name')
                ->where('allowance_releases.id', (int) $request->input('release_id'))
                ->where('allowance_releases.archived', 0)
                ->where($releaseScope)
                ->first();

            abort_if(!$selectedRelease, 404);
            $claimWindowOpen = $selectedRelease->approval_status === 'approved'
                && (int) $selectedRelease->archived === 0
                && $selectedRelease->date_released
                && $selectedRelease->date_released <= today()->toDateString();

            $beneficiaries = DB::table('allowances')
                ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
                ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
                ->where('allowances.allowance_release_id', $selectedRelease->id)
                ->when(
                    $barangayId,
                    fn ($query) => $query->where('seniors.barangay_id', $barangayId),
                    fn ($query) => $query->whereNull('seniors.barangay_id')
                )
                ->select(
                    'allowances.id',
                    'allowances.senior_id',
                    'allowances.amount',
                    'allowances.status',
                    'allowances.claimed_at',
                    'allowances.representative_name',
                    'seniors.osca_id_no',
                    'seniors.first_name',
                    'seniors.middle_name',
                    'seniors.last_name',
                    'barangays.name as beneficiary_barangay'
                )
                ->orderBy('seniors.last_name')
                ->orderBy('seniors.first_name')
                ->get();
        } else {
            $claimWindowOpen = false;
        }

        return view('barangay.allowances', compact(
            'releases',
            'barangayName',
            'selectedRelease',
            'beneficiaries',
            'activePensionRoster',
            'claimWindowOpen'
        ));
    }

    public function updateAllowanceClaim(Request $request, int $id)
    {
        [$barangayId] = $this->pensionBarangayContext();

        $validated = $request->validate([
            'status' => 'required|in:Claimed,Not Yet Claimed',
            'claimed_by_representative' => 'nullable|boolean',
            'representative_name' => [
                \Illuminate\Validation\Rule::requiredIf(
                    fn () => $request->input('status') === 'Claimed' && $request->boolean('claimed_by_representative')
                ),
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $claim = DB::transaction(function () use ($id, $barangayId, $validated) {
            $allowance = DB::table('allowances')
                ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
                ->join('allowance_releases', 'allowances.allowance_release_id', '=', 'allowance_releases.id')
                ->where('allowances.id', $id)
                ->where('seniors.barangay_id', $barangayId)
                ->select(
                    'allowances.*',
                    'seniors.id as beneficiary_id',
                    'allowance_releases.approval_status',
                    'allowance_releases.archived',
                    'allowance_releases.date_released as release_date',
                    'allowance_releases.social_pension_roster_import_id',
                    'allowance_releases.federation_distributed_at'
                )
                ->lockForUpdate()
                ->first();

            abort_if(!$allowance, 404);
            abort_if($allowance->approval_status !== 'approved' || (int) $allowance->archived === 1, 403);
            abort_if($allowance->social_pension_roster_import_id && !$allowance->federation_distributed_at, 403, 'This pension list has not yet been distributed by Federation.');
            abort_if($allowance->status !== 'Not Yet Claimed', 409, 'This claim has already reached a recorded outcome and cannot be overwritten.');

            if (!$allowance->release_date || $allowance->release_date > now()->toDateString()) {
                return null;
            }

            $claimed = $validated['status'] === 'Claimed';
            $representativeName = $claimed && !empty($validated['claimed_by_representative'])
                ? trim($validated['representative_name'])
                : null;

            DB::table('allowances')
                ->where('id', $id)
                ->update(array_merge([
                    'status' => $validated['status'],
                    'representative_name' => $representativeName,
                    'claimed_at' => $claimed ? now() : null,
                    'updated_at' => now(),
                ], $this->claimOfficer($claimed)));

            return [
                'senior_id' => (int) $allowance->beneficiary_id,
                'status' => $validated['status'],
                'representative' => $representativeName,
                'release_id' => (int) $allowance->allowance_release_id,
            ];
        });

        if (!$claim) {
            return back()->withErrors([
                'claim' => 'The claim cannot be updated before the release date.',
            ]);
        }
        \App\Services\IncentivePayouts::sync($id);
        app(\App\Services\AuditLogService::class)->log(
            $claim['status'] === 'Claimed' ? 'pension_claim_recorded' : 'pension_claim_marked_unclaimed', 'senior', $claim['senior_id'], null,
            'Release #' . $claim['release_id'] . ': ' . ($claim['status'] === 'Claimed'
                ? 'claimed ' . ($claim['representative'] ? 'by representative ' . $claim['representative'] : 'by the senior')
                : 'marked as not yet claimed') . '.'
        );

        return back()->with(
            'success',
            $claim['status'] === 'Claimed' ? 'Marked as claimed.' : 'Marked as not yet claimed.'
        );
    }

    /** Marks several beneficiaries as Claimed (in person) at once during a payout. */
    public function bulkClaimAllowances(Request $request)
    {
        [$barangayId] = $this->pensionBarangayContext();

        $data = $request->validate([
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'integer',
        ], [
            'ids.required' => 'Select at least one beneficiary.',
        ]);

        $claimed = DB::transaction(function () use ($data, $barangayId) {
            // Same rules as one-by-one marking: approved, active, distributed list whose release date has come.
            $eligibleIds = DB::table('allowances')
                ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
                ->join('allowance_releases', 'allowances.allowance_release_id', '=', 'allowance_releases.id')
                ->whereIn('allowances.id', array_unique(array_map('intval', $data['ids'])))
                ->where('seniors.barangay_id', $barangayId)
                ->where('allowances.status', 'Not Yet Claimed')
                ->where('allowance_releases.approval_status', 'approved')
                ->where('allowance_releases.archived', 0)
                ->whereNotNull('allowance_releases.date_released')
                ->whereDate('allowance_releases.date_released', '<=', now()->toDateString())
                ->where(fn ($q) => $q->whereNull('allowance_releases.social_pension_roster_import_id')
                    ->orWhereNotNull('allowance_releases.federation_distributed_at'))
                ->lockForUpdate()
                ->pluck('allowances.id');

            DB::table('allowances')->whereIn('id', $eligibleIds)->update(array_merge([
                'status' => 'Claimed',
                'representative_name' => null,
                'claimed_at' => now(),
                'updated_at' => now(),
            ], $this->claimOfficer(true)));

            return $eligibleIds;
        });
        $claimedIds = $claimed;
        $claimed = $claimedIds->count();
        if ($claimed > 0) {
            \App\Services\IncentivePayouts::sync($claimedIds);
            app(\App\Services\AuditLogService::class)->log(
                'pension_claims_bulk_recorded', 'barangay', $barangayId, null,
                "{$claimed} beneficiary(ies) marked as Claimed in person (allowance ids: " . $claimedIds->implode(', ') . ').'
            );
        }

        $skipped = count(array_unique($data['ids'])) - $claimed;
        $message = "{$claimed} beneficiary(ies) marked as Claimed.";
        if ($skipped > 0) {
            $message .= " {$skipped} skipped (already claimed, or claiming is not open yet).";
        }

        return back()->with('success', $message);
    }

    /** Who recorded the claim: the Barangay account and the officer's name. Cleared when a claim is taken back. */
    private function claimOfficer(bool $claimed): array
    {
        $fields = [];
        if (\Illuminate\Support\Facades\Schema::hasColumn('allowances', 'marked_by')) {
            $fields['marked_by'] = $claimed ? (int) session('admin_id') : null;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('allowances', 'marked_by_name')) {
            $name = trim((string) (session('full_name') ?: DB::table('barangay_admin_accounts')->where('id', session('admin_id'))->value('brgy_staff_name')));
            $fields['marked_by_name'] = $claimed ? \Illuminate\Support\Str::limit($name !== '' ? $name : 'Barangay Admin', 150, '') : null;
        }

        return $fields;
    }

    public function archiveSenior(Request $request, $id)
    {
        $request->merge(['request_type' => 'archive']);
        $request->merge(['senior_ids' => [$id]]);
        return $this->submitArchiveRequests($request);
    }

    public function requestSeniorRestore(Request $request, $id)
    {
        $request->merge([
            'request_type' => 'restore',
            'senior_ids' => [$id],
        ]);

        return $this->submitArchiveRequests($request);
    }

    public function submitArchiveRequests(Request $request)
    {
        [$barangayId, $barangayName] = $this->barangayContext();
        $request->merge(['request_type' => $request->input('request_type', 'archive')]);

        $validated = $request->validate([
            'request_type' => 'required|in:archive,restore',
            'senior_ids'   => 'required|array|min:1',
            'senior_ids.*' => 'integer|distinct',
            'reason'       => 'required_if:request_type,archive|nullable|in:Deceased,Transferred',
            'notes'        => 'nullable|string|max:255',
            // When the senior passed away or moved: today at the latest.
            'event_date'   => 'nullable|date|before_or_equal:today',
            // A photo or scan of the death certificate or transfer document (optional).
            'proof'        => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ], [
            'proof.mimes' => 'The document must be a photo (JPG or PNG) or a PDF.',
            'proof.max' => 'The document must be 10 MB or smaller.',
            'event_date.before_or_equal' => 'The date cannot be in the future.',
        ]);
        $proofPath = $request->hasFile('proof') ? \App\Services\SeniorFiles::store($request->file('proof'), 'documents') : null;

        $seniors = Senior::where('barangay_id', $barangayId)
            ->where('active', $validated['request_type'] === 'restore' ? 0 : 1)
            ->when($validated['request_type'] === 'restore', function ($query) {
                $query->where(function ($archived) {
                    $archived->whereRaw('LOWER(COALESCE(deactivation_reason, "")) LIKE ?', ['%deceased%'])
                        ->orWhereRaw('LOWER(COALESCE(deactivation_reason, "")) LIKE ?', ['%pumanaw%'])
                        ->orWhereRaw('LOWER(COALESCE(deactivation_reason, "")) LIKE ?', ['%namatay%'])
                        ->orWhereRaw('LOWER(COALESCE(deactivation_reason, "")) LIKE ?', ['%transferred%'])
                        ->orWhereRaw('LOWER(COALESCE(deactivation_reason, "")) LIKE ?', ['%transfer%'])
                        ->orWhereRaw('LOWER(COALESCE(deactivation_reason, "")) LIKE ?', ['%lumipat%']);
                });
            })
            ->whereIn('id', $validated['senior_ids'])
            ->get();

        abort_if($seniors->isEmpty(), 404, 'No valid senior record was selected.');

        $requestType = $validated['request_type'];
        $reasonLabel = $requestType === 'restore'
            ? 'Restore'
            : ($validated['reason'] === 'Deceased' ? self::REASON_DECEASED : self::REASON_TRANSFERRED);
        $created = 0;

        foreach ($seniors as $senior) {
            $hasPending = SeniorArchiveRequest::where('senior_id', $senior->id)
                ->where('status', 'Pending')
                ->exists();

            if ($hasPending) {
                continue;
            }

            SeniorArchiveRequest::create([
                'senior_id'  => $senior->id,
                'request_type' => $requestType,
                'barangay_id' => $barangayId,
                'requested_by' => session('admin_id'),
                'reason' => $reasonLabel,
                'notes' => $validated['notes'] ?? null,
                'event_date' => $validated['event_date'] ?? null,
                'status' => 'Pending',
            ] + ($proofPath && \Illuminate\Support\Facades\Schema::hasColumn('senior_archive_requests', 'proof_document_path') ? ['proof_document_path' => $proofPath] : []));
            // The document stays in the senior's records, even after the record is archived.
            if ($proofPath && \Illuminate\Support\Facades\Schema::hasTable('senior_documents')) {
                DB::table('senior_documents')->insert(array_filter([
                    'senior_id' => $senior->id,
                    'doc_type' => $requestType === 'restore' ? 'Restore Document' : ($validated['reason'] === 'Deceased' ? 'Death Certificate' : 'Transfer Document'),
                    'file_path' => $proofPath,
                    'uploaded_at' => \Illuminate\Support\Facades\Schema::hasColumn('senior_documents', 'uploaded_at') ? now() : null,
                ], fn ($value) => $value !== null));
            }
            $created++;
        }

        if ($created > 0) {
            $summary = "{$created} senior record(s) reported for " . ($requestType === 'restore' ? 'restoration' : $reasonLabel) . '.';
            Notification::notifyAdminsForRole(
                'encoder',
                'barangay_archive_report',
                'To implement: report from ' . $barangayName,
                $summary . ' Review and implement it in the system.',
                route('admin.encoder.archive_requests')
            );
            Notification::notifyAdminsForRole(
                'federation_president',
                'barangay_archive_report',
                'New report from ' . $barangayName,
                $summary . ' For your information; the Encoder implements it.',
                route('admin.federation.archive_reports')
            );
        }

        return redirect()
            ->route('barangay.seniors')
            ->with('success', $created > 0
                ? "Sent {$created} " . ($requestType === 'restore' ? 'restore request(s)' : "report(s) as {$reasonLabel}") . ' to the Encoder and Federation. The Encoder will implement them.'
                : 'There is already a pending archive request for the selected record.');
    }

    public function archiveRequests()
    {
        [$barangayId] = $this->barangayContext();
        abort_if(!$barangayId, 403, 'This account is not linked to a Barangay.');

        $requests = SeniorArchiveRequest::with('senior')
            ->where('barangay_id', $barangayId)
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('barangay.archive_requests', compact('requests'));
    }

    public function restoreSenior(Request $request, $id)
    {
        return $this->requestSeniorRestore($request, $id);
    }

    /** DSS: seniors of this barangay not served in the last 12 months, with an Apply button for each. */
    public function notReached()
    {
        [$barangayId, $barangayName] = $this->barangayContext();
        abort_unless($barangayId, 403, 'This account is not linked to a Barangay.');

        return view('barangay.not_reached', [
            'barangayName' => $barangayName,
            'list' => \App\Services\NotYetReached::list((int) $barangayId),
        ]);
    }

    /** Service Applications of this barangay: every service by category (same layout as the OSCA Head). */
    public function applications(Request $request)
    {
        [$barangayId, $barangayName] = $this->barangayContext();
        $board = \App\Services\ServiceApplicationBoard::class;

        // Older links filtered this page by step (?stage=Scheduled) or name (?q=).
        if ($request->hasAny(['stage', 'q', 'search'])) {
            $step = in_array($request->input('stage'), $board::STEPS, true) ? $request->input('stage') : null;

            return redirect()->route('barangay.applications.service', array_filter([
                'service' => 'all',
                'stage' => $board::stageFromLegacy($request->input('stage')),
                'step' => $step,
                'search' => $request->input('search', $request->input('q')),
            ]));
        }

        $rows = $board::serviceRows(fn ($key) => route('barangay.applications.service', $key), $barangayId ?: null);

        return view('barangay.applications', [
            'mode' => 'list',
            'rows' => $rows,
            'categories' => $board::categories($rows),
            'totals' => $board::stageCounts($board::base($barangayId ?: null)),
            'barangayName' => $barangayName,
        ]);
    }

    /** Applicants of one service ("all" = every service) from this barangay. */
    public function applicationsFor(Request $request, string $service)
    {
        [$barangayId, $barangayName] = $this->barangayContext();
        $board = \App\Services\ServiceApplicationBoard::class;
        $info = $board::describe($service);
        abort_if($service !== 'all' && !$info, 404);

        [$applications, $stage, $step] = $board::applicants($request, $service, $barangayId ?: null, true, 15);

        return view('barangay.applications', [
            'mode' => 'applicants',
            'serviceKey' => $service,
            'service' => $info,
            'applications' => $applications,
            'totals' => $board::stageCounts($board::forService($board::base($barangayId ?: null), $service)),
            'stage' => $stage,
            'step' => $step,
            'barangayName' => $barangayName,
        ]);
    }

    /** The barangay records that its senior (or a representative) received a scheduled incentive. */
    public function confirmIncentiveClaim(Request $request, int $id)
    {
        [$barangayId, $barangayName] = $this->barangayContext();
        $data = $request->validate([
            'claimed_by' => 'required|in:senior,representative',
            'representative_name' => 'required_if:claimed_by,representative|nullable|string|max:150',
            'representative_relation' => 'nullable|string|max:80',
        ], ['representative_name.required_if' => 'Enter the name of the representative.']);

        // A payout with a release is recorded on the payout day page, with the No Show and follow-up steps.
        $releaseId = \App\Services\IncentivePayouts::releaseId((int) DB::table('service_applications')->where('id', $id)->value('payout_batch_id'));
        if ($releaseId) {
            return redirect()->route('barangay.allowances.payout_day', $releaseId);
        }

        if (!SeniorIncentives::recordClaim($id, "Barangay {$barangayName}", $data['claimed_by'], $data['representative_name'] ?? null, $data['representative_relation'] ?? null, $barangayId)) {
            return back()->with('error', 'Only a scheduled incentive of your barangay can be recorded.');
        }

        return back()->with('success', 'Recorded as received.');
    }

    public function events(Request $request)
    {
        [$barangayId, $barangayName] = $this->barangayContext();

        // The cards and the list count the same events: approved, sent on by the Federation, for this barangay or for all.
        $show = in_array($request->input('show'), ['upcoming', 'today', 'archived'], true) ? $request->input('show') : null;
        $scoped = fn () => DB::table('events')
            ->where('approval_status', 'approved')
            ->whereNotNull('federation_forwarded_at')
            ->where(function ($query) use ($barangayId) {
                $query->whereNotExists(function ($subquery) {
                    $subquery->select(DB::raw(1))->from('event_barangays as global_event')->whereColumn('global_event.event_id', 'events.id');
                })->orWhereExists(function ($subquery) use ($barangayId) {
                    $subquery->select(DB::raw(1))->from('event_barangays as scoped_event')
                        ->whereColumn('scoped_event.event_id', 'events.id')->where('scoped_event.barangay_id', $barangayId);
                });
            });

        $events = DB::table('events')
            ->where('archived', $show === 'archived' ? 1 : 0)
            ->where('approval_status', 'approved')
            ->whereNotNull('federation_forwarded_at')
            ->when($show === null, fn ($query) => $query->whereDate('date', '>=', now()->subDays(60)->toDateString()))
            ->when($show === 'upcoming', fn ($query) => $query->whereDate('date', '>=', now()->toDateString()))
            ->when($show === 'today', fn ($query) => $query->whereDate('date', now()->toDateString()))
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%' . trim($request->q) . '%';
                $query->where(function ($search) use ($term) {
                    $search->where('events.title', 'like', $term)
                        ->orWhere('events.description', 'like', $term);
                });
            })
            ->where(function ($query) use ($barangayId) {
                $query->whereNotExists(function ($subquery) {
                    $subquery->select(DB::raw(1))->from('event_barangays as global_event')->whereColumn('global_event.event_id', 'events.id');
                })->orWhereExists(function ($subquery) use ($barangayId) {
                    $subquery->select(DB::raw(1))->from('event_barangays as scoped_event')
                        ->whereColumn('scoped_event.event_id', 'events.id')->where('scoped_event.barangay_id', $barangayId);
                });
            })
            ->select('events.*')
            ->selectSub(function ($query) {
                $groupedBarangayNames = DB::connection()->getDriverName() === 'sqlite'
                    ? "GROUP_CONCAT(barangays.name, ', ')"
                    : "GROUP_CONCAT(barangays.name ORDER BY barangays.name SEPARATOR ', ')";
                $query->from('event_barangays')
                    ->join('barangays', 'event_barangays.barangay_id', '=', 'barangays.id')
                    ->whereColumn('event_barangays.event_id', 'events.id')
                    ->selectRaw($groupedBarangayNames);
            }, 'barangay_coverage')
            ->orderByDesc('date')
            ->limit(20)
            ->get();

        $stats = [
            'total' => $scoped()->where('archived', 0)->whereDate('date', '>=', now()->subDays(60)->toDateString())->count(),
            'upcoming' => $scoped()->where('archived', 0)->whereDate('date', '>=', now()->toDateString())->count(),
            'today' => $scoped()->where('archived', 0)->whereDate('date', now()->toDateString())->count(),
            'archived' => $scoped()->where('archived', 1)->count(),
        ];

        $query = trim((string) $request->input('q', ''));

        return view('barangay.events', compact('events', 'barangayName', 'stats', 'query', 'show'));
    }

    public function announcements(Request $request)
    {
        [$barangayId, $barangayName] = $this->barangayContext();
        abort_if(!$barangayId, 403, 'This account is not linked to a Barangay.');
        $query = trim((string) $request->input('q', ''));

        $visibleAnnouncements = DB::table('announcements')
            ->where('archived', 0)
            ->where('approval_status', 'approved')
            ->where(function ($audience) {
                $audience->whereIn('audience', ['Seniors', 'Panglahatan'])
                    ->orWhereNull('audience');
            })
            ->where(function ($scope) use ($barangayId) {
                $scope->whereJsonContains('barangay_ids', (int) $barangayId)
                    ->orWhere(function ($legacyScope) use ($barangayId) {
                        $legacyScope->where(function ($emptyScope) {
                            $emptyScope->whereNull('barangay_ids')
                                ->orWhereJsonLength('barangay_ids', 0);
                        })->where(function ($legacyBarangay) use ($barangayId) {
                            $legacyBarangay->whereNull('barangay_id')
                                ->orWhere('barangay_id', $barangayId);
                        });
                    });
            });
        $show = in_array($request->input('show'), ['upcoming', 'today'], true) ? $request->input('show') : null;
        $announcements = (clone $visibleAnnouncements)
            ->when($show === 'upcoming', fn ($builder) => $builder->whereDate('date', '>=', now()->toDateString()))
            ->when($show === 'today', fn ($builder) => $builder->whereDate('date', now()->toDateString()))
            ->when($query !== '', function ($builder) use ($query) {
                $builder->where(function ($search) use ($query) {
                    $search->where('title', 'like', "%{$query}%")
                        ->orWhere('purpose', 'like', "%{$query}%")
                        ->orWhere('place', 'like', "%{$query}%");
                });
            })
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'total' => (clone $visibleAnnouncements)->count(),
            'upcoming' => (clone $visibleAnnouncements)->whereDate('date', '>=', now()->toDateString())->count(),
            'today' => (clone $visibleAnnouncements)->whereDate('date', now()->toDateString())->count(),
        ];

        return view('barangay.announcements', compact('announcements', 'barangayName', 'query', 'stats', 'show'));
    }

    public function broadcasts()
    {
        [$barangayId] = $this->barangayContext();
        abort_if(!$barangayId, 403, 'This account is not linked to a Barangay.');

        $notificationIds = DB::table('federation_broadcast_recipients')
            ->where('barangay_id', $barangayId)
            ->whereNotNull('notification_id')
            ->pluck('notification_id');

        $trackedBroadcasts = DB::table('federation_broadcast_recipients as recipients')
            ->join('federation_broadcasts as broadcasts', 'recipients.broadcast_id', '=', 'broadcasts.id')
            ->leftJoin('notifications', 'recipients.notification_id', '=', 'notifications.id')
            ->where('recipients.barangay_id', $barangayId)
            ->select(
                'broadcasts.id as id',
                'broadcasts.title',
                'broadcasts.message',
                'broadcasts.created_at',
                'broadcasts.purpose',
                'broadcasts.event_date',
                'broadcasts.event_time',
                'broadcasts.venue',
                'broadcasts.minutes',
                'notifications.is_read',
                'recipients.acknowledged_at',
                DB::raw('1 as receipt_tracking'),
                'recipients.notification_id'
            )
            ->get();
        // Broadcasts sent before per-Barangay tracking existed only live in notifications.
        // Merged in PHP rather than with UNION: the two tables can have different collations on MySQL.
        $legacyBroadcasts = DB::table('notifications')
            ->where('recipient_type', 'admin')
            ->where('recipient_role', 'barangay_admin')
            ->where('recipient_barangay_id', $barangayId)
            ->where('type', 'federation_broadcast')
            ->whereNotIn('id', $notificationIds)
            ->get(['id', 'title', 'message', 'created_at', 'is_read'])
            ->map(fn ($notification) => (object) [
                'id' => null,
                'title' => $notification->title,
                'message' => $notification->message,
                'created_at' => $notification->created_at,
                'purpose' => null,
                'event_date' => null,
                'event_time' => null,
                'venue' => null,
                'minutes' => null,
                'is_read' => $notification->is_read,
                'acknowledged_at' => null,
                'receipt_tracking' => 0,
                'notification_id' => $notification->id,
            ]);

        $all = $trackedBroadcasts->concat($legacyBroadcasts)
            ->sortByDesc(fn ($broadcast) => (string) $broadcast->created_at)
            ->values();
        $page = \Illuminate\Pagination\Paginator::resolveCurrentPage();
        $broadcasts = new \Illuminate\Pagination\LengthAwarePaginator(
            $all->forPage($page, 20)->values(),
            $all->count(),
            20,
            $page,
            ['path' => \Illuminate\Pagination\Paginator::resolveCurrentPath()]
        );

        return view('barangay.broadcasts', compact('broadcasts'));
    }

    public function markBroadcastRead(int $notificationId)
    {
        [$barangayId] = $this->barangayContext();
        abort_if(!$barangayId, 403, 'This account is not linked to a Barangay.');

        $notification = DB::table('notifications')
            ->where('id', $notificationId)
            ->where('recipient_type', 'admin')
            ->where('recipient_role', 'barangay_admin')
            ->where('recipient_barangay_id', $barangayId)
            ->where('type', 'federation_broadcast')
            ->first(['id']);
        abort_if(!$notification, 404);

        DB::table('notifications')
            ->where('id', $notification->id)
            ->update(['is_read' => 1]);

        return redirect()
            ->route('barangay.broadcasts')
            ->with('success', 'The broadcast has been marked as read.');
    }

    public function acknowledgeBroadcast(int $broadcastId)
    {
        [$barangayId] = $this->barangayContext();
        abort_if(!$barangayId, 403, 'This account is not linked to a Barangay.');

        $recipient = DB::table('federation_broadcast_recipients')
            ->where('broadcast_id', $broadcastId)
            ->where('barangay_id', $barangayId)
            ->first();
        abort_if(!$recipient, 404);

        DB::table('federation_broadcast_recipients')
            ->where('id', $recipient->id)
            ->whereNull('acknowledged_at')
            ->update(['acknowledged_at' => now(), 'updated_at' => now()]);

        return redirect()
            ->route('barangay.broadcasts')
            ->with('success', 'The broadcast has been acknowledged.');
    }

    public function eventAttendance($id)
    {
        [$barangayId, $barangayName] = $this->barangayContext();
        abort_if(!$barangayId, 403, 'This account is not linked to a Barangay.');

        $event = $this->forwardedEventForBarangay((int) $id, (int) $barangayId);
        $eventStart = Carbon::parse($event->date . ' ' . ($event->time ?? '00:00:00'));
        $attendanceOpen = now()->greaterThanOrEqualTo($eventStart);

        $participants = DB::table('event_participants')
            ->join('seniors', 'event_participants.senior_id', '=', 'seniors.id')
            ->where('event_participants.event_id', $id)
            ->where('seniors.barangay_id', $barangayId)
            ->where('seniors.status', 'Approved')
            ->where('seniors.active', 1)
            ->where('seniors.is_deceased', 0)
            ->select(
                'event_participants.id',
                'seniors.id as senior_id',
                'seniors.first_name',
                'seniors.last_name',
                'event_participants.status',
                'event_participants.marked_at'
            )
            ->orderBy('seniors.last_name')
            ->get();

        $summary = [
            'total'    => $participants->count(),
            'present'  => $participants->where('status', 'Present')->count(),
            'absent'   => $participants->where('status', 'Absent')->count(),
            'registered_only' => $participants->where('status', 'Registered')->count(),
        ];

        // Answers from the senior portal ("Dadalo ako"), this barangay's seniors only.
        $rsvps = \App\Services\SeniorRsvp::forEvent((int) $id, $event->date);
        if ($rsvps->isNotEmpty()) {
            $own = DB::table('seniors')->whereIn('id', $rsvps->keys())->where('barangay_id', $barangayId)->pluck('id')->map(fn ($v) => (int) $v)->all();
            $rsvps = $rsvps->only($own);
        }
        $rsvpCounts = \App\Services\SeniorRsvp::counts($rsvps);

        return view('barangay.event_attendance', compact(
            'event', 'participants', 'summary', 'barangayName', 'attendanceOpen', 'eventStart', 'rsvps', 'rsvpCounts'
        ));
    }

    public function synchronizeEventAttendanceRoster(int $id)
    {
        [$barangayId] = $this->barangayContext();
        abort_if(!$barangayId, 403, 'This account is not linked to a Barangay.');

        $this->forwardedEventForBarangay($id, $barangayId);
        $eligibleSeniorIds = DB::table('seniors')
            ->where('barangay_id', $barangayId)
            ->where('status', 'Approved')
            ->where('active', 1)
            ->where('is_deceased', 0)
            ->pluck('id');
        foreach ($eligibleSeniorIds->chunk(500) as $seniorIdChunk) {
            $rows = $seniorIdChunk->map(fn ($seniorId) => [
                'event_id' => $id,
                'senior_id' => $seniorId,
                'status' => 'Registered',
                'created_at' => now(),
                'updated_at' => now(),
            ])->all();
            DB::table('event_participants')->insertOrIgnore($rows);
        }

        return redirect()
            ->route('barangay.events.attendance', $id)
            ->with('success', 'Eligible seniors have been synchronized to the attendance list.');
    }

    public function markEventAttendancePresent(int $id, int $participant)
    {
        return $this->updateEventAttendance($id, $participant, 'Present');
    }

    public function markEventAttendanceAbsent(int $id, int $participant)
    {
        return $this->updateEventAttendance($id, $participant, 'Absent');
    }

    private function updateEventAttendance(int $eventId, int $participantId, string $status)
    {
        [$barangayId] = $this->barangayContext();
        abort_if(!$barangayId, 403, 'This account is not linked to a Barangay.');

        $event = $this->forwardedEventForBarangay($eventId, (int) $barangayId);

        $eventStart = Carbon::parse($event->date . ' ' . ($event->time ?? '00:00:00'));
        abort_if(now()->lt($eventStart), 403, 'Attendance marking opens when the event begins.');

        $participant = DB::table('event_participants')
            ->join('seniors', 'event_participants.senior_id', '=', 'seniors.id')
            ->where('event_participants.id', $participantId)
            ->where('event_participants.event_id', $eventId)
            ->where('seniors.barangay_id', $barangayId)
            ->where('seniors.status', 'Approved')
            ->where('seniors.active', 1)
            ->where('seniors.is_deceased', 0)
            ->select('event_participants.id')
            ->first();
        abort_if(!$participant, 404);

        DB::table('event_participants')->where('id', $participant->id)->update([
            'status' => $status,
            'marked_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', "Attendance marked {$status}.");
    }

    private function ensureEventAssignedToBarangay(int $eventId, int $barangayId): void
    {
        $hasBarangayAssignments = DB::table('event_barangays')
            ->where('event_id', $eventId)
            ->exists();
        abort_if(
            $hasBarangayAssignments
                && !DB::table('event_barangays')->where('event_id', $eventId)->where('barangay_id', $barangayId)->exists(),
            403,
            'This event was not assigned to your Barangay.'
        );
    }

    private function forwardedEventForBarangay(int $eventId, int $barangayId): object
    {
        $event = DB::table('events')
            ->where('id', $eventId)
            ->where('approval_status', 'approved')
            ->where('archived', 0)
            ->whereNotNull('federation_forwarded_at')
            ->first();
        abort_if(!$event, 404);
        $this->ensureEventAssignedToBarangay($eventId, $barangayId);

        return $event;
    }

    public function reports(Request $request)
    {
        [$barangayId, $barangayName] = $this->barangayContext();

        $sitioZones = DB::table('sitio_zones')
            ->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId))
            ->orderBy('name')
            ->get();

        $baseQuery = fn () => DB::table('seniors')
            ->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId));

        $summary = [
            'total'     => (clone $baseQuery())->count(),
            'approved'  => (clone $baseQuery())->where('status', 'Approved')->count(),
            'pending'   => (clone $baseQuery())->where('status', 'Pending')->count(),
            'interview' => (clone $baseQuery())->where('status', 'Interview')->count(),
            'rejected'  => (clone $baseQuery())->where('status', 'Rejected')->count(),
            'with_osca_id' => (clone $baseQuery())->where('has_osca_id', 1)->count(),
        ];

        $seniors = $baseQuery()->orderBy('last_name')->get();
        $grouped = $seniors->groupBy('status');

        // ---- Archived report (deceased / transferred), filterable ----
        $filterDate   = $request->input('date');       // Y-m-d, specific day naka-archive
        $filterAge    = $request->input('age_group');  // 60-69 | 70-79 | 80-89 | 90+
        $filterType   = $request->input('type', 'all'); // all | Deceased | Transferred

        $archivedQuery = Senior::query()
            ->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId));
        $archivedQuery = $this->scopeArchivedOnly($archivedQuery);

        if ($filterDate) {
            $archivedQuery->whereDate('deactivated_at', $filterDate);
        }

        if ($filterType === 'Deceased') {
            $archivedQuery->where('deactivation_reason', 'like', self::REASON_DECEASED . '%');
        } elseif ($filterType === 'Transferred') {
            $archivedQuery->where('deactivation_reason', 'like', self::REASON_TRANSFERRED . '%');
        }

        if ($filterAge) {
            [$min, $max] = match ($filterAge) {
                '60-69' => [60, 69],
                '70-79' => [70, 79],
                '80-89' => [80, 89],
                '90+'   => [90, 200],
                default => [0, 200],
            };
            $archivedQuery->whereBetween('age', [$min, $max]);
        }

        $archivedSeniors = $archivedQuery->orderByDesc('deactivated_at')->get();

        $archivedSummary = [
            'total'       => $archivedSeniors->count(),
            'deceased'    => $archivedSeniors->where('deactivation_reason', 'like', self::REASON_DECEASED . '%')->count(),
            'transferred' => $archivedSeniors->where('deactivation_reason', 'like', self::REASON_TRANSFERRED . '%')->count(),
        ];

        return view('barangay.reports', compact(
            'summary', 'seniors', 'grouped', 'barangayName',
            'archivedSeniors', 'archivedSummary', 'sitioZones',
            'filterDate', 'filterAge', 'filterType'
        ));
    }
}
