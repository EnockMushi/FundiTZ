<?php
// api/service_requests.php - API endpoint for service requests
// Enock Made this site!

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Ensure table exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS service_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT NOT NULL,
        technician_id INT DEFAULT NULL,
        category VARCHAR(50) NOT NULL,
        description TEXT NOT NULL,
        location VARCHAR(255) NOT NULL,
        status VARCHAR(20) DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (technician_id) REFERENCES users(id) ON DELETE SET NULL
    )");
} catch (PDOException $e) {
    // Ignore error if table exists or permission issue (though should log)
}

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Handle POST request (Create new service request)
if ($method === 'POST') {
        $action = $_GET['action'] ?? '';

        if ($action === 'update_status') {
            // Handle status update
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) $input = $_POST;

            $request_id = $input['request_id'] ?? 0;
            $status = $input['status'] ?? '';

            if (!$request_id || !$status) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Missing request ID or status']);
                exit;
            }

            // Verify ownership
            $stmt = $pdo->prepare("SELECT technician_id FROM service_requests WHERE id = ?");
            $stmt->execute([$request_id]);
            $req = $stmt->fetch();

            if (!$req || $req['technician_id'] != $_SESSION['user_id']) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            try {
                $stmt = $pdo->prepare("UPDATE service_requests SET status = ? WHERE id = ?");
                $stmt->execute([$status, $request_id]);
                
                // Update jobs_completed count if completed
                if ($status === 'completed') {
                    $stmt = $pdo->prepare("UPDATE technician_details SET jobs_completed = jobs_completed + 1 WHERE user_id = ?");
                    $stmt->execute([$_SESSION['user_id']]);
                }

                echo json_encode(['success' => true, 'message' => 'Status updated']);
            } catch (PDOException $e) {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Database error']);
            }
            exit;
        }

        // Try to get JSON input first
    $input = json_decode(file_get_contents('php://input'), true);
    
    // If not JSON, use $_POST
    if (!$input) {
        $input = $_POST;
    }
    
    $category = $input['category'] ?? '';
    $description = $input['description'] ?? '';
    $location = $input['location'] ?? '';
    $tech_id = isset($input['tech_id']) && !empty($input['tech_id']) ? (int)$input['tech_id'] : null;
    
    if (empty($category) || empty($description) || empty($location)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare('INSERT INTO service_requests (customer_id, technician_id, category, description, location, status, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
        $stmt->execute([$_SESSION['user_id'], $tech_id, $category, $description, $location, 'pending']);
        
        echo json_encode(['success' => true, 'message' => 'Service request submitted successfully', 'request_id' => $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Handle GET request (Fetch service requests)
elseif ($method === 'GET') {
    $role = $_SESSION['role'];
    $user_id = $_SESSION['user_id'];
    
    try {
        $requests = [];
        
        if ($role === 'technician') {
            // Fetch requests assigned to this technician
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
            // Fetch requests made by this customer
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
        
        echo json_encode(['success' => true, 'requests' => $requests]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
