<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');
require_auth();

$user_id = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'POST' && $action === 'send') {
    $input = get_json_input();
    $csrf_token = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        send_json(['success' => false, 'message' => 'Invalid CSRF token'], 403);
    }
    $receiver_id = (int)($input['receiver_id'] ?? 0);
    $subject = trim($input['subject'] ?? '');
    $message = trim($input['message'] ?? '');

    if (empty($message)) {
        send_json(['success' => false, 'message' => 'Message cannot be empty'], 400);
    }

    if (!$receiver_id) {
        send_json(['success' => false, 'message' => 'Receiver not specified'], 400);
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->execute([$receiver_id]);
    if (!$stmt->fetch()) {
        send_json(['success' => false, 'message' => 'Receiver not found'], 404);
    }

    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, subject, message) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $receiver_id, $subject, $message]);

    create_notification($pdo, $receiver_id, "Umepewa ujumbe mpya.", 'message');
    log_activity($pdo, $user_id, 'send_message', "Sent message to user #$receiver_id");

    send_json(['success' => true, 'message' => 'Message sent']);
}

if ($method === 'GET' && $action === 'list') {
    $conversation_with = isset($_GET['conversation_with']) ? (int)$_GET['conversation_with'] : 0;

    if ($conversation_with) {
        $stmt = $pdo->prepare("
            SELECT id, sender_id, receiver_id, subject, message, is_read, created_at
            FROM messages
            WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
            ORDER BY created_at ASC
        ");
        $stmt->execute([$user_id, $conversation_with, $conversation_with, $user_id]);
        $messages = $stmt->fetchAll();
        send_json(['success' => true, 'messages' => $messages]);
    } else {
        $stmt = $pdo->query("
            SELECT DISTINCT
                CASE WHEN m.sender_id = $user_id THEN m.receiver_id ELSE m.sender_id END AS other_user_id
            FROM messages m
            WHERE m.sender_id = $user_id OR m.receiver_id = $user_id
        ");
        $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $conversations = [];

        foreach ($userIds as $otherId) {
            $stmt = $pdo->prepare("
                SELECT m.id, m.sender_id, m.receiver_id, m.subject, m.message, m.is_read, m.created_at
                FROM messages m
                WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
                ORDER BY m.created_at DESC
                LIMIT 1
            ");
            $stmt->execute([$user_id, $otherId, $otherId, $user_id]);
            $lastMsg = $stmt->fetch();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
            $stmt->execute([$otherId, $user_id]);
            $unread = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT id, name, role FROM users WHERE id = ?");
            $stmt->execute([$otherId]);
            $otherUser = $stmt->fetch();

            $conversations[] = [
                'user' => $otherUser,
                'last_message' => $lastMsg,
                'unread_count' => $unread
            ];
        }

        usort($conversations, function ($a, $b) {
            return strtotime($b['last_message']['created_at']) - strtotime($a['last_message']['created_at']);
        });

        send_json(['success' => true, 'conversations' => $conversations]);
    }
}

if ($method === 'POST' && $action === 'mark_read') {
    $input = get_json_input();
    $csrf_token = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        send_json(['success' => false, 'message' => 'Invalid CSRF token'], 403);
    }
    $sender_id = (int)($input['sender_id'] ?? 0);

    if (!$sender_id) {
        send_json(['success' => false, 'message' => 'Sender ID required'], 400);
    }

    $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
    $stmt->execute([$sender_id, $user_id]);

    send_json(['success' => true]);
}

if ($method === 'GET' && $action === 'unread_count') {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    $count = (int)$stmt->fetchColumn();
    send_json(['success' => true, 'count' => $count]);
}

send_json(['success' => false, 'message' => 'Invalid action'], 400);
