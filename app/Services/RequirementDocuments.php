<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Requirements of a service, one upload slot each, and the senior's document library.
 *
 * Documents that do not change (valid ID, birth certificate, OSCA ID, ID pictures) are kept in the
 * senior's library (senior_documents), so the next application uses them without a new upload. A saved
 * document is offered only for the requirement it really is: a requirement for a UMID takes a saved UMID,
 * never another ID. The same file is never stored twice.
 *
 * A required document whose ORIGINAL has to be handed in (set by the OSCA Head, and always a Barangay
 * Residency, which changes every month and carries the Barangay's dry seal) is not uploaded: the senior
 * brings it to the office, and the application keeps it on a list until the office marks it received.
 */
class RequirementDocuments
{
    /** Library kind of a requirement, matched in this order. null = asked fresh every time. */
    private const KINDS = [
        '/1x1/i' => 'ID Photo',
        '/2x2/i' => '2x2 ID Picture',
        '/whole[- ]body/i' => 'Whole-body Picture',
        '/^\s*kung walang birth certificate/i' => 'Valid ID',
        '/birth certificate/i' => 'Birth Certificate',
        '/osca id/i' => 'OSCA ID',
        '/valid id|national id|philsys/i' => 'Valid ID',
    ];

    /** Updated every month and stamped with the Barangay's dry seal: always the original, never a saved copy. */
    private const ALWAYS_ORIGINAL = '/residency|residence|paninirahan/i';

    /** Kinds that may have been saved before but are never reused. */
    private const NEVER_KEPT = ['Certificate of Residency'];

    /** Kinds that are a picture of the senior, so there is no text to read. */
    private const PHOTO_KINDS = ['ID Photo', '2x2 ID Picture', 'Whole-body Picture'];

    /** Saved as "Valid ID - Driver's License"; the part before " - " is the library kind. */
    public const SUBTYPE_SEPARATOR = ' - ';

    /** The back of a card is kept as its own row: "OSCA ID (back)", "Valid ID - UMID (back)". */
    public const BACK_SUFFIX = ' (back)';

    /** Primary IDs: one is enough. */
    public const PRIMARY_IDS = ['PhilSys / National ID', 'UMID'];

    /**
     * "Mga tinatanggap na secondary IDs (kung walang primary ID)": any two of these, as posted at the OSCA office.
     */
    public const SECONDARY_IDS = [
        'Passport',
        'Certificate of Late Registration of Birth (PSA)',
        'Senior Citizens ID (OSCA)',
        "Driver's License",
        'GSIS ID',
        'SSS ID',
        'PRC ID',
        'Postal ID',
        "Voter's ID",
        'NCIP Certification',
        'NCMF Certification',
        'Birth Certificate ng panganay na anak',
        'Marriage Certificate',
        'Joint Affidavit ng 2 disinterested persons',
        'School o employment records',
        'Certificate of Membership (retirement / pension)',
    ];

    /** Other IDs and documents seniors bring, also counted as secondary. */
    public const OTHER_IDS = ["Voter's Certification", 'PhilHealth ID', 'PhilHealth MDR', 'NBI Clearance', 'Police Clearance', 'Baptismal Certificate'];

    /** IDs printed on paper or a booklet page: only one side to upload. */
    public const ONE_SIDED_IDS = [
        'NBI Clearance', 'Police Clearance', "Voter's Certification", 'PhilHealth MDR', 'Passport',
        'Certificate of Late Registration of Birth (PSA)', 'NCIP Certification', 'NCMF Certification',
        'Birth Certificate ng panganay na anak', 'Marriage Certificate', 'Joint Affidavit ng 2 disinterested persons',
        'School o employment records', 'Certificate of Membership (retirement / pension)', 'Baptismal Certificate',
    ];

    /** "primary" (one is enough) or "secondary" (two are needed when there is no primary). */
    public static function idCategory(?string $idType): string
    {
        return in_array((string) $idType, self::PRIMARY_IDS, true) ? 'primary' : 'secondary';
    }

    /** Valid ID kinds grouped for a select: label => list. */
    public static function idGroups(): array
    {
        return [
            'Primary ID' => self::PRIMARY_IDS,
            'Secondary ID (2 needed if no primary ID)' => self::SECONDARY_IDS,
            'Other IDs and documents (counted as secondary)' => self::OTHER_IDS,
        ];
    }

    /** "Any valid ID" requirement: one primary ID, or two secondary IDs. */
    public const ANY_VALID_ID = 'Any valid ID (1 primary o 2 secondary)';

    /** Documents and pictures the OSCA Head can pick as requirements (besides the IDs). */
    public const REQUIREMENT_DOCUMENTS = [
        'Documents' => [
            'OSCA ID', 'Birth Certificate (PSA)', 'Barangay Residency', 'Barangay Certificate', 'Barangay Clearance',
            'Certificate of Indigency', 'Medical Certificate', 'Medical Abstract', 'Hospital Bill / Statement of Account',
            'Prescription', 'Death Certificate', 'Affidavit of Loss', 'Authorization Letter', 'Accomplished application form',
        ],
        'Pictures' => ['1x1 ID Picture', '2x2 ID Picture', 'Whole-body Picture'],
    ];

    /**
     * Choices for a requirement in the Add service form, grouped: every primary and secondary ID,
     * the other IDs, documents and pictures. "Others" (typed) is added by the form.
     */
    public static function requirementOptions(): array
    {
        return [
            'Valid ID' => [self::ANY_VALID_ID],
            'Primary ID' => self::PRIMARY_IDS,
            'Secondary ID' => self::SECONDARY_IDS,
            'Other IDs' => self::OTHER_IDS,
        ] + self::REQUIREMENT_DOCUMENTS;
    }

    /** Library kind saved with a requirement: an ID is a "Valid ID"; others are read from the words. */
    public static function kindForOption(string $label): ?string
    {
        if ($label === self::ANY_VALID_ID || in_array($label, self::idTypes(), true)) {
            return 'Valid ID';
        }

        return self::guessKind($label);
    }

    /** Kinds whose name and birthday are compared with the senior's record. */
    public const MATCHED_KINDS = ['OSCA ID', 'Valid ID', 'Birth Certificate'];

    /** A physical card has a front and a back. The OSCA ID always does; a valid ID unless it is a paper one. */
    public static function hasBack(string $kind, ?string $idType = null): bool
    {
        return $kind === 'OSCA ID' || ($kind === 'Valid ID' && !in_array((string) $idType, self::ONE_SIDED_IDS, true));
    }

    public static function isPdf(UploadedFile $file): bool
    {
        return strtolower($file->getClientOriginalExtension()) === 'pdf' || $file->getMimeType() === 'application/pdf';
    }

    public static function isBack(string $docType): bool
    {
        return str_ends_with($docType, self::BACK_SUFFIX);
    }

    /**
     * A senior's documents for a list, one row per document: an ID's back is put on its front row
     * (->back), so both sides are opened together. A back with no front stays its own row.
     */
    public static function pairSides($documents): \Illuminate\Support\Collection
    {
        $rows = collect($documents)->values();
        $backs = $rows->filter(fn ($row) => self::isBack((string) ($row->doc_type ?? '')));
        $out = collect();
        foreach ($rows as $row) {
            if (self::isBack((string) ($row->doc_type ?? ''))) {
                continue;
            }
            $copy = clone $row;
            // The back saved with this front: same type, uploaded after it, the nearest one.
            $back = $backs->filter(fn ($b) => $b->doc_type === $row->doc_type . self::BACK_SUFFIX && (!isset($row->id, $b->id) || $b->id > $row->id))
                ->sortBy(fn ($b) => $b->id ?? 0)->first();
            if ($back) {
                $backs = $backs->reject(fn ($b) => $b === $back);
            }
            $copy->back = $back;
            $out->push($copy);
        }
        foreach ($backs as $back) {
            $copy = clone $back;
            $copy->back = null;
            $out->push($copy);
        }

        return $out;
    }

    public static function kindOfDocType(string $docType): string
    {
        return explode(self::SUBTYPE_SEPARATOR, $docType, 2)[0];
    }

    /** Every service and incentive that has requirements. */
    private static function allRequirementLists(): array
    {
        $lists = [];
        foreach (ServiceCatalog::all(true) as $service) {
            $lists[] = (array) ($service['requirements'] ?? []);
        }
        foreach (SeniorIncentives::programs() as $program) {
            $lists[] = (array) ($program['requirements'] ?? []);
        }

        return $lists;
    }

    /**
     * Document types a senior can keep in the library, taken from the requirements of our services:
     * kind => [label, photo]. Same order as they first appear.
     */
    public static function libraryTypes(): array
    {
        $types = [];
        foreach (self::allRequirementLists() as $requirements) {
            foreach (self::slots($requirements) as $slot) {
                if ($slot['kind'] && !isset($types[$slot['kind']])) {
                    $types[$slot['kind']] = ['label' => $slot['kind'], 'photo' => in_array($slot['kind'], self::PHOTO_KINDS, true)];
                }
            }
        }
        // A valid ID is asked for at registration too; the OSCA ID copy is the senior's backup of their card.
        $types += ['Valid ID' => ['label' => 'Valid ID', 'photo' => false], 'OSCA ID' => ['label' => 'OSCA ID', 'photo' => false]];

        return $types;
    }

    /**
     * Validation of the valid ID at registration: its kind, front and back. A secondary ID needs a second
     * secondary ID (kind, front, back), as posted: "anumang dalawa kung walang primary ID".
     */
    /** $imagesOnly: the senior's own registration takes pictures from the camera, never a PDF. */
    public static function validIdRules(\Illuminate\Http\Request $request, bool $imagesOnly = false): array
    {
        $needsBack = function (string $typeField, string $frontField) use ($request) {
            $front = $request->file($frontField);

            return self::hasBack('Valid ID', (string) $request->input($typeField))
                && !($front instanceof UploadedFile && self::isPdf($front));
        };
        $file = ['file', $imagesOnly ? 'mimes:jpg,jpeg,png' : 'mimes:pdf,jpg,jpeg,png', 'max:3072'];
        $rules = [
            'valid_id_type' => ['required', \Illuminate\Validation\Rule::in(self::idTypes())],
            'valid_id_document' => array_merge(['required'], $file),
            'valid_id_back' => array_merge([$needsBack('valid_id_type', 'valid_id_document') ? 'required' : 'nullable'], $file),
            'valid_id_number' => ['nullable', 'string', 'max:40'],
            'valid_id_expiry' => ['nullable', 'string', 'max:10'],
            'valid_id_issued_on' => ['nullable', 'string', 'max:10'],
            'valid_id_number_2' => ['nullable', 'string', 'max:40'],
            'valid_id_expiry_2' => ['nullable', 'string', 'max:10'],
        ];
        // An OSCA member not in the list yet registers with the OSCA ID card alone.
        if ($request->filled('valid_id_type') && self::idCategory($request->input('valid_id_type')) === 'secondary'
            && !$request->attributes->get('osca_id_alone')) {
            $rules['valid_id_type_2'] = ['required', 'different:valid_id_type', \Illuminate\Validation\Rule::in(array_merge(self::SECONDARY_IDS, self::OTHER_IDS))];
            $rules['valid_id_document_2'] = array_merge(['required'], $file);
            $rules['valid_id_back_2'] = array_merge([$needsBack('valid_id_type_2', 'valid_id_document_2') ? 'required' : 'nullable'], $file);
        }

        return $rules;
    }

    public static function validIdMessages(): array
    {
        return [
            'valid_id_type.required' => 'Piliin kung anong klase ng valid ID.',
            'valid_id_document.required' => 'Kunan o i-upload ang harap ng valid ID.',
            'valid_id_back.required' => 'Kailangan din ang likod ng valid ID (back).',
            'valid_id_type_2.required' => 'Secondary ID ang pinili mo: pumili ng pangalawang secondary ID.',
            'valid_id_type_2.different' => 'Pumili ng ibang klase ng ID para sa pangalawang secondary ID.',
            'valid_id_document_2.required' => 'Kunan o i-upload ang harap ng pangalawang ID.',
            'valid_id_back_2.required' => 'Kailangan din ang likod ng pangalawang ID (back).',
        ];
    }

    /**
     * Refuses a registration valid ID whose number is already on another senior's record, or that has expired.
     * $forStaff: OSCA staff encoding the record are told which record has the number.
     */
    public static function assertValidIdNumbers(Request $request, ?int $seniorId = null, bool $forStaff = false): void
    {
        $errors = [];
        foreach (['' => 'valid_id_type', '_2' => 'valid_id_type_2'] as $suffix => $typeField) {
            if (!$request->hasFile('valid_id_document' . $suffix)) {
                continue;
            }
            $problem = IdNumbers::problem($request->input('valid_id_number' . $suffix), $request->input('valid_id_expiry' . $suffix),
                $request->input($typeField) ?: null, $seniorId, $forStaff);
            if ($problem) {
                $errors['valid_id_number' . $suffix] = $problem;
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * The Date Issued read from the OSCA ID at registration goes on the digital ID, once, marked for
     * OSCA or the Barangay to compare with the card (to-do "Date Issued to check").
     */
    public static function recordOscaIdIssued(Request $request, int $seniorId): void
    {
        $date = (string) $request->input('valid_id_issued_on');
        if ($request->input('valid_id_type') !== \App\Services\SeniorIdentityVerification::OSCA_ID_TYPE
            || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)
            || $date < '1990-01-01' || $date > now()->toDateString()
            || !\Illuminate\Support\Facades\Schema::hasColumn('seniors', 'osca_id_issued_on')) {
            return;
        }
        $updated = \Illuminate\Support\Facades\DB::table('seniors')->where('id', $seniorId)->whereNull('osca_id_issued_on')
            ->update(['osca_id_issued_on' => $date]
                + (\Illuminate\Support\Facades\Schema::hasColumn('seniors', 'osca_id_issued_on_to_check') ? ['osca_id_issued_on_to_check' => true] : []));
        if ($updated) {
            rescue(fn () => app(AuditLogService::class)->log('osca_id_issued_on_recorded', 'senior', $seniorId, null,
                'Date Issued ' . \Carbon\Carbon::parse($date)->format('M d, Y') . ' read from the OSCA ID uploaded at registration.'), null, false);
        }
    }

    /** The ID number and expiry saved with a registration valid ID file (the front only). */
    public static function validIdNumberOf(Request $request, string $field): array
    {
        if (!preg_match('/^valid_id_document(_2)?$/', $field, $match)) {
            return [];
        }
        $suffix = $match[1] ?? '';

        return [
            'id_number' => IdNumbers::normalize($request->input('valid_id_number' . $suffix)),
            'id_expiry' => IdNumbers::expiry($request->input('valid_id_expiry' . $suffix)),
        ];
    }

    /** field => doc type to save, for every valid ID file sent at registration. */
    public static function validIdUploads(\Illuminate\Http\Request $request): array
    {
        $uploads = [];
        foreach (['' => 'valid_id_type', '_2' => 'valid_id_type_2'] as $suffix => $typeField) {
            if (!$request->hasFile('valid_id_document' . $suffix)) {
                continue;
            }
            $type = 'Valid ID' . ($request->filled($typeField) ? self::SUBTYPE_SEPARATOR . $request->input($typeField) : '');
            $uploads['valid_id_document' . $suffix] = $type;
            if ($request->hasFile('valid_id_back' . $suffix)) {
                $uploads['valid_id_back' . $suffix] = $type . self::BACK_SUFFIX;
            }
        }

        return $uploads;
    }

    /** Every kind of valid ID, at registration and in My Documents. Saved as "Valid ID - <kind>". */
    public static function registrationIdTypes(): array
    {
        return self::idTypes();
    }

    /** Kinds of valid ID: primary, secondary (from the posted list), then other documents. */
    public static function idTypes(): array
    {
        return array_values(array_unique(array_merge(self::PRIMARY_IDS, self::SECONDARY_IDS, self::OTHER_IDS)));
    }

    /** The accepted IDs saved with a requirement (JSON list), cleaned; null when every valid ID is accepted. */
    public static function acceptedIdsFrom($json): ?array
    {
        $list = is_array($json) ? $json : json_decode((string) $json, true);
        if (!is_array($list)) {
            return null;
        }
        $list = array_values(array_intersect(self::idTypes(), array_map('strval', $list)));

        return $list && count($list) < count(self::idTypes()) ? $list : null;
    }

    /**
     * What the OSCA Head set for each requirement of one service (its requirement_rows):
     * label => [kind, required, copy_type, copies, accepted_ids]. Kept per service, since two
     * services may use the same label with different settings.
     */
    public static function metaFromRows(iterable $rows, bool $withAcceptedIds = true): array
    {
        $meta = [];
        foreach ($rows as $row) {
            $row = (object) $row;
            if (!isset($row->label)) {
                continue;
            }
            $meta[trim((string) $row->label)] = [
                'kind' => ($row->document_kind ?? null) ?: null,
                'required' => (bool) ($row->is_required ?? true),
                'copy_type' => property_exists($row, 'copy_type') ? (($row->copy_type ?? null) ?: 'photocopy') : null,
                'copies' => max(1, (int) ($row->copies ?? 1)),
                'accepted_ids' => $withAcceptedIds ? self::acceptedIdsFrom($row->accepted_ids ?? null) : null,
            ];
        }

        return $meta;
    }

    /** The IDs a slot takes: the ones the OSCA Head checked, or every valid ID. */
    public static function acceptedIds(array $slot): array
    {
        return $slot['accepted_ids'] ?? self::idTypes();
    }

    /** True when two secondary IDs can stand in for a primary ID on this slot (a secondary ID is accepted). */
    public static function pairAllowed(array $slot): bool
    {
        return collect(self::acceptedIds($slot))->contains(fn ($type) => self::idCategory($type) === 'secondary');
    }

    /** Kinds of saved document a requirement can be matched to (for the Add Service form). */
    public static function documentKinds(): array
    {
        return array_values(array_unique(array_merge(array_values(self::KINDS), self::PHOTO_KINDS)));
    }

    public static function kindOf(string $requirement, ?array $meta = null): ?string
    {
        // A requirement of a service the Head added carries the kind the Head chose.
        $meta ??= ServiceCatalog::requirementMeta()[trim($requirement)] ?? null;
        $kind = $meta !== null ? $meta['kind'] : self::guessKind($requirement);
        if ($kind === null && self::specificIdType($requirement) !== null) {
            $kind = 'Valid ID';
        }

        return in_array($kind, self::NEVER_KEPT, true) ? null : $kind;
    }

    /**
     * The one ID a requirement asks for ("UMID", "PhilSys / National ID"), or null when any valid ID will do.
     */
    public static function specificIdType(string $requirement): ?string
    {
        $label = mb_strtolower(trim($requirement));
        if ($label === mb_strtolower(self::ANY_VALID_ID) || preg_match('/^\s*kung walang/i', $label)) {
            return null;
        }
        foreach (self::idTypes() as $type) {
            if ($label === mb_strtolower($type)) {
                return $type;
            }
        }
        if (preg_match('/philsys|national id/i', $label) && !preg_match('/birth certificate/i', $label)) {
            return 'PhilSys / National ID';
        }
        if (preg_match('/\bumid\b/i', $label)) {
            return 'UMID';
        }

        return null;
    }

    /** The kind read from the words of the requirement. */
    public static function guessKind(string $requirement): ?string
    {

        if (preg_match('/barangay certificate|affidavit|application form/i', $requirement)) {
            return null;
        }
        foreach (self::KINDS as $pattern => $kind) {
            if (preg_match($pattern, $requirement)) {
                return $kind;
            }
        }

        return null;
    }

    /**
     * One slot per requirement.
     * required: false when the requirement starts with or contains "kung" (only when it applies).
     * alternative_to: a "Kung walang Birth Certificate, ..." slot can stand in for that slot.
     * original: the office needs to see the original paper in person.
     */
    public static function slots(array $requirements, ?array $rows = null): array
    {
        $requirements = array_values(array_unique(array_filter(array_map('strval', $requirements))));
        // The service's own settings (its requirement_rows). Without them: the settings saved under the same label.
        $metaMap = $rows === null ? ServiceCatalog::requirementMeta() : self::metaFromRows($rows);
        $slots = [];
        foreach ($requirements as $index => $label) {
            $meta = $metaMap[trim($label)] ?? [];
            // A label this service did not set up is read from its words, not from another service.
            $kind = self::kindOf($label, $meta ?: ($rows === null ? null : ['kind' => self::guessKind($label)]));
            $required = $meta['required'] ?? !preg_match('/\bkung\b/i', $label);
            // The OSCA Head marks a requirement "original" when the paper itself is brought to the office.
            $original = preg_match(self::ALWAYS_ORIGINAL, $label)
                || (isset($meta['copy_type']) ? $meta['copy_type'] === 'original' : (bool) preg_match('/original|orihinal|naka-print|accomplished/i', $label));
            $idType = $kind === 'Valid ID' ? self::specificIdType($label) : null;
            $slots[$index] = [
                'index' => $index,
                'label' => $label,
                'short' => self::shortLabel($label),
                'kind' => $kind,
                'photo' => in_array($kind, self::PHOTO_KINDS, true) || (bool) preg_match('/picture|larawan/i', $label),
                // A required original is handed in at the office, so no upload is needed for it.
                'required' => $required && !$original,
                'office_original' => $required && $original,
                'alternative_to' => null,
                'original' => $original,
                // Valid ID: the one ID asked for, or any valid ID (1 primary, or 2 secondary).
                'id_type' => $idType,
                // "Kung walang ..., kahit anong dokumento o ID" takes any one document: no pair rule there.
                'any_id' => $kind === 'Valid ID' && $idType === null && !preg_match('/^\s*kung walang/i', $label),
                // The IDs the OSCA Head accepts for it (Add service); null = every valid ID.
                'accepted_ids' => $kind === 'Valid ID' && $idType === null ? ($meta['accepted_ids'] ?? null) : null,
                // Back of the card: required for the OSCA ID, optional for a valid ID of unknown kind.
                'back' => in_array($kind, ['OSCA ID', 'Valid ID'], true),
                'back_required' => $kind === 'OSCA ID',
                'match' => in_array($kind, self::MATCHED_KINDS, true),
                'accepts' => self::acceptsFor($kind, $label, $idType),
            ];
        }

        foreach ($slots as $index => $slot) {
            if (preg_match('/^\s*kung walang (.+?),/i', $slot['label'], $match)) {
                foreach ($slots as $other) {
                    if ($other['index'] !== $index && stripos($other['label'], trim($match[1])) !== false) {
                        $slots[$index]['alternative_to'] = $other['index'];
                        break;
                    }
                }
            }
        }

        return array_values($slots);
    }

    /**
     * Library documents that satisfy a requirement: [[kind, subtypes|null], ...].
     * "PSA Birth Certificate o PhilSys / National ID" also takes a saved National ID.
     */
    private static function acceptsFor(?string $kind, string $label, ?string $idType = null): array
    {
        if (!$kind) {
            return [];
        }
        $accepts = [['kind' => $kind, 'subtypes' => $idType !== null ? [$idType] : null]];
        if ($kind === 'Birth Certificate' && preg_match('/philsys|national id/i', $label)) {
            $accepts[] = ['kind' => 'Valid ID', 'subtypes' => ['PhilSys / National ID']];
        }

        return $accepts;
    }

    /** Every saved front of the senior's documents, newest first, with its back when there is one. */
    public static function libraryItems(int $seniorId): array
    {
        if (!Schema::hasTable('senior_documents')) {
            return [];
        }

        $rows = DB::table('senior_documents')->where('senior_id', $seniorId)->orderByDesc('id')->get();
        $backs = $rows->filter(fn ($row) => self::isBack((string) $row->doc_type))->groupBy('doc_type');
        $kinds = array_values(array_unique(array_merge(array_values(self::KINDS), self::PHOTO_KINDS)));

        $items = [];
        $seen = [];
        foreach ($rows as $row) {
            $type = (string) $row->doc_type;
            $kind = self::kindOfDocType($type);
            if (self::isBack($type) || !in_array($kind, $kinds, true) || in_array($kind, self::NEVER_KEPT, true)
                || isset($seen[$row->file_path]) || !SeniorFiles::diskFor($row->file_path)) {
                continue;
            }
            // An expired ID is not offered for an application; the senior saves the renewed one.
            if (IdNumbers::isExpired(isset($row->id_expiry) ? substr((string) $row->id_expiry, 0, 10) : null)) {
                continue;
            }
            $seen[$row->file_path] = true;
            $back = optional($backs->get($type . self::BACK_SUFFIX))->first();
            $row->kind = $kind;
            $row->subtype = str_contains($type, self::SUBTYPE_SEPARATOR) ? explode(self::SUBTYPE_SEPARATOR, $type, 2)[1] : null;
            $row->back_path = $back && SeniorFiles::diskFor($back->file_path) ? $back->file_path : null;
            $items[] = $row;
        }

        return $items;
    }

    /** Saved documents that satisfy this slot. */
    public static function optionsFor(array $slot, array $items): array
    {
        if (!empty($slot['any_id'])) {
            return self::anyIdOptions($items, self::acceptedIds($slot));
        }

        return array_values(array_filter($items, function ($item) use ($slot) {
            foreach ($slot['accepts'] ?? [] as $accept) {
                if ($item->kind === $accept['kind'] && ($accept['subtypes'] === null || in_array($item->subtype, $accept['subtypes'], true))) {
                    return true;
                }
            }

            return false;
        }));
    }

    /**
     * Saved IDs that satisfy "any valid ID": each primary ID on its own, and two secondary IDs of different
     * kinds together (the newest of each). One secondary ID alone is not enough.
     */
    private static function anyIdOptions(array $items, ?array $accepted = null): array
    {
        $accepted ??= self::idTypes();
        // Only the IDs this service accepts.
        $ids = array_values(array_filter($items, fn ($item) => $item->kind === 'Valid ID' && $item->subtype !== null && in_array($item->subtype, $accepted, true)));
        $options = array_values(array_filter($ids, fn ($item) => self::idCategory($item->subtype) === 'primary'));

        $secondary = [];
        foreach ($ids as $item) {
            if (self::idCategory($item->subtype) === 'secondary' && !isset($secondary[$item->subtype])) {
                $secondary[$item->subtype] = $item;
            }
        }
        if (count($secondary) >= 2) {
            [$first, $second] = array_slice(array_values($secondary), 0, 2);
            $pair = clone $first;
            $pair->id = 'pair-' . $first->id . '-' . $second->id;
            $pair->doc_type = $first->doc_type . ' + ' . $second->subtype;
            $pair->second = $second;
            $options[] = $pair;
        }

        return $options;
    }

    /** Required originals of a service that the senior hands in at the office. */
    public static function officeOriginals(array $requirements, ?array $rows = null): array
    {
        return collect(self::slots($requirements, $rows))->where('office_original', true)->pluck('label')->values()->all();
    }

    /**
     * The slots of a service checked against the senior's library:
     *   options    = saved documents the senior can pick for the slot
     *   covered_by = index of the alternative slot whose saved document already stands in for this one
     * plus lists of what is reused and what still needs an upload.
     */
    public static function plan(array $requirements, int $seniorId, ?array $items = null, ?array $rows = null): array
    {
        $items ??= self::libraryItems($seniorId);
        $slots = self::slots($requirements, $rows);
        foreach ($slots as $i => $slot) {
            $slots[$i]['options'] = self::optionsFor($slot, $items);
            $slots[$i]['covered_by'] = null;
        }
        foreach ($slots as $i => $slot) {
            if ($slot['options']) {
                continue;
            }
            foreach ($slots as $other) {
                if ($other['alternative_to'] === $slot['index'] && $other['options']) {
                    $slots[$i]['covered_by'] = $other['index'];
                    break;
                }
            }
        }

        $reused = [];
        $toUpload = [];
        foreach ($slots as $slot) {
            if ($slot['options']) {
                $reused[] = $slot;
            } elseif ($slot['required'] && $slot['covered_by'] === null) {
                $toUpload[] = $slot;
            }
        }

        return ['slots' => $slots, 'reused' => $reused, 'to_upload' => $toUpload];
    }

    public static function itemLabel(object $item): string
    {
        return $item->doc_type . ($item->back_path ? ' (harap at likod)' : '') . (isset($item->second) ? ' (2 secondary ID)' : '');
    }

    /** Requirements whose original the senior brings to the office. */
    public static function originalsToFollowUp(array $requirements, ?array $rows = null): array
    {
        return collect(self::slots($requirements, $rows))->where('original', true)->pluck('label')->values()->all();
    }

    public static function shortLabel(string $label): string
    {
        $label = trim(preg_replace('/\s*\(.*?\)\s*/', ' ', $label));

        return mb_strlen($label) > 60 ? rtrim(mb_substr($label, 0, 57)) . '...' : $label;
    }

    /** Latest library file of each kind for this senior. */
    public static function library(int $seniorId): array
    {
        $library = [];
        foreach (self::libraryItems($seniorId) as $item) {
            $library[$item->kind] ??= $item;
        }

        return $library;
    }

    /**
     * Adds the file to the library unless the same content is already there for that kind.
     * $kind may carry a subtype ("Valid ID - Passport"). Returns false when it was already there.
     */
    public static function addToLibrary(int $seniorId, string $kind, string $path, ?UploadedFile $file = null, ?string $check = null, ?string $idNumber = null, ?string $idExpiry = null): bool
    {
        if (!Schema::hasTable('senior_documents')) {
            return false;
        }

        $base = self::kindOfDocType($kind);
        $hash = self::hashOf($path, $file);
        $existing = DB::table('senior_documents')->where('senior_id', $seniorId)
            ->where(function ($query) use ($base, $kind) {
                if (self::isBack($kind)) {
                    $query->where('doc_type', 'like', '%' . self::BACK_SUFFIX);
                } else {
                    $query->where('doc_type', $base)->orWhere('doc_type', 'like', $base . self::SUBTYPE_SEPARATOR . '%');
                }
            })
            ->get(['id', 'file_path']);
        foreach ($existing as $row) {
            if ($row->file_path === $path || ($hash && self::hashOf($row->file_path) === $hash)) {
                return false;
            }
        }

        $data = ['senior_id' => $seniorId, 'doc_type' => $kind, 'file_path' => $path];
        if ($hash && Schema::hasColumn('senior_documents', 'file_hash')) {
            $data['file_hash'] = $hash;
        }
        // Result of the check in the browser (e.g. "clear:matched"): a hint for OSCA, not a proof.
        if ($check && Schema::hasColumn('senior_documents', 'document_category')) {
            $data['document_category'] = mb_substr('check:' . $check, 0, 50);
        }
        if (Schema::hasColumn('senior_documents', 'uploaded_at')) {
            $data['uploaded_at'] = now();
        }
        if (Schema::hasColumn('senior_documents', 'created_at')) {
            $data['created_at'] = now();
            $data['updated_at'] = now();
        }
        // A valid ID's number and expiry, so the same ID cannot be used on another account.
        if (Schema::hasColumn('senior_documents', 'id_number')) {
            $data['id_number'] = IdNumbers::normalize($idNumber);
            $data['id_expiry'] = IdNumbers::expiry($idExpiry);
        }
        DB::table('senior_documents')->insert($data);

        return true;
    }

    private static function fromCheckFor(?string $check, UploadedFile $file, bool $isBack = false): array
    {
        return DocumentFlags::fromCheck($check, self::isPdf($file), $isBack);
    }

    /** True when another senior has a document with the same content. */
    private static function usedByOtherSenior(string $hash, int $seniorId): bool
    {
        return Schema::hasColumn('senior_documents', 'file_hash')
            && DB::table('senior_documents')->where('file_hash', $hash)->where('senior_id', '!=', $seniorId)->exists();
    }

    private static function hashOf(string $path, ?UploadedFile $file = null): ?string
    {
        if ($file && $file->getRealPath()) {
            return sha1_file($file->getRealPath()) ?: null;
        }
        $disk = SeniorFiles::diskFor($path);

        return $disk ? sha1((string) Storage::disk($disk)->get($path)) : null;
    }

    /**
     * Stores the files of an application: an upload per slot, or the library copy the senior chose.
     * Returns [paths, names, flags]; each name starts with the requirement it is for, and flags holds what the
     * upload check could not confirm, by file index (DocumentFlags).
     */
    public static function collect(Request $request, int $seniorId, array $requirements, ?array $rows = null): array
    {
        $slots = self::plan($requirements, $seniorId, null, $rows)['slots'];
        $files = $request->file('requirement_files', []);
        $backFiles = $request->file('requirement_backs', []);
        $checks = (array) $request->input('requirement_quality', []);
        $backChecks = (array) $request->input('requirement_back_quality', []);
        $picked = (array) $request->input('library_doc', []);
        $useLibrary = (array) $request->input('use_library', []);
        $idTypes = (array) $request->input('requirement_id_type', []);
        $secondFiles = $request->file('requirement_second', []);
        $secondBacks = $request->file('requirement_second_backs', []);
        $secondBackChecks = (array) $request->input('requirement_second_back_quality', []);
        $secondTypes = (array) $request->input('requirement_second_type', []);
        $idNumbers = (array) $request->input('requirement_id_number', []);
        $idExpiries = (array) $request->input('requirement_id_expiry', []);
        $secondNumbers = (array) $request->input('requirement_second_number', []);
        $secondExpiries = (array) $request->input('requirement_second_expiry', []);
        $errors = [];

        $chosen = [];
        foreach ($slots as $slot) {
            // A required original is handed in at the office; an upload for it is not taken.
            if ($slot['office_original']) {
                continue;
            }
            $file = $files[$slot['index']] ?? null;
            if ($file instanceof UploadedFile) {
                $back = $backFiles[$slot['index']] ?? null;
                $pick = ['file' => $file, 'back' => $back instanceof UploadedFile ? $back : null, 'kind' => $slot['kind']];
                if ($slot['kind'] === 'Valid ID') {
                    // Saved under its own kind of ID, so it is offered only where that ID is asked for.
                    $type = $slot['id_type'] ?? (string) ($idTypes[$slot['index']] ?? '');
                    $typeNeeded = $slot['id_type'] !== null || !empty($slot['any_id']);
                    if (!$typeNeeded && !in_array($type, self::idTypes(), true)) {
                        // "Kahit anong dokumento o ID": the type is optional; untyped, it is kept as a plain Valid ID.
                    } elseif (!in_array($type, self::idTypes(), true)) {
                        $errors['requirement_id_type.' . $slot['index']] = 'Piliin kung anong ID ang in-upload para sa ' . $slot['short'] . '.';
                    } elseif (!in_array($type, self::acceptedIds($slot), true)) {
                        $errors['requirement_id_type.' . $slot['index']] = 'Hindi tinatanggap ang ' . $type . ' para sa serbisyong ito. Pumili ng ID na nasa listahan.';
                    } else {
                        $pick['kind'] = 'Valid ID' . self::SUBTYPE_SEPARATOR . $type;
                        // Any valid ID: a secondary ID needs a second secondary ID of another kind.
                        if (!empty($slot['any_id']) && self::idCategory($type) === 'secondary') {
                            $second = $secondFiles[$slot['index']] ?? null;
                            $secondType = (string) ($secondTypes[$slot['index']] ?? '');
                            if (!$second instanceof UploadedFile) {
                                $errors['requirement_second.' . $slot['index']] = 'Secondary ID ang in-upload, kaya kailangan ng ikalawang secondary ID.';
                            } elseif (!in_array($secondType, self::acceptedIds($slot), true) || self::idCategory($secondType) !== 'secondary' || $secondType === $type) {
                                $errors['requirement_second_type.' . $slot['index']] = 'Piliin ang ikalawang secondary ID (iba sa una).';
                            } else {
                                $secondBack = $secondBacks[$slot['index']] ?? null;
                                $pick['second'] = ['file' => $second, 'kind' => 'Valid ID' . self::SUBTYPE_SEPARATOR . $secondType,
                                    'back' => $secondBack instanceof UploadedFile ? $secondBack : null,
                                    'id_number' => $secondNumbers[$slot['index']] ?? null, 'id_expiry' => $secondExpiries[$slot['index']] ?? null];
                                $problem = IdNumbers::problem($pick['second']['id_number'], $pick['second']['id_expiry'], $secondType, $seniorId);
                                if ($problem) {
                                    $errors['requirement_second_number.' . $slot['index']] = $slot['short'] . ' (2nd ID): ' . $problem;
                                }
                            }
                        }
                    }
                    // The same ID number on another account, or an expired ID, is refused.
                    $pick['id_number'] = $idNumbers[$slot['index']] ?? null;
                    $pick['id_expiry'] = $idExpiries[$slot['index']] ?? null;
                    $problem = IdNumbers::problem($pick['id_number'], $pick['id_expiry'], in_array($type, self::idTypes(), true) ? $type : null, $seniorId);
                    if ($problem) {
                        $errors['requirement_id_number.' . $slot['index']] = $slot['short'] . ': ' . $problem;
                    }
                }
                $chosen[$slot['index']] = $pick;
                continue;
            }
            // Only a saved document that fits this requirement can be picked.
            $pickedId = (string) ($picked[$slot['index']] ?? '');
            $option = $pickedId !== ''
                ? collect($slot['options'])->first(fn ($item) => (string) $item->id === $pickedId)
                : (!empty($useLibrary[$slot['index']]) ? ($slot['options'][0] ?? null) : null);
            if ($option) {
                $chosen[$slot['index']] = ['library' => $option];
            }
        }

        foreach ($slots as $slot) {
            $covered = isset($chosen[$slot['index']])
                || collect($slots)->contains(fn ($other) => $other['alternative_to'] === $slot['index'] && isset($chosen[$other['index']]));
            if ($slot['required'] && !$covered) {
                $errors['requirement_files.' . $slot['index']] = 'Kulang pa ang requirement: ' . $slot['short'];
            }
            // A PDF front usually holds both sides already.
            $front = $chosen[$slot['index']]['file'] ?? null;
            if ($slot['back_required'] && $front && !self::isPdf($front) && empty($chosen[$slot['index']]['back'])) {
                $errors['requirement_backs.' . $slot['index']] = 'Kulang pa ang likod ng ' . $slot['short'] . '.';
            }
        }
        // Nothing to upload is fine only when every required document is an original for the office.
        if (!$chosen && collect($slots)->contains(fn ($slot) => $slot['required'])) {
            $errors['requirement_files'] = 'Mag-upload muna ng requirement files bago mag-apply.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $paths = [];
        $names = [];
        $flags = [];
        // Flags for the file just added to $paths.
        $flag = function (array $codes, ?string $hash = null) use (&$paths, &$flags, $seniorId) {
            if ($hash && self::usedByOtherSenior($hash, $seniorId)) {
                $codes[] = 'used_by_other';
            }
            $codes = array_values(array_unique($codes));
            if ($codes) {
                $flags[(string) (count($paths) - 1)] = ['auto' => $codes];
            }
        };
        foreach ($slots as $slot) {
            $pick = $chosen[$slot['index']] ?? null;
            if (!$pick) {
                continue;
            }
            if (isset($pick['file'])) {
                $path = SeniorFiles::store($pick['file'], 'service-applications');
                if ($pick['kind']) {
                    self::addToLibrary($seniorId, $pick['kind'], $path, $pick['file'], $checks[$slot['index']] ?? null, $pick['id_number'] ?? null, $pick['id_expiry'] ?? null);
                }
                $paths[] = $path;
                $names[] = $slot['short'] . ': ' . $pick['file']->getClientOriginalName();
                $frontHash = self::hashOf($path, $pick['file']);
                $flag(self::fromCheckFor($checks[$slot['index']] ?? null, $pick['file']), $frontHash);
                if (!empty($pick['back'])) {
                    $backPath = SeniorFiles::store($pick['back'], 'service-applications');
                    if ($pick['kind']) {
                        self::addToLibrary($seniorId, $pick['kind'] . self::BACK_SUFFIX, $backPath, $pick['back']);
                    }
                    $paths[] = $backPath;
                    $names[] = $slot['short'] . ' (likod): ' . $pick['back']->getClientOriginalName();
                    $backHash = self::hashOf($backPath, $pick['back']);
                    $codes = self::fromCheckFor($backChecks[$slot['index']] ?? null, $pick['back'], true);
                    if ($backHash && $backHash === $frontHash) {
                        $codes[] = 'same_as_front';
                    }
                    $flag($codes, $backHash);
                }
                if (!empty($pick['second'])) {
                    $secondPath = SeniorFiles::store($pick['second']['file'], 'service-applications');
                    self::addToLibrary($seniorId, $pick['second']['kind'], $secondPath, $pick['second']['file'], null, $pick['second']['id_number'], $pick['second']['id_expiry']);
                    $paths[] = $secondPath;
                    $names[] = $slot['short'] . ' (2nd ID): ' . $pick['second']['file']->getClientOriginalName();
                    $secondHash = self::hashOf($secondPath, $pick['second']['file']);
                    $flag([], $secondHash);
                    // The back of the second ID, when it is a card.
                    if (!empty($pick['second']['back'])) {
                        $secondBackPath = SeniorFiles::store($pick['second']['back'], 'service-applications');
                        self::addToLibrary($seniorId, $pick['second']['kind'] . self::BACK_SUFFIX, $secondBackPath, $pick['second']['back']);
                        $paths[] = $secondBackPath;
                        $names[] = $slot['short'] . ' (2nd ID, likod): ' . $pick['second']['back']->getClientOriginalName();
                        $codes = self::fromCheckFor($secondBackChecks[$slot['index']] ?? null, $pick['second']['back'], true);
                        $secondBackHash = self::hashOf($secondBackPath, $pick['second']['back']);
                        if ($secondBackHash && $secondBackHash === $secondHash) {
                            $codes[] = 'same_as_front';
                        }
                        $flag($codes, $secondBackHash);
                    }
                }
            } else {
                $saved = $pick['library'];
                $paths[] = $saved->file_path;
                $names[] = $slot['short'] . ': from library (' . $saved->doc_type . ')';
                // A saved document keeps the result of the check it had when it was uploaded.
                $savedCheck = str_starts_with((string) ($saved->document_category ?? ''), 'check:') ? substr($saved->document_category, 6) : null;
                $flag($savedCheck !== null ? DocumentFlags::fromCheck($savedCheck, str_ends_with(strtolower((string) $saved->file_path), '.pdf')) : [], $saved->file_hash ?? null);
                if (!empty($saved->back_path)) {
                    $paths[] = $saved->back_path;
                    $names[] = $slot['short'] . ' (likod): from library';
                }
                if (!empty($saved->second)) {
                    $paths[] = $saved->second->file_path;
                    $names[] = $slot['short'] . ' (2nd ID): from library (' . $saved->second->doc_type . ')';
                    if (!empty($saved->second->back_path)) {
                        $paths[] = $saved->second->back_path;
                        $names[] = $slot['short'] . ' (2nd ID, likod): from library';
                    }
                }
            }
        }

        return [$paths, $names, $flags];
    }

    /** Files of an application as [path, name, label]. */
    public static function filesOf(?string $paths, ?string $names): array
    {
        $decodedPaths = json_decode((string) $paths, true);
        $decodedNames = json_decode((string) $names, true);
        $list = is_array($decodedPaths) ? $decodedPaths : (($paths ?? '') !== '' ? [$paths] : []);
        $nameList = is_array($decodedNames) ? $decodedNames : (($names ?? '') !== '' ? [$names] : []);

        $files = [];
        foreach (array_values($list) as $index => $path) {
            $name = (string) ($nameList[$index] ?? basename((string) $path));
            $label = str_contains($name, ': ') ? strstr($name, ': ', true) : 'Document ' . ($index + 1);
            $files[] = ['path' => (string) $path, 'name' => $name, 'label' => $label];
        }

        return $files;
    }
}
