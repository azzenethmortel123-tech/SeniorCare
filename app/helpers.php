<?php

if (! function_exists('osca_logo')) {
    /**
     * URL of the OSCA logo with a version taken from the file's last change, so browsers and the
     * Hostinger CDN fetch the new image as soon as the logo file is replaced.
     */
    function osca_logo(): string
    {
        static $url;

        return $url ??= asset('assets/img/osca-logo.png').'?v='.(@filemtime(public_path('assets/img/osca-logo.png')) ?: 1);
    }
}
