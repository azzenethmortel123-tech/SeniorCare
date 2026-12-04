-- OSCA SeniorCare: removes the LGU accounts (MSWDO, MSWDO Focal Person, Accounting, Budget) and the tables
-- only they used. The system keeps: OSCA Head, Encoder, Federation President, Barangay Admin, System Admin, Seniors.
-- Only needed when "php artisan migrate" cannot be run. Run ONCE in phpMyAdmin (SQL tab).
-- Same as database/migrations/2026_12_11_000001_remove_lgu_roles_and_features.php
-- This cannot be undone.

DELETE FROM notifications WHERE recipient_role IN ('mswdo_president', 'lgu_admin', 'treasurer', 'budget');
DELETE FROM notifications WHERE type IN ('masterlist_submitted', 'masterlist_reviewed', 'masterlist_reminder', 'senior_list_report',
    'mswdo_announcement', 'pension_payout_proposed', 'pension_payout_agreed', 'pension_funds_released');

DELETE FROM admins WHERE role IN ('mswdo_president', 'lgu_admin', 'treasurer', 'budget');
-- Staff was merged into Encoder before this; any left over becomes Encoder so the list below fits.
UPDATE admins SET role = 'encoder' WHERE role IN ('staff', 'support_agent');
ALTER TABLE admins MODIFY role ENUM('head_admin','barangay_admin','encoder','system_admin','federation_president') NOT NULL;

DROP TABLE IF EXISTS masterlist_submissions;
DROP TABLE IF EXISTS senior_list_reports;
DROP TABLE IF EXISTS report_submissions;
DROP TABLE IF EXISTS mswdo_announcements;

-- Tell Laravel this migration is done, so "php artisan migrate" will not run it again.
INSERT INTO migrations (migration, batch)
SELECT '2026_12_11_000001_remove_lgu_roles_and_features', COALESCE(MAX(batch), 0) + 1 FROM migrations;
