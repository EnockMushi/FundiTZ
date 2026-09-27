-- Database: fundi_tz
CREATE DATABASE IF NOT EXISTS fundi_tz CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fundi_tz;

CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) UNIQUE,
  `phone` VARCHAR(30),
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','sub_admin','technician','customer') NOT NULL DEFAULT 'customer',
  `verified` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `language` VARCHAR(10) NOT NULL DEFAULT 'sw',
  `avatar` VARCHAR(255) DEFAULT '',
  `bio` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `technician_details` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `profession` VARCHAR(100),
  `experience` INT DEFAULT 0,
  `photo` VARCHAR(255),
  `jobs_completed` INT DEFAULT 0,
  `location` VARCHAR(150) NOT NULL,
  `id_doc` VARCHAR(255),
  `bio` TEXT,
  `about` TEXT,
  `rating` DECIMAL(3,2) DEFAULT 0,
  `status` ENUM('pending','approved','rejected') DEFAULT 'pending',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (`user_id`) REFERENCES users(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `service_requests` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT NOT NULL,
  `technician_id` INT DEFAULT NULL,
  `category` VARCHAR(100),
  `description` TEXT,
  `location` VARCHAR(255),
  `preferred_date` DATE DEFAULT NULL,
  `status` ENUM('open','assigned','in_progress','completed','cancelled','pending','approved') DEFAULT 'pending',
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

CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `key_name` VARCHAR(50) UNIQUE,
  `value` TEXT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `technician_portfolio` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `technician_id` INT NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `caption` VARCHAR(255) DEFAULT '',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`technician_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create admin user (replace password_hash placeholder)
-- INSERT INTO users (name, email, phone, password, role, verified, language)
-- VALUES ('Admin FundiTZ', 'admin@fundi.local', '+255700000000', '<PASSWORD_HASH>', 'admin', 1, 'en');
