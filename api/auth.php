<?php
// api/auth.php
// Enock Made this site!

header('Content-Type: application/json');
require_once '../includes/config.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Helper function to send JSON response
function send_json($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if ($action === 'login') {
        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';

        if (empty($email) || empty($password)) {
            send_json(['success' => false, 'message' => 'Email and password are required'], 400);
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['name'] = $user['name'];
            send_json(['success' => true, 'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'role' => $user['role']
            ]]);
        } else {
            send_json(['success' => false, 'message' => 'Invalid credentials'], 401);
        }
    } elseif ($action === 'register') {
        $name = $input['name'] ?? '';
        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';
        $role = $input['role'] ?? 'customer'; // default to customer
        $phone = $input['phone'] ?? ''; // Optional
        $location = $input['location'] ?? ''; // Optional for technicians
        $profession = $input['profession'] ?? ''; // Optional for technicians

        if (empty($name) || empty($email) || empty($password)) {
            send_json(['success' => false, 'message' => 'Name, email, and password are required'], 400);
        }

        // Check if email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            send_json(['success' => false, 'message' => 'Email already registered'], 409);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$name, $email, $hash, $role]);
            $user_id = $pdo->lastInsertId();

            if ($role === 'technician') {
                $stmt = $pdo->prepare("INSERT INTO technician_details (user_id, phone, location, profession, status) VALUES (?, ?, ?, ?, 'pending')");
                $stmt->execute([$user_id, $phone, $location, $profession]);
            }

            $pdo->commit();
            send_json(['success' => true, 'message' => 'Registration successful']);
        } catch (Exception $e) {
            $pdo->rollBack();
            send_json(['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()], 500);
        }
    } elseif ($action === 'logout') {
        session_destroy();
        send_json(['success' => true]);
    }
} elseif ($method === 'GET') {
    if ($action === 'check_session') {
        if (isset($_SESSION['user_id'])) {
            send_json(['success' => true, 'user' => [
                'id' => $_SESSION['user_id'],
                'name' => $_SESSION['name'],
                'role' => $_SESSION['role']
            ]]);
        } else {
            send_json(['success' => false, 'user' => null]);
        }
    }
}
// Enock Made this site!
?>