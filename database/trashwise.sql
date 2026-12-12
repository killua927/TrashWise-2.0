-- =====================================================================
-- TrashWise – Barangay Waste Management System
-- Database Schema (Third Normal Form)
-- Barangay Cadulawan, Minglanilla, Cebu
-- =====================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+08:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `trashwise`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `trashwise`;

-- ---------------------------------------------------------------------
-- ROLES
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `role_id`   TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_key`  VARCHAR(32) NOT NULL,
  `role_name` VARCHAR(64) NOT NULL,
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `uq_roles_key` (`role_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `roles` (`role_key`,`role_name`) VALUES
  ('resident','Resident'),
  ('purok_officer','Purok Officer'),
  ('barangay_secretary','Barangay Secretary'),
  ('staff','Staff'),
  ('admin','Administrator');

-- ---------------------------------------------------------------------
-- PUROKS
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `puroks`;
CREATE TABLE `puroks` (
  `purok_id`  TINYINT UNSIGNED NOT NULL,
  `name`      VARCHAR(64) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`purok_id`),
  UNIQUE KEY `uq_puroks_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `puroks` (`purok_id`,`name`) VALUES
  (1,'Purok 1'),(2,'Purok 2'),(3,'Purok 3'),(4,'Purok 4'),
  (5,'Purok 5'),(6,'Purok 6'),(7,'Purok 7'),(8,'Purok 8'),
  (9,'Purok 9'),(10,'Purok 10'),(11,'Purok 11'),(12,'Purok 12'),
  (13,'Purok 13'),(14,'Purok 14'),(15,'Purok 15'),(16,'Purok 16'),
  (17,'Purok 17'),(18,'Purok 18');

-- ---------------------------------------------------------------------
-- USERS (Added `username` column)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `user_id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id`        TINYINT UNSIGNED NOT NULL,
  `purok_id`       TINYINT UNSIGNED DEFAULT NULL,
  `first_name`     VARCHAR(64) NOT NULL,
  `middle_name`    VARCHAR(64) DEFAULT NULL,
  `last_name`      VARCHAR(64) NOT NULL,
  `username`       VARCHAR(64) NOT NULL, 
  `email`          VARCHAR(128) NOT NULL,
  `phone`          VARCHAR(20) DEFAULT NULL,
  `address`        VARCHAR(255) DEFAULT NULL,
  `password_hash`  VARCHAR(255) NOT NULL,
  `profile_photo`  VARCHAR(255) DEFAULT NULL,
  `is_active`      TINYINT(1) NOT NULL DEFAULT 1,
  `email_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `last_login_at`  DATETIME DEFAULT NULL,
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_username` (`username`),
  KEY `idx_users_role` (`role_id`),
  KEY `idx_users_purok` (`purok_id`),
  CONSTRAINT `fk_users_role`  FOREIGN KEY (`role_id`)  REFERENCES `roles`(`role_id`),
  CONSTRAINT `fk_users_purok` FOREIGN KEY (`purok_id`) REFERENCES `puroks`(`purok_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- WASTE CATEGORIES
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `waste_categories`;
CREATE TABLE `waste_categories` (
  `category_id`  SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`         VARCHAR(96) NOT NULL,
  `description`  TEXT DEFAULT NULL,
  `applies_to`   ENUM('report','request','both') NOT NULL DEFAULT 'report',
  `is_active`    TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order`   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `waste_categories` (`name`,`description`,`applies_to`,`sort_order`) VALUES
  ('Illegal Dumping','Garbage dumped in prohibited areas.','report',1),
  ('Overflowing Bin','Public bin is overflowing.','report',2),
  ('Scattered Litter','Loose litter in public areas.','report',3),
  ('Missed Collection','Scheduled collection was missed.','report',4),
  ('Bulky Waste','Large items (furniture, appliances).','both',5),
  ('Other Concern','Any other waste concern.','report',99),
  ('Special Pickup','Request for special pickup.','request',1),
  ('Dead Animal','Removal of dead animals.','request',2),
  ('Hazardous Waste','Requires special handling.','request',3);

-- ---------------------------------------------------------------------
-- WASTE REPORTS
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `waste_reports`;
CREATE TABLE `waste_reports` (
  `report_id`     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference_no`  VARCHAR(24) NOT NULL,
  `reporter_id`   INT UNSIGNED NOT NULL,
  `category_id`   SMALLINT UNSIGNED NOT NULL,
  `purok_id`      TINYINT UNSIGNED NOT NULL,
  `street`        VARCHAR(128) DEFAULT NULL,
  `landmark`      VARCHAR(128) DEFAULT NULL,
  `description`   TEXT NOT NULL,
  `status`        VARCHAR(32) NOT NULL DEFAULT 'submitted',
  `priority`      ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
  `assigned_to`   INT UNSIGNED DEFAULT NULL,
  `assigned_at`   DATETIME DEFAULT NULL,
  `verified_by`   INT UNSIGNED DEFAULT NULL,
  `verified_at`   DATETIME DEFAULT NULL,
  `completed_at`  DATETIME DEFAULT NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`report_id`),
  UNIQUE KEY `uq_report_ref` (`reference_no`),
  KEY `idx_report_reporter` (`reporter_id`),
  KEY `idx_report_status` (`status`),
  KEY `idx_report_purok` (`purok_id`),
  KEY `idx_report_assigned` (`assigned_to`),
  CONSTRAINT `fk_report_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `users`(`user_id`),
  CONSTRAINT `fk_report_category` FOREIGN KEY (`category_id`) REFERENCES `waste_categories`(`category_id`),
  CONSTRAINT `fk_report_purok`    FOREIGN KEY (`purok_id`)    REFERENCES `puroks`(`purok_id`),
  CONSTRAINT `fk_report_assigned` FOREIGN KEY (`assigned_to`) REFERENCES `users`(`user_id`),
  CONSTRAINT `fk_report_verified` FOREIGN KEY (`verified_by`) REFERENCES `users`(`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- REPORT ATTACHMENTS
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `report_attachments`;
CREATE TABLE `report_attachments` (
  `attachment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `report_id`     INT UNSIGNED NOT NULL,
  `file_path`     VARCHAR(255) NOT NULL,
  `file_type`     VARCHAR(64) NOT NULL,
  `file_size`     INT UNSIGNED NOT NULL,
  `uploaded_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`attachment_id`),
  KEY `idx_attach_report` (`report_id`),
  CONSTRAINT `fk_attach_report` FOREIGN KEY (`report_id`) REFERENCES `waste_reports`(`report_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- COLLECTION REQUESTS
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `collection_requests`;
CREATE TABLE `collection_requests` (
  `request_id`     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference_no`   VARCHAR(24) NOT NULL,
  `requester_id`   INT UNSIGNED NOT NULL,
  `category_id`    SMALLINT UNSIGNED NOT NULL,
  `purok_id`       TINYINT UNSIGNED NOT NULL,
  `street`         VARCHAR(128) DEFAULT NULL,
  `landmark`       VARCHAR(128) DEFAULT NULL,
  `description`    TEXT NOT NULL,
  `quantity`       VARCHAR(64) DEFAULT NULL,
  `access_notes`   VARCHAR(255) DEFAULT NULL,
  `preferred_date` DATE DEFAULT NULL,
  `status`         VARCHAR(32) NOT NULL DEFAULT 'submitted',
  `assigned_to`    INT UNSIGNED DEFAULT NULL,
  `assigned_at`    DATETIME DEFAULT NULL,
  `rejection_reason` TEXT DEFAULT NULL,
  `completed_at`   DATETIME DEFAULT NULL,
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`request_id`),
  UNIQUE KEY `uq_request_ref` (`reference_no`),
  KEY `idx_request_requester` (`requester_id`),
  KEY `idx_request_status` (`status`),
  KEY `idx_request_purok` (`purok_id`),
  KEY `idx_request_assigned` (`assigned_to`),
  CONSTRAINT `fk_request_requester` FOREIGN KEY (`requester_id`) REFERENCES `users`(`user_id`),
  CONSTRAINT `fk_request_category`  FOREIGN KEY (`category_id`)  REFERENCES `waste_categories`(`category_id`),
  CONSTRAINT `fk_request_purok`     FOREIGN KEY (`purok_id`)     REFERENCES `puroks`(`purok_id`),
  CONSTRAINT `fk_request_assigned`  FOREIGN KEY (`assigned_to`)  REFERENCES `users`(`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- REQUEST ATTACHMENTS
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `request_attachments`;
CREATE TABLE `request_attachments` (
  `attachment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `request_id`    INT UNSIGNED NOT NULL,
  `file_path`     VARCHAR(255) NOT NULL,
  `file_type`     VARCHAR(64) NOT NULL,
  `file_size`     INT UNSIGNED NOT NULL,
  `uploaded_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`attachment_id`),
  KEY `idx_rattach_request` (`request_id`),
  CONSTRAINT `fk_rattach_request` FOREIGN KEY (`request_id`) REFERENCES `collection_requests`(`request_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- STATUS HISTORY
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `status_history`;
CREATE TABLE `status_history` (
  `history_id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `entity_type`   ENUM('report','request') NOT NULL,
  `entity_id`     INT UNSIGNED NOT NULL,
  `old_status`    VARCHAR(32) DEFAULT NULL,
  `new_status`    VARCHAR(32) NOT NULL,
  `changed_by`    INT UNSIGNED NOT NULL,
  `reason`        TEXT DEFAULT NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`history_id`),
  KEY `idx_sh_entity` (`entity_type`,`entity_id`),
  KEY `idx_sh_actor`  (`changed_by`),
  CONSTRAINT `fk_sh_actor` FOREIGN KEY (`changed_by`) REFERENCES `users`(`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- ANNOUNCEMENTS
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `announcements`;
CREATE TABLE `announcements` (
  `announcement_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`           VARCHAR(160) NOT NULL,
  `content`         TEXT NOT NULL,
  `image_path`      VARCHAR(255) DEFAULT NULL,
  `author_id`       INT UNSIGNED NOT NULL,
  `publish_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at`      DATETIME DEFAULT NULL,
  `is_published`    TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`announcement_id`),
  KEY `idx_ann_author` (`author_id`),
  KEY `idx_ann_publish` (`is_published`,`publish_at`),
  CONSTRAINT `fk_ann_author` FOREIGN KEY (`author_id`) REFERENCES `users`(`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- NOTIFICATIONS
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `notification_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`         INT UNSIGNED NOT NULL,
  `title`           VARCHAR(160) NOT NULL,
  `message`         TEXT NOT NULL,
  `type`            VARCHAR(32) NOT NULL DEFAULT 'system',
  `link_url`        VARCHAR(255) DEFAULT NULL,
  `is_read`         TINYINT(1) NOT NULL DEFAULT 0,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`notification_id`),
  KEY `idx_notif_user` (`user_id`,`is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- AUDIT LOGS
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `log_id`     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED DEFAULT NULL,
  `action`     VARCHAR(32) NOT NULL,
  `entity_type` VARCHAR(32) DEFAULT NULL,
  `entity_id`  INT UNSIGNED DEFAULT NULL,
  `description` VARCHAR(500) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `idx_audit_user` (`user_id`),
  KEY `idx_audit_action` (`action`),
  KEY `idx_audit_time` (`created_at`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- COLLECTION SCHEDULES
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `schedules`;
CREATE TABLE `schedules` (
  `schedule_id`  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `purok_id`     TINYINT UNSIGNED NOT NULL,
  `day_of_week`  TINYINT UNSIGNED NOT NULL COMMENT '0=Sun..6=Sat',
  `time_slot`    VARCHAR(32) NOT NULL,
  `waste_type`   VARCHAR(64) NOT NULL,
  `notes`        VARCHAR(255) DEFAULT NULL,
  `is_active`    TINYINT(1) NOT NULL DEFAULT 1,
  `created_by`   INT UNSIGNED NOT NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`schedule_id`),
  KEY `idx_sched_purok` (`purok_id`),
  KEY `idx_sched_created_by` (`created_by`),
  CONSTRAINT `fk_sched_purok` FOREIGN KEY (`purok_id`) REFERENCES `puroks`(`purok_id`),
  CONSTRAINT `fk_sched_created_by` FOREIGN KEY (`created_by`) REFERENCES `users`(`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- SYSTEM SETTINGS
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE `system_settings` (
  `setting_key`   VARCHAR(64) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `description`   VARCHAR(255) DEFAULT NULL,
  `updated_by`    INT UNSIGNED DEFAULT NULL,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`),
  CONSTRAINT `fk_settings_updater` FOREIGN KEY (`updated_by`) REFERENCES `users`(`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `system_settings` (`setting_key`,`setting_value`,`description`) VALUES
  ('max_open_reports_per_resident','5','Maximum active reports per resident'),
  ('allow_resident_registration','1','Allow public registration'),
  ('maintenance_mode','0','Enable maintenance mode');

-- ---------------------------------------------------------------------
-- SEED USERS (Customized Data)
-- Note: Passwords here are plain-text placeholders. 
-- You MUST run the provided PHP script to hash them properly.
-- ---------------------------------------------------------------------

-- 1. Admin: Jaylord Laslas
INSERT INTO `users` 
(`role_id`, `purok_id`, `first_name`, `last_name`, `username`, `email`, `password_hash`, `address`, `is_active`, `email_verified`)
VALUES 
((SELECT role_id FROM roles WHERE role_key='admin'), NULL, 'Jaylord', 'Laslas', 'jaylord', 'jaylord@gmail.com', 'jaylord123', 'Cadulawan', 1, 1);

-- 2. Staff: David Unabia
INSERT INTO `users` 
(`role_id`, `purok_id`, `first_name`, `last_name`, `username`, `email`, `password_hash`, `address`, `is_active`, `email_verified`)
VALUES 
((SELECT role_id FROM roles WHERE role_key='staff'), NULL, 'David', 'Unabia', 'unabia', 'unabia@gmail.com', 'unabia123', 'Cadulawan', 1, 1);

-- 3. Barangay Secretary: Algaba
INSERT INTO `users` 
(`role_id`, `purok_id`, `first_name`, `last_name`, `username`, `email`, `password_hash`, `address`, `is_active`, `email_verified`)
VALUES 
((SELECT role_id FROM roles WHERE role_key='barangay_secretary'), NULL, 'Algaba', 'Algabas', 'algaba', 'algaba@gmail.com', 'algaba123', 'Cadulawan', 1, 1);

-- 4. Purok Officer: Jelian
INSERT INTO `users` 
(`role_id`, `purok_id`, `first_name`, `last_name`, `username`, `email`, `password_hash`, `address`, `is_active`, `email_verified`)
VALUES 
((SELECT role_id FROM roles WHERE role_key='purok_officer'), 1, 'Jelian', 'Jelians', 'jelian', 'jelian@gmail.com', 'jelian123', 'cadulawan purok 1 aning', 1, 1);

-- 5. Resident: Cabillo
INSERT INTO `users` 
(`role_id`, `purok_id`, `first_name`, `last_name`, `username`, `email`, `password_hash`, `address`, `is_active`, `email_verified`)
VALUES 
((SELECT role_id FROM roles WHERE role_key='resident'), 1, 'Cabillo', 'Cabillos', 'cabillo', 'cabillo@gmail.com', 'cabillo123', 'cadulawan purok 1 aning', 1, 1);

-- Sample announcement
INSERT INTO `announcements` (`title`,`content`,`author_id`,`publish_at`)
SELECT 'Welcome to TrashWise',
       'TrashWise is now live for Barangay Cadulawan. Please report waste concerns responsibly.',
       user_id, NOW()
FROM `users` WHERE username='jaylord';