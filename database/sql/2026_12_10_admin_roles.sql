-- OSCA SeniorCare: simpler admin roles. Staff becomes Encoder, new LGU role Budget (view only),
-- and the old position codes become plain words.
-- Only needed when "php artisan migrate" cannot be run. Run ONCE in phpMyAdmin (SQL tab).
-- Same as database/migrations/2026_12_10_000001_merge_staff_into_encoder_and_add_budget_role.php

ALTER TABLE admins MODIFY role ENUM('head_admin','barangay_admin','encoder','staff','system_admin','mswdo_president','federation_president','lgu_admin','treasurer','support_agent','budget') NOT NULL;

UPDATE admins SET role = 'encoder' WHERE role = 'staff';

UPDATE admins SET position = 'OSCA Head' WHERE position = 'osca_head';
UPDATE admins SET position = 'Job Order (JO) Personnel' WHERE position = 'job_order';
UPDATE admins SET position = 'Assistant Secretary' WHERE position = 'assistant_secretary';
UPDATE admins SET position = 'Executive / Officer' WHERE position = 'executive';
UPDATE admins SET position = 'MSWDO Officer' WHERE position = 'mswdo';
UPDATE admins SET position = 'Federation President' WHERE position = 'federation';
UPDATE admins SET position = 'MSWDO Focal Person' WHERE position = 'lgu_roster';
UPDATE admins SET position = 'Accounting' WHERE position = 'treasurer';
UPDATE admins SET position = 'IT / System Administrator' WHERE position = 'it_admin';

-- Tell Laravel this migration is done, so "php artisan migrate" will not run it again.
INSERT INTO migrations (migration, batch)
SELECT '2026_12_10_000001_merge_staff_into_encoder_and_add_budget_role', COALESCE(MAX(batch), 0) + 1 FROM migrations;
