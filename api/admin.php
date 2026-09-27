<?php
// api/admin.php - API endpoint for admin actions

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mailer.php';

header('Content-Type: application/json');

require_admin();

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Handle GET request
if ($method === 'GET') {
    // Action: Get pending technicians
    if ($action === 'pending_technicians') {
        try {
            // Query to fetch all technicians (all statuses) for admin management
            $stmt = $pdo->query("
                SELECT td.*, u.name, u.email, u.created_at 
                FROM technician_details td 
                JOIN users u ON u.id = td.user_id 
                ORDER BY td.status = 'approved' DESC, td.status = 'pending' DESC, u.created_at DESC
            ");
            // Fetch all results
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $formatted = array_map(function($tech) {
                return [
                    'id' => $tech['user_id'],
                    'name' => $tech['name'],
                    'email' => $tech['email'],
                    'profession' => $tech['profession'] ?? $tech['category'],
                    'location' => $tech['location'],
                    'experience' => (int)($tech['experience'] ?? 0),
                    'status' => $tech['status'],
                    'id_doc' => $tech['id_doc'] ? BASE_URL . '/assets/uploads/' . $tech['id_doc'] : null,
                    'created_at' => $tech['created_at'] ?? date('Y-m-d H:i:s')
                ];
            }, $result);
            
            // Return success response with data
            echo json_encode(['success' => true, 'technicians' => $formatted]);
        } catch (PDOException $e) {
            // Handle database errors
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
        }
    }
    // Action: Get site settings
    elseif ($action === 'get_settings') {
        try {
            $stmt = $pdo->query("SELECT key_name, value FROM settings");
            $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            echo json_encode(['success' => true, 'settings' => $settings]);
        } catch (PDOException $e) {
            error_log('Admin get_settings: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
        }
    } 
    // Action: Get dashboard statistics
    elseif ($action === 'dashboard_stats') {
        try {
            // Count pending technicians
            $stmt = $pdo->query("SELECT COUNT(*) FROM technician_details WHERE status = 'pending'");
            $pending = $stmt->fetchColumn();
            
            // Count active technicians
            $stmt = $pdo->query("SELECT COUNT(*) FROM technician_details WHERE status = 'approved'");
            $active = $stmt->fetchColumn();
            
            // Count total users
            $stmt = $pdo->query("SELECT COUNT(*) FROM users");
            $users = $stmt->fetchColumn();
            
            // Count total requests (if table exists)
            $requests = 0;
            try {
                $stmt = $pdo->query("SELECT COUNT(*) FROM service_requests");
                $requests = (int)$stmt->fetchColumn();
            } catch (PDOException $e) {
                $requests = 0;
            }
            
            // Return success response with stats
            echo json_encode(['success' => true, 'stats' => [
                'pending' => (int)$pending,
                'active' => (int)$active,
                'users' => (int)$users,
                'requests' => (int)$requests
            ]]);
        } catch (PDOException $e) {
            error_log('Admin dashboard_stats: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
        }
    } 
    // Action: List users
    elseif ($action === 'list_users') {
        try {
            $stmt = $pdo->query("SELECT id, name, email, role, created_at, is_active FROM users ORDER BY created_at DESC");
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'users' => $users]);
        } catch (PDOException $e) {
            error_log('Admin list_users: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
        }
    }
    // Action: List requests (optional filter by user)
    elseif ($action === 'list_requests') {
        try {
            $userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
            $sql = "SELECT sr.id, sr.customer_id, sr.technician_id, sr.category AS service_type, sr.status, sr.created_at,
                           u.name AS user_name,
                           (SELECT name FROM users WHERE id = sr.technician_id) AS technician_name
                    FROM service_requests sr
                    JOIN users u ON u.id = sr.customer_id";
            if ($userId > 0) {
                $stmt = $pdo->prepare($sql . " WHERE sr.customer_id = ? ORDER BY sr.created_at DESC");
                $stmt->execute([$userId]);
            } else {
                $stmt = $pdo->query($sql . " ORDER BY sr.created_at DESC");
            }
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'requests' => $rows]);
        } catch (PDOException $e) {
            error_log('Admin list_requests: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
        }
    }
    // Action: Get activity logs
    elseif ($action === 'activity_log') {
        try {
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
            $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
            if ($limit < 1) $limit = 50;
            if ($offset < 0) $offset = 0;

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM activity_log");
            $stmt->execute();
            $total = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("
                SELECT al.*, u.name AS user_name
                FROM activity_log al
                JOIN users u ON u.id = al.user_id
                ORDER BY al.created_at DESC
                LIMIT ? OFFSET ?
            ");
            $stmt->execute([$limit, $offset]);
            $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'logs' => $logs, 'total' => $total]);
        } catch (PDOException $e) {
            error_log('Admin activity_log: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
        }
    }
    else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
}

// Handle POST request
elseif ($method === 'POST') {
    $actionType = $_POST['action'] ?? $_GET['action'] ?? '';
    
    // Handle file upload separately (multipart, not JSON)
    if ($actionType === 'upload_file') {
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            send_json(['success' => false, 'message' => 'File upload failed'], 400);
        }
        $allowed = ['image/png', 'image/jpeg', 'image/svg+xml', 'image/x-icon', 'image/vnd.microsoft.icon'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['file']['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mime, $allowed, true)) {
            send_json(['success' => false, 'message' => 'Invalid file type. Allowed: PNG, JPEG, SVG, ICO'], 400);
        }
        $ext = match ($mime) {
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/svg+xml' => 'svg',
            'image/x-icon', 'image/vnd.microsoft.icon' => 'ico',
            default => 'png'
        };
        $uploadDir = __DIR__ . '/../assets/uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $filename = uniqid('upload_') . '.' . $ext;
        $dest = $uploadDir . $filename;
        if (!move_uploaded_file($_FILES['file']['tmp_name'], $dest)) {
            send_json(['success' => false, 'message' => 'Failed to move uploaded file'], 500);
        }
        $relativePath = 'assets/uploads/' . $filename;
        log_activity($pdo, $_SESSION['user_id'], 'upload_file', 'Uploaded: ' . $relativePath);
        send_json(['success' => true, 'url' => $relativePath, 'message' => 'File uploaded']);
        exit;
    }

    // Get JSON input from request body
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate input
    if (!$input) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
        exit;
    }
    
    // Get action type
    $actionType = $input['action'] ?? '';
    
    // Action: Save site settings
    if ($actionType === 'save_settings') {
        $settings = $input['settings'] ?? [];
        try {
            // Start transaction
            $pdo->beginTransaction();
            // Prepare insert/update statement
            $stmt = $pdo->prepare("INSERT INTO settings (key_name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = ?");
            // Iterate over settings and save each
            foreach ($settings as $key => $value) {
                $stmt->execute([$key, $value, $value]);
            }
            // Commit transaction
            $pdo->commit();
            log_activity($pdo, $_SESSION['user_id'], 'update_settings', 'Site settings updated');
            echo json_encode(['success' => true, 'message' => 'Settings saved successfully']);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Admin save_settings: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
        }
        exit;
    }
    
    // Action: Create new user (super admin only)
    if ($actionType === 'create_user') {
        require_super_admin();
        $name = trim($input['name'] ?? '');
        $email = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';
        $role = trim($input['role'] ?? 'customer');
        $allowedRoles = ['customer', 'technician', 'sub_admin'];

        if (empty($name) || empty($email) || empty($password)) {
            send_json(['success' => false, 'message' => 'Name, email, and password are required'], 400);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            send_json(['success' => false, 'message' => 'Invalid email format'], 400);
        }
        if (strlen($password) < 6) {
            send_json(['success' => false, 'message' => 'Password must be at least 6 characters'], 400);
        }
        if (!in_array($role, $allowedRoles, true)) {
            send_json(['success' => false, 'message' => 'Invalid role'], 400);
        }

        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                send_json(['success' => false, 'message' => 'Email already registered'], 409);
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$name, $email, $hash, $role]);

            if ($role === 'technician') {
                $stmt = $pdo->prepare("INSERT INTO technician_details (user_id, category, location, status) VALUES (?, 'General', 'Unknown', 'pending')");
                $stmt->execute([$pdo->lastInsertId()]);
            }

            log_activity($pdo, $_SESSION['user_id'], 'create_user', 'Created user ' . $email . ' as ' . $role);
            send_json(['success' => true, 'message' => 'User created successfully']);
        } catch (PDOException $e) {
            error_log('Admin create_user: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'A database error occurred.'], 500);
        }
        exit;
    }

    // Action: Update user role (super admin only)
    if ($actionType === 'update_user_role') {
        require_super_admin();
        $userId = isset($input['user_id']) ? (int)$input['user_id'] : 0;
        $newRole = isset($input['role']) ? trim($input['role']) : '';
        $allowed = ['admin', 'sub_admin', 'technician', 'customer'];
        if ($userId <= 0 || !in_array($newRole, $allowed, true)) {
            send_json(['success' => false, 'message' => 'Invalid user or role'], 400);
        }
        // Only the existing admin can promote to admin; only 1 admin allowed
        if ($newRole === 'admin') {
            $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
            $adminCount = (int)$stmt->fetchColumn();
            if ($adminCount > 0) {
                send_json(['success' => false, 'message' => 'An admin account already exists. Only one admin allowed.'], 400);
            }
        }
        try {
            $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
            $stmt->execute([$newRole, $userId]);
            log_activity($pdo, $_SESSION['user_id'], 'update_user_role', 'User ' . $userId . ' role changed to ' . $newRole);
            echo json_encode(['success' => true, 'message' => 'User role updated']);
        } catch (PDOException $e) {
            error_log('Admin update_user_role: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'A database error occurred.'], 500);
        }
        exit;
    }

    // Action: Toggle user active status
    if ($actionType === 'toggle_user_active') {
        require_super_admin();
        $userId = isset($input['user_id']) ? (int)$input['user_id'] : 0;
        $active = isset($input['is_active']) ? (int)$input['is_active'] : 1;
        if ($userId <= 0 || ($active !== 0 && $active !== 1)) {
            send_json(['success' => false, 'message' => 'Invalid parameters'], 400);
        }
        if (!$active) {
            $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1");
            $activeAdmins = (int)$stmt->fetchColumn();
            $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            if ($user && $user['role'] === 'admin' && $activeAdmins <= 1) {
                send_json(['success' => false, 'message' => 'Cannot deactivate the only admin account'], 400);
            }
        }
        try {
            $stmt = $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?');
            $stmt->execute([$active, $userId]);
            log_activity($pdo, $_SESSION['user_id'], 'toggle_user_active', 'User ' . $userId . ' ' . ($active ? 'activated' : 'deactivated'));
            echo json_encode(['success' => true, 'message' => $active ? 'User activated' : 'User deactivated']);
        } catch (PDOException $e) {
            error_log('Admin toggle_user_active: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'A database error occurred.'], 500);
        }
        exit;
    }
    
    // Action: Delete user (super admin only)
    if ($actionType === 'delete_user') {
        require_super_admin();
        $userId = isset($input['user_id']) ? (int)$input['user_id'] : 0;
        if ($userId <= 0) {
            send_json(['success' => false, 'message' => 'Invalid user'], 400);
        }
        if ($userId === (int)($_SESSION['user_id'] ?? 0)) {
            send_json(['success' => false, 'message' => 'Cannot delete your own account'], 400);
        }
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if ($user && $user['role'] === 'admin') {
            $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
            if ((int)$stmt->fetchColumn() <= 1) {
                send_json(['success' => false, 'message' => 'Cannot delete the only admin account'], 400);
            }
        }
        try {
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$userId]);
            log_activity($pdo, $_SESSION['user_id'], 'delete_user', 'Deleted user ' . $userId);
            send_json(['success' => true, 'message' => 'User deleted']);
        } catch (PDOException $e) {
            error_log('Admin delete_user: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'A database error occurred.'], 500);
        }
        exit;
    }
    
    // Action: Update request status
    if ($actionType === 'update_request_status') {
        require_super_admin();
        $requestId = isset($input['request_id']) ? (int)$input['request_id'] : 0;
        $status = isset($input['status']) ? trim($input['status']) : '';
        $allowed = ['pending', 'approved', 'in_progress', 'completed', 'cancelled'];
        if ($requestId <= 0 || !in_array($status, $allowed, true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid request or status']);
            exit;
        }
        try {
            $stmt = $pdo->prepare('UPDATE service_requests SET status = ? WHERE id = ?');
            $stmt->execute([$status, $requestId]);

            if (in_array($status, ['accepted', 'completed', 'cancelled'])) {
                try {
                    $stmt = $pdo->prepare("SELECT u.name, u.email FROM service_requests sr JOIN users u ON u.id = sr.customer_id WHERE sr.id = ?");
                    $stmt->execute([$requestId]);
                    $customer = $stmt->fetch();
                    if ($customer) {
                        $statusLabel = ucfirst($status);
                        $subject = "Service Request $statusLabel";
                        $body = "<h2>Service Request $statusLabel</h2><p>Hello {$customer['name']},</p><p>Your service request (ID: $requestId) has been <strong>$statusLabel</strong>.</p><p><a href='" . BASE_URL . "/dashboard.html'>View your requests</a></p>";
                        send_mail($customer['email'], $customer['name'], $subject, $body);
                    }
                } catch (Exception $e) {
                    error_log('Request status email failed: ' . $e->getMessage());
                }
            }

            log_activity($pdo, $_SESSION['user_id'], 'update_request_status', 'Request ' . $requestId . ' status changed to ' . $status);
            echo json_encode(['success' => true, 'message' => 'Request status updated']);
        } catch (PDOException $e) {
            error_log('Admin update_request_status: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
        }
        exit;
    }

    if ($actionType === 'bulk_update_request_status') {
        require_super_admin();
        $ids = isset($input['request_ids']) && is_array($input['request_ids']) ? $input['request_ids'] : [];
        $status = isset($input['status']) ? trim($input['status']) : '';
        $allowed = ['pending', 'approved', 'in_progress', 'completed', 'cancelled'];
        if (!$ids || !in_array($status, $allowed, true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
            exit;
        }
        try {
            $ids = array_map('intval', array_filter($ids, 'is_numeric'));
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("UPDATE service_requests SET status = ? WHERE id IN ($placeholders)");
            $stmt->execute(array_merge([$status], $ids));
            echo json_encode(['success' => true, 'message' => 'Requests updated']);
        } catch (PDOException $e) {
            error_log('Admin bulk_update_request_status: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
        }
        exit;
    }

    if ($actionType === 'bulk_update_user_active') {
        require_super_admin();
        $ids = isset($input['user_ids']) && is_array($input['user_ids']) ? $input['user_ids'] : [];
        $active = isset($input['is_active']) ? (int)$input['is_active'] : 1;
        if (!$ids || ($active !== 0 && $active !== 1)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
            exit;
        }
        try {
            $ids = array_map('intval', array_filter($ids, 'is_numeric'));
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE id IN ($placeholders)");
            $stmt->execute(array_merge([$active], $ids));
            echo json_encode(['success' => true, 'message' => 'Users updated']);
        } catch (PDOException $e) {
            error_log('Admin bulk_update_user_active: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
        }
        exit;
    }
    
    if ($actionType === 'bulk_delete_users') {
        require_super_admin();
        $ids = isset($input['user_ids']) && is_array($input['user_ids']) ? $input['user_ids'] : [];
        if (!$ids) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
            exit;
        }
        try {
            $ids = array_map('intval', array_filter($ids, 'is_numeric'));
            $selfId = (int)($_SESSION['user_id'] ?? 0);
            $ids = array_filter($ids, function($id) use ($selfId) { return $id !== $selfId; });
            if (!$ids) {
                send_json(['success' => false, 'message' => 'Cannot delete your own account'], 400);
            }
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT role FROM users WHERE id IN ($placeholders)");
            $stmt->execute(array_values($ids));
            $hasAdmin = false;
            while ($row = $stmt->fetch()) { if ($row['role'] === 'admin') $hasAdmin = true; }
            if ($hasAdmin) {
                $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
                if ((int)$stmt->fetchColumn() <= 1) {
                    send_json(['success' => false, 'message' => 'Cannot delete the only admin account'], 400);
                }
            }
            $stmt = $pdo->prepare("DELETE FROM users WHERE id IN ($placeholders)");
            $stmt->execute(array_values($ids));
            echo json_encode(['success' => true, 'message' => 'Users deleted']);
        } catch (PDOException $e) {
            error_log('Admin bulk_delete_users: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'A database error occurred.'], 500);
        }
        exit;
    }
    
    if ($actionType === 'bulk_approve_technicians' || $actionType === 'bulk_reject_technicians') {
        require_super_admin();
        $ids = isset($input['user_ids']) && is_array($input['user_ids']) ? $input['user_ids'] : [];
        if (!$ids) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
            exit;
        }
        $status = $actionType === 'bulk_approve_technicians' ? 'approved' : 'rejected';
        try {
            $ids = array_map('intval', array_filter($ids, 'is_numeric'));
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("UPDATE technician_details SET status = ? WHERE user_id IN ($placeholders)");
            $stmt->execute(array_merge([$status], $ids));
            if ($status === 'approved') {
                $stmt2 = $pdo->prepare("UPDATE users SET verified = 1 WHERE id IN ($placeholders)");
                $stmt2->execute($ids);
            }
            echo json_encode(['success' => true, 'message' => 'Technicians updated']);
        } catch (PDOException $e) {
            error_log('Admin bulk_approve/reject: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
        }
        exit;
    }
    
    if ($actionType === 'import_users') {
        require_super_admin();
        $users = isset($input['users']) && is_array($input['users']) ? $input['users'] : [];
        if (!$users) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'No users provided']);
            exit;
        }
        try {
            $pdo->beginTransaction();
            $insert = $pdo->prepare('INSERT INTO users (name, email, role, password, created_at) VALUES (?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE name = VALUES(name), role = VALUES(role)');
            $tempPass = bin2hex(random_bytes(4));
            $hash = password_hash($tempPass, PASSWORD_DEFAULT);
            foreach ($users as $u) {
                $name = isset($u['name']) ? trim($u['name']) : '';
                $email = isset($u['email']) ? trim($u['email']) : '';
                $role = isset($u['role']) ? trim($u['role']) : 'customer';
                if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
                $insert->execute([$name, $email, $role, $hash]);
            }
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Users imported. Temporary password: ' . $tempPass]);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Admin import_users: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
        }
        exit;
    }
    
    // Action: Approve or Reject technician (super admin only)
    require_super_admin();
    $userId = isset($input['user_id']) ? (int)$input['user_id'] : 0;
    
    // Validate action and user ID
    $validStatuses = ['approved', 'pending', 'rejected'];
    if (!in_array($actionType, $validStatuses) || $userId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action or user ID']);
        exit;
    }
    
    try {
        $status = $actionType;
        
        // Update technician_details status
        $stmt = $pdo->prepare('UPDATE technician_details SET status = ? WHERE user_id = ?');
        $stmt->execute([$status, $userId]);

        // Set verified flag only for approved
        if ($status === 'approved') {
            $stmt = $pdo->prepare("UPDATE users SET verified = 1 WHERE id = ?");
            $stmt->execute([$userId]);
        }

        // Send notification
        try {
            $stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $tech = $stmt->fetch();
            if ($tech) {
                if ($status === 'approved') {
                    $notifMsg = 'Wasifu wako umeidhinishwa! Sasa unaweza kupokea maombi ya huduma.';
                    $subject = 'Your FUNDI TZ Profile has been Approved!';
                    $body = "<h2>Congratulations {$tech['name']}!</h2><p>Your FUNDI TZ profile has been approved. You can now start receiving service requests from customers.</p><p><a href='" . BASE_URL . "/technician_dashboard.html'>Go to your Dashboard</a></p>";
                } elseif ($status === 'rejected') {
                    $notifMsg = 'Wasifu wako hauja idhinishwa. Tafadhali wasiliana na msaada au sasisha hati zako.';
                    $subject = 'Your FUNDI TZ Profile has been Reviewed';
                    $body = "<h2>Hello {$tech['name']},</h2><p>Your FUNDI TZ profile has been reviewed and was not approved at this time.</p><p>Please contact support for more information or update your profile documents to reapply.</p>";
                } else {
                    $notifMsg = 'Wasifu wako umewekwa kwenye hali ya kusubiri. Tafadhali subiri uthibitisho wa wasimamizi.';
                    $subject = 'Your FUNDI TZ Profile is Pending Review';
                    $body = "<h2>Hello {$tech['name']},</h2><p>Your FUNDI TZ profile has been moved to pending status. An administrator will review your profile shortly.</p>";
                }
                create_notification($pdo, $userId, $notifMsg, $status === 'approved' ? 'success' : 'warning');
                send_mail($tech['email'], $tech['name'], $subject, $body);
            }
        } catch (Exception $e) {
            error_log('Technician status email failed: ' . $e->getMessage());
        }

        log_activity($pdo, $_SESSION['user_id'], 'change_status_' . $status, 'Technician ' . $userId . ' set to ' . $status);
        echo json_encode(['success' => true, 'message' => 'Technician status set to ' . $status]);
    } catch (PDOException $e) {
        error_log('Admin change_status: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
    }
}

else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
