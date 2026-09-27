-- Migration script: add new columns to existing fundi_tz tables
-- MySQL-compatible, idempotent (safe to run multiple times)

USE fundi_tz;

-- Add is_active to technician_details (missing from original schema)
ALTER TABLE technician_details ADD COLUMN IF NOT EXISTS `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `status`;

-- Add preferred_date to service_requests
ALTER TABLE service_requests ADD COLUMN IF NOT EXISTS `preferred_date` DATE DEFAULT NULL AFTER `location`;

-- Update service_requests status ENUM
ALTER TABLE service_requests
  MODIFY COLUMN `status` ENUM('open','assigned','in_progress','completed','cancelled','pending','approved') DEFAULT 'pending';

-- Seed settings
INSERT IGNORE INTO `settings` (`key_name`, `value`) VALUES
  ('company_name', 'Fundi TZ Ltd'),
  ('site_name', 'FUNDI TZ'),
  ('site_desc', 'Reliable Home Repair Solutions'),
  ('contact_email', 'info@funditz.com'),
  ('contact_phone', '+255747666601'),
  ('address', 'Dar es Salaam, Tanzania');
