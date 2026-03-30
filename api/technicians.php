<?php
// api/technicians.php
// Enock Made this site!

header('Content-Type: application/json');
require_once '../includes/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : 'list'; // Default to list if not specified

function send_json($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if ($method === 'GET') {
    if ($action === 'featured') {
        try {
            // Fetch random verified technicians
            $stmt = $pdo->prepare("
                SELECT u.id, u.name, t.profession, t.location, t.rating, t.jobs_completed, t.photo, t.experience 
                FROM technician_details t
                JOIN users u ON t.user_id = u.id
                WHERE t.status = 'approved' 
                ORDER BY RAND() 
                LIMIT 4
            ");
            $stmt->execute();
            $technicians = $stmt->fetchAll(PDO::FETCH_ASSOC);
            send_json(['success' => true, 'technicians' => $technicians]);
        } catch (PDOException $e) {
            send_json(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
        }
    } 
    elseif ($action === 'list') {
        try {
            // Search functionality
            $query = isset($_GET['q']) ? $_GET['q'] : '';
            $sql = "
                SELECT u.id, u.name, t.profession, t.location, t.rating, t.jobs_completed, t.photo, t.experience 
                FROM technician_details t
                JOIN users u ON t.user_id = u.id
                WHERE t.status = 'approved'
            ";
            $params = [];
            
            if (!empty($query)) {
                $sql .= " AND (u.name LIKE ? OR t.profession LIKE ? OR t.location LIKE ?)";
                $term = "%$query%";
                $params = [$term, $term, $term];
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $technicians = $stmt->fetchAll(PDO::FETCH_ASSOC);
            send_json(['success' => true, 'technicians' => $technicians]);
        } catch (PDOException $e) {
            send_json(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
        }
    }
    elseif ($action === 'get') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id <= 0) {
            send_json(['success' => false, 'message' => 'Invalid ID'], 400);
        }
        
        try {
            $stmt = $pdo->prepare("
                SELECT u.id, u.name, t.profession, t.location, t.rating, t.jobs_completed, t.photo, t.about
                FROM technician_details t
                JOIN users u ON t.user_id = u.id
                WHERE u.id = ? AND t.status = 'approved'
            ");
            $stmt->execute([$id]);
            $technician = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($technician) {
                send_json(['success' => true, 'technician' => $technician]);
            } else {
                send_json(['success' => false, 'message' => 'Technician not found'], 404);
            }
        } catch (PDOException $e) {
            send_json(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
        }
    }
    else {
        send_json(['success' => false, 'message' => 'Invalid action'], 400);
    }
} else {
    send_json(['success' => false, 'message' => 'Method not allowed'], 405);
}
// Enock Made this site!
?>
