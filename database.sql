-- Database: buku_tamu_pusdatin
CREATE DATABASE IF NOT EXISTS `buku_tamu_pusdatin`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `buku_tamu_pusdatin`;

CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `name` VARCHAR(120) NOT NULL DEFAULT 'Administrator',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `units` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(180) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `visits` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `visit_number` VARCHAR(40) NOT NULL UNIQUE,
  `guest_name` VARCHAR(150) NOT NULL,
  `guest_phone` VARCHAR(40) NOT NULL,
  `guest_email` VARCHAR(120) DEFAULT '',
  `guest_institution` VARCHAR(180) NOT NULL,
  `guest_position` VARCHAR(120) DEFAULT '',
  `target_unit` VARCHAR(180) NOT NULL,
  `target_person` VARCHAR(150) DEFAULT '',
  `visit_type` VARCHAR(80) NOT NULL,
  `visit_type_other` VARCHAR(150) DEFAULT '',
  `visit_purpose` TEXT NOT NULL,
  `guest_photo` VARCHAR(255) DEFAULT '',
  `status` VARCHAR(40) NOT NULL DEFAULT 'Sedang Berkunjung',
  `check_in_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `check_out_time` DATETIME NULL DEFAULT NULL,
  `duration` INT NOT NULL DEFAULT 0,
  `auto_checked_out` TINYINT(1) NOT NULL DEFAULT 0,
  `check_out_note` VARCHAR(255) DEFAULT '',
  `rating` TINYINT UNSIGNED NULL DEFAULT NULL,
  `feedback` TEXT NULL,
  INDEX `idx_visit_number` (`visit_number`),
  INDEX `idx_status` (`status`),
  INDEX `idx_check_in` (`check_in_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `action` VARCHAR(80) NOT NULL,
  `details` TEXT NOT NULL,
  `user_name` VARCHAR(120) NOT NULL DEFAULT 'Admin Petugas',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default Admin (admin@pusdatin.go.id / admin123)
INSERT INTO `admins` (`email`, `password_hash`, `name`)
SELECT 'admin@pusdatin.go.id', '$2y$10$F3YqWqv76X22nGDJ8LwfQuDU9Z4ZaTH/RgZu5XmfYsND2T6jH6wvO', 'Admin Petugas'
WHERE NOT EXISTS (SELECT 1 FROM `admins` WHERE `email` = 'admin@pusdatin.go.id');

-- 4 Bidang Resmi Pusdatin Kemenhub
INSERT INTO `units` (`name`, `is_active`)
SELECT * FROM (
  SELECT 'Bagian Tata Usaha' AS name, 1 AS is_active
  UNION ALL SELECT 'Bidang Perencanaan Strategi dan Pengelolaan Data', 1
  UNION ALL SELECT 'Bidang Layanan dan Sistem Informasi', 1
  UNION ALL SELECT 'Bidang Infrastruktur Teknologi dan Keamanan Informasi', 1
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `units` LIMIT 1);
