<?php
// api/service_requests.php - API endpoint for service requests

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');

require_auth();

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Handle POST request
if ($method === 'POST') {
    $input = get_json_input();
    if (!$input) $input = $_POST;
    $action = $input['action'] ?? ($_GET['action'] ?? '');

    if ($action === 'update_status') {
        $request_id = $input['request_id'] ?? 0;
        $status = $input['status'] ?? '';

        if (!$request_id || !$status) {
            send_json(['success' => false, 'message' => 'Missing request ID or status'], 400);
        }

        $stmt = $pdo->prepare("SELECT customer_id, technician_id FROM service_requests WHERE id = ?");
        $stmt->execute([$request_id]);
        $req = $stmt->fetch();

        $uid = $_SESSION['user_id'];
        $role = $_SESSION['role'];
        $isOwner = ($role === 'admin') || ($req && $req['customer_id'] == $uid) || ($req && $req['technician_id'] == $uid);
        if (!$req || !$isOwner) {
            send_json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        try {
            $stmt = $pdo->prepare("UPDATE service_requests SET status = ? WHERE id = ?");
            $stmt->execute([$status, $request_id]);

            if ($status === 'completed') {
                $stmt = $pdo->prepare("UPDATE technician_details SET jobs_completed = jobs_completed + 1 WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
            }

            // Notify relevant parties based on status change
            $statusLabels = [
                'accepted' => 'imekubaliwa',
                'in_progress' => 'inaendelea',
                'completed' => 'imekamilika',
                'cancelled' => 'imeghairiwa'
            ];
            $label = $statusLabels[$status] ?? $status;
            if ($req['customer_id'] != $_SESSION['user_id']) {
                create_notification($pdo, $req['customer_id'], "Ombi lako la huduma (ID: $request_id) limewekwa kama '$label'.", 'info');
            }
            if ($req['technician_id'] && $req['technician_id'] != $_SESSION['user_id']) {
                create_notification($pdo, $req['technician_id'], "Ombi la huduma (ID: $request_id) limewekwa kama '$label'.", 'info');
            }

            send_json(['success' => true, 'message' => 'Status updated']);
        } catch (PDOException $e) {
            send_json(['success' => false, 'message' => 'Database error'], 500);
        }
        exit;
    }

    $category = $input['category'] ?? '';
    $description = $input['description'] ?? '';
    $location = $input['location'] ?? '';
    $tech_id = isset($input['tech_id']) && !empty($input['tech_id']) ? (int)$input['tech_id'] : null;
    
    if (empty($category) || empty($description) || empty($location)) {
        send_json(['success' => false, 'message' => 'Missing required fields'], 400);
    }
    
    try {
        $preferred_date = $input['preferred_date'] ?? null;
        $preferred_time = $input['preferred_time'] ?? null;
        $contact_phone = $input['contact_phone'] ?? null;
        $contact_address = $input['contact_address'] ?? null;
        $priority = $input['priority'] ?? 'medium';
        $stmt = $pdo->prepare('INSERT INTO service_requests (customer_id, technician_id, category, description, location, preferred_date, preferred_time, contact_phone, contact_address, priority, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
        $stmt->execute([$_SESSION['user_id'], $tech_id, $category, $description, $location, $preferred_date, $preferred_time, $contact_phone, $contact_address, $priority, 'pending']);
        
        send_json(['success' => true, 'message' => 'Service request submitted successfully', 'request_id' => $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        send_json(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
}

// Handle GET request (Fetch service requests)
elseif ($method === 'GET') {
    $role = $_SESSION['role'];
    $user_id = $_SESSION['user_id'];
    
    try {
        $requests = [];
        
        if ($role === 'admin') {
            $stmt = $pdo->query('
                SELECT sr.*, u.name as customer_name, u2.name as technician_name
                FROM service_requests sr
                JOIN users u ON sr.customer_id = u.id
                LEFT JOIN users u2 ON sr.technician_id = u2.id
                ORDER BY sr.created_at DESC
            ');
            $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } elseif ($role === 'technician') {
            $stmt = $pdo->prepare('
                SELECT sr.*, u.name as customer_name, u.email as customer_email
                FROM service_requests sr
                JOIN users u ON sr.customer_id = u.id
                WHERE sr.technician_id = ?
                ORDER BY sr.created_at DESC
            ');
            $stmt->execute([$user_id]);
            $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $stmt = $pdo->prepare('
                SELECT sr.*, u.name as technician_name
                FROM service_requests sr
                LEFT JOIN users u ON sr.technician_id = u.id
                WHERE sr.customer_id = ?
                ORDER BY sr.created_at DESC
            ');
            $stmt->execute([$user_id]);
            $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        send_json(['success' => true, 'requests' => $requests]);
    } catch (PDOException $e) {
        send_json(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
}

else {
    send_json(['success' => false, 'message' => 'Method not allowed'], 405);
}
