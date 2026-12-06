-- Link Shorter — self-contained, re-runnable setup dump.
-- Fresh install: mysql -u root < amirbaha_urlshort_db.sql
-- Existing install: run migrations/20261206_admin_complaints_password.sql instead.
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `amirbaha_urlshort_db`;
USE `amirbaha_urlshort_db`;

-- Links
CREATE TABLE IF NOT EXISTS `amirbaha_urlshort_tb` (
  `url_id` varchar(8) NOT NULL,
  `url_text` text NOT NULL,
  `show_ads` tinyint(1) NOT NULL DEFAULT 0,
  `click_number` int(11) NOT NULL DEFAULT 0,
  `password_hash` varchar(255) NULL DEFAULT NULL,
  PRIMARY KEY (`url_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Existing installs created before v2: add the column if missing (MariaDB only).
ALTER TABLE `amirbaha_urlshort_tb`
  ADD COLUMN IF NOT EXISTS `password_hash` varchar(255) NULL DEFAULT NULL;
ALTER TABLE `amirbaha_urlshort_tb`
  ADD CONSTRAINT IF NOT EXISTS `chk_links_hash`
  CHECK (`password_hash` IS NULL OR char_length(`password_hash`) >= 20);

INSERT IGNORE INTO `amirbaha_urlshort_tb` (`url_id`, `url_text`, `show_ads`, `click_number`) VALUES
('amirbaha', 'https://google.com', 0, 0),
('newbaby2', 'https://stackoverflow.com/questions/5411538/how-to-redirect-one-html-page-to-another-on-load', 0, 0),
('qq123412', 'http://google.com', 0, 0),
('qq123413', 'http://google.com', 0, 0);

-- Admin (single row enforced by PK=1 + CHECK). Default login: admin / !p7YvPkhVkhCGgqt
CREATE TABLE IF NOT EXISTS `amirbaha_admin_tb` (
  `admin_id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `username` varchar(64) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `failed_attempts` tinyint unsigned NOT NULL DEFAULT 0,
  `locked_until` datetime NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `uq_admin_username` (`username`),
  CONSTRAINT `chk_admin_single` CHECK (`admin_id` = 1),
  CONSTRAINT `chk_admin_hash_not_empty` CHECK (char_length(`password_hash`) >= 20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `amirbaha_admin_tb`
  ADD COLUMN IF NOT EXISTS `failed_attempts` tinyint unsigned NOT NULL DEFAULT 0;
ALTER TABLE `amirbaha_admin_tb`
  ADD COLUMN IF NOT EXISTS `locked_until` datetime NULL DEFAULT NULL;

INSERT IGNORE INTO `amirbaha_admin_tb` (`admin_id`, `username`, `password_hash`) VALUES
(1, 'admin', '$2y$12$fdd0eN3g0h1aj7zBJe2Hau9efaHOe0DK9TKVojmfCL8CIqy/jElY6');

-- Complaints
CREATE TABLE IF NOT EXISTS `amirbaha_complaint_tb` (
  `complaint_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `url_id` varchar(8) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NULL DEFAULT NULL,
  `url_text` varchar(2048) NOT NULL,
  `phone` varchar(32) NULL DEFAULT NULL,
  `email` varchar(254) NULL DEFAULT NULL,
  `message` text NOT NULL,
  `tracking_code` varchar(16) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `status` enum('new','reviewing','resolved','rejected') NOT NULL DEFAULT 'new',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`complaint_id`),
  UNIQUE KEY `uq_complaint_tracking_code` (`tracking_code`),
  KEY `idx_complaint_url_id` (`url_id`),
  KEY `idx_complaint_status_created` (`status`,`created_at`),
  KEY `idx_complaint_created_at` (`created_at`),
  KEY `idx_complaint_email` (`email`),
  CONSTRAINT `fk_complaint_url` FOREIGN KEY (`url_id`)
    REFERENCES `amirbaha_urlshort_tb` (`url_id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
