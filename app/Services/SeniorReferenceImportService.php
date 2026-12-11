<?php

namespace App\Services;

use App\Models\Senior;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class SeniorReferenceImportService
{
    private const MAX_ROWS = 1000;
    private const REQUIRED_HEADERS = ['first_name', 'last_name', 'birthdate', 'address_line'];
    private ?array $knownOsCaIds = null;
    private ?array $knownIdentities = null;
    private ?array $knownIdentityHashes = null;
    private array $knownNameBuckets = [];
    /** Existing seniors by birthday (any address), to catch someone who already signed up online. */
    private array $knownByBirthdate = [];

    public function import(UploadedFile $file, ?int $actorId, string $actorRole): array
    {
        [$headers, $sourceRows] = $this->readSpreadsheet($file);
        $missing = array_values(array_diff(self::REQUIRED_HEADERS, $headers));

        if (!in_array('barangay', $headers, true) && !in_array('barangay_id', $headers, true)) {
            $missing[] = 'barangay (or barangay_id)';
        }

        if ($missing) {
            throw new RuntimeException('Missing required columns: ' . implode(', ', $missing) . '.');
        }

        $results = [];
        $validRows = [];
        $seenIds = [];
        $seenIdentity = [];
        $seenIdentityHashes = [];
        $seenNameBuckets = [];
        $skipped = 0;
        $this->loadExistingKeys();

        foreach ($sourceRows as $index => $row) {
            $line = $index + 2;
            if ($index >= self::MAX_ROWS) {
                $skipped += count($sourceRows) - $index;
                $results[] = ['row' => $line, 'result' => 'skipped', 'reason' => 'Remaining rows exceed the 1,000-row file limit.'];
                break;
            }
            if (count(array_filter($row, fn ($value) => trim((string) $value) !== '')) === 0) {
                $skipped++;
                $results[] = ['row' => $line, 'result' => 'skipped', 'reason' => 'Blank row.'];
                continue;
            }

            if (count($row) > count($headers)) {
                $results[] = ['row' => $line, 'result' => 'invalid', 'reason' => 'Row contains more values than the header columns.'];
                continue;
            }

            $candidate = array_combine($headers, array_pad(array_slice($row, 0, count($headers)), count($headers), null));
            $candidate = array_map(fn ($value) => is_string($value) ? trim($value) : $value, $candidate);
            foreach ([
                'has_osca_id', 'osca_id_no', 'middle_name', 'barangay', 'barangay_id',
                'sitio_zone_id', 'birthplace', 'gender', 'civil_status', 'spouse_name',
                'weight_kg', 'height_in', 'annual_income', 'education_level',
                'course_taken', 'vocational', 'language_used', 'skills',
                'receives_pension', 'pension_source', 'email', 'phone',
                'transfer', 'transferred_from',
            ] as $optionalHeader) {
                $candidate[$optionalHeader] ??= null;
            }
            $errors = $this->validateRow($candidate);

            if ($errors) {
                $results[] = ['row' => $line, 'result' => 'invalid', 'reason' => implode(' ', $errors)];
                continue;
            }

            $candidate['birthdate'] = $this->normalizeBirthdate($candidate['birthdate']);
            $candidate['barangay_id'] = $this->resolveBarangay($candidate);

            if (!$candidate['barangay_id']) {
                $results[] = ['row' => $line, 'result' => 'invalid', 'reason' => 'Barangay does not match an existing Bansud barangay.'];
                continue;
            }

            if (!empty($candidate['sitio_zone_id'])) {
                $siteExists = DB::table('sitio_zones')
                    ->where('id', $candidate['sitio_zone_id'])
                    ->where('barangay_id', $candidate['barangay_id'])
                    ->exists();
                if (!$siteExists) {
                    $results[] = ['row' => $line, 'result' => 'invalid', 'reason' => 'Sitio/zone does not belong to the selected barangay.'];
                    continue;
                }
            }

            $identityKey = $this->identityKey($candidate);
            $identityHash = $this->referenceIdentityHash($candidate);
            $nameBucket = $this->nameBucketKey($candidate);
            $oscaId = $this->normalizeId($candidate['osca_id_no'] ?? null);
            // A transfer may carry an OSCA ID that another record already has: import it flagged instead of skipping.
            $candidate['is_transfer'] = in_array(strtolower((string) ($candidate['transfer'] ?? '')), ['1', 'yes', 'oo', 'true'], true);
            $idTaken = $oscaId !== '' && (isset($seenIds[$oscaId]) || $this->oscaIdExists($oscaId));
            // Already in the system (imported before, or the senior signed up online): skipped, never doubled.
            $alreadyExists = match (true) {
                $idTaken && !$candidate['is_transfer'] && !isset($seenIds[$oscaId]) => 'The senior already exists: the same OSCA ID is already in the system.',
                isset($this->knownIdentityHashes[$identityHash]),
                $this->identityExists($candidate),
                $this->hasSimilarNameInBucket($candidate, $this->knownNameBuckets[$nameBucket] ?? []),
                !$candidate['is_transfer'] && $this->hasSimilarNameInBucket($candidate, $this->knownByBirthdate[$candidate['birthdate']] ?? []) => 'The senior already exists: a record with the same name and birthday is already in the system.',
                default => null,
            };
            $repeatedInFile = ($idTaken && !$candidate['is_transfer'])
                || isset($seenIdentity[$identityKey])
                || isset($seenIdentityHashes[$identityHash])
                || $this->hasSimilarNameInBucket($candidate, $seenNameBuckets[$nameBucket] ?? []);

            if ($alreadyExists || $repeatedInFile) {
                $results[] = ['row' => $line, 'result' => 'duplicate', 'reason' => $alreadyExists ?? 'Repeated in this file: the same senior is on an earlier row.'];
                continue;
            }

            if ($oscaId !== '') {
                $seenIds[$oscaId] = true;
            }
            $seenIdentity[$identityKey] = true;
            $seenIdentityHashes[$identityHash] = true;
            $seenNameBuckets[$nameBucket][] = $candidate;
            $validRows[] = ['line' => $line, 'data' => $candidate];
        }

        return DB::transaction(function () use ($validRows, $actorId, $actorRole, $file, &$results, $skipped) {
            $ids = [];
            $flagged = [];
            $hasTransferColumns = Schema::hasColumn('seniors', 'osca_id_duplicate_of');
            foreach ($validRows as $record) {
                $row = $record['data'];
                $normalizedId = $this->normalizeId($row['osca_id_no'] ?? null);
                $duplicateOf = $row['is_transfer'] && $normalizedId !== ''
                    ? Senior::query()->where('osca_id_normalized', $normalizedId)->value('id')
                    : null;
                if ($duplicateOf && !$hasTransferColumns) {
                    $results[] = ['row' => $record['line'], 'result' => 'duplicate', 'reason' => 'An OSCA ID or matching identity record already exists.'];
                    continue;
                }
                $transferColumns = $hasTransferColumns ? [
                    'registration_type' => $row['is_transfer'] ? 'transfer' : 'import',
                    'transferred_from' => $row['is_transfer'] ? ($row['transferred_from'] ?: null) : null,
                    'transfer_osca_id_no' => $row['is_transfer'] ? ($row['osca_id_no'] ?: null) : null,
                    'osca_id_duplicate_of' => $duplicateOf,
                ] + ($duplicateOf ? ['has_osca_id' => 1] : []) : [];
                if ($duplicateOf) {
                    // The ID stays in transfer_osca_id_no; osca_id_no is unique, so it is not copied.
                    $row['osca_id_no'] = null;
                    $flagged[$record['line']] = true;
                }
                $senior = Senior::create($transferColumns + [
                    'has_osca_id' => !empty($row['osca_id_no'])
                        ? 1
                        : (isset($row['has_osca_id']) && $row['has_osca_id'] !== ''
                            ? (in_array(strtolower((string) $row['has_osca_id']), ['1', 'yes'], true) ? 1 : 0)
                            : null),
                    'osca_id_no' => $row['osca_id_no'] ?: null,
                    'osca_id_normalized' => $this->normalizeId($row['osca_id_no'] ?? null) ?: null,
                    'reference_identity_hash' => $this->referenceIdentityHash($row),
                    'first_name' => $row['first_name'],
                    'last_name' => $row['last_name'],
                    'middle_name' => $row['middle_name'] ?: null,
                    'birthdate' => $row['birthdate'],
                    'age' => Carbon::parse($row['birthdate'])->age,
                    'address_line' => $row['address_line'],
                    'barangay_id' => $row['barangay_id'],
                    'sitio_zone_id' => $row['sitio_zone_id'] ?: null,
                    'birthplace' => $row['birthplace'] ?: null,
                    'gender' => $row['gender'] ?: null,
                    'civil_status' => $row['civil_status'] ?: null,
                    'spouse_name' => $row['spouse_name'] ?: null,
                    'weight_kg' => $row['weight_kg'] ?: null,
                    'height_in' => $row['height_in'] ?: null,
                    'annual_income' => $row['annual_income'] ?: null,
                    'education_level' => $row['education_level'] ?: null,
                    'course_taken' => $row['course_taken'] ?: null,
                    'vocational' => $row['vocational'] ?: null,
                    'language_used' => $row['language_used'] ?: null,
                    'skills' => $row['skills'] ?: null,
                    'receives_pension' => $row['receives_pension'] ?: null,
                    'pension_source' => $row['receives_pension'] === 'Oo' ? ($row['pension_source'] ?: null) : null,
                    'has_illnesses' => null,
                    'ip_status' => null,
                    'social_pensioner' => null,
                    'sss_gsis_pvao' => null,
                    'is_pwd' => null,
                    'phone' => $row['phone'] ?: null,
                    'email' => $row['email'] ?: null,
                    'username' => null,
                    'password' => null,
                    'account_claim_status' => 'unclaimed',
                    // Rows come from the OSCA database, so they are already verified members: the senior only
                    // creates the online account. Transfers from another town still go through the Barangay interview.
                    'is_validated' => $row['is_transfer'] ? 0 : 1,
                    'is_deceased' => null,
                    'info_certified' => 0,
                    'registered_by_type' => 'encoder',
                    'registered_by_id' => $actorId,
                    'status' => $row['is_transfer'] ? 'Pending' : 'Approved',
                    'active' => 1,
                ]);
                $ids[$record['line']] = $senior->id;
            }

            foreach ($validRows as $record) {
                if (!isset($ids[$record['line']])) {
                    continue;
                }
                $results[] = ['row' => $record['line'], 'result' => 'imported', 'senior_id' => $ids[$record['line']]]
                    + (isset($flagged[$record['line']]) ? ['reason' => 'Transfer: OSCA ID already in the system, flagged for the Encoder to check.'] : []);
            }

            usort($results, fn ($left, $right) => $left['row'] <=> $right['row']);
            $counts = [
                'imported' => count($ids),
                'duplicates' => count(array_filter($results, fn ($row) => $row['result'] === 'duplicate')),
                'invalid' => count(array_filter($results, fn ($row) => $row['result'] === 'invalid')),
                'skipped' => $skipped,
            ];

            DB::table('senior_import_logs')->insert([
                'actor_id' => $actorId,
                'actor_role' => $actorRole,
                'file_name' => Str::limit(basename($file->getClientOriginalName()), 255, ''),
                'file_hash' => hash_file('sha256', $file->getRealPath()),
                'imported_count' => $counts['imported'],
                'duplicate_count' => $counts['duplicates'],
                'invalid_count' => $counts['invalid'],
                'skipped_count' => $counts['skipped'],
                'row_results' => json_encode($results, JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);

            return ['counts' => $counts, 'results' => $results];
        });
    }

    public function readSpreadsheet(UploadedFile $file): array
    {
        return $this->readRows($file);
    }

    private function readRows(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (in_array($extension, ['csv', 'txt'], true)) {
            return $this->readCsv($file->getRealPath());
        }
        if ($extension === 'xlsx') {
            return $this->readXlsx($file->getRealPath());
        }

        throw new RuntimeException('Only CSV and XLSX files are supported.');
    }

    private function readCsv(string $path): array
    {
        $content = @file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('The uploaded file could not be read.');
        }
        // Excel saves CSV as UTF-8 (with or without BOM), UTF-16, or the Windows code page (ñ, é).
        if (str_starts_with($content, "\xFF\xFE") || str_starts_with($content, "\xFE\xFF")) {
            $content = mb_convert_encoding(substr($content, 2), 'UTF-8', str_starts_with($content, "\xFF\xFE") ? 'UTF-16LE' : 'UTF-16BE');
        } elseif (!mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (trim($content) === '') {
            throw new RuntimeException('The uploaded file is empty.');
        }

        // Comma, semicolon (Excel in some regions) or tab: whichever splits the header line most.
        $firstLine = strtok($content, "\r\n");
        $delimiter = collect([',', ';', "\t"])->sortByDesc(fn ($d) => substr_count((string) $firstLine, $d))->first();

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);
        try {
            $headers = fgetcsv($handle, null, $delimiter, '"', '\\');
            if ($headers === false || $headers === [null]) {
                throw new RuntimeException('The uploaded file is empty.');
            }
            $headers = $this->normalizeHeaders($headers);
            $rows = [];
            while (($row = fgetcsv($handle, null, $delimiter, '"', '\\')) !== false) {
                if ($row === [null]) {
                    continue; // a blank line
                }
                $rows[] = $row;
            }
        } finally {
            fclose($handle);
        }

        return [$headers, $rows];
    }

    private function readXlsx(string $path): array
    {
        if (!class_exists(ZipArchive::class) || !function_exists('simplexml_load_string')) {
            throw new RuntimeException('XLSX import requires PHP ZipArchive and SimpleXML extensions.');
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('The XLSX workbook could not be opened.');
        }

        try {
            $uncompressedBytes = 0;
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = $zip->statIndex($index);
                $uncompressedBytes += (int) ($entry['size'] ?? 0);
                if ($uncompressedBytes > 50 * 1024 * 1024) {
                    throw new RuntimeException('The XLSX workbook exceeds the 50 MB expanded-size limit.');
                }
            }

            $workbookXml = $zip->getFromName('xl/workbook.xml');
            $relationshipsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
            if ($workbookXml === false || $relationshipsXml === false) {
                throw new RuntimeException('The XLSX workbook metadata is incomplete.');
            }
            $workbook = simplexml_load_string($workbookXml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
            $relationships = simplexml_load_string($relationshipsXml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
            $sheets = $workbook?->xpath('//*[local-name()="sheets"]/*[local-name()="sheet"]') ?: [];
            $firstSheet = $sheets[0] ?? null;
            $relationshipId = $firstSheet
                ? (string) ($firstSheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'] ?? '')
                : '';
            $target = '';
            foreach ($relationships?->xpath('//*[local-name()="Relationship"]') ?: [] as $relationship) {
                if ((string) $relationship['Id'] === $relationshipId) {
                    $target = str_replace('\\', '/', (string) $relationship['Target']);
                    break;
                }
            }
            $sheetPath = ltrim($target, '/');
            if ($sheetPath !== '' && !str_starts_with($sheetPath, 'xl/')) {
                $sheetPath = 'xl/' . $sheetPath;
            }
            if ($target === '' || str_contains($sheetPath, '..') || !str_starts_with($sheetPath, 'xl/worksheets/')) {
                throw new RuntimeException('The first XLSX worksheet could not be located safely.');
            }

            $sheetXml = $zip->getFromName($sheetPath);
            if ($sheetXml === false) {
                throw new RuntimeException('The XLSX workbook has no first worksheet.');
            }
            $sheet = simplexml_load_string($sheetXml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
            if (!$sheet) {
                throw new RuntimeException('The XLSX worksheet is malformed.');
            }

            $sharedStrings = [];
            $stringsXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($stringsXml !== false) {
                $strings = simplexml_load_string($stringsXml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
                foreach (($strings?->si ?? []) as $item) {
                    $parts = [];
                    foreach ($item->xpath('.//*[local-name()="t"]') ?: [] as $text) {
                        $parts[] = (string) $text;
                    }
                    $sharedStrings[] = implode('', $parts);
                }
            }

            $rows = [];
            foreach ($sheet->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') ?: [] as $xmlRow) {
                $values = [];
                foreach ($xmlRow->xpath('./*[local-name()="c"]') ?: [] as $cell) {
                    preg_match('/^[A-Z]+/', (string) $cell['r'], $match);
                    $column = $this->columnNumber($match[0] ?? 'A');
                    $type = (string) $cell['t'];
                    $value = (string) ($cell->v ?? '');
                    if ($type === 's') {
                        $value = $sharedStrings[(int) $value] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $textParts = [];
                        foreach ($cell->xpath('.//*[local-name()="t"]') ?: [] as $text) {
                            $textParts[] = (string) $text;
                        }
                        $value = implode('', $textParts);
                    }
                    $values[$column] = $value;
                }

                if ($values) {
                    $rows[] = array_map(fn ($column) => $values[$column] ?? '', range(1, max(array_keys($values))));
                }
            }
        } finally {
            $zip->close();
        }

        if (!$rows) {
            throw new RuntimeException('The XLSX workbook contains no rows.');
        }

        $headers = $this->normalizeHeaders(array_shift($rows));
        $birthdateIndex = array_search('birthdate', $headers, true);
        if ($birthdateIndex !== false) {
            foreach ($rows as &$row) {
                if (isset($row[$birthdateIndex]) && is_numeric($row[$birthdateIndex])) {
                    $serial = (float) $row[$birthdateIndex];
                    if ($serial >= 1 && $serial < 100000) {
                        $row[$birthdateIndex] = Carbon::create(1899, 12, 30)->addDays((int) $serial)->toDateString();
                    }
                }
            }
            unset($row);
        }
        return [$headers, $rows];
    }

    private function normalizeHeaders(array $headers): array
    {
        $headers = array_map(function ($header) {
            $header = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header);
            return Str::snake(trim($header));
        }, $headers);

        if (in_array('', $headers, true) || count(array_unique($headers)) !== count($headers)) {
            throw new RuntimeException('Blank or duplicate header names were found.');
        }

        return $headers;
    }

    private function validateRow(array $row): array
    {
        $rules = [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'birthdate' => 'required',
            'address_line' => 'required|string|max:255',
            'barangay' => 'nullable|string|max:255',
            'barangay_id' => 'nullable|integer',
            'osca_id_no' => 'nullable|string|max:80',
            'has_osca_id' => 'nullable|in:0,1,No,Yes',
            'birthplace' => 'nullable|string|max:255',
            'gender' => 'nullable|in:Male,Female,Lalaki,Babae',
            'civil_status' => 'nullable|string|max:255',
            'spouse_name' => 'nullable|string|max:255',
            'sitio_zone_id' => 'nullable|integer',
            'weight_kg' => 'nullable|numeric|min:1|max:400',
            'height_in' => 'nullable|numeric|min:1|max:120',
            'annual_income' => 'nullable|string|max:255',
            'education_level' => 'nullable|string|max:255',
            'course_taken' => 'nullable|string|max:255',
            'vocational' => 'nullable|string|max:255',
            'language_used' => 'nullable|string|max:255',
            'skills' => 'nullable|string|max:255',
            'receives_pension' => 'nullable|in:Oo,Hindi',
            'pension_source' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
        ];
        $validator = Validator::make($row, $rules);
        $errors = $validator->errors()->all();

        if (!$errors) {
            try {
                $birthdate = $this->normalizeBirthdate($row['birthdate']);
                if (Carbon::parse($birthdate)->age < 60) {
                    $errors[] = 'Record holder must be at least 60 years old.';
                }
            } catch (\Throwable) {
                $errors[] = 'Birthdate must be a valid date.';
            }

            if (!empty($row['has_osca_id']) && in_array(strtolower((string) $row['has_osca_id']), ['1', 'yes'], true)
                && empty($row['osca_id_no'])) {
                $errors[] = 'OSCA ID is required when has_osca_id is Yes.';
            }
            if (!empty($row['osca_id_no']) && in_array(strtolower((string) ($row['has_osca_id'] ?? '')), ['0', 'no'], true)) {
                $errors[] = 'OSCA ID is present but has_osca_id is No.';
            }
        }

        return $errors;
    }

    private function normalizeBirthdate(string|int|null $value): string
    {
        $value = trim((string) $value);
        $date = Carbon::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new \InvalidArgumentException('Birthdate must use YYYY-MM-DD format.');
        }

        return $date->toDateString();
    }

    private function resolveBarangay(array $row): ?int
    {
        if (!empty($row['barangay_id'])) {
            $barangay = DB::table('barangays')->where('id', (int) $row['barangay_id'])->first();
            if (!$barangay) {
                return null;
            }
            if (!empty($row['barangay']) && $this->normalizeText($barangay->name) !== $this->normalizeText($row['barangay'])) {
                return null;
            }
            return (int) $barangay->id;
        }

        $name = $this->normalizeText($row['barangay'] ?? '');
        $matches = DB::table('barangays')->get(['id', 'name'])
            ->filter(fn ($barangay) => $this->normalizeText($barangay->name) === $name);

        return $matches->count() === 1 ? (int) $matches->first()->id : null;
    }

    private function oscaIdExists(string $normalizedId): bool
    {
        return isset($this->knownOsCaIds[$normalizedId]);
    }

    private function identityExists(array $row): bool
    {
        return isset($this->knownIdentities[$this->identityKey($row)]);
    }

    private function loadExistingKeys(): void
    {
        $this->knownOsCaIds = [];
        $this->knownIdentities = [];
        $this->knownIdentityHashes = [];
        $this->knownNameBuckets = [];
        $this->knownByBirthdate = [];
        Senior::query()
            ->get(['osca_id_no', 'osca_id_normalized', 'reference_identity_hash', 'first_name', 'middle_name', 'last_name', 'birthdate', 'barangay_id', 'address_line'])
            ->each(function (Senior $senior) {
                $id = $senior->osca_id_normalized ?: $this->normalizeId($senior->osca_id_no);
                if ($id !== '') {
                    $this->knownOsCaIds[$id] = true;
                }
                $row = $senior->getAttributes();
                $this->knownIdentities[$this->identityKey($row)] = true;
                if (!empty($row['reference_identity_hash'])) {
                    $this->knownIdentityHashes[$row['reference_identity_hash']] = true;
                }
                $this->knownNameBuckets[$this->nameBucketKey($row)][] = $row;
                if (!empty($row['birthdate'])) {
                    $this->knownByBirthdate[substr((string) $row['birthdate'], 0, 10)][] = $row;
                }
            });
    }

    private function referenceIdentityHash(array $row): string
    {
        return hash('sha256', implode('|', [
            $this->normalizeText($row['first_name'] ?? ''),
            $this->normalizeText($row['last_name'] ?? ''),
            $row['birthdate'] ?? '',
            $row['barangay_id'] ?? '',
            $this->normalizeText($row['address_line'] ?? ''),
        ]));
    }

    private function nameBucketKey(array $row): string
    {
        return implode('|', [
            $row['birthdate'] ?? '',
            $row['barangay_id'] ?? '',
            $this->normalizeText($row['address_line'] ?? ''),
        ]);
    }

    private function hasSimilarNameInBucket(array $candidate, array $rows): bool
    {
        foreach ($rows as $row) {
            if ($this->similarName($candidate['first_name'], $row['first_name'] ?? '')
                && $this->similarName($candidate['last_name'], $row['last_name'] ?? '')) {
                return true;
            }
        }
        return false;
    }

    private function similarName(string $left, string $right): bool
    {
        $left = $this->normalizeText($left);
        $right = $this->normalizeText($right);
        return $left === $right
            || (min(strlen($left), strlen($right)) >= 4 && levenshtein($left, $right) <= 2);
    }

    private function identityKey(array $row): string
    {
        return hash('sha256', implode('|', [
            $this->normalizeText($row['first_name'] ?? ''),
            $this->normalizeText($row['middle_name'] ?? ''),
            $this->normalizeText($row['last_name'] ?? ''),
            $row['birthdate'] ?? '',
            $row['barangay_id'] ?? '',
            $this->normalizeText($row['address_line'] ?? ''),
        ]));
    }

    private function normalizeId(?string $value): string
    {
        return strtoupper(preg_replace('/[^a-z0-9]/i', '', (string) $value));
    }

    private function normalizeText(?string $value): string
    {
        // Lower-case first, so names written in capitals (common in official lists) still match.
        return preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii(trim((string) $value))));
    }

    private function columnNumber(string $letters): int
    {
        $number = 0;
        foreach (str_split($letters) as $letter) {
            $number = ($number * 26) + ord($letter) - 64;
        }
        return $number;
    }
}
