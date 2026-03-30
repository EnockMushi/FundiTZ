<?php
// includes/config.php - Configuration file for database and global settings
// Enock Made this site!

// Database connection settings
$db_host = 'localhost'; // Database host server
$db_name = 'fundi_tz';  // Database name
$db_user = 'root';      // Database username
$db_pass = '';          // Database password

// PDO options for error handling and fetching
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // Enable exceptions for errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Fetch rows as associative arrays
    PDO::ATTR_EMULATE_PREPARES => false, // Disable emulation for better security
];

try {
    // Create a new PDO instance for database connection
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, $options);
} catch (PDOException $e) {
    // Handle connection errors
    die('Database connection failed: ' . $e->getMessage()); // Stop execution and show error
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) session_start(); // Check session status

// Set default language if not set
if (!isset($_SESSION['lang'])) $_SESSION['lang'] = 'sw'; // Default to Swahili

// Get current language code
$lang_code = $_SESSION['lang'] ?? 'sw'; // Use session language or default

// Define the path to the language file
$lang_file = __DIR__ . '/../languages/' . $lang_code . '.php'; // Path construction

// Include the language file if it exists
if (file_exists($lang_file)) {
    include $lang_file; // Include selected language
} else {
    include __DIR__ . '/../languages/sw.php'; // Fallback to Swahili
}

// Translation helper function
function t($key) {
    global $lang; // Access global language array
    return $lang[$key] ?? $key; // Return translation or key if not found
}

// Define Base URL for asset linking
// This ensures styles and scripts load correctly from any subfolder
define('BASE_URL', '/FundiTZ'); // Root path of the project

// End of config.php
// Enock Made this site!
?>
