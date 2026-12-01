<?php

/**
 * Feature switches for parts of the OSCA system that are paused while they are being redesigned.
 */

return [
    // Seniors who already have an OSCA ID: the record is matched first (email code to the record's email).
    // Without a match, or without an email on the record, a verification request goes to the senior's
    // Barangay, which links it to the record; other admins can only view it (2026-11-27).
    'manual_account_verification' => env('OSCA_MANUAL_ACCOUNT_VERIFICATION', true),
];
