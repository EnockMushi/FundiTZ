<?php
// api/upload.php - API endpoint for file uploads
// Enock Made this site!

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['id_doc'])) {
    $file = $_FILES['id_doc'];
    
    // Check for upload errors
    if ($file['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
        
        // Validate file type
        if (!in_array(strtolower($ext), $allowed)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and PDF allowed.']);
            exit;
        }
        
        // Generate unique filename
        $filename = 'id_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
        
        // Ensure upload directory exists
        $uploadDir = __DIR__ . '/../assets/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $target = $uploadDir . $filename;
        
        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $target)) {
            try {
                // Update database with filename
                // First check if a record exists for this user in technician_details
                $stmt = $pdo->prepare('SELECT id FROM technician_details WHERE user_id = ?');
                $stmt->execute([$_SESSION['user_id']]);
                
                if ($stmt->fetch()) {
                    $updateStmt = $pdo->prepare('UPDATE technician_details SET id_doc = ? WHERE user_id = ?');
                    $updateStmt->execute([$filename, $_SESSION['user_id']]);
                } else {
                    // This shouldn't happen for a technician, but just in case
                    $insertStmt = $pdo->prepare('INSERT INTO technician_details (user_id, id_doc) VALUES (?, ?)');
                    $insertStmt->execute([$_SESSION['user_id'], $filename]);
                }
                
                echo json_encode(['success' => true, 'message' => 'File uploaded successfully', 'filename' => $filename]);
            } catch (PDOException $e) {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            }
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file.']);
        }
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Upload error code: ' . $file['error']]);
    }
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No file uploaded or invalid request.']);
}
