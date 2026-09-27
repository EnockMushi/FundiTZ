<?php
$pdo = new PDO('mysql:host=localhost;dbname=fundi_tz;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
// Check and add avatar column
$stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'avatar'");
if (!$stmt->fetch()) {
    $pdo->exec("ALTER TABLE users ADD COLUMN avatar VARCHAR(255) DEFAULT '' AFTER language");
    echo "Added avatar column.\n";
} else {
    echo "avatar column already exists.\n";
}
// Check and add bio column
$stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'bio'");
if (!$stmt->fetch()) {
    $pdo->exec("ALTER TABLE users ADD COLUMN bio TEXT DEFAULT NULL AFTER avatar");
    echo "Added bio column.\n";
} else {
    echo "bio column already exists.\n";
}

