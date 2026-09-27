<?php
// api/auth.php

require_once '../includes/config.php';
require_once '../includes/helpers.php';
require_once '../includes/mailer.php';

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($method === 'POST') {
    $input = get_json_input();

    if ($action === 'login') {
        check_rate_limit($pdo, 'login', 5, 300);
        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';

        if (empty($email) || empty($password)) {
            send_json(['success' => false, 'message' => 'Email and password are required'], 400);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            send_json(['success' => false, 'message' => 'Invalid email format'], 400);
        }
        if (empty($password)) {
            send_json(['success' => false, 'message' => 'Password is required'], 400);
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND (is_active = 1 OR is_active IS NULL)");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['name'] = $user['name'];
            clear_rate_limit($pdo, 'login');
            log_activity($pdo, $user['id'], 'login', 'User logged in');
            $csrf_token = generate_csrf_token();
            send_json(['success' => true, 'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'role' => $user['role']
            ], 'csrf_token' => $csrf_token]);
        } else {
            send_json(['success' => false, 'message' => 'Invalid credentials'], 401);
        }
    } elseif ($action === 'request_reset') {
        check_rate_limit($pdo, 'request_reset', 3, 900);
        $email = $input['email'] ?? '';

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            send_json(['success' => false, 'message' => 'Invalid email'], 400);
        }

        try {
            $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ? AND (is_active = 1 OR is_active IS NULL)");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?")->execute([$user['id']]);

                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

                $stmt = $pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
                $stmt->execute([$user['id'], $token, $expires]);

                $resetLink = BASE_URL . '/reset_password.html?token=' . $token;
                $subject = 'Reset Your FUNDI TZ Password';
                $body = "<h2>Password Reset Request</h2><p>Hello {$user['name']},</p><p>Click the link below to reset your password. This link expires in 1 hour.</p><p><a href='$resetLink'>Reset Password</a></p><p>If you did not request this, please ignore this email.</p>";
                send_mail($email, $user['name'], $subject, $body);
            }
        } catch (Exception $e) {
            error_log('Password reset request failed: ' . $e->getMessage());
        }

        send_json(['success' => true, 'message' => 'If the email exists, a reset link has been sent.']);
    } elseif ($action === 'reset_password') {
        check_rate_limit($pdo, 'reset_password', 3, 900);
        $token = $input['token'] ?? '';
        $password = $input['password'] ?? '';

        if (empty($token) || empty($password)) {
            send_json(['success' => false, 'message' => 'Token and password are required'], 400);
        }

        if (strlen($password) < 6) {
            send_json(['success' => false, 'message' => 'Password must be at least 6 characters'], 400);
        }

        try {
            $stmt = $pdo->prepare("SELECT pr.user_id, u.email FROM password_resets pr JOIN users u ON u.id = pr.user_id WHERE pr.token = ? AND pr.used = 0 AND pr.expires_at > NOW()");
            $stmt->execute([$token]);
            $row = $stmt->fetch();

            if (!$row) {
                send_json(['success' => false, 'message' => 'Invalid or expired reset link. Please request a new one.'], 400);
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $row['user_id']]);
            $pdo->prepare("UPDATE password_resets SET used = 1 WHERE token = ?")->execute([$token]);
            clear_rate_limit($pdo, 'reset_password');

            send_json(['success' => true, 'message' => 'Password reset successfully']);
        } catch (Exception $e) {
            error_log('Password reset failed: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'Password reset failed. Please try again.'], 500);
        }
    } elseif ($action === 'register') {
        check_rate_limit($pdo, 'register', 3, 600);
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
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            send_json(['success' => false, 'message' => 'Invalid email format'], 400);
        }
        if (strlen($password) < 6) {
            send_json(['success' => false, 'message' => 'Password must be at least 6 characters'], 400);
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
            
            $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$name, $email, $phone, $hash, $role]);
            $user_id = $pdo->lastInsertId();

            if ($role === 'technician') {
                $stmt = $pdo->prepare("INSERT INTO technician_details (user_id, location, profession, category, status) VALUES (?, ?, ?, ?, 'pending')");
                $stmt->execute([$user_id, $location, $profession, $profession]);
            }

            $pdo->commit();

            log_activity($pdo, $user_id, 'register', 'User registered as ' . $role);
            create_notification($pdo, $user_id, 'Karibu FUNDI TZ! Akaunti yako imeundwa kwa mafanikio.', 'success');

            try {
                $subject = $role === 'technician' ? 'Welcome to FUNDI TZ - Registration Successful' : 'Welcome to FUNDI TZ';
                $body = "<h2>Welcome $name!</h2><p>Your account has been created successfully.</p>" . ($role === 'technician' ? '<p>Your application is pending review. You will be notified once verified.</p>' : '<p>You can now browse and book technicians.</p>');
                send_mail($email, $name, $subject, $body);
            } catch (Exception $e) {
                error_log('Welcome email failed: ' . $e->getMessage());
            }

            send_json(['success' => true, 'message' => 'Registration successful']);
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Registration failed: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'Registration failed. Please try again.'], 500);
        }
    } elseif ($action === 'logout') {
        $uid = $_SESSION['user_id'] ?? 0;
        log_activity($pdo, $uid, 'logout', 'User logged out');
        session_destroy();
        send_json(['success' => true]);
    }
} elseif ($method === 'GET') {
    if ($action === 'check_session') {
        if (isset($_SESSION['user_id'])) {
            $csrf_token = generate_csrf_token();
            send_json(['success' => true, 'user' => [
                'id' => $_SESSION['user_id'],
                'name' => $_SESSION['name'],
                'role' => $_SESSION['role']
            ], 'csrf_token' => $csrf_token]);
        } else {
            send_json(['success' => false, 'user' => null]);
        }
    } elseif ($action === 'verify_token') {
        $token = $_GET['token'] ?? '';

        if (empty($token)) {
            send_json(['success' => true, 'valid' => false]);
        }

        try {
            $stmt = $pdo->prepare("SELECT pr.user_id, u.email FROM password_resets pr JOIN users u ON u.id = pr.user_id WHERE pr.token = ? AND pr.used = 0 AND pr.expires_at > NOW()");
            $stmt->execute([$token]);
            $row = $stmt->fetch();

            if ($row) {
                send_json(['success' => true, 'valid' => true, 'email' => $row['email']]);
            } else {
                send_json(['success' => true, 'valid' => false]);
            }
        } catch (Exception $e) {
            error_log('Token verification failed: ' . $e->getMessage());
            send_json(['success' => false, 'valid' => false, 'message' => 'Verification failed']);
        }
    }
}
?>