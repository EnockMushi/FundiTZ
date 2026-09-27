<?php
// api/upload.php - API endpoint for file uploads

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');

require_auth();

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['id_doc'])) {
    $file = $_FILES['id_doc'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds server size limit.',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds form size limit.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
        ];
        $msg = $errorMessages[$file['error']] ?? 'Upload error code: ' . $file['error'];
        send_json(['success' => false, 'message' => $msg], 400);
    }

    $maxSize = 5 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        send_json(['success' => false, 'message' => 'File too large. Maximum 5MB allowed.'], 400);
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'pdf'];

    if (!in_array($ext, $allowed)) {
        send_json(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and PDF allowed.'], 400);
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    $allowedMimes = ['image/jpeg', 'image/png', 'application/pdf'];
    if (!in_array($mime, $allowedMimes)) {
        send_json(['success' => false, 'message' => 'Invalid file content.'], 400);
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $ext;

    $uploadDir = __DIR__ . '/../assets/uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $target = $uploadDir . $filename;

    if (move_uploaded_file($file['tmp_name'], $target)) {
        try {
            $stmt = $pdo->prepare('SELECT id FROM technician_details WHERE user_id = ?');
            $stmt->execute([$_SESSION['user_id']]);

            if ($stmt->fetch()) {
                $stmt = $pdo->prepare('UPDATE technician_details SET id_doc = ? WHERE user_id = ?');
                $stmt->execute([$filename, $_SESSION['user_id']]);
            } else {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                if ($stmt->fetchColumn() > 0) {
                    $stmt = $pdo->prepare("INSERT INTO technician_details (user_id, id_doc, category, location, status) VALUES (?, ?, 'General', 'Unknown', 'pending')");
                    $stmt->execute([$_SESSION['user_id'], $filename]);
                } else {
                    send_json(['success' => false, 'message' => 'User not found.'], 404);
                }
            }

            send_json(['success' => true, 'message' => 'File uploaded successfully', 'filename' => $filename]);
        } catch (PDOException $e) {
            error_log('Upload DB error: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'A database error occurred.'], 500);
        }
    } else {
        send_json(['success' => false, 'message' => 'Failed to move uploaded file.'], 500);
    }
} else {
    send_json(['success' => false, 'message' => 'No file uploaded or invalid request.'], 400);
}
