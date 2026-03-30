-- Database: fundi_tz
CREATE DATABASE IF NOT EXISTS fundi_tz CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fundi_tz;

CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) UNIQUE,
  `phone` VARCHAR(30),
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','technician','customer') NOT NULL DEFAULT 'customer',
  `verified` TINYINT(1) NOT NULL DEFAULT 0,
  `language` VARCHAR(10) NOT NULL DEFAULT 'sw',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `technician_details` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `location` VARCHAR(150) NOT NULL,
  `id_doc` VARCHAR(255),
  `bio` TEXT,
  `rating` DECIMAL(3,2) DEFAULT 0,
  `status` ENUM('pending','approved','rejected') DEFAULT 'pending',
  FOREIGN KEY (`user_id`) REFERENCES users(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `service_requests` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT NOT NULL,
  `technician_id` INT DEFAULT NULL,
  `category` VARCHAR(100),
  `description` TEXT,
  `location` VARCHAR(255),
  `status` ENUM('open','assigned','in_progress','completed','cancelled') DEFAULT 'open',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`customer_id`) REFERENCES users(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`technician_id`) REFERENCES users(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `reviews` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT NOT NULL,
  `technician_id` INT NOT NULL,
  `rating` TINYINT NOT NULL,
  `comment` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`customer_id`) REFERENCES users(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`technician_id`) REFERENCES users(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `message` TEXT,
  `type` VARCHAR(50),
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES users(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Create admin user (replace password_hash placeholder)
-- INSERT INTO users (name, email, phone, password, role, verified, language)
-- VALUES ('Admin FundiTZ', 'admin@fundi.local', '+255700000000', '<PASSWORD_HASH>', 'admin', 1, 'en');
