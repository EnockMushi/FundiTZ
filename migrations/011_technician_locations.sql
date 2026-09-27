-- Technician live location tracking
CREATE TABLE IF NOT EXISTS `technician_locations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `technician_id` INT NOT NULL,
  `latitude` DECIMAL(10,7) NOT NULL,
  `longitude` DECIMAL(10,7) NOT NULL,
  `heading` DECIMAL(5,2) DEFAULT 0,
  `speed` DECIMAL(5,2) DEFAULT 0,
  `accuracy` DECIMAL(5,2) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 0,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`technician_id`) REFERENCES users(`id`) ON DELETE CASCADE,
  INDEX `location_tech_idx` (`technician_id`),
  INDEX `location_active_idx` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add lat/lng columns to service_requests for dispatch
ALTER TABLE `service_requests`
  ADD COLUMN `latitude` DECIMAL(10,7) DEFAULT NULL AFTER `location`,
  ADD COLUMN `longitude` DECIMAL(10,7) DEFAULT NULL AFTER `latitude`,
  ADD COLUMN `preferred_time` VARCHAR(20) DEFAULT NULL AFTER `preferred_date`,
  ADD COLUMN `contact_phone` VARCHAR(30) DEFAULT NULL AFTER `preferred_time`,
  ADD COLUMN `contact_address` VARCHAR(255) DEFAULT NULL AFTER `contact_phone`,
  ADD COLUMN `priority` ENUM('low','medium','high','urgent') DEFAULT 'medium' AFTER `contact_address`;

-- Add lat/lng to technician_details for dispatch
ALTER TABLE `technician_details`
  ADD COLUMN `latitude` DECIMAL(10,7) DEFAULT NULL AFTER `location`,
  ADD COLUMN `longitude` DECIMAL(10,7) DEFAULT NULL AFTER `latitude`,
  ADD COLUMN `is_available` TINYINT(1) DEFAULT 0 AFTER `is_active`,
  ADD COLUMN `service_radius` INT DEFAULT 20 AFTER `is_available`;
