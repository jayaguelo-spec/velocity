-- ---------------------------------------------------------------
-- security_schema.sql — tables for the IT 107 security layer
--
-- Run automatically by php/db.php on every boot.
-- Every statement is IF NOT EXISTS, so it is safe to repeat.
-- All statements are executed on the already-connected database.
-- ---------------------------------------------------------------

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
