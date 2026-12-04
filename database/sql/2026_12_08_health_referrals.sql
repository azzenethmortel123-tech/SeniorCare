-- OSCA SeniorCare: health referral monitoring (referral letter, status updates, check-up summary, prescription).
-- Only needed when "php artisan migrate" cannot be run. Run ONCE in phpMyAdmin (SQL tab).
-- Same as database/migrations/2026_12_08_000001_create_health_referrals_tables.php

CREATE TABLE IF NOT EXISTS health_referrals (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    senior_id BIGINT UNSIGNED NOT NULL,
    barangay_id BIGINT UNSIGNED NULL,
    reference_no VARCHAR(30) NULL,
    level VARCHAR(20) NULL,
    reason TEXT NULL,
    referred_to VARCHAR(150) NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'referred',
    issued_by_id BIGINT UNSIGNED NULL,
    issued_by_name VARCHAR(150) NULL,
    issued_at TIMESTAMP NULL,
    closed_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    INDEX health_referrals_senior_id_index (senior_id),
    INDEX health_referrals_barangay_id_index (barangay_id),
    INDEX health_referrals_status_index (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS health_referral_updates (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    health_referral_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(30) NULL,
    remarks TEXT NULL,
    checkup_date DATE NULL,
    author_type VARCHAR(30) NOT NULL,
    author_id BIGINT UNSIGNED NULL,
    author_name VARCHAR(150) NULL,
    created_at TIMESTAMP NULL,
    INDEX health_referral_updates_health_referral_id_index (health_referral_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS health_referral_files (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    health_referral_id BIGINT UNSIGNED NOT NULL,
    health_referral_update_id BIGINT UNSIGNED NULL,
    kind VARCHAR(30) NOT NULL,
    path VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NULL,
    mime VARCHAR(100) NULL,
    size INT UNSIGNED NULL,
    created_at TIMESTAMP NULL,
    INDEX health_referral_files_health_referral_id_index (health_referral_id),
    INDEX health_referral_files_health_referral_update_id_index (health_referral_update_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tell Laravel this migration is done, so "php artisan migrate" will not run it again.
INSERT INTO migrations (migration, batch)
SELECT '2026_12_08_000001_create_health_referrals_tables', COALESCE(MAX(batch), 0) + 1 FROM migrations;
