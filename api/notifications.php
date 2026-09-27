<?php
require_once '../includes/config.php';
require_once '../includes/helpers.php';
header('Content-Type: application/json');
require_auth();
$user_id = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET' && $action === 'list') {
    $stmt = $pdo->prepare("SELECT id, message, type, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll();
    send_json(['success' => true, 'notifications' => $notifications]);
}

if ($method === 'POST' && $action === 'mark_read') {
    $input = get_json_input();
    $csrf_token = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        send_json(['success' => false, 'message' => 'Invalid CSRF token'], 403);
    }
    $id = $input['id'] ?? null;
    if ($id) {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $user_id]);
    } else {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$user_id]);
    }
    send_json(['success' => true]);
}

if ($method === 'GET' && $action === 'unread_count') {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    $count = $stmt->fetch()['count'];
    send_json(['success' => true, 'count' => (int)$count]);
}
?>
