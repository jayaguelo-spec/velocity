-- ---------------------------------------------------------------
-- bikerental_db.sql — the whole database in one file.
--
-- Manual import (phpMyAdmin → Import, or):
--   C:\xampp\mysql\bin\mysql.exe -u root < bikerental_db.sql
--
-- It is the three installer files joined in the order php/db.php
-- runs them, so a hand-built database and an auto-installed one
-- end up identical:
--   1. base tables + seed bikes        (database/schema.sql)
--   2. section 4 migration             (database/migrate_cp2.sql)
--   3. security tables                 (database/security_schema.sql)
--
-- The admin account is NOT part of this file: section 13.1 says it
-- must never come from a form or a dump. Create it after importing:
--   C:\xampp\php\php.exe scripts\create_admin.php
-- ---------------------------------------------------------------

-- ===============================================================
-- 1. Base tables and seed data
-- ===============================================================

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS `bikerental_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `bikerental_db`;

-- Table structure for table `users`
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `birthdate` date DEFAULT NULL,
  `height_cm` int(11) DEFAULT NULL,
  `weight_kg` decimal(5,2) DEFAULT NULL,
  `failed_attempts` int(11) DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `bikes`
CREATE TABLE IF NOT EXISTS `bikes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `category` enum('Mountain', 'Road', 'Electric', 'Hybrid') NOT NULL,
  `price_per_day` decimal(10,2) NOT NULL,
  `status` enum('Available', 'Rented', 'Maintenance') NOT NULL DEFAULT 'Available',
  `image_url` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `rentals`
CREATE TABLE IF NOT EXISTS `rentals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bike_id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_email` varchar(100) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `status` enum('Pending', 'Active', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `bike_id` (`bike_id`),
  CONSTRAINT `fk_rentals_bikes` FOREIGN KEY (`bike_id`) REFERENCES `bikes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert seed data for `bikes`
INSERT INTO `bikes` (`id`, `name`, `category`, `price_per_day`, `status`, `image_url`, `description`) VALUES
(1, 'Trail Blazer X1', 'Mountain', 25.00, 'Available', 'images/mountain_bike.jpg', 'Conquer rugged trails with full dual suspension, high-traction tires, and reliable hydraulic disc brakes.'),
(2, 'AeroSwift Pro', 'Road', 30.00, 'Available', 'images/road_bike.jpg', 'An ultra-lightweight carbon frame bike engineered for aerodynamic speed, efficiency, and long tarmac rides.'),
(3, 'VoltRide Cruiser', 'Electric', 40.00, 'Available', 'images/electric_bike.jpg', 'Cruise effortlessly around town with a powerful 500W pedal-assist motor, long battery range, and comfortable seat.'),
(4, 'CityFlow Hybrid', 'Hybrid', 20.00, 'Available', 'images/hybrid_bike.jpg', 'The perfect balance of road speed and mountain comfort. Ideal for daily city commutes and leisure weekend trails.');

-- ===============================================================
-- 2. Section 4 migration — the registration fields
-- ===============================================================

-- 1. Core fields, address block and the system fields -------------
ALTER TABLE `users`
  ADD COLUMN `id_number`         VARCHAR(9)   NULL AFTER `id`,
  ADD COLUMN `middle_name`       VARCHAR(50)  NULL AFTER `first_name`,
  ADD COLUMN `name_ext`          VARCHAR(10)  NULL AFTER `last_name`,
  ADD COLUMN `age`               TINYINT UNSIGNED NULL AFTER `birthdate`,
  ADD COLUMN `purok`             VARCHAR(50)  NULL,
  ADD COLUMN `barangay`          VARCHAR(50)  NULL,
  ADD COLUMN `municipality`      VARCHAR(50)  NULL,
  ADD COLUMN `province`          VARCHAR(50)  NULL,
  ADD COLUMN `country`           VARCHAR(50)  NULL DEFAULT 'Philippines',
  ADD COLUMN `zip_code`          CHAR(4)      NULL,
  ADD COLUMN `username`          VARCHAR(20)  NULL,
  ADD COLUMN `role`              ENUM('user','admin') NOT NULL DEFAULT 'user',
  ADD COLUMN `is_verified`       TINYINT(1)   NOT NULL DEFAULT 0,
  ADD COLUMN `lock_tier`         TINYINT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN `consent_at`        DATETIME     NULL,
  ADD COLUMN `license_no_enc`    TEXT         NULL,
  ADD COLUMN `emergency_contact` VARCHAR(11)  NULL,
  ADD COLUMN `skill_level`       VARCHAR(20)  NULL,
  ADD COLUMN `preferred_bike`    VARCHAR(20)  NULL,
  ADD COLUMN `medical_notes`     VARCHAR(100) NULL,
  ADD COLUMN `updated_at`        DATETIME     NULL;

-- 2. Give the accounts that already existed a usable identity -----
UPDATE `users`
   SET `id_number` = CONCAT('0000-', LPAD(`id`, 4, '0'))
 WHERE `id_number` IS NULL;

UPDATE `users`
   SET `username` = CONCAT('user', LPAD(`id`, 3, '0'))
 WHERE `username` IS NULL OR `username` = '';

-- Accounts created before this checkpoint are treated as already verified.
UPDATE `users` SET `is_verified` = 1 WHERE `id_number` LIKE '0000-%';

-- 3. id_number becomes the primary key (section 4.4) --------------
ALTER TABLE `users`
  MODIFY `id_number` VARCHAR(9) NOT NULL,
  DROP PRIMARY KEY,
  ADD PRIMARY KEY (`id_number`),
  ADD UNIQUE KEY `uniq_user_id` (`id`),
  ADD UNIQUE KEY `uniq_username` (`username`);

-- 4. Answers to the three questions the user chose (section 5) ----
--    Hashed like passwords: the system only ever compares them.
CREATE TABLE IF NOT EXISTS `security_answers` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_ref`    VARCHAR(9)   NOT NULL,
  `question_no` TINYINT UNSIGNED NOT NULL,
  `answer_hash` VARCHAR(255) NOT NULL,
  `created_at`  DATETIME     NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_answer_slot` (`user_ref`, `question_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===============================================================
-- 3. Security layer
-- ===============================================================

-- Section 13.4 — append-only activity log (protection 9 and 11).
-- The application only ever INSERTs here; no UPDATE, no DELETE.
CREATE TABLE IF NOT EXISTS `activity_log` (
  `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_type`     VARCHAR(40)  NOT NULL,
  `username_typed` VARCHAR(100) DEFAULT NULL,
  `user_ref`       VARCHAR(20)  DEFAULT NULL,
  `ip_address`     VARCHAR(45)  DEFAULT NULL,
  `user_agent`     VARCHAR(255) DEFAULT NULL,
  `details`        VARCHAR(255) DEFAULT NULL,
  `created_at`     DATETIME     NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_log_event`   (`event_type`),
  KEY `idx_log_created` (`created_at`),
  KEY `idx_log_ip`      (`ip_address`),
  KEY `idx_log_user`    (`username_typed`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Section 6 — one-time passwords. Stored hashed, never in plain text (S1).
CREATE TABLE IF NOT EXISTS `otp_codes` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_ref`   VARCHAR(20)  NOT NULL,
  `purpose`    ENUM('register','login','reset') NOT NULL,
  `code_hash`  VARCHAR(255) NOT NULL,
  `attempts`   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `resends`    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `expires_at` DATETIME     NOT NULL,
  `used`       TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at` DATETIME     NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_otp_user` (`user_ref`, `purpose`, `used`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Section 11 (protection 7) — the last three password hashes per account.
CREATE TABLE IF NOT EXISTS `password_history` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_ref`      VARCHAR(20)  NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at`    DATETIME     NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_hist_user` (`user_ref`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Section 14 — findings written by scripts/monitor.php.
-- The UNIQUE key is what stops the same pattern/target being flagged twice a day.
CREATE TABLE IF NOT EXISTS `security_flags` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pattern`    VARCHAR(40)  NOT NULL,
  `severity`   VARCHAR(10)  NOT NULL,
  `target`     VARCHAR(100) NOT NULL,
  `message`    VARCHAR(255) NOT NULL,
  `flag_date`  DATE         NOT NULL,
  `created_at` DATETIME     NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_flag_day` (`pattern`, `target`, `flag_date`),
  KEY `idx_flag_date` (`flag_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Protection 5 — an IP that passes the threshold is blocked for 10 minutes.
CREATE TABLE IF NOT EXISTS `ip_blocks` (
  `ip_address`    VARCHAR(45) NOT NULL,
  `failures`      INT UNSIGNED NOT NULL DEFAULT 0,
  `blocked_until` DATETIME    NOT NULL,
  `created_at`    DATETIME    NOT NULL,
  PRIMARY KEY (`ip_address`),
  KEY `idx_block_until` (`blocked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
