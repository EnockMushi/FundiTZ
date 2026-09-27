<?php
// Run all Bolt-like feature migrations
require_once __DIR__ . '/../includes/config.php';

function column_exists($pdo, $table, $col) {
    $stmt = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
    $stmt->execute([$col]);
    return $stmt->fetch() !== false;
}

function index_exists($pdo, $table, $idx) {
    $stmt = $pdo->prepare("SHOW INDEX FROM `$table` WHERE Key_name = ?");
    $stmt->execute([$idx]);
    return $stmt->fetch() !== false;
}

echo "Running Bolt feature migrations...\n";

// 010 - payments table
$pdo->exec("CREATE TABLE IF NOT EXISTS `payments` (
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
  FOREIGN KEY (`service_request_id`) REFERENCES service_requests(`id`) ON DELETE SET NULL,
  INDEX `payments_user_idx` (`user_id`),
  INDEX `payments_status_idx` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "  payments table created.\n";

if (!index_exists($pdo, 'reviews', 'reviews_technician_idx')) {
    $pdo->exec("ALTER TABLE `reviews` ADD INDEX `reviews_technician_idx` (`technician_id`)");
    echo "  reviews technician index added.\n";
}
if (!index_exists($pdo, 'reviews', 'reviews_customer_idx')) {
    $pdo->exec("ALTER TABLE `reviews` ADD INDEX `reviews_customer_idx` (`customer_id`)");
    echo "  reviews customer index added.\n";
}

// 011 - technician_locations and columns
$pdo->exec("CREATE TABLE IF NOT EXISTS `technician_locations` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "  technician_locations table created.\n";

// Add columns if not exist
$addCols = [
    'service_requests' => [
        'latitude' => 'DECIMAL(10,7) DEFAULT NULL AFTER `location`',
        'longitude' => 'DECIMAL(10,7) DEFAULT NULL AFTER `latitude`',
        'estimated_arrival' => 'DATETIME DEFAULT NULL AFTER `priority`',
        'actual_arrival' => 'DATETIME DEFAULT NULL AFTER `estimated_arrival`',
        'completed_at' => 'DATETIME DEFAULT NULL AFTER `actual_arrival`',
    ],
    'technician_details' => [
        'latitude' => 'DECIMAL(10,7) DEFAULT NULL AFTER `location`',
        'longitude' => 'DECIMAL(10,7) DEFAULT NULL AFTER `latitude`',
        'is_available' => 'TINYINT(1) DEFAULT 0 AFTER `is_active`',
        'service_radius' => 'INT DEFAULT 20 AFTER `is_available`',
    ],
];

foreach ($addCols as $table => $cols) {
    foreach ($cols as $col => $def) {
        if (!column_exists($pdo, $table, $col)) {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$col` $def");
            echo "  $table.$col added.\n";
        } else {
            echo "  $table.$col already exists.\n";
        }
    }
}

// 012 - delivery_requests table
$pdo->exec("CREATE TABLE IF NOT EXISTS `delivery_requests` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "  delivery_requests table created.\n";

echo "\nAll Bolt feature migrations completed successfully!\n";
