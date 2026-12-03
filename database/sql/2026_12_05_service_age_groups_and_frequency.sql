-- OSCA SeniorCare: several age groups per service, and how often a service can be availed.
-- Only needed when "php artisan migrate" cannot be run. Run ONCE in phpMyAdmin (SQL tab).
-- Same as database/migrations/2026_12_05_000001_add_age_groups_and_claim_frequency_to_services.php

ALTER TABLE osca_service_tiers ADD COLUMN age_to SMALLINT UNSIGNED NULL AFTER age_from;

UPDATE osca_service_tiers t
JOIN osca_services s ON s.id = t.service_id
SET t.age_to = s.until_age
WHERE s.age_rule = 'range' AND s.until_age IS NOT NULL AND t.age_to IS NULL;

-- once | monthly | quarterly | yearly | unlimited
ALTER TABLE osca_services ADD COLUMN claim_frequency VARCHAR(12) NOT NULL DEFAULT 'unlimited' AFTER service_type;

-- Tell Laravel this migration is done, so "php artisan migrate" will not run it again.
INSERT INTO migrations (migration, batch)
SELECT '2026_12_05_000001_add_age_groups_and_claim_frequency_to_services', COALESCE(MAX(batch), 0) + 1 FROM migrations;
