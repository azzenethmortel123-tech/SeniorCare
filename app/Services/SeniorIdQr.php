<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * The QR code on the senior's digital OSCA ID. It holds a link to /id/{senior}/{sig}; the sig is a
 * keyed hash of the senior id and OSCA ID number, so a link cannot be guessed or made for another
 * senior, and a replaced OSCA ID number makes the old code stop working.
 */
class SeniorIdQr
{
    public static function signature(int $seniorId, string $oscaNo): string
    {
        return substr(hash_hmac('sha256', 'osca-id:' . $seniorId . ':' . trim($oscaNo), (string) config('app.key')), 0, 20);
    }

    public static function matches(object $senior, string $sig): bool
    {
        return filled($senior->osca_id_no ?? null)
            && hash_equals(self::signature((int) $senior->id, (string) $senior->osca_id_no), $sig);
    }

    public static function url(object $senior): ?string
    {
        if (!filled($senior->osca_id_no ?? null)) {
            return null;
        }

        return route('id.verify', ['senior' => (int) $senior->id, 'sig' => self::signature((int) $senior->id, (string) $senior->osca_id_no)]);
    }

    /** Inline SVG markup of the QR code for the senior, or null when there is no OSCA ID number. */
    public static function svg(object $senior): ?string
    {
        $url = self::url($senior);
        if (!$url) {
            return null;
        }

        return (new QRCode(new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => false,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
            'svgAddXmlHeader' => false,
            'drawLightModules' => false,
            'connectPaths' => true,
        ])))->render($url);
    }
}
