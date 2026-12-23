-- ============================================================================
-- Astha Grocery - Step 2 Core Features Migration
-- Adds contact_messages (admin inbox) and login_attempts (DB rate limiting).
-- Safe to run multiple times (CREATE TABLE IF NOT EXISTS).
-- ============================================================================

USE `astha_grocery`;

CREATE TABLE IF NOT EXISTS `contact_messages` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(120) NOT NULL,
    `email`      VARCHAR(160) NOT NULL,
    `message`    TEXT         NOT NULL,
    `status`     ENUM('new', 'read', 'resolved') NOT NULL DEFAULT 'new',
    `ip_address` VARCHAR(45)  DEFAULT NULL,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_contact_status_created` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `login_attempts` (
    `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ip_address`   VARCHAR(45)  NOT NULL,
    `email`        VARCHAR(160) NOT NULL DEFAULT '',
    `attempts`     INT UNSIGNED NOT NULL DEFAULT 0,
    `locked_until` DATETIME     DEFAULT NULL,
    `updated_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_login_ip_email` (`ip_address`, `email`),
    KEY `idx_login_locked` (`locked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
