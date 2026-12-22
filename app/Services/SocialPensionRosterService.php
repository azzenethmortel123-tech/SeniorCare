<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class SocialPensionRosterService
{
    private const MAX_ROWS = 20000;

    public function __construct(private readonly SeniorReferenceImportService $spreadsheetReader)
    {
    }

    /** The columns of a roster file, in order. A list picked in the system uses the same ones. */
    public const COLUMNS = ['osca_id_no' => 'OSCA ID No', 'first_name' => 'First Name', 'middle_name' => 'Middle Name', 'last_name' => 'Last Name', 'birthdate' => 'Birthdate'];

    public function preview(UploadedFile $file, ?int $actorId): int
    {
        [$headers, $sourceRows] = $this->spreadsheetReader->readSpreadsheet($file);

        return $this->previewRows($headers, $sourceRows, $file->getClientOriginalName(), $actorId);
    }

    /**
     * Seniors ticked one by one in the system become the same rows a roster file has
     * (OSCA ID No, First Name, Middle Name, Last Name, Birthdate) and are counted and matched the same way.
     */
    public function previewFromSeniors(array $seniorIds, ?int $actorId): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $seniorIds))));
        if (!$ids) {
            throw new RuntimeException('Tick at least one senior.');
        }
        if (count($ids) > self::MAX_ROWS) {
            throw new RuntimeException('The list exceeds the 20,000-row limit.');
        }
        $rows = DB::table('seniors')->whereIn('id', $ids)
            ->orderBy('last_name')->orderBy('first_name')
            ->get(['osca_id_no', 'first_name', 'middle_name', 'last_name', 'birthdate'])
            ->map(fn ($senior) => [
                (string) ($senior->osca_id_no ?? ''), (string) $senior->first_name, (string) ($senior->middle_name ?? ''),
                (string) $senior->last_name, $senior->birthdate ? \Illuminate\Support\Carbon::parse($senior->birthdate)->toDateString() : '',
            ])->all();

        return $this->previewRows(array_keys(self::COLUMNS), $rows, 'Picked in the system: ' . count($rows) . ' senior(s)', $actorId);
    }

    /** Seniors who can be put on a pension list: approved, active and living. */
    public function pickableSeniors(): Collection
    {
        return DB::table('seniors')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('seniors.status', 'Approved')->where('seniors.active', 1)->where('seniors.is_deceased', 0)
            ->orderBy('seniors.last_name')->orderBy('seniors.first_name')
            ->get(['seniors.id', 'seniors.osca_id_no', 'seniors.first_name', 'seniors.middle_name', 'seniors.last_name', 'seniors.birthdate', 'barangays.name as barangay_name',
                ...(\Illuminate\Support\Facades\Schema::hasColumn('seniors', 'social_pensioner') ? ['seniors.social_pensioner'] : [])]);
    }

    private function previewRows(array $headers, array $sourceRows, string $fileName, ?int $actorId): int
    {
        $headers = array_map(fn ($header) => $this->canonicalHeader($header), $headers);
        if (count(array_unique($headers)) !== count($headers)) {
            throw new RuntimeException('Duplicate column names were found after OSCA header normalization.');
        }
        $required = ['osca_id_no', 'first_name', 'last_name', 'birthdate'];
        $missing = array_values(array_diff($required, $headers));
        if ($missing) {
            throw new RuntimeException('Required columns: OSCA ID No, First Name, Last Name, Birthdate (Middle Name is optional). Leave OSCA ID blank only when matching by name and birthdate.');
        }
        if (count($sourceRows) > self::MAX_ROWS) {
            throw new RuntimeException('The roster exceeds the 20,000-row limit.');
        }

        $seniors = DB::table('seniors')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->select([
                'seniors.id',
                'seniors.osca_id_no',
                'seniors.osca_id_normalized',
                'seniors.first_name',
                'seniors.middle_name',
                'seniors.last_name',
                'seniors.birthdate',
                'seniors.status',
                'seniors.active',
                'seniors.is_deceased',
                'seniors.barangay_id',
                'barangays.name as barangay_name',
            ])
            ->when(Schema::hasColumn('seniors', 'deactivation_reason'), fn ($query) => $query->addSelect('seniors.deactivation_reason', 'seniors.deactivated_at'))
            ->get();

        $seniorsByOsCaId = [];
        $seniorsByIdentity = [];
        foreach ($seniors as $senior) {
            $oscaId = $this->normalizeId($senior->osca_id_normalized ?: $senior->osca_id_no);
            if ($oscaId !== '') {
                $seniorsByOsCaId[$oscaId][] = $senior;
            }
            $seniorsByIdentity[$this->identityKey(
                $senior->first_name,
                $senior->last_name,
                $senior->birthdate
            )][] = $senior;
        }

        $seenSeniorIds = [];
        $entries = [];
        foreach ($sourceRows as $index => $sourceRow) {
            if (count($sourceRow) > count($headers)) {
                $entries[] = [
                    'row_number' => $index + 2,
                    'senior_id' => null,
                    'provided_osca_id' => null,
                    'first_name' => null,
                    'middle_name' => null,
                    'last_name' => null,
                    'birthdate' => null,
                    'match_method' => null,
                    'status' => 'invalid',
                    'reason' => 'This row contains values beyond the header columns.',
                ];
                continue;
            }
            $values = array_pad(array_slice($sourceRow, 0, count($headers)), count($headers), '');
            $row = array_combine($headers, $values);
            if (count(array_filter($row, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $oscaId = trim((string) ($row['osca_id_no'] ?? ''));
            $firstName = trim((string) ($row['first_name'] ?? ''));
            $middleName = trim((string) ($row['middle_name'] ?? ''));
            $lastName = trim((string) ($row['last_name'] ?? ''));
            $birthdate = $this->normalizeBirthdate($row['birthdate'] ?? '');
            $matches = [];
            $matchMethod = null;
            $status = 'unmatched';
            $reason = 'No senior record matched this row.';

            if ($oscaId !== '') {
                $matches = $seniorsByOsCaId[$this->normalizeId($oscaId)] ?? [];
                $matchMethod = 'osca_id';
            } elseif ($firstName !== '' && $lastName !== '' && $birthdate !== '') {
                $matches = $seniorsByIdentity[$this->identityKey($firstName, $lastName, $birthdate)] ?? [];
                if ($middleName !== '') {
                    $middleKey = $this->normalizeName($middleName);
                    $matches = array_values(array_filter(
                        $matches,
                        fn ($candidate) => $this->normalizeName($candidate->middle_name) === $middleKey
                    ));
                }
                $matchMethod = 'name_birthdate';
            } else {
                $reason = 'Provide an OSCA ID or a first name, last name, and birthdate.';
            }

            $senior = null;
            if (count($matches) > 1) {
                $status = 'ambiguous';
                $reason = 'More than one senior record matches; correct the source details before activation.';
            } elseif (count($matches) === 1) {
                $senior = $matches[0];
                $identityMismatch = ($firstName !== '' && $this->normalizeName($firstName) !== $this->normalizeName($senior->first_name))
                    || ($lastName !== '' && $this->normalizeName($lastName) !== $this->normalizeName($senior->last_name))
                    || ($birthdate && $birthdate !== $senior->birthdate)
                    || ($middleName !== '' && $senior->middle_name && $this->normalizeName($middleName) !== $this->normalizeName($senior->middle_name));
                if ($identityMismatch) {
                    $status = 'identity_mismatch';
                    $reason = 'The OSCA ID matched, but the provided name or birthdate differs from the senior record.';
                } elseif ($held = $this->heldReason($senior)) {
                    // The LGU list is kept as sent; this row only gets no payout and is reported back.
                    $status = 'held';
                    $reason = $held;
                } elseif ((int) $senior->active !== 1
                    || $senior->status !== 'Approved'
                    || (int) $senior->is_deceased === 1) {
                    $status = 'ineligible';
                    $reason = 'The matching record is not active, approved, and living in OSCA.';
                } elseif (isset($seenSeniorIds[$senior->id])) {
                    $status = 'duplicate';
                    $reason = 'This senior appears more than once in the uploaded roster.';
                } else {
                    $status = 'matched';
                    $reason = null;
                    $seenSeniorIds[$senior->id] = true;
                }
            }

            $entries[] = [
                'row_number' => $index + 2,
                'senior_id' => $senior?->id,
                'provided_osca_id' => $oscaId ?: null,
                'first_name' => $firstName ?: null,
                'middle_name' => $middleName ?: null,
                'last_name' => $lastName ?: null,
                'birthdate' => $birthdate ?: null,
                'match_method' => $matchMethod,
                'status' => $status,
                'reason' => $reason,
                'source_snapshot' => json_encode([
                    'provided_osca_id' => $oscaId ?: null,
                    'first_name' => $firstName ?: null,
                    'middle_name' => $middleName ?: null,
                    'last_name' => $lastName ?: null,
                    'birthdate' => $birthdate ?: null,
                ], JSON_THROW_ON_ERROR),
            ];
        }

        if (!$entries) {
            throw new RuntimeException('The roster contains no recipient rows.');
        }

        return DB::transaction(function () use ($fileName, $actorId, $entries) {
            $batchId = DB::table('social_pension_roster_imports')->insertGetId([
                'file_name' => mb_substr($fileName, 0, 255),
                'created_by' => $actorId,
                'status' => 'preview',
                'row_count' => count($entries),
                'matched_count' => collect($entries)->where('status', 'matched')->count(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach (array_chunk($entries, 500) as $chunk) {
                $rows = array_map(function ($entry) use ($batchId) {
                    if (!Schema::hasColumn('social_pension_roster_entries', 'source_snapshot')) {
                        unset($entry['source_snapshot']);
                    }

                    return [
                        'import_id' => $batchId,
                        ...$entry,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }, $chunk);
                DB::table('social_pension_roster_entries')->insert($rows);
            }

            return $batchId;
        });
    }

    public function activate(int $batchId): bool
    {
        return DB::transaction(function () use ($batchId) {
            $batch = DB::table('social_pension_roster_imports')
                ->where('id', $batchId)
                ->lockForUpdate()
                ->first();
            if (!$batch
                || $batch->status !== 'submitted'
                || !$batch->created_by
                || !DB::table('admins')
                    ->where('id', $batch->created_by)
                    ->whereIn('role', ['head_admin', 'encoder'])   // the Head uploads it now; older ones came from the Encoder
                    ->where('active', 1)
                    ->exists()) {
                return false;
            }

            $entryCounts = DB::table('social_pension_roster_entries')
                ->where('import_id', $batchId)
                ->selectRaw('COUNT(*) as total, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as matched, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as held', ['matched', 'held'])
                ->first();
            // Ready when every row matched or is held (deceased/archived in OSCA, no payout).
            if (!$entryCounts || (int) $entryCounts->matched === 0
                || (int) $entryCounts->total !== (int) $entryCounts->matched + (int) $entryCounts->held) {
                return false;
            }
            $currentlyEligible = DB::table('social_pension_roster_entries')
                ->join('seniors', 'seniors.id', '=', 'social_pension_roster_entries.senior_id')
                ->where('social_pension_roster_entries.import_id', $batchId)
                ->where('social_pension_roster_entries.status', 'matched')
                ->where('seniors.status', 'Approved')
                ->where('seniors.active', 1)
                ->where('seniors.is_deceased', 0)
                ->count();
            if ((int) $currentlyEligible !== (int) $entryCounts->matched) {
                return false;
            }

            DB::table('social_pension_roster_imports')
                ->where('status', 'active')
                ->update(['status' => 'superseded', 'updated_at' => now()]);
            $activationUpdates = ['status' => 'active', 'updated_at' => now()];
            if (Schema::hasColumn('social_pension_roster_imports', 'reviewed_by')) {
                $activationUpdates['reviewed_by'] = session('admin_id');
                $activationUpdates['reviewed_at'] = now();
            }
            DB::table('social_pension_roster_imports')->where('id', $batchId)->update($activationUpdates);

            return true;
        });
    }

    public function activeRoster(?int $barangayId = null): array
    {
        $batch = DB::table('social_pension_roster_imports')
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        if (!$batch) {
            return ['batch' => null, 'seniors' => collect(), 'barangayCounts' => collect()];
        }

        return [
            'batch' => $batch,
            'seniors' => $this->eligibleSeniors($barangayId),
            'barangayCounts' => $this->barangayCounts(),
        ];
    }

    public function eligibleSeniors(?int $barangayId = null, bool $lockForUpdate = false): Collection
    {
        $activeBatchId = DB::table('social_pension_roster_imports')
            ->where('status', 'active')
            ->orderByDesc('id')
            ->value('id');
        if (!$activeBatchId) {
            return collect();
        }

        $query = DB::table('social_pension_roster_entries')
            ->join('seniors', 'seniors.id', '=', 'social_pension_roster_entries.senior_id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('social_pension_roster_entries.import_id', $activeBatchId)
            ->where('social_pension_roster_entries.status', 'matched')
            ->where('seniors.status', 'Approved')
            ->where('seniors.active', 1)
            ->where('seniors.is_deceased', 0)
            ->when($barangayId, fn ($query) => $query->where('seniors.barangay_id', $barangayId))
            ->select('seniors.*', 'barangays.name as barangay_name')
            ->orderBy('barangays.name')
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    public function barangayCounts(): Collection
    {
        $activeBatchId = DB::table('social_pension_roster_imports')
            ->where('status', 'active')
            ->orderByDesc('id')
            ->value('id');
        if (!$activeBatchId) {
            return collect();
        }

        return DB::table('social_pension_roster_entries')
            ->join('seniors', 'seniors.id', '=', 'social_pension_roster_entries.senior_id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('social_pension_roster_entries.import_id', $activeBatchId)
            ->where('social_pension_roster_entries.status', 'matched')
            ->where('seniors.status', 'Approved')
            ->where('seniors.active', 1)
            ->where('seniors.is_deceased', 0)
            ->groupBy('seniors.barangay_id', 'barangays.name')
            ->orderBy('barangays.name')
            ->select('seniors.barangay_id', 'barangays.name as barangay_name', DB::raw('COUNT(*) as recipient_count'))
            ->get();
    }

    public function previewBatch(int $batchId): ?object
    {
        $batch = DB::table('social_pension_roster_imports')->where('id', $batchId)->first();
        if (!$batch) {
            return null;
        }

        $batch->entries = DB::table('social_pension_roster_entries')
            ->leftJoin('seniors', 'seniors.id', '=', 'social_pension_roster_entries.senior_id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('social_pension_roster_entries.import_id', $batchId)
            ->orderByRaw('CASE WHEN seniors.id IS NULL THEN 1 ELSE 0 END')
            ->orderBy('barangays.name')
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name')
            ->orderBy('social_pension_roster_entries.row_number')
            ->select(
                'social_pension_roster_entries.*',
                'seniors.osca_id_no as matched_osca_id',
                'barangays.name as barangay_name'
            )
            ->get();
        // Deceased or archived in OSCA: kept on the list as the LGU sent it, no payout, reported back to the LGU.
        $batch->held_count = $batch->entries->where('status', 'held')->count();
        $batch->to_fix_count = max(0, (int) $batch->row_count - (int) $batch->matched_count - $batch->held_count);
        $batch->barangayCounts = $batch->entries
            ->where('status', 'matched')
            ->groupBy(fn ($entry) => $entry->barangay_name ?: 'Unassigned')
            ->map(fn (Collection $entries) => $entries->count())
            ->sortKeys();

        return $batch;
    }

    /** Rosters for the OSCA Head page: the Head's own uploads still being checked, plus older ones sent by the Encoder. */
    public function importsForHead(int $headId): Collection
    {
        return DB::table('social_pension_roster_imports')
            ->where(fn ($query) => $query->where('status', 'submitted')
                ->orWhere(fn ($own) => $own->where('created_by', $headId)->whereIn('status', ['preview', 'returned'])))
            ->select('social_pension_roster_imports.*')
            ->selectSub(fn ($query) => $query->from('social_pension_roster_entries')->selectRaw('COUNT(*)')
                ->whereColumn('social_pension_roster_entries.import_id', 'social_pension_roster_imports.id')
                ->where('social_pension_roster_entries.status', 'held'), 'held_count')
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Every official masterlist ever imported, newest first, with who imported it and the payout made from it.
     * Nothing is deleted: superseded lists stay as the record of what the LGU sent.
     */
    public function history(int $limit = 50): Collection
    {
        $releases = Schema::hasColumn('allowance_releases', 'social_pension_roster_import_id');

        return DB::table('social_pension_roster_imports')
            ->leftJoin('admins', 'admins.id', '=', 'social_pension_roster_imports.created_by')
            ->when($releases, fn ($query) => $query->leftJoin('allowance_releases', 'allowance_releases.social_pension_roster_import_id', '=', 'social_pension_roster_imports.id'))
            ->select('social_pension_roster_imports.*')
            ->when(Schema::hasColumn('admins', 'full_name'), fn ($query) => $query->addSelect('admins.full_name as imported_by_name'))
            ->when($releases, fn ($query) => $query->addSelect('allowance_releases.id as release_id', 'allowance_releases.date_released as release_date'))
            // Rows held back because the senior is deceased or archived in OSCA (for the "Report to LGU" list).
            ->selectSub(fn ($query) => $query->from('social_pension_roster_entries')->selectRaw('COUNT(*)')
                ->whereColumn('social_pension_roster_entries.import_id', 'social_pension_roster_imports.id')
                ->where('social_pension_roster_entries.status', 'held'), 'held_count')
            ->orderByDesc('social_pension_roster_imports.created_at')
            ->orderByDesc('social_pension_roster_imports.id')
            ->limit($limit)
            ->get();
    }

    /** The rows of a masterlist exactly as imported (the file's own values), in file order. */
    public function officialRows(int $batchId): Collection
    {
        return DB::table('social_pension_roster_entries')
            ->leftJoin('seniors', 'seniors.id', '=', 'social_pension_roster_entries.senior_id')
            ->where('social_pension_roster_entries.import_id', $batchId)
            ->orderBy('social_pension_roster_entries.row_number')
            ->orderBy('social_pension_roster_entries.id')
            ->get(['social_pension_roster_entries.*', 'seniors.osca_id_no as matched_osca_id'])
            ->map(function ($row) {
                $original = !empty($row->source_snapshot ?? null) ? (json_decode($row->source_snapshot, true) ?: []) : [];
                foreach (['provided_osca_id', 'first_name', 'middle_name', 'last_name', 'birthdate'] as $field) {
                    $row->{'original_' . $field} = array_key_exists($field, $original) ? $original[$field] : $row->{$field};
                }

                return $row;
            });
    }

    /**
     * Rows of a masterlist that are deceased or archived in OSCA records, as the LGU sent them,
     * with the OSCA record's details: the list the OSCA Head sends back to the LGU.
     */
    public function heldRows(int $batchId): Collection
    {
        $hasArchive = Schema::hasColumn('seniors', 'deactivation_reason');

        return $this->officialRows($batchId)
            ->where('status', 'held')
            ->values()
            ->map(function ($row) use ($hasArchive) {
                $senior = $row->senior_id ? DB::table('seniors')
                    ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
                    ->where('seniors.id', $row->senior_id)
                    ->first(array_merge(['seniors.osca_id_no', 'seniors.is_deceased', 'seniors.active', 'barangays.name as barangay_name'],
                        $hasArchive ? ['seniors.deactivation_reason', 'seniors.deactivated_at'] : [])) : null;
                $row->osca_record = match (true) {
                    !$senior => 'Not found',
                    (int) $senior->is_deceased === 1 => 'Deceased',
                    default => 'Archived',
                };
                $row->osca_id_on_record = $senior->osca_id_no ?? null;
                $row->barangay_name = $senior->barangay_name ?? null;
                $row->since = $senior->deactivated_at ?? null;
                $row->osca_note = trim((string) ($senior->deactivation_reason ?? ''));

                return $row;
            });
    }

    public function importsForOwner(int $ownerId): Collection
    {
        return DB::table('social_pension_roster_imports')
            ->where('created_by', $ownerId)
            ->orderByDesc('created_at')
            ->get();
    }

    public function submitBatch(int $batchId, int $ownerId, array $values): bool
    {
        return DB::transaction(function () use ($batchId, $ownerId, $values) {
            $batch = DB::table('social_pension_roster_imports')
                ->where('id', $batchId)
                ->where('created_by', $ownerId)
                ->whereIn('status', ['preview', 'returned'])
                ->lockForUpdate()
                ->first();
            if (!$batch) {
                return false;
            }

            $entryCounts = DB::table('social_pension_roster_entries')
                ->where('import_id', $batchId)
                ->selectRaw('COUNT(*) as total, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as matched, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as held', ['matched', 'held'])
                ->first();
            // Ready when every row matched or is held (deceased/archived in OSCA, no payout).
            if (!$entryCounts || (int) $entryCounts->matched === 0
                || (int) $entryCounts->total !== (int) $entryCounts->matched + (int) $entryCounts->held) {
                return false;
            }

            return DB::table('social_pension_roster_imports')
                ->where('id', $batchId)
                ->where('created_by', $ownerId)
                ->whereIn('status', ['preview', 'returned'])
                ->update([
                    'release_title' => trim($values['release_title']),
                    'funding_level' => $values['funding_level'],
                    'funding_agency' => $values['funding_level'] === 'government_agency'
                        ? trim((string) $values['funding_agency'])
                        : null,
                    'total_budget' => $values['total_budget'],
                    'social_pension_monthly_amount' => $values['social_pension_monthly_amount'],
                    'social_pension_coverage_months' => $values['social_pension_coverage_months'],
                'status' => 'submitted',
                'submitted_at' => now(),
                'review_note' => null,
                'updated_at' => now(),
                ]) === 1;
        });
    }

    public function returnBatch(int $batchId, string $note, int $reviewerId): bool
    {
        return DB::transaction(function () use ($batchId, $note, $reviewerId) {
            $batch = DB::table('social_pension_roster_imports')
                ->where('id', $batchId)
                ->where('status', 'submitted')
                ->lockForUpdate()
                ->first();
            if (!$batch) {
                return false;
            }

            DB::table('social_pension_roster_imports')->where('id', $batchId)->update([
                'status' => 'returned',
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
                'review_note' => $note,
                'updated_at' => now(),
            ]);

            return true;
        });
    }

    public function editEntry(int $batchId, int $entryId, array $values, int $ownerId): bool
    {
        return DB::transaction(function () use ($batchId, $entryId, $values, $ownerId) {
            $batch = DB::table('social_pension_roster_imports')
                ->where('id', $batchId)
                ->where('created_by', $ownerId)
                ->whereIn('status', ['preview', 'returned'])
                ->lockForUpdate()
                ->first();
            if (!$batch) {
                return false;
            }

            $entry = DB::table('social_pension_roster_entries')
                ->where('id', $entryId)
                ->where('import_id', $batchId)
                ->lockForUpdate()
                ->first();
            if (!$entry) {
                return false;
            }

            $sourceValues = [
                'provided_osca_id' => trim((string) ($values['provided_osca_id'] ?? '')) ?: null,
                'first_name' => trim((string) $values['first_name']),
                'middle_name' => trim((string) ($values['middle_name'] ?? '')) ?: null,
                'last_name' => trim((string) $values['last_name']),
                'birthdate' => $values['birthdate'],
            ];
            $matches = DB::table('seniors')
                ->select([
                    'id', 'osca_id_no', 'osca_id_normalized', 'first_name',
                    'middle_name', 'last_name', 'birthdate', 'status',
                    'active', 'is_deceased', 'barangay_id',
                ])
                ->when(Schema::hasColumn('seniors', 'deactivation_reason'), fn ($query) => $query->addSelect('deactivation_reason', 'deactivated_at'))
                ->get();
            $oscaId = $this->normalizeId($sourceValues['provided_osca_id']);
            if ($oscaId !== '') {
                $candidates = $matches->filter(fn ($senior) =>
                    $this->normalizeId($senior->osca_id_normalized ?: $senior->osca_id_no) === $oscaId
                );
            } else {
                $key = $this->identityKey(
                    $sourceValues['first_name'],
                    $sourceValues['last_name'],
                    $sourceValues['birthdate']
                );
                $candidates = $matches->filter(fn ($senior) =>
                    $this->identityKey($senior->first_name, $senior->last_name, $senior->birthdate) === $key
                    && (!$sourceValues['middle_name']
                        || $this->normalizeName($senior->middle_name) === $this->normalizeName($sourceValues['middle_name']))
                );
            }

            $matchedSenior = null;
            $status = 'unmatched';
            $reason = 'No senior record matched this row.';
            if ($candidates->count() > 1) {
                $status = 'ambiguous';
                $reason = 'More than one senior record matches; correct the source details before activation.';
            } elseif ($candidates->count() === 1) {
                $candidate = $candidates->first();
                $mismatch = $this->normalizeName($sourceValues['first_name']) !== $this->normalizeName($candidate->first_name)
                    || $this->normalizeName($sourceValues['last_name']) !== $this->normalizeName($candidate->last_name)
                    || $sourceValues['birthdate'] !== $candidate->birthdate
                    || ($sourceValues['middle_name'] && $candidate->middle_name
                        && $this->normalizeName($sourceValues['middle_name']) !== $this->normalizeName($candidate->middle_name));
                if ($mismatch) {
                    $status = 'identity_mismatch';
                    $reason = 'The OSCA ID matched, but the provided name or birthdate differs from the senior record.';
                } elseif ($held = $this->heldReason($candidate)) {
                    $status = 'held';
                    $reason = $held;
                } elseif ((int) $candidate->active !== 1 || $candidate->status !== 'Approved' || (int) $candidate->is_deceased === 1) {
                    $status = 'ineligible';
                    $reason = 'The matching record is not active, approved, and living in OSCA.';
                } elseif (DB::table('social_pension_roster_entries')
                    ->where('import_id', $batchId)
                    ->where('senior_id', $candidate->id)
                    ->where('status', 'matched')
                    ->where('id', '!=', $entryId)
                    ->exists()) {
                    $status = 'duplicate';
                    $reason = 'This senior appears more than once in the uploaded roster.';
                } else {
                    $status = 'matched';
                    $reason = null;
                    $matchedSenior = $candidate;
                }
            }

            $beforeValues = collect($sourceValues)->map(fn ($value, $key) => $entry->{$key})->all();
            $afterValues = [
                ...$sourceValues,
                'senior_id' => $matchedSenior?->id,
                'match_method' => $oscaId !== '' ? 'osca_id' : 'name_birthdate',
                'status' => $status,
                'reason' => $reason,
            ];
            if (Schema::hasTable('social_pension_roster_entry_edits')) {
                DB::table('social_pension_roster_entry_edits')->insert([
                    'entry_id' => $entryId,
                    'edited_by' => $ownerId,
                    'before_values' => json_encode([
                        ...$beforeValues,
                        'senior_id' => $entry->senior_id,
                        'status' => $entry->status,
                    ], JSON_THROW_ON_ERROR),
                    'after_values' => json_encode($afterValues, JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('social_pension_roster_entries')->where('id', $entryId)->update([
                ...$afterValues,
                'updated_at' => now(),
            ]);
            DB::table('social_pension_roster_imports')->where('id', $batchId)->update([
                'matched_count' => DB::table('social_pension_roster_entries')
                    ->where('import_id', $batchId)->where('status', 'matched')->count(),
                'updated_at' => now(),
            ]);

            return true;
        });
    }

    /**
     * Why a matched row gets no payout: the OSCA record is marked deceased or archived.
     * Only reported (to show the LGU); the row stays on the list as sent.
     */
    private function heldReason(object $senior): ?string
    {
        $since = !empty($senior->deactivated_at ?? null)
            ? ' since ' . \Illuminate\Support\Carbon::parse($senior->deactivated_at)->format('M j, Y')
            : '';
        if ((int) $senior->is_deceased === 1 || $senior->status === 'Deceased') {
            return "Deceased in OSCA records{$since}. No payout; report this to the LGU.";
        }
        if ((int) $senior->active !== 1) {
            $why = trim((string) ($senior->deactivation_reason ?? ''));

            return 'Archived in OSCA records' . ($why !== '' ? " ({$why})" : '') . "{$since}. No payout; report this to the LGU.";
        }

        return null;
    }

    /** "OSCA ID No.", "osca_id", "Surname", "Date of Birth"...: read by letters and numbers only. */
    private function canonicalHeader(string $header): string
    {
        $key = preg_replace('/[^a-z0-9]/', '', strtolower($header));

        return match ($key) {
            'oscaid', 'oscaidno', 'oscaidnumber', 'oscano', 'oscanumber', 'idno' => 'osca_id_no',
            'firstname', 'givenname', 'fname' => 'first_name',
            'middlename', 'mname' => 'middle_name',
            'lastname', 'surname', 'familyname', 'lname' => 'last_name',
            'birthdate', 'birthday', 'dateofbirth', 'dob' => 'birthdate',
            default => $header,
        };
    }

    private function normalizeId(?string $value): string
    {
        return strtoupper(preg_replace('/[^a-z0-9]/i', '', (string) $value));
    }

    private function normalizeName(?string $value): string
    {
        return Str::lower(preg_replace('/[^a-z0-9]/i', '', Str::ascii(trim((string) $value))));
    }

    private function identityKey(?string $firstName, ?string $lastName, ?string $birthdate): string
    {
        return implode('|', [
            $this->normalizeName($firstName),
            $this->normalizeName($lastName),
            $birthdate ?: '',
        ]);
    }

    private function normalizeBirthdate(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (is_numeric($value) && (float) $value >= 1 && (float) $value < 100000) {
            return Carbon::create(1899, 12, 30)->addDays((int) $value)->toDateString();
        }
        try {
            $date = Carbon::parse($value);
        } catch (\InvalidArgumentException) {
            return null;
        }

        return $date->format('Y-m-d');
    }
}
