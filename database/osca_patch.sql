-- ============================================================
-- OSCA SYSTEM — DATABASE PATCH
-- Run this AFTER importing your existing osca.sql
-- (phpMyAdmin: select the `osca` database → SQL tab → paste → Go)
-- ============================================================

-- 1) Allow all existing and new system roles on the admins table.
ALTER TABLE `admins`
  MODIFY `role` ENUM(
    'head_admin',
    'barangay_admin',
    'encoder',
    'staff',
    'system_admin',
    'mswdo_president',
    'federation_president'
  ) NOT NULL;

-- Sample Staff login account.
-- NOTE: this reuses the exact same password hash already used by
-- 'osca_head' and 'encoder_main' in your dump, so the Staff demo
-- account logs in with whatever password those two already use.
-- Change it any time via: php artisan tinker -> Hash::make('newpassword')
INSERT INTO `admins` (`username`, `password`, `role`, `created_at`) VALUES
('staff_main', '$2y$10$6SPQFNF1dYDhr/jYlHCwNuEkJ4PzT5gmovZq0EEg2tGAHz1njk7hi', 'staff', NOW());

-- 2) Store snapshots of senior lists submitted by Encoder to the MSWDO President.
CREATE TABLE IF NOT EXISTS `senior_list_reports` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submitted_by` INT UNSIGNED DEFAULT NULL,
  `submitted_by_name` VARCHAR(150) NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `senior_count` INT UNSIGNED NOT NULL,
  `filters` JSON DEFAULT NULL,
  `senior_snapshot` JSON NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `senior_list_reports_created_at_index` (`created_at`),
  KEY `senior_list_reports_submitted_by_index` (`submitted_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Seniors need a place to store the uploaded document path
--    (used by Encoder > Upload Required Documents)
ALTER TABLE `seniors`
  ADD COLUMN `document_path` VARCHAR(255) NULL AFTER `phone`;

-- 4) Event participants / attendance
--    Powers Head Admin "View Participants" AND Staff "Attendance Management"
CREATE TABLE IF NOT EXISTS `event_participants` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_id` BIGINT UNSIGNED NOT NULL,
  `senior_id` BIGINT UNSIGNED NOT NULL,
  `status` ENUM('Registered','Present','Absent') NOT NULL DEFAULT 'Registered',
  `marked_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_senior_unique` (`event_id`,`senior_id`),
  KEY `event_participants_event_id_index` (`event_id`),
  KEY `event_participants_senior_id_index` (`senior_id`),
  CONSTRAINT `event_participants_event_fk` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `event_participants_senior_fk` FOREIGN KEY (`senior_id`) REFERENCES `seniors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) Event <-> Barangay assignment
--    Powers Head Admin "Assign Barangays" on Event Management
CREATE TABLE IF NOT EXISTS `event_barangays` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_id` BIGINT UNSIGNED NOT NULL,
  `barangay_id` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_barangay_unique` (`event_id`,`barangay_id`),
  CONSTRAINT `event_barangays_event_fk` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `event_barangays_barangay_fk` FOREIGN KEY (`barangay_id`) REFERENCES `barangays` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6) Barangay interview/validation and sequential numeric OSCA ID handoffs.
ALTER TABLE `notifications`
  ADD COLUMN `recipient_barangay_id` BIGINT UNSIGNED NULL,
  ADD KEY `notifications_recipient_barangay_id_index` (`recipient_barangay_id`);

CREATE TABLE IF NOT EXISTS `senior_id_handoffs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `senior_id` BIGINT UNSIGNED NULL,
  `federation_notified_at` TIMESTAMP NULL DEFAULT NULL,
  `barangay_notified_at` TIMESTAMP NULL DEFAULT NULL,
  `senior_notified_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `senior_id_handoffs_senior_id_unique` (`senior_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Advance the sequence beyond numeric-only OSCA IDs already in use.
INSERT INTO `senior_id_handoffs` (`id`, `senior_id`, `created_at`, `updated_at`)
SELECT MAX(CAST(`osca_id_no` AS UNSIGNED)), NULL, NOW(), NOW()
FROM `seniors`
WHERE `osca_id_no` REGEXP '^[0-9]+$'
HAVING MAX(CAST(`osca_id_no` AS UNSIGNED)) > 0;

DELETE FROM `senior_id_handoffs` WHERE `senior_id` IS NULL;
