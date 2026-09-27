<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (isset($_POST['lang'])) {
    $allowed = ['sw', 'en'];
    $lang = in_array($_POST['lang'], $allowed) ? $_POST['lang'] : 'sw';
    $_SESSION['lang'] = $lang;
}

$referer = $_SERVER['HTTP_REFERER'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';
$parsed = parse_url($referer);
$allowedHosts = [$host, 'localhost'];
if (!empty($referer) && isset($parsed['host']) && in_array($parsed['host'], $allowedHosts)) {
    header("Location: $referer");
} else {
    header("Location: index.html");
}
exit;
