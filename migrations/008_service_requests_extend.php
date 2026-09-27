<?php
$pdo = new PDO('mysql:host=localhost;dbname=fundi_tz;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$cols = [
    'preferred_date' => "ALTER TABLE service_requests ADD COLUMN preferred_date DATE DEFAULT NULL AFTER location",
    'preferred_time' => "ALTER TABLE service_requests ADD COLUMN preferred_time VARCHAR(20) DEFAULT NULL AFTER preferred_date",
    'contact_phone' => "ALTER TABLE service_requests ADD COLUMN contact_phone VARCHAR(20) DEFAULT NULL AFTER preferred_time",
    'contact_address' => "ALTER TABLE service_requests ADD COLUMN contact_address TEXT DEFAULT NULL AFTER contact_phone",
    'priority' => "ALTER TABLE service_requests ADD COLUMN priority ENUM('low','medium','high','urgent') DEFAULT 'medium' AFTER contact_address",
];

foreach ($cols as $name => $sql) {
    $stmt = $pdo->query("SHOW COLUMNS FROM service_requests LIKE '$name'");
    if (!$stmt->fetch()) {
        $pdo->exec($sql);
        echo "Added $name column.\n";
    } else {
        echo "$name column already exists.\n";
    }
}
