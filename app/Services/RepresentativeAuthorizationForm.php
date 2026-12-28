<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use ZipArchive;

/**
 * The printable Word (.docx) authorization a senior signs so a representative can claim a
 * pension or allowance for them. It is only a blank-to-sign form: making or downloading it
 * never changes the claim status. The claim is recorded by the Barangay when the
 * representative actually receives the money (with the signed form and their ID as proof).
 */
class RepresentativeAuthorizationForm
{
    /** The allowance with its senior, barangay and release, or null when it does not exist. */
    public static function allowance(int $allowanceId): ?object
    {
        return DB::table('allowances')
            ->join('seniors', 'seniors.id', '=', 'allowances.senior_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->leftJoin('allowance_releases', 'allowance_releases.id', '=', 'allowances.allowance_release_id')
            ->where('allowances.id', $allowanceId)
            ->first([
                'allowances.id', 'allowances.senior_id', 'allowances.amount', 'allowances.status',
                'allowances.allowance_release_id', 'allowances.date_released as allowance_date',
                'seniors.first_name', 'seniors.middle_name', 'seniors.last_name', 'seniors.osca_id_no',
                'seniors.barangay_id', 'barangays.name as barangay_name',
                'allowance_releases.title as release_title', 'allowance_releases.release_type',
                'allowance_releases.date_released as release_date',
            ]);
    }

    public static function fileName(object $row): string
    {
        $name = preg_replace('/[^A-Za-z0-9]+/', '-', trim(($row->last_name ?? '') . ' ' . ($row->first_name ?? '')));

        return 'authorization-form-' . trim(strtolower($name), '-') . '-' . $row->id . '.docx';
    }

    /** The finished .docx bytes. */
    public static function build(object $row): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'auth');
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the authorization form.');
        }
        $zip->addFromString('[Content_Types].xml', self::contentTypes());
        $zip->addFromString('_rels/.rels', self::rootRels());
        $zip->addFromString('word/_rels/document.xml.rels', self::documentRels());
        $zip->addFromString('word/styles.xml', self::styles());
        $zip->addFromString('word/document.xml', self::document($row));
        $zip->close();

        $bytes = (string) file_get_contents($tmp);
        @unlink($tmp);

        return $bytes;
    }

    private static function document(object $row): string
    {
        $senior = trim(($row->first_name ?? '') . ' ' . ($row->middle_name ? $row->middle_name . ' ' : '') . ($row->last_name ?? ''));
        $date = $row->release_date ?: $row->allowance_date;
        $release = $row->release_title ?: 'Pension / Allowance';
        $amount = $row->amount !== null ? 'PHP ' . number_format((float) $row->amount, 2) : '—';
        // The senior's main saved representative is written in; the rest stays blank to fill in by hand.
        $rep = !empty($row->senior_id) ? SeniorRepresentatives::first((int) $row->senior_id) : null;

        $body = self::p('Office of Senior Citizens Affairs (OSCA)', ['center' => true, 'bold' => true, 'size' => 24])
            . self::p('AUTHORIZATION LETTER / PAHINTULOT SA KINATAWAN', ['center' => true, 'bold' => true, 'size' => 30, 'after' => 60])
            . self::p('For claiming a pension or allowance on behalf of a senior citizen', ['center' => true, 'italic' => true, 'size' => 20, 'after' => 240])
            . self::p('Senior citizen and release', ['bold' => true, 'size' => 24, 'after' => 80])
            . self::table([
                ['Senior citizen (Pangalan)', $senior],
                ['OSCA ID No.', $row->osca_id_no ?: '—'],
                ['Barangay', $row->barangay_name ?: '—'],
                ['Release', $release],
                ['Amount (Halaga)', $amount],
                ['Payout date (Petsa)', $date ? Carbon::parse($date)->format('F j, Y') : '—'],
            ])
            . self::p('', ['after' => 120])
            . self::p('Ako, si ' . $senior . ', ay nagbibigay ng pahintulot sa taong nakasulat sa ibaba na kunin para sa akin ang aking ' . $release . '. Hindi ako makakakuha nang personal dahil sa:', ['after' => 80])
            . self::p('☐ Sakit     ☐ Hirap maglakad / bedridden     ☐ Nasa malayong lugar     ☐ Iba pa: ______________', ['after' => 160])
            . self::p('Authorized representative (Kinatawan)', ['bold' => true, 'size' => 24, 'after' => 80])
            . self::table([
                ['Full name (Buong pangalan)', $rep->full_name ?? ''],
                ['Relationship to the senior (Kaugnayan)', $rep->relation ?? ''],
                ['Address (Tirahan)', $rep->address ?? ''],
                ['Contact number', $rep->phone ?? ''],
                ['Valid ID presented (type and number)', ''],
            ], true)
            . self::p('', ['after' => 80])
            . self::table([
                ['Signature or thumbmark of the senior', 'Signature of the representative'],
                ["\n\n______________________________\n" . $senior, "\n\n______________________________\n" . ($rep->full_name ?? 'Printed name')],
                ['Date signed: ____________________', 'Date signed: ____________________'],
            ], false, true)
            . self::p('', ['after' => 160])
            . self::p('Mga dadalhin ng kinatawan sa araw ng pagkuha (What to bring):', ['bold' => true, 'after' => 60])
            . self::p('1. Itong pirmadong authorization letter (signed by the senior or with thumbmark).', ['after' => 20])
            . self::p('2. OSCA ID ng senior (or a photocopy).', ['after' => 20])
            . self::p('3. Valid ID ng kinatawan (original).', ['after' => 160])
            . self::p('Paalala: Ang form na ito ay HINDI patunay na nakuha na ang pension o allowance. Itatala lamang ng Barangay na "Claimed" kapag aktwal nang natanggap ng kinatawan ang halaga at naipakita ang form at ID.', ['italic' => true, 'size' => 18, 'after' => 160])
            . self::p('For OSCA / Barangay use only — Released to the representative by: ______________________  Date: ____________', ['size' => 18, 'after' => 40])
            . self::p('Form reference: allowance #' . $row->id . ' · generated ' . now()->format('M j, Y g:i A'), ['size' => 16, 'italic' => true, 'after' => 0]);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<w:body>' . $body
            . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1080" w:right="1080" w:bottom="1080" w:left="1080" w:header="567" w:footer="567" w:gutter="0"/></w:sectPr>'
            . '</w:body></w:document>';
    }

    private static function p(string $text, array $o = []): string
    {
        $ppr = '<w:pPr><w:spacing w:before="0" w:after="' . ($o['after'] ?? 100) . '"/>'
            . (!empty($o['center']) ? '<w:jc w:val="center"/>' : '') . '</w:pPr>';

        return '<w:p>' . $ppr . self::runs($text, $o) . '</w:p>';
    }

    /** Text runs; "\n" becomes a line break inside the same paragraph. */
    private static function runs(string $text, array $o = []): string
    {
        $rpr = '<w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:cs="Arial"/>'
            . (!empty($o['bold']) ? '<w:b/>' : '') . (!empty($o['italic']) ? '<w:i/>' : '')
            . '<w:sz w:val="' . ($o['size'] ?? 22) . '"/></w:rPr>';
        $out = '';
        foreach (explode("\n", $text) as $i => $line) {
            $out .= '<w:r>' . $rpr . ($i > 0 ? '<w:br/>' : '')
                . '<w:t xml:space="preserve">' . htmlspecialchars($line, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</w:t></w:r>';
        }

        return $out;
    }

    /** A two-column table; $blank gives the right cells room to write in; $signature centers both columns. */
    private static function table(array $rows, bool $blank = false, bool $signature = false): string
    {
        $border = $signature ? 'nil' : 'single';
        $borders = '<w:tblBorders>' . implode('', array_map(
            fn ($side) => '<w:' . $side . ' w:val="' . $border . '" w:sz="4" w:space="0" w:color="8A8A80"/>',
            ['top', 'left', 'bottom', 'right', 'insideH', 'insideV']
        )) . '</w:tblBorders>';
        $widths = $signature ? [4873, 4873] : [3600, 6146];
        $xml = '<w:tbl><w:tblPr><w:tblW w:w="9746" w:type="dxa"/>' . $borders
            . '<w:tblLayout w:type="fixed"/><w:tblCellMar><w:top w:w="60" w:type="dxa"/><w:left w:w="100" w:type="dxa"/><w:bottom w:w="60" w:type="dxa"/><w:right w:w="100" w:type="dxa"/></w:tblCellMar></w:tblPr>'
            . '<w:tblGrid><w:gridCol w:w="' . $widths[0] . '"/><w:gridCol w:w="' . $widths[1] . '"/></w:tblGrid>';
        foreach ($rows as $row) {
            $xml .= '<w:tr>' . ($blank ? '<w:trPr><w:trHeight w:val="480"/></w:trPr>' : '');
            foreach ($row as $col => $cell) {
                $shade = !$signature && $col === 0 ? '<w:shd w:val="clear" w:color="auto" w:fill="EEF3EA"/>' : '';
                $jc = $signature ? '<w:jc w:val="center"/>' : '';
                $xml .= '<w:tc><w:tcPr><w:tcW w:w="' . $widths[$col] . '" w:type="dxa"/>' . $shade . '<w:vAlign w:val="center"/></w:tcPr>'
                    . '<w:p><w:pPr><w:spacing w:before="0" w:after="0"/>' . $jc . '</w:pPr>'
                    . self::runs((string) $cell, ['bold' => !$signature && $col === 0, 'size' => 21]) . '</w:p></w:tc>';
            }
            $xml .= '</w:tr>';
        }

        return $xml . '</w:tbl>';
    }

    private static function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            . '</Types>';
    }

    private static function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';
    }

    private static function documentRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private static function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:cs="Arial"/><w:sz w:val="22"/><w:lang w:val="en-PH"/></w:rPr></w:rPrDefault>'
            . '<w:pPrDefault><w:pPr><w:spacing w:after="100" w:line="264" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
            . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style>'
            . '</w:styles>';
    }
}
