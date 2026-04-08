-- ============================================================
--  SPLITWISE CLONE — DATABASE SCHEMA
--  Run this entire file in phpMyAdmin → SQL tab
-- ============================================================

CREATE DATABASE IF NOT EXISTS `splitwise_db`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `splitwise_db`;

-- ── 1. Groups ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `groups` (
  `id`         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(255)    NOT NULL,
  `created_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB;

-- ── 2. People (members of a group) ──────────────────────────
CREATE TABLE IF NOT EXISTS `people` (
  `id`       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `group_id` INT UNSIGNED  NOT NULL,
  `name`     VARCHAR(255)  NOT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── 3. Expenses ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `expenses` (
  `id`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `group_id`    INT UNSIGNED    NOT NULL,
  `description` VARCHAR(255)    NOT NULL,
  `amount`      DECIMAL(12,2)   NOT NULL,
  `payer_id`    INT UNSIGNED    NOT NULL,
  `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`)  ON DELETE CASCADE,
  FOREIGN KEY (`payer_id`) REFERENCES `people`(`id`)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── 4. Expense splits (who shares each expense) ─────────────
CREATE TABLE IF NOT EXISTS `expense_splits` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `expense_id` INT UNSIGNED NOT NULL,
  `person_id`  INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_split` (`expense_id`, `person_id`),
  FOREIGN KEY (`expense_id`) REFERENCES `expenses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`person_id`)  REFERENCES `people`(`id`)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Sample data (optional — delete if not needed) ───────────
INSERT INTO `groups` (`name`) VALUES ('Sample Trip');
INSERT INTO `people` (`group_id`, `name`) VALUES (1, 'Me'), (1, 'Alice'), (1, 'Bob');
