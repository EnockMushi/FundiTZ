-- Payments table for M-Pesa transaction history
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `service_request_id` INT DEFAULT NULL,
  `delivery_request_id` INT DEFAULT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `reference` VARCHAR(100) UNIQUE,
  `mpesa_receipt` VARCHAR(100) DEFAULT NULL,
  `mpesa_merchant_request_id` VARCHAR(100) DEFAULT NULL,
  `mpesa_checkout_request_id` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('pending','completed','failed','cancelled','refunded') DEFAULT 'pending',
  `description` VARCHAR(255) DEFAULT '',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES users(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`service_request_id`) REFERENCES service_requests(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Reviews API index
ALTER TABLE `reviews` ADD INDEX `reviews_technician_idx` (`technician_id`);
ALTER TABLE `reviews` ADD INDEX `reviews_customer_idx` (`customer_id`);
