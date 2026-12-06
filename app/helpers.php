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

if (! function_exists('admin_layout')) {
    /**
     * The layout with the signed-in admin's own sidebar, for pages that several roles open
     * (Forms Library, for example). Each layout yields title, page_title, page_subtitle and content.
     */
    function admin_layout(): string
    {
        return match (session('role')) {
            'barangay_admin' => 'layouts.barangay',
            'system_admin' => 'layouts.system_admin',
            'federation_president' => 'admin.federation.layout',
            default => 'layouts.admin_sidebar',
        };
    }
}
