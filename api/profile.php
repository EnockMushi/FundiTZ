<?php
// api/profile.php

header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/helpers.php';

require_auth();

$user_id = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Fetch user data
    $stmt = $pdo->prepare("SELECT id, name, email, role, phone, avatar, bio, language, created_at FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        send_json(['success' => false, 'message' => 'User not found'], 404);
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
        'profile' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'role' => $user['role'],
            'avatar' => $user['avatar'] ?? '',
            'bio' => $user['bio'] ?? '',
            'language' => $user['language'] ?? 'en',
            'created_at' => $user['created_at'],
            'profession' => $tech_details['profession'] ?? $tech_details['category'] ?? '',
            'location' => $tech_details['location'] ?? '',
            'about' => $tech_details['about'] ?? $tech_details['bio'] ?? '',
            'experience' => $tech_details['experience'] ?? 0,
            'photo' => $tech_details['photo'] ?? ''
        ]
    ]);
}

// Handle POST request (Update Profile)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = get_json_input();
    if (empty($input) && strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') === false) $input = $_POST;

    // CSRF verification
    $csrf_token = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        send_json(['success' => false, 'message' => 'Invalid CSRF token'], 403);
    }

    $action = $input['action'] ?? '';

    // Handle password change action
    if ($action === 'change_password') {
        $current_password = $input['current_password'] ?? '';
        $new_password = $input['new_password'] ?? '';

        if (empty($current_password) || empty($new_password)) {
            send_json(['success' => false, 'message' => 'Current password and new password are required'], 400);
        }

        if (strlen($new_password) < 6) {
            send_json(['success' => false, 'message' => 'New password must be at least 6 characters'], 400);
        }

        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($current_password, $user['password'])) {
            send_json(['success' => false, 'message' => 'Current password is incorrect'], 403);
        }

        $hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hash, $user_id]);

        send_json(['success' => true, 'message' => 'Password changed successfully']);
    }
    
    $name = $input['name'] ?? '';
    $phone = $input['phone'] ?? '';
    $avatar = $input['avatar'] ?? '';
    $bio = $input['bio'] ?? '';
    $language = $input['language'] ?? '';
    $profession = $input['profession'] ?? '';
    $location = $input['location'] ?? '';
    $about = $input['about'] ?? '';
    $experience = isset($input['experience']) ? (int)$input['experience'] : 0;
    $photo = $input['photo'] ?? '';
    
    if (empty($name)) {
        send_json(['success' => false, 'message' => 'Name is required'], 400);
    }

    try {
        $pdo->beginTransaction();

        // Update users table
        $fields = 'name = ?, phone = ?';
        $params = [$name, $phone];
        if ($avatar !== '') { $fields .= ', avatar = ?'; $params[] = $avatar; }
        if ($bio !== '') { $fields .= ', bio = ?'; $params[] = $bio; }
        if ($language !== '') { $fields .= ', language = ?'; $params[] = $language; }
        $params[] = $user_id;
        $stmt = $pdo->prepare("UPDATE users SET $fields WHERE id = ?");
        $stmt->execute($params);
        
        // Update technician_details table if technician
        if ($_SESSION['role'] === 'technician') {
            // Check if record exists
            $stmt = $pdo->prepare("SELECT id FROM technician_details WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $existing = $stmt->fetch();
            $techFields = 'profession = ?, location = ?, about = ?, category = ?';
            $techParams = [$profession, $location, $about, $profession];
            if ($experience > 0) { $techFields .= ', experience = ?'; $techParams[] = $experience; }
            if ($photo !== '') { $techFields .= ', photo = ?'; $techParams[] = $photo; }
            $techParams[] = $user_id;
            if ($existing) {
                $stmt = $pdo->prepare("UPDATE technician_details SET $techFields WHERE user_id = ?");
                $stmt->execute($techParams);
            } else {
                $insertFields = 'user_id, profession, location, about, category, status';
                $insertPlaceholders = '?, ?, ?, ?, ?, \'pending\'';
                $insertParams = [$user_id, $profession, $location, $about, $profession];
                if ($experience > 0) { $insertFields .= ', experience'; $insertPlaceholders .= ', ?'; $insertParams[] = $experience; }
                if ($photo !== '') { $insertFields .= ', photo'; $insertPlaceholders .= ', ?'; $insertParams[] = $photo; }
                $stmt = $pdo->prepare("INSERT INTO technician_details ($insertFields) VALUES ($insertPlaceholders)");
                $stmt->execute($insertParams);
            }
        }
        
        $pdo->commit();
        send_json(['success' => true, 'message' => 'Profile updated successfully']);
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log('Profile update error: ' . $e->getMessage());
        send_json(['success' => false, 'message' => 'A database error occurred.'], 500);
    }
}
?>