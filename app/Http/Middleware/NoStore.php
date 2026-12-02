<?php

namespace App\Http\Middleware;

use Symfony\Component\HttpFoundation\Response;

/**
 * Tells the browser not to keep a copy of the page. After signing out, the Back button
 * then cannot show what was on a signed-in page.
 */
class NoStore
{
    public static function apply(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');

        return $response;
    }
}
