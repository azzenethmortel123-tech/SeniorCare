<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Saved arrangement of the printable documents page: which pictures, in what order, their size, turn and
 * position, copies, pasted pictures, text pages, captions and headings. Files are referred to by key, never
 * copied; only pictures pasted from the clipboard are kept inline (as small JPEG/PNG data).
 * The page cleans every saved text before showing it.
 */
class DocumentPrintLayouts
{
    public const MAX_BYTES = 6_000_000;
    public const MAX_ITEMS = 120;

    public static function ready(): bool
    {
        return Schema::hasTable('document_print_layouts');
    }

    /** @return array{layout: array, saved_at: string, saved_by: ?string}|null */
    public static function get(string $type, int $id): ?array
    {
        if (!self::ready()) {
            return null;
        }
        $row = DB::table('document_print_layouts')->where('owner_type', $type)->where('owner_id', $id)->first();
        $layout = $row ? json_decode((string) $row->layout, true) : null;

        return is_array($layout) ? [
            'layout' => $layout,
            'saved_at' => Carbon::parse($row->updated_at)->format('M j, Y g:i A'),
            'saved_by' => $row->saved_by_name,
        ] : null;
    }

    /** @return string|null an error message, or null when saved */
    public static function save(string $type, int $id, string $json): ?string
    {
        if (!self::ready()) {
            return 'Saving is not ready yet (run the migrations).';
        }
        if (strlen($json) > self::MAX_BYTES) {
            return 'Too big to save. Remove some pasted pictures and try again.';
        }
        $layout = json_decode($json, true);
        if (!is_array($layout) || !isset($layout['items']) || !is_array($layout['items']) || count($layout['items']) > self::MAX_ITEMS) {
            return 'The layout could not be read.';
        }

        $clean = [
            'v' => 1,
            'perPage' => in_array($perPage = (int) ($layout['perPage'] ?? 1), [1, 2, 4], true) ? $perPage : 1,
            'paper' => in_array($paper = ($layout['paper'] ?? 'A4'), ['A4', 'long', 'letter'], true) ? $paper : 'A4',
            'headings' => [],
            'known' => array_values(array_filter(array_map(fn ($key) => is_string($key) ? mb_substr($key, 0, 300) : null, (array) ($layout['known'] ?? [])))),
            'items' => [],
        ];
        foreach ((array) ($layout['headings'] ?? []) as $index => $html) {
            if (is_numeric($index) && is_string($html)) {
                $clean['headings'][(int) $index] = mb_substr($html, 0, 5000);
            }
        }
        foreach ($layout['items'] as $item) {
            if (!is_array($item)) {
                continue;
            }
            $kind = $item['kind'] ?? null;
            if ($kind === 'text') {
                $clean['items'][] = ['kind' => 'text', 'html' => mb_substr((string) ($item['html'] ?? ''), 0, 20000), 'floats' => self::floats($item['floats'] ?? null)];
                continue;
            }
            if ($kind !== 'image') {
                continue;
            }
            $picture = [
                'kind' => 'image',
                'caption' => mb_substr((string) ($item['caption'] ?? ''), 0, 2000),
                'label' => mb_substr((string) ($item['label'] ?? ''), 0, 300),
                'scale' => max(0.2, min(4, (float) ($item['scale'] ?? 1))),
                'rotate' => in_array($rotate = (int) ($item['rotate'] ?? 0), [0, 90, 180, 270], true) ? $rotate : 0,
                'dx' => max(-5000, min(5000, (float) ($item['dx'] ?? 0))),
                'dy' => max(-5000, min(5000, (float) ($item['dy'] ?? 0))),
                'notes' => [],
                'floats' => self::floats($item['floats'] ?? null),
            ];
            // Text boxes typed on the picture's page, in % of its space.
            foreach (array_slice(is_array($item['notes'] ?? null) ? $item['notes'] : [], 0, 20) as $note) {
                if (is_array($note)) {
                    $picture['notes'][] = [
                        'x' => max(0, min(95, (float) ($note['x'] ?? 0))),
                        'y' => max(0, min(95, (float) ($note['y'] ?? 0))),
                        'w' => max(5, min(100, (float) ($note['w'] ?? 40))),
                        'h' => max(0, min(100, (float) ($note['h'] ?? 0))),
                        'bg' => !empty($note['bg']),
                        'html' => mb_substr((string) ($note['html'] ?? ''), 0, 5000),
                    ];
                }
            }
            if (is_string($item['key'] ?? null) && $item['key'] !== '') {
                $picture['key'] = mb_substr($item['key'], 0, 300);
                $picture['page'] = max(0, (int) ($item['page'] ?? 0));
            } elseif (is_string($item['data'] ?? null) && preg_match('#^data:image/(jpeg|png|webp);base64,[A-Za-z0-9+/=]+$#', $item['data'])) {
                $picture['data'] = $item['data'];
            } else {
                continue;
            }
            $clean['items'][] = $picture;
        }

        $values = [
            'layout' => json_encode($clean, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'saved_by_name' => mb_substr((string) (session('full_name') ?? session('username') ?? 'Admin'), 0, 150),
            'updated_at' => now(),
        ];
        $where = ['owner_type' => $type, 'owner_id' => $id];
        if (DB::table('document_print_layouts')->where($where)->exists()) {
            DB::table('document_print_layouts')->where($where)->update($values);
        } else {
            DB::table('document_print_layouts')->insert($where + $values + ['created_at' => now()]);
        }

        return null;
    }

    /** Copies of pictures pasted onto a page: a file key (or small inline picture), place, width and turn. */
    private static function floats($list): array
    {
        $out = [];
        foreach (array_slice(is_array($list) ? $list : [], 0, 30) as $float) {
            if (!is_array($float)) {
                continue;
            }
            $rotate = (int) ($float['rotate'] ?? 0);
            $copy = [
                'x' => max(-20, min(95, (float) ($float['x'] ?? 0))),
                'y' => max(-20, min(95, (float) ($float['y'] ?? 0))),
                'w' => max(5, min(100, (float) ($float['w'] ?? 40))),
                'rotate' => in_array($rotate, [0, 90, 180, 270], true) ? $rotate : 0,
            ];
            if (is_string($float['key'] ?? null) && $float['key'] !== '') {
                $out[] = $copy + ['key' => mb_substr($float['key'], 0, 300), 'page' => max(0, (int) ($float['page'] ?? 0))];
            } elseif (is_string($float['data'] ?? null) && preg_match('#^data:image/(jpeg|png|webp);base64,[A-Za-z0-9+/=]+$#', $float['data'])) {
                $out[] = $copy + ['data' => $float['data']];
            }
        }

        return $out;
    }
}
