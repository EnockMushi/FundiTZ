<?php
// api/upload_photo.php - Upload profile/avatar photos for any authenticated user

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');

require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json(['success' => false, 'message' => 'Method not allowed'], 405);
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    send_json(['success' => false, 'message' => 'File upload failed'], 400);
}

$file = $_FILES['file'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

$allowed = ['image/png', 'image/jpeg', 'image/webp'];
if (!in_array($mime, $allowed, true)) {
    send_json(['success' => false, 'message' => 'Invalid file type. Allowed: PNG, JPEG, WebP'], 400);
}

$ext = match ($mime) {
    'image/png' => 'png',
    'image/jpeg' => 'jpg',
    'image/webp' => 'webp',
    default => 'png'
};

$uploadDir = __DIR__ . '/../assets/uploads/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

$filename = 'photo_' . uniqid() . '.' . $ext;
$dest = $uploadDir . $filename;

if (!move_uploaded_file($file['tmp_name'], $dest)) {
    send_json(['success' => false, 'message' => 'Failed to save file'], 500);
}

$relativePath = 'assets/uploads/' . $filename;
send_json(['success' => true, 'url' => $relativePath, 'message' => 'Photo uploaded']);
