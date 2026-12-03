-- OSCA SeniorCare: printable forms uploaded by the System Admin (Forms Library).
-- Only needed when "php artisan migrate" cannot be run. Run ONCE in phpMyAdmin (SQL tab).
-- Same as database/migrations/2026_12_06_000001_create_printable_forms_table.php

CREATE TABLE IF NOT EXISTS printable_forms (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    category VARCHAR(20) NOT NULL DEFAULT 'other',
    description TEXT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_name VARCHAR(150) NOT NULL,
    file_size INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    uploaded_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    KEY printable_forms_category_is_active_index (category, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tell Laravel this migration is done, so "php artisan migrate" will not run it again.
INSERT INTO migrations (migration, batch)
SELECT '2026_12_06_000001_create_printable_forms_table', COALESCE(MAX(batch), 0) + 1 FROM migrations;
