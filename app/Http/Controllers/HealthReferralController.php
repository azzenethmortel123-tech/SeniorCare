<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use App\Services\HealthReferrals;
use App\Services\SeniorHealthFlags;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Health referral monitoring.
 *  - OSCA Head: sends the referral from Health Monitoring and watches every referral (view only).
 *  - Barangay Admin: sees who was given one and follows them up (status, remarks, files).
 *  - Senior: prints the letter, sees their referral history and uploads their check-up summary or prescription.
 */
class HealthReferralController extends Controller
{
    private const FILE_RULES = ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'];
    private const ADMIN_VIEW_ROLES = ['head_admin'];

    // ---- OSCA Head -------------------------------------------------------------------------------

    /** "Send referral" on Health Monitoring: the senior gets the letter to print, and the Barangay sees who was given one. */
    public function issue(int $senior, SeniorHealthFlags $healthFlags)
    {
        $this->ensureReady();
        $item = $healthFlags->forSenior($senior);
        if (!$item?->level) {
            return redirect()->route('admin.reports.health')
                ->with('warning', 'This senior has no untreated illness on record, so no referral is needed.');
        }
        $conditions = $healthFlags->letterConditions($item);
        $referral = HealthReferrals::issue($senior, $item->level, $conditions->isEmpty() ? 'a health concern that needs assessment' : $conditions->implode(', '));

        app(AuditLogService::class)->log('health_referral_issued', 'senior', $senior, $item->full_name, 'Issued health referral ' . $referral->reference_no . '.');

        return back()->with('success', "Referral {$referral->reference_no} was sent to {$item->full_name}. They can print the letter, and their barangay can see it.");
    }

    public function adminIndex(Request $request)
    {
        $this->ensureReady();

        return view('admin.health_referrals.index', $this->listData($request, null) + [
            'barangays' => DB::table('barangays')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function adminShow(int $id)
    {
        $this->ensureReady();
        $referral = HealthReferrals::query()->where('health_referrals.id', $id)->firstOrFail();

        return view('admin.health_referrals.show', [
            'referral' => $referral,
            'updates' => HealthReferrals::history($id),
        ]);
    }

    // ---- Barangay Admin --------------------------------------------------------------------------

    public function barangayIndex(Request $request)
    {
        $this->ensureReady();
        [$barangayId, $barangayName] = $this->barangay();

        return view('barangay.health_referrals.index', $this->listData($request, $barangayId) + ['barangayName' => $barangayName]);
    }

    public function barangayShow(int $id)
    {
        $this->ensureReady();
        [$barangayId] = $this->barangay();
        $referral = HealthReferrals::query($barangayId)->where('health_referrals.id', $id)->firstOrFail();

        return view('barangay.health_referrals.show', [
            'referral' => $referral,
            'updates' => HealthReferrals::history($id),
        ]);
    }

    public function barangayUpdate(Request $request, int $id)
    {
        $this->ensureReady();
        [$barangayId] = $this->barangay();
        $referral = DB::table('health_referrals')->where('barangay_id', $barangayId)->where('id', $id)->first();
        abort_unless($referral, 404);

        $data = $request->validate([
            'status' => ['nullable', 'in:' . implode(',', array_keys(HealthReferrals::STATUSES))],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'checkup_date' => ['nullable', 'date', 'before_or_equal:today'],
            'files' => ['nullable', 'array', 'max:6'],
            'files.*' => self::FILE_RULES,
            'kinds' => ['nullable', 'array'],
            'kinds.*' => ['nullable', 'in:' . implode(',', array_keys(HealthReferrals::FILE_KINDS))],
        ], $this->messages());

        $files = $this->files($request);
        $statusChanged = !empty($data['status']) && $data['status'] !== $referral->status;
        if (!$statusChanged && blank($data['remarks'] ?? null) && !$files) {
            return back()->withErrors(['remarks' => 'Change the status, write remarks, or attach a file.'])->withInput();
        }

        $account = DB::table('barangay_admin_accounts')->where('id', session('admin_id'))->first();
        HealthReferrals::addUpdate($referral, 'barangay_admin', (int) session('admin_id'),
            session('full_name') ?: ($account->full_name ?? $account->username ?? 'Barangay Admin'),
            $data['status'] ?? null, $data['remarks'] ?? null, $data['checkup_date'] ?? null, $files);

        return redirect()->route('barangay.health_referrals.show', $id)->with('success', 'The update was saved and the senior was notified.');
    }

    /** The letter, for a senior who has no account or printer. */
    public function barangayLetter(int $id)
    {
        $this->ensureReady();
        [$barangayId] = $this->barangay();
        $referral = HealthReferrals::query($barangayId)->where('health_referrals.id', $id)->firstOrFail();

        return view('admin.head.reports.health_letter', HealthReferrals::letter($referral) + [
            'backUrl' => route('barangay.health_referrals.index'),
            'printedUrl' => route('barangay.health_referrals.printed', $id),
        ]);
    }

    public function barangayPrinted(int $id)
    {
        $this->ensureReady();
        [$barangayId] = $this->barangay();
        abort_unless(DB::table('health_referrals')->where('barangay_id', $barangayId)->where('id', $id)->exists(), 404);
        HealthReferrals::markPrinted($id, 'barangay_admin', (int) session('admin_id'), session('full_name') ?: 'Barangay Admin');

        return response()->noContent();
    }

    // ---- Senior ----------------------------------------------------------------------------------

    /** The senior's own referral letter, ready to print. */
    public function seniorLetter(int $id)
    {
        $this->ensureReady();
        $referral = HealthReferrals::query()->where('health_referrals.senior_id', (int) session('senior_id'))->where('health_referrals.id', $id)->firstOrFail();

        return view('admin.head.reports.health_letter', HealthReferrals::letter($referral) + [
            'backUrl' => route('senior.health_profile') . '#healthReferrals',
            'printedUrl' => route('senior.health_referrals.printed', $id),
            'forSenior' => true,
        ]);
    }

    public function seniorPrinted(int $id)
    {
        $this->ensureReady();
        $referral = HealthReferrals::query()->where('health_referrals.senior_id', (int) session('senior_id'))->where('health_referrals.id', $id)->firstOrFail();
        HealthReferrals::markPrinted($id, 'senior', (int) $referral->senior_id, trim($referral->first_name . ' ' . $referral->last_name));

        return response()->noContent();
    }

    public function seniorUpdate(Request $request, int $id)
    {
        $this->ensureReady();
        $seniorId = (int) session('senior_id');
        $referral = DB::table('health_referrals')->where('senior_id', $seniorId)->where('id', $id)->first();
        abort_unless($referral, 404);

        $data = $request->validate([
            'remarks' => ['nullable', 'string', 'max:2000'],
            'checkup_date' => ['nullable', 'date', 'before_or_equal:today'],
            'files' => ['nullable', 'array', 'max:6'],
            'files.*' => self::FILE_RULES,
            'kinds' => ['nullable', 'array'],
            'kinds.*' => ['nullable', 'in:' . implode(',', array_keys(HealthReferrals::FILE_KINDS))],
        ], $this->messages());

        $files = $this->files($request);
        if (blank($data['remarks'] ?? null) && !$files) {
            return redirect(route('senior.health_profile') . '#healthReferrals')
                ->withErrors(['referral_' . $id => 'Maglagay ng sulat o mag-upload ng check-up summary o reseta.']);
        }

        $senior = DB::table('seniors')->where('id', $seniorId)->first(['first_name', 'last_name']);
        HealthReferrals::addUpdate($referral, 'senior', $seniorId, trim(($senior->first_name ?? '') . ' ' . ($senior->last_name ?? '')),
            null, $data['remarks'] ?? null, $data['checkup_date'] ?? null, $files);

        return redirect(route('senior.health_profile') . '#healthReferrals')->with('success', 'Naipadala na ang iyong update. Makikita ito ng Barangay.');
    }

    // ---- Files -----------------------------------------------------------------------------------

    /** Opens an uploaded check-up summary or prescription. Owner senior, their Barangay, and the OSCA Head only. */
    public function file(int $fileId)
    {
        $this->ensureReady();
        $file = DB::table('health_referral_files')
            ->join('health_referrals', 'health_referrals.id', '=', 'health_referral_files.health_referral_id')
            ->where('health_referral_files.id', $fileId)
            ->first(['health_referral_files.*', 'health_referrals.senior_id', 'health_referrals.barangay_id']);
        abort_unless($file && Storage::disk(HealthReferrals::DISK)->exists($file->path), 404);
        abort_unless($this->canOpen($file), 403);

        $name = $file->original_name ?: basename($file->path);

        return Storage::disk(HealthReferrals::DISK)->response($file->path, $name, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline; filename="' . str_replace('"', '', $name) . '"',
        ]);
    }

    private function canOpen(object $file): bool
    {
        if (session('senior_id') && (int) session('senior_id') === (int) $file->senior_id) {
            return true;
        }
        $role = (string) session('role');
        $adminId = (int) session('admin_id');
        if (!$adminId) {
            return false;
        }
        if ($role === 'barangay_admin') {
            $barangayId = DB::table('barangay_admin_accounts')->where('id', $adminId)->where('role', 'barangay_admin')
                ->where('status', 'Active')->whereNull('archived_at')->value('barangay_id');

            return $barangayId && (int) $barangayId === (int) $file->barangay_id;
        }

        return in_array($role, self::ADMIN_VIEW_ROLES, true)
            && DB::table('admins')->where('id', $adminId)->where('role', $role)
                ->where(fn ($q) => $q->whereNull('active')->orWhere('active', 1))->exists();
    }

    // ---- Helpers ---------------------------------------------------------------------------------

    private function listData(Request $request, ?int $barangayId): array
    {
        $filters = [
            'status' => (string) $request->query('status', ''),
            'q' => trim((string) $request->query('q', '')),
            'barangay_id' => $barangayId ? null : ($request->integer('barangay_id') ?: null),
        ];
        $referrals = HealthReferrals::query($barangayId)
            ->when($filters['status'] === 'open', fn ($q) => $q->whereNotIn('health_referrals.status', HealthReferrals::CLOSED))
            ->when(isset(HealthReferrals::STATUSES[$filters['status']]), fn ($q) => $q->where('health_referrals.status', $filters['status']))
            ->when($filters['barangay_id'], fn ($q, $b) => $q->where('health_referrals.barangay_id', $b))
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filters['q']) . '%';
                $q->where(fn ($w) => $w->where('seniors.first_name', 'like', $like)->orWhere('seniors.last_name', 'like', $like)
                    ->orWhere('health_referrals.reference_no', 'like', $like));
            })
            ->orderByRaw("CASE WHEN health_referrals.status = 'resolved' THEN 1 ELSE 0 END")
            ->orderByDesc('health_referrals.issued_at')
            ->paginate(20)->withQueryString();

        return ['referrals' => $referrals, 'counts' => HealthReferrals::counts($barangayId), 'filters' => $filters];
    }

    /** @return array<int, array{0: \Illuminate\Http\UploadedFile, 1: string}> */
    private function files(Request $request): array
    {
        $kinds = (array) $request->input('kinds', []);

        return collect($request->file('files', []))->filter()
            ->map(fn ($file, $i) => [$file, (string) ($kinds[$i] ?? 'other')])->values()->all();
    }

    private function messages(): array
    {
        return [
            'files.*.mimes' => 'Files must be a photo (JPG, PNG, WEBP) or a PDF.',
            'files.*.max' => 'Each file can be up to 5 MB.',
            'files.max' => 'Up to 6 files at a time.',
            'checkup_date.before_or_equal' => 'The check-up date cannot be in the future.',
        ];
    }

    private function barangay(): array
    {
        $account = DB::table('barangay_admin_accounts')->where('id', session('admin_id'))->where('role', 'barangay_admin')
            ->where('status', 'Active')->whereNull('archived_at')->first(['barangay_id']);
        abort_if(!$account || !$account->barangay_id, 403, 'This account is not linked to a Barangay.');

        return [(int) $account->barangay_id, DB::table('barangays')->where('id', $account->barangay_id)->value('name') ?: 'Barangay'];
    }

    private function ensureReady(): void
    {
        abort_unless(HealthReferrals::ready(), 409, 'Run the health referrals SQL (database/sql/2026_12_08_health_referrals.sql) first.');
    }
}
