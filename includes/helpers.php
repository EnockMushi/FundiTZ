<?php
// includes/helpers.php - Common helper functions

function send_json($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function sanitize($value) {
    if (is_array($value)) {
        return array_map('sanitize', $value);
    }
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function is_valid_phone($phone) {
    return preg_match('/^\+?[0-9]{7,15}$/', $phone) === 1;
}

function get_json_input() {
    $raw = file_get_contents('php://input');
    if (empty($raw)) return [];
    $input = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) return [];
    return $input;
}

function require_auth() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['user_id'])) {
        send_json(['success' => false, 'message' => 'Unauthorized'], 401);
    }
}

function require_admin() {
    require_auth();
    if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'sub_admin')) {
        send_json(['success' => false, 'message' => 'Forbidden'], 403);
    }
}

function require_super_admin() {
    require_auth();
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        send_json(['success' => false, 'message' => 'Only the super admin can perform this action'], 403);
    }
}

function create_notification($pdo, $user_id, $message, $type = 'info') {
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $message, $type]);
    } catch (PDOException $e) {
        error_log('Notification error: ' . $e->getMessage());
    }
}

function log_activity($pdo, $user_id, $action, $description = '') {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $action, $description, $ip]);
    } catch (PDOException $e) {
        error_log('Activity log error: ' . $e->getMessage());
    }
}

function generate_csrf_token() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function check_rate_limit($pdo, $action_key, $max_attempts = 5, $window_seconds = 300) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare("SELECT COUNT(*) as attempts FROM rate_limits WHERE action_key = ? AND ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)");
        $stmt->execute([$action_key, $ip, $window_seconds]);
        $result = $stmt->fetch();
        if ($result['attempts'] >= $max_attempts) {
            send_json(['success' => false, 'message' => 'Too many attempts. Please try again later.'], 429);
        }
        $stmt = $pdo->prepare("INSERT INTO rate_limits (action_key, ip_address) VALUES (?, ?)");
        $stmt->execute([$action_key, $ip]);
    } catch (PDOException $e) {
        error_log('Rate limit error: ' . $e->getMessage());
    }
}

function clear_rate_limit($pdo, $action_key) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare("DELETE FROM rate_limits WHERE action_key = ? AND ip_address = ?");
        $stmt->execute([$action_key, $ip]);
    } catch (PDOException $e) {
        error_log('Rate limit clear error: ' . $e->getMessage());
    }
}
