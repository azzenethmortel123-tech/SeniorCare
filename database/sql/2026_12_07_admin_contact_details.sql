-- OSCA SeniorCare: contact details and photo of the admins (profile box at the upper right).
-- Only needed when "php artisan migrate" cannot be run. Run ONCE in phpMyAdmin (SQL tab).
-- Same as database/migrations/2026_12_07_000001_add_contact_details_to_admin_accounts.php

ALTER TABLE admins
    ADD COLUMN contact_number VARCHAR(50) NULL AFTER position,
    ADD COLUMN email VARCHAR(255) NULL AFTER contact_number,
    ADD COLUMN address VARCHAR(255) NULL AFTER email,
    ADD COLUMN photo_path VARCHAR(255) NULL AFTER address;

ALTER TABLE barangay_admin_accounts
    ADD COLUMN address VARCHAR(255) NULL,
    ADD COLUMN photo_path VARCHAR(255) NULL;

-- Tell Laravel this migration is done, so "php artisan migrate" will not run it again.
INSERT INTO migrations (migration, batch)
SELECT '2026_12_07_000001_add_contact_details_to_admin_accounts', COALESCE(MAX(batch), 0) + 1 FROM migrations;
