<?php
// api/admin.php - API endpoint for admin actions
// Enock Made this site!

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Ensure settings table exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        key_name VARCHAR(50) UNIQUE,
        value TEXT
    )");
} catch (PDOException $e) {
    // Ignore error if table exists or permission issue, handled later
}

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Handle GET request
if ($method === 'GET') {
    // Action: Get pending technicians
    if ($action === 'pending_technicians') {
        try {
            // Query to fetch technicians with pending status
            $stmt = $pdo->query("
                SELECT td.*, u.name, u.email 
                FROM technician_details td 
                JOIN users u ON u.id = td.user_id 
                WHERE td.status = 'pending'
            ");
            // Fetch all results
            $pending = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Format data for frontend consumption
            $formatted = array_map(function($tech) {
                return [
                    'id' => $tech['user_id'], // Use user_id as identifier
                    'name' => $tech['name'], // User's name
                    'email' => $tech['email'], // User's email
                    'profession' => $tech['profession'], // Technician's profession
                    'location' => $tech['location'], // Technician's location
                    'experience' => $tech['experience'], // Years of experience
                    'id_doc' => $tech['id_doc'] ? BASE_URL . '/assets/uploads/' . $tech['id_doc'] : null, // ID document URL
                    'created_at' => $tech['created_at'] ?? date('Y-m-d H:i:s') // Creation timestamp
                ];
            }, $pending);
            
            // Return success response with data
            echo json_encode(['success' => true, 'technicians' => $formatted]);
        } catch (PDOException $e) {
            // Handle database errors
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    } 
    // Action: Get site settings
    elseif ($action === 'get_settings') {
        try {
            // Fetch all settings as key-value pairs
            $stmt = $pdo->query("SELECT key_name, value FROM settings");
            $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            // Return success response with settings
            echo json_encode(['success' => true, 'settings' => $settings]);
        } catch (PDOException $e) {
            // Handle database errors
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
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
                'pending' => $pending,
                'active' => $active,
                'users' => $users,
                'requests' => $requests
            ]]);
        } catch (PDOException $e) {
            // Handle database errors
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    } 
    // Action: List users
    elseif ($action === 'list_users') {
        try {
            $stmt = $pdo->query("SELECT id, name, email, role, created_at, IFNULL(is_active, 1) AS is_active FROM users ORDER BY created_at DESC");
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'users' => $users]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    } 
    // Action: List requests (optional filter by user)
    elseif ($action === 'list_requests') {
        try {
            $userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
            $sql = "SELECT sr.id, sr.user_id, sr.technician_id, sr.service_type, sr.status, sr.created_at,
                           u.name AS user_name,
                           (SELECT name FROM users WHERE id = sr.technician_id) AS technician_name
                    FROM service_requests sr
                    JOIN users u ON u.id = sr.user_id";
            if ($userId > 0) {
                $stmt = $pdo->prepare($sql . " WHERE sr.user_id = ? ORDER BY sr.created_at DESC");
                $stmt->execute([$userId]);
            } else {
                $stmt = $pdo->query($sql . " ORDER BY sr.created_at DESC");
            }
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'requests' => $rows]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    } else {
        // Invalid action
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
}

// Handle POST request
elseif ($method === 'POST') {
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
            echo json_encode(['success' => true, 'message' => 'Settings saved successfully']);
        } catch (PDOException $e) {
            // Rollback on error
            $pdo->rollBack();
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }
    
    // Action: Update user role
    if ($actionType === 'update_user_role') {
        $userId = isset($input['user_id']) ? (int)$input['user_id'] : 0;
        $newRole = isset($input['role']) ? trim($input['role']) : '';
        $allowed = ['admin', 'technician', 'customer'];
        if ($userId <= 0 || !in_array($newRole, $allowed, true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid user or role']);
            exit;
        }
        try {
            $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
            $stmt->execute([$newRole, $userId]);
            echo json_encode(['success' => true, 'message' => 'User role updated']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }
    
    // Action: Toggle user active status
    if ($actionType === 'toggle_user_active') {
        $userId = isset($input['user_id']) ? (int)$input['user_id'] : 0;
        $active = isset($input['is_active']) ? (int)$input['is_active'] : 1;
        if ($userId <= 0 || ($active !== 0 && $active !== 1)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
            exit;
        }
        try {
            try {
                $pdo->exec("ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1");
            } catch (PDOException $e) {
                // Column may already exist; ignore
            }
            $stmt = $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?');
            $stmt->execute([$active, $userId]);
            echo json_encode(['success' => true, 'message' => $active ? 'User activated' : 'User deactivated']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }
    
    // Action: Delete user
    if ($actionType === 'delete_user') {
        $userId = isset($input['user_id']) ? (int)$input['user_id'] : 0;
        if ($userId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid user']);
            exit;
        }
        try {
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$userId]);
            echo json_encode(['success' => true, 'message' => 'User deleted']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }
    
    // Action: Update request status
    if ($actionType === 'update_request_status') {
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
            echo json_encode(['success' => true, 'message' => 'Request status updated']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }
    
    if ($actionType === 'bulk_update_request_status') {
        $ids = isset($input['request_ids']) && is_array($input['request_ids']) ? $input['request_ids'] : [];
        $status = isset($input['status']) ? trim($input['status']) : '';
        $allowed = ['pending', 'approved', 'in_progress', 'completed', 'cancelled'];
        if (!$ids || !in_array($status, $allowed, true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
            exit;
        }
        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("UPDATE service_requests SET status = ? WHERE id IN ($placeholders)");
            $stmt->execute(array_merge([$status], $ids));
            echo json_encode(['success' => true, 'message' => 'Requests updated']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }
    
    if ($actionType === 'bulk_update_user_active') {
        $ids = isset($input['user_ids']) && is_array($input['user_ids']) ? $input['user_ids'] : [];
        $active = isset($input['is_active']) ? (int)$input['is_active'] : 1;
        if (!$ids || ($active !== 0 && $active !== 1)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
            exit;
        }
        try {
            try { $pdo->exec("ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1"); } catch (PDOException $e) {}
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE id IN ($placeholders)");
            $stmt->execute(array_merge([$active], $ids));
            echo json_encode(['success' => true, 'message' => 'Users updated']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }
    
    if ($actionType === 'bulk_delete_users') {
        $ids = isset($input['user_ids']) && is_array($input['user_ids']) ? $input['user_ids'] : [];
        if (!$ids) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
            exit;
        }
        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("DELETE FROM users WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            echo json_encode(['success' => true, 'message' => 'Users deleted']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }
    
    if ($actionType === 'bulk_approve_technicians' || $actionType === 'bulk_reject_technicians') {
        $ids = isset($input['user_ids']) && is_array($input['user_ids']) ? $input['user_ids'] : [];
        if (!$ids) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
            exit;
        }
        $status = $actionType === 'bulk_approve_technicians' ? 'approved' : 'rejected';
        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("UPDATE technician_details SET status = ? WHERE user_id IN ($placeholders)");
            $stmt->execute(array_merge([$status], $ids));
            echo json_encode(['success' => true, 'message' => 'Technicians updated']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }
    
    if ($actionType === 'import_users') {
        $users = isset($input['users']) && is_array($input['users']) ? $input['users'] : [];
        if (!$users) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'No users provided']);
            exit;
        }
        try {
            $pdo->beginTransaction();
            $select = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $insert = $pdo->prepare('INSERT INTO users (name, email, role, created_at) VALUES (?, ?, ?, NOW())');
            $update = $pdo->prepare('UPDATE users SET name = ?, role = ? WHERE id = ?');
            foreach ($users as $u) {
                $name = isset($u['name']) ? trim($u['name']) : '';
                $email = isset($u['email']) ? trim($u['email']) : '';
                $role = isset($u['role']) ? trim($u['role']) : 'customer';
                if ($email === '') continue;
                $select->execute([$email]);
                $id = $select->fetchColumn();
                if ($id) {
                    $update->execute([$name, $role, $id]);
                } else {
                    $insert->execute([$name, $email, $role]);
                }
            }
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Users imported']);
        } catch (PDOException $e) {
            $pdo->rollBack();
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }
    
    // Action: Approve or Reject technician
    $userId = isset($input['user_id']) ? (int)$input['user_id'] : 0;
    
    // Validate action and user ID
    if (($actionType !== 'approve' && $actionType !== 'reject') || $userId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action or user ID']);
        exit;
    }
    
    try {
        // Determine new status
        $status = $actionType === 'approve' ? 'approved' : 'rejected';
        
        // Update technician_details status in database
        $stmt = $pdo->prepare('UPDATE technician_details SET status = ? WHERE user_id = ?');
        $stmt->execute([$status, $userId]);
        
        // Return success message
        echo json_encode(['success' => true, 'message' => 'Technician ' . $status . ' successfully']);
    } catch (PDOException $e) {
        // Handle database errors
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
