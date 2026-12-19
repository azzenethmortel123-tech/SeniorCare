<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Health referral monitoring. The OSCA Head issues a check-up referral (from the DSS health flags);
 * the Barangay and the senior then add updates (status, remarks, check-up summary, prescription)
 * so there is one continuous health history per referral.
 */
class HealthReferrals
{
    public const DISK = 'local';
    public const FOLDER = 'health-referrals';

    /** status => [English label, Tagalog note for the senior, badge class] */
    public const STATUSES = [
        'referred' => ['Referred', 'Nabigyan ng referral, hindi pa nakakapagpa-check-up', 'text-bg-warning'],
        'checked_up' => ['Checked up', 'Nakapagpa-check-up na', 'text-bg-info'],
        'under_treatment' => ['Under treatment', 'Ginagamot / may iniinom na gamot', 'text-bg-primary'],
        'resolved' => ['Resolved', 'Maayos na ang kalagayan', 'text-bg-success'],
        'did_not_go' => ['Did not go', 'Hindi nakapunta sa check-up', 'text-bg-danger'],
    ];

    /** Statuses that end the referral (no more follow-up needed). */
    public const CLOSED = ['resolved'];

    public const FILE_KINDS = [
        'checkup_summary' => 'Check-up summary',
        'prescription' => 'Prescription',
        'lab_result' => 'Lab result',
        'other' => 'Other',
    ];

    public static function ready(): bool
    {
        return Schema::hasTable('health_referrals') && Schema::hasTable('health_referral_updates') && Schema::hasTable('health_referral_files');
    }

    public static function label(?string $status): string
    {
        return self::STATUSES[$status][0] ?? ucfirst(str_replace('_', ' ', (string) $status));
    }

    public static function badge(?string $status): string
    {
        return self::STATUSES[$status][2] ?? 'text-bg-secondary';
    }

    /** The referral still being followed up for a senior, if any. */
    public static function openFor(int $seniorId): ?object
    {
        return DB::table('health_referrals')->where('senior_id', $seniorId)->whereNotIn('status', self::CLOSED)
            ->orderByDesc('id')->first();
    }

    /** senior_id => open referral, for a list of seniors (the Health Monitoring table). */
    public static function openForMany(iterable $seniorIds): Collection
    {
        $ids = collect($seniorIds)->map(fn ($id) => (int) $id)->filter()->unique()->values();
        if ($ids->isEmpty() || !self::ready()) {
            return collect();
        }

        return DB::table('health_referrals')->whereIn('senior_id', $ids)->whereNotIn('status', self::CLOSED)
            ->orderBy('id')->get()->keyBy('senior_id');
    }

    /**
     * Issues a referral (or returns the open one so a senior never has two at once), and tells the
     * senior and the Barangay.
     */
    public static function issue(int $seniorId, ?string $level, string $reason, ?string $referredTo = null): object
    {
        if ($open = self::openFor($seniorId)) {
            return $open;
        }
        $senior = DB::table('seniors')->where('id', $seniorId)->first(['id', 'first_name', 'last_name', 'barangay_id']);
        abort_unless($senior, 404);

        $id = DB::transaction(function () use ($senior, $level, $reason, $referredTo) {
            $id = DB::table('health_referrals')->insertGetId([
                'senior_id' => $senior->id,
                'barangay_id' => $senior->barangay_id,
                'level' => $level,
                'reason' => $reason,
                'referred_to' => $referredTo ?: 'Rural Health Unit (RHU)',
                'status' => 'referred',
                'issued_by_id' => session('admin_id'),
                'issued_by_name' => session('full_name') ?: 'OSCA Head',
                'issued_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('health_referrals')->where('id', $id)->update(['reference_no' => 'HR-' . now()->format('Y') . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT)]);
            DB::table('health_referral_updates')->insert([
                'health_referral_id' => $id,
                'status' => 'referred',
                'remarks' => 'Referral letter issued for: ' . $reason . '.',
                'author_type' => 'head_admin',
                'author_id' => session('admin_id'),
                'author_name' => session('full_name') ?: 'OSCA Head',
                'created_at' => now(),
            ]);

            return $id;
        });

        $name = trim($senior->first_name . ' ' . $senior->last_name);
        Notification::notifySenior((int) $senior->id, 'health_referral', 'May health referral ka',
            'Binigyan ka ng OSCA ng referral para magpa-check-up (' . $reason . '). Buksan ang referral letter, i-print, at dalhin sa health center. Kung wala kang printer, magpa-print sa iyong Barangay. Pagkatapos, i-upload dito ang check-up summary o reseta.',
            route('senior.health_profile', [], false) . '#healthReferrals');
        if ($senior->barangay_id) {
            Notification::notifyBarangayAdmins((int) $senior->barangay_id, 'health_referral', 'New health referral',
                $name . ' was given a check-up referral (' . $reason . '). They can print the letter from their account; print it for them if they cannot. Please follow up.',
                route('barangay.health_referrals.show', $id, false));
        }

        return DB::table('health_referrals')->find($id);
    }

    /** Timeline note when the letter is printed; also how the lists know it was. */
    public const PRINTED = 'Printed the referral letter.';

    /** Once per side (senior, Barangay). */
    public static function markPrinted(int $referralId, string $authorType, ?int $authorId, ?string $authorName): void
    {
        $note = ['health_referral_id' => $referralId, 'author_type' => $authorType, 'remarks' => self::PRINTED];
        if (!DB::table('health_referral_updates')->where($note)->exists()) {
            DB::table('health_referral_updates')->insert($note + ['author_id' => $authorId, 'author_name' => $authorName, 'created_at' => now()]);
        }
    }

    /** Text of the letter of one referral (a row of query()), as it was issued. */
    public static function letter(object $referral): array
    {
        $values = [
            'name' => trim($referral->first_name . ' ' . ($referral->middle_name ? $referral->middle_name . ' ' : '') . $referral->last_name),
            'age' => $referral->birthdate ? (string) \Carbon\Carbon::parse($referral->birthdate)->age : '',
            'barangay' => (string) $referral->barangay_name,
            'conditions' => (string) $referral->reason,
        ];
        $paragraphs = preg_split('/\R\s*\R/', trim(EmailTemplates::text(EmailTemplates::HEALTH_LETTER_KEY, 'body', $values)));
        if ($referral->level === SeniorHealthFlags::URGENT) {
            array_splice($paragraphs, -1, 0, [EmailTemplates::text(EmailTemplates::HEALTH_LETTER_KEY, 'after', $values)]);
        }

        return [
            'item' => (object) ['full_name' => $values['name'], 'recommendation' => ''],
            'reference' => $referral->reference_no,
            'letterDate' => $referral->issued_at,
            'title' => EmailTemplates::text(EmailTemplates::HEALTH_LETTER_KEY, 'heading', $values),
            'paragraphs' => $paragraphs,
            'signatory' => Schema::hasTable('osca_members') ? DB::table('osca_members')->where('group_key', 'office_leader')
                ->where('position', 'like', '%OSCA Head%')->whereNull('archived_at')->first(['member_name', 'position']) : null,
        ];
    }

    /**
     * Adds an update with optional files. $status is ignored for seniors (only the Barangay changes it).
     *
     * @param  array<int, array{0: UploadedFile, 1: string}>  $files  [file, kind]
     */
    public static function addUpdate(object $referral, string $authorType, ?int $authorId, ?string $authorName, ?string $status, ?string $remarks, ?string $checkupDate, array $files = []): int
    {
        $status = $authorType === 'senior' ? null : ($status && isset(self::STATUSES[$status]) && $status !== $referral->status ? $status : null);

        $updateId = DB::transaction(function () use ($referral, $authorType, $authorId, $authorName, $status, $remarks, $checkupDate, $files) {
            $updateId = DB::table('health_referral_updates')->insertGetId([
                'health_referral_id' => $referral->id,
                'status' => $status,
                'remarks' => $remarks,
                'checkup_date' => $checkupDate ?: null,
                'author_type' => $authorType,
                'author_id' => $authorId,
                'author_name' => $authorName,
                'created_at' => now(),
            ]);
            foreach ($files as [$file, $kind]) {
                DB::table('health_referral_files')->insert([
                    'health_referral_id' => $referral->id,
                    'health_referral_update_id' => $updateId,
                    'kind' => isset(self::FILE_KINDS[$kind]) ? $kind : 'other',
                    'path' => $file->store(self::FOLDER . '/' . $referral->id, self::DISK),
                    'original_name' => mb_substr($file->getClientOriginalName(), 0, 250),
                    'mime' => $file->getMimeType(),
                    'size' => $file->getSize(),
                    'created_at' => now(),
                ]);
            }
            $changes = ['updated_at' => now()];
            if ($status) {
                $changes['status'] = $status;
                $changes['closed_at'] = in_array($status, self::CLOSED, true) ? now() : null;
            }
            DB::table('health_referrals')->where('id', $referral->id)->update($changes);

            return $updateId;
        });

        $what = $status ? 'Status: ' . self::label($status) . '.' : (count($files) ? 'New file uploaded.' : 'New remarks.');
        if ($authorType === 'senior') {
            if ($referral->barangay_id) {
                $senior = DB::table('seniors')->where('id', $referral->senior_id)->first(['first_name', 'last_name']);
                Notification::notifyBarangayAdmins((int) $referral->barangay_id, 'health_referral', 'Health referral update',
                    trim(($senior->first_name ?? '') . ' ' . ($senior->last_name ?? '')) . ' posted an update on their health referral. ' . $what,
                    route('barangay.health_referrals.show', $referral->id, false));
            }
        } else {
            Notification::notifySenior((int) $referral->senior_id, 'health_referral', 'Update sa iyong health referral',
                ($status ? 'Status: ' . self::label($status) . '. ' : '') . ($remarks ? mb_substr($remarks, 0, 160) : 'May bagong update ang Barangay.'),
                route('senior.health_profile', [], false) . '#healthReferrals', false);
        }

        return $updateId;
    }

    /** List query with senior and barangay names. */
    public static function query(?int $barangayId = null)
    {
        return DB::table('health_referrals')
            ->join('seniors', 'seniors.id', '=', 'health_referrals.senior_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'health_referrals.barangay_id')
            ->when($barangayId, fn ($q) => $q->where('health_referrals.barangay_id', $barangayId))
            ->select('health_referrals.*', 'seniors.first_name', 'seniors.middle_name', 'seniors.last_name', 'seniors.birthdate', 'barangays.name as barangay_name')
            ->selectSub(DB::table('health_referral_updates')->selectRaw('MAX(created_at)')->whereColumn('health_referral_id', 'health_referrals.id'), 'last_update_at')
            ->selectSub(DB::table('health_referral_updates')->selectRaw('MIN(created_at)')->whereColumn('health_referral_id', 'health_referrals.id')->where('remarks', self::PRINTED), 'letter_printed_at')
            ->selectSub(DB::table('health_referral_files')->selectRaw('COUNT(*)')->whereColumn('health_referral_id', 'health_referrals.id'), 'file_count');
    }

    /** Status => count, for the summary chips. */
    public static function counts(?int $barangayId = null): array
    {
        $rows = DB::table('health_referrals')->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId))
            ->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status');

        return collect(self::STATUSES)->map(fn ($meta, $key) => (int) ($rows[$key] ?? 0))->all();
    }

    /** One referral with its updates (newest first), each holding its files. */
    public static function history(int $referralId): Collection
    {
        $files = DB::table('health_referral_files')->where('health_referral_id', $referralId)->orderBy('id')->get()->groupBy('health_referral_update_id');

        return DB::table('health_referral_updates')->where('health_referral_id', $referralId)
            ->orderByDesc('created_at')->orderByDesc('id')->get()
            ->each(fn ($u) => $u->files = $files->get($u->id, collect()));
    }

    /** All referrals of a senior with their history, newest first (senior Health page and record views). */
    public static function forSenior(int $seniorId): Collection
    {
        if (!self::ready()) {
            return collect();
        }

        return DB::table('health_referrals')->where('senior_id', $seniorId)->orderByDesc('id')->get()
            ->each(fn ($r) => $r->updates = self::history((int) $r->id));
    }
}
