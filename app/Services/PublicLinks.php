<?php

namespace App\Services;

/**
 * "Helpful Links" on the home page: government and other sites seniors may want to read
 * (DSWD, PhilHealth, …). The System Admin edits them in System Settings → Helpful Links.
 * Saved as one JSON list in system_settings; until then the defaults below are shown.
 */
class PublicLinks
{
    public const SETTING_KEY = 'public_links';

    public const MAX = 20;

    /** Accepts "www.site.gov.ph/page" or a full http(s) link. */
    public const URL_RULE = 'regex:/^(https?:\/\/)?[a-z0-9.-]+\.[a-z]{2,}(:\d+)?(\/\S*)?$/i';

    public const DEFAULTS = [
        [
            'title' => 'DSWD',
            'url' => 'https://www.dswd.gov.ph',
            'description' => 'Department of Social Welfare and Development: mga programa para sa mahihirap at nakatatanda, kasama ang Social Pension.',
        ],
        [
            'title' => 'PhilHealth',
            'url' => 'https://www.philhealth.gov.ph',
            'description' => 'Impormasyon tungkol sa PhilHealth membership at benepisyo ng mga senior citizen.',
        ],
        [
            'title' => 'National Commission of Senior Citizens',
            'url' => 'https://www.ncsc.gov.ph',
            'description' => 'Ahensya ng gobyerno para sa mga senior citizen: mga batas, karapatan at programa.',
        ],
    ];

    /** The links to show, in the saved order. */
    public static function all(): array
    {
        $saved = SystemSettingsService::get(self::SETTING_KEY);
        if ($saved === null || $saved === '') {
            return self::DEFAULTS;
        }
        $links = json_decode((string) $saved, true);

        return is_array($links) ? array_values(array_filter($links, fn ($link) => is_array($link) && filled($link['title'] ?? null) && filled($link['url'] ?? null))) : self::DEFAULTS;
    }

    /** Saves the rows that have both a name and a link; an empty list hides the section. */
    public static function save(array $rows): int
    {
        $links = collect($rows)
            ->map(fn ($row) => [
                'title' => trim((string) ($row['title'] ?? '')),
                'url' => trim((string) ($row['url'] ?? '')),
                'description' => trim((string) ($row['description'] ?? '')),
            ])
            ->filter(fn ($row) => $row['title'] !== '' && $row['url'] !== '')
            ->map(fn ($row) => ['url' => EmailTemplates::normalizeLink($row['url'])] + $row)
            ->take(self::MAX)
            ->values()
            ->all();
        SystemSettingsService::set(self::SETTING_KEY, json_encode($links, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return count($links);
    }

    public static function reset(): void
    {
        SystemSettingsService::set(self::SETTING_KEY, null);
    }

    /** "www.dswd.gov.ph" from "https://www.dswd.gov.ph/page", shown under the name. */
    public static function host(string $url): string
    {
        return (string) (parse_url($url, PHP_URL_HOST) ?: $url);
    }
}
