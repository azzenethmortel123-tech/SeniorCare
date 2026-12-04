-- OSCA SeniorCare: PhilHealth membership of each senior (has PhilHealth or not, PhilHealth number).
-- Only needed when "php artisan migrate" cannot be run. Run ONCE in phpMyAdmin (SQL tab).
-- Same as database/migrations/2026_12_09_000001_add_philhealth_to_seniors.php

ALTER TABLE seniors
    ADD COLUMN has_philhealth VARCHAR(3) NULL,
    ADD COLUMN philhealth_no VARCHAR(20) NULL,
    ADD COLUMN philhealth_updated_by VARCHAR(150) NULL,
    ADD COLUMN philhealth_updated_at TIMESTAMP NULL;

-- Tell Laravel this migration is done, so "php artisan migrate" will not run it again.
INSERT INTO migrations (migration, batch)
SELECT '2026_12_09_000001_add_philhealth_to_seniors', COALESCE(MAX(batch), 0) + 1 FROM migrations;
