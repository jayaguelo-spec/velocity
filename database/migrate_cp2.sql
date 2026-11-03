-- ---------------------------------------------------------------
-- migrate_cp2.sql — one-time migration for Checkpoint 2
--
-- Run ONCE, by hand:
--   C:\xampp\mysql\bin\mysql.exe -u root bikerental_db < database\migrate_cp2.sql
--
-- The existing `users` table already had: id, first_name, last_name, gender,
-- email, phone, password, failed_attempts, locked_until, created_at,
-- birthdate, height_cm, weight_kg. This migration adds what section 4 needs
-- and makes id_number the primary key of the table (section 4.4).
--
-- The admin account is NOT created here — see scripts/create_admin.php,
-- because 13.1 says it must never come from the registration form.
-- ---------------------------------------------------------------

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

-- 4. Answers to the three seeded security questions (section 5) ---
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
