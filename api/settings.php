<?php
require_once '../includes/config.php';
require_once '../includes/helpers.php';
header('Content-Type: application/json');
try {
    $stmt = $pdo->query("SELECT key_name, value FROM settings");
    $settings = [];
    while ($row = $stmt->fetch()) {
        $settings[$row['key_name']] = $row['value'];
    }
    send_json(['success' => true, 'settings' => $settings]);
} catch (PDOException $e) {
    error_log('Settings fetch error: ' . $e->getMessage());
    send_json(['success' => true, 'settings' => []]);
}
