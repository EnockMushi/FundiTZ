<?php
// api/profile.php
// Enock Made this site!

header('Content-Type: application/json');
require_once '../includes/config.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check auth
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Fetch user data
    $stmt = $pdo->prepare("SELECT id, name, email, role, phone, created_at FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        send_json(['error' => 'User not found'], 404);
    }

    // Fetch technician details if applicable
    $tech_details = [];
    if ($user['role'] === 'technician') {
        $stmt = $pdo->prepare("SELECT * FROM technician_details WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $tech_details = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    send_json([
        'success' => true,
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'role' => $user['role'],
            'created_at' => $user['created_at']
        ],
        'technician_details' => $tech_details
    ]);
}

// Handle POST request (Update Profile)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $profession = $_POST['profession'] ?? '';
    $location = $_POST['location'] ?? '';
    $about = $_POST['about'] ?? '';
    
    if (empty($name)) {
        send_json(['error' => 'Name is required'], 400);
    }

    try {
        $pdo->beginTransaction();

        // Update users table
        $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
        $stmt->execute([$name, $phone, $user_id]);
        
        // Update technician_details table if technician
        if ($_SESSION['role'] === 'technician') {
            // Check if record exists
            $stmt = $pdo->prepare("SELECT id FROM technician_details WHERE user_id = ?");
            $stmt->execute([$user_id]);
            if ($stmt->fetch()) {
                $stmt = $pdo->prepare("UPDATE technician_details SET profession = ?, location = ?, about = ? WHERE user_id = ?");
                $stmt->execute([$profession, $location, $about, $user_id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO technician_details (user_id, profession, location, about, status) VALUES (?, ?, ?, ?, 'pending')");
                $stmt->execute([$user_id, $profession, $location, $about]);
            }
        }
        
        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
    } catch (PDOException $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
// Enock Made this site!
?>