<?php
// api/technicians.php

header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/helpers.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

if ($method === 'GET') {
    if ($action === 'featured') {
        try {
            // Fetch random verified technicians
            $stmt = $pdo->prepare("
                SELECT u.id, u.name, COALESCE(t.profession, t.category) AS profession, t.location, t.rating, COALESCE(t.jobs_completed, 0) AS jobs_completed, t.photo, COALESCE(t.experience, 0) AS experience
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
            error_log('Featured tech error: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'A database error occurred.'], 500);
        }
    } 
    elseif ($action === 'list') {
        try {
            $query = isset($_GET['q']) ? $_GET['q'] : '';
            $category = isset($_GET['category']) ? $_GET['category'] : '';
            $sql = "
                SELECT u.id, u.name, COALESCE(t.profession, t.category) AS profession, t.location, t.rating, COALESCE(t.jobs_completed, 0) AS jobs_completed, t.photo, COALESCE(t.experience, 0) AS experience, t.status
                FROM technician_details t
                JOIN users u ON t.user_id = u.id
                WHERE t.status IN ('approved', 'pending')
            ";
            $params = [];
            
            if (!empty($query)) {
                $sql .= " AND (u.name LIKE ? OR COALESCE(t.profession, t.category) LIKE ? OR t.location LIKE ?)";
                $term = "%$query%";
                $params = [$term, $term, $term];
            }
            
            if (!empty($category)) {
                $sql .= " AND COALESCE(t.profession, t.category) = ?";
                $params[] = $category;
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $technicians = $stmt->fetchAll(PDO::FETCH_ASSOC);
            send_json(['success' => true, 'technicians' => $technicians]);
        } catch (PDOException $e) {
            error_log('Technician list error: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'A database error occurred.'], 500);
        }
    }
    elseif ($action === 'get') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id <= 0) {
            send_json(['success' => false, 'message' => 'Invalid ID'], 400);
        }

        try {
            $sql = "
                SELECT u.id, u.name, COALESCE(t.profession, t.category) AS profession, t.location, t.rating, COALESCE(t.jobs_completed, 0) AS jobs_completed, t.photo, COALESCE(t.about, t.bio) AS about, t.experience, t.status
                FROM technician_details t
                JOIN users u ON t.user_id = u.id
                WHERE u.id = ?";
            $isOwner = isset($_SESSION['user_id']) && $_SESSION['user_id'] == $id;
            if (!$isOwner) {
                $sql .= " AND t.status IN ('approved', 'pending')";
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);
            $technician = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($technician) {
                // Fetch portfolio images
                $stmt = $pdo->prepare("SELECT id, image_path, caption, created_at FROM technician_portfolio WHERE technician_id = ? ORDER BY created_at DESC");
                $stmt->execute([$id]);
                $technician['portfolio'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                send_json(['success' => true, 'technician' => $technician]);
            } else {
                send_json(['success' => false, 'message' => 'Technician not found'], 404);
            }
        } catch (PDOException $e) {
            error_log('Technician get error: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'A database error occurred.'], 500);
        }
    }
    elseif ($action === 'portfolio_list') {
        $tech_id = isset($_GET['technician_id']) ? (int)$_GET['technician_id'] : 0;
        if ($tech_id <= 0) {
            send_json(['success' => false, 'message' => 'Invalid technician ID'], 400);
        }
        try {
            $stmt = $pdo->prepare("SELECT id, image_path, caption, created_at FROM technician_portfolio WHERE technician_id = ? ORDER BY created_at DESC");
            $stmt->execute([$tech_id]);
            $images = $stmt->fetchAll(PDO::FETCH_ASSOC);
            send_json(['success' => true, 'images' => $images]);
        } catch (PDOException $e) {
            error_log('Portfolio list error: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'A database error occurred.'], 500);
        }
    }
    elseif ($action === 'requests') {
        require_auth();
        $technician_id = isset($_GET['technician_id']) ? (int)$_GET['technician_id'] : 0;
        if ($technician_id <= 0) {
            send_json(['success' => false, 'message' => 'Invalid technician ID'], 400);
        }
        try {
            $stmt = $pdo->prepare("SELECT id, customer_id, category, description, status, created_at, updated_at FROM service_requests WHERE technician_id = ? ORDER BY created_at DESC");
            $stmt->execute([$technician_id]);
            $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
            send_json(['success' => true, 'requests' => $requests]);
        } catch (PDOException $e) {
            error_log('Technician requests error: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'A database error occurred.'], 500);
        }
    }
    else {
        send_json(['success' => false, 'message' => 'Invalid action'], 400);
    }
} elseif ($method === 'POST') {
    require_auth();
    $user_id = $_SESSION['user_id'];
    $action = isset($_GET['action']) ? $_GET['action'] : '';

    if ($action === 'portfolio_upload') {
        if ($_SESSION['role'] !== 'technician') {
            send_json(['success' => false, 'message' => 'Only technicians can upload portfolio images'], 403);
        }
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            send_json(['success' => false, 'message' => 'No file uploaded or upload error'], 400);
        }
        $file = $_FILES['file'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        $allowed = ['image/png', 'image/jpeg', 'image/webp'];
        if (!in_array($mime, $allowed)) {
            send_json(['success' => false, 'message' => 'Only PNG, JPEG, WebP images allowed'], 400);
        }
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'portfolio_' . uniqid() . '.' . $ext;
        $upload_dir = __DIR__ . '/../assets/uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
        $dest = $upload_dir . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            send_json(['success' => false, 'message' => 'Failed to save file'], 500);
        }
        $caption = isset($_POST['caption']) ? $_POST['caption'] : '';
        $relative = 'assets/uploads/' . $filename;
        try {
            $stmt = $pdo->prepare("INSERT INTO technician_portfolio (technician_id, image_path, caption) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $relative, $caption]);
            send_json(['success' => true, 'image' => ['id' => (int)$pdo->lastInsertId(), 'image_path' => $relative, 'caption' => $caption]]);
        } catch (PDOException $e) {
            error_log('Portfolio upload error: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'Database error'], 500);
        }
    }
    elseif ($action === 'portfolio_delete') {
        $input = get_json_input();
        $image_id = isset($input['image_id']) ? (int)$input['image_id'] : 0;
        if ($image_id <= 0) {
            send_json(['success' => false, 'message' => 'Invalid image ID'], 400);
        }
        try {
            $stmt = $pdo->prepare("SELECT id, image_path FROM technician_portfolio WHERE id = ? AND technician_id = ?");
            $stmt->execute([$image_id, $user_id]);
            $img = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$img) {
                send_json(['success' => false, 'message' => 'Image not found or not yours'], 404);
            }
            $file_path = __DIR__ . '/../' . $img['image_path'];
            if (file_exists($file_path)) unlink($file_path);
            $stmt = $pdo->prepare("DELETE FROM technician_portfolio WHERE id = ?");
            $stmt->execute([$image_id]);
            send_json(['success' => true, 'message' => 'Image deleted']);
        } catch (PDOException $e) {
            error_log('Portfolio delete error: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'Database error'], 500);
        }
    }
    else {
        send_json(['success' => false, 'message' => 'Invalid action'], 400);
    }
} else {
    send_json(['success' => false, 'message' => 'Method not allowed'], 405);
}
?>
