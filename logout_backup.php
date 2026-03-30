<?php
// logout.php - Handles user logout
// Enock Made this site!

// Include configuration file to access session settings
require_once __DIR__ . '/includes/config.php';

// Start the session if it hasn't been started already
// config.php usually starts it, but good to be safe
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Unset all session variables
$_SESSION = [];

// Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to the login page
header('Location: ' . BASE_URL . '/login.php');
exit;
?>
