-- Delivery / Mobility module
CREATE TABLE IF NOT EXISTS `delivery_requests` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT NOT NULL,
  `driver_id` INT DEFAULT NULL,
  `type` ENUM('parcel','food','document','groceries','other') DEFAULT 'parcel',
  `pickup_address` VARCHAR(255) NOT NULL,
  `pickup_latitude` DECIMAL(10,7) DEFAULT NULL,
  `pickup_longitude` DECIMAL(10,7) DEFAULT NULL,
  `dropoff_address` VARCHAR(255) NOT NULL,
  `dropoff_latitude` DECIMAL(10,7) DEFAULT NULL,
  `dropoff_longitude` DECIMAL(10,7) DEFAULT NULL,
  `description` TEXT,
  `package_details` TEXT,
  `estimated_distance` DECIMAL(10,2) DEFAULT 0,
  `estimated_fare` DECIMAL(10,2) DEFAULT 0,
  `final_fare` DECIMAL(10,2) DEFAULT 0,
  `status` ENUM('pending','looking','accepted','picked_up','in_transit','delivered','cancelled') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`customer_id`) REFERENCES users(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`driver_id`) REFERENCES users(`id`) ON DELETE SET NULL,
  INDEX `delivery_customer_idx` (`customer_id`),
  INDEX `delivery_driver_idx` (`driver_id`),
  INDEX `delivery_status_idx` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Extend service_requests for tracking
ALTER TABLE `service_requests`
  ADD COLUMN `estimated_arrival` DATETIME DEFAULT NULL AFTER `priority`,
  ADD COLUMN `actual_arrival` DATETIME DEFAULT NULL AFTER `estimated_arrival`,
  ADD COLUMN `completed_at` DATETIME DEFAULT NULL AFTER `actual_arrival`;
