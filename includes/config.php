<?php
// includes/config.php - Configuration file for database and global settings

// Load .env file if it exists
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if (!empty($key)) {
                putenv("$key=$value");
                $_ENV[$key] = $value;
            }
        }
    }
} elseif (getenv('APP_ENV') === 'development') {
    error_log('Warning: .env file not found. Using default configuration values.');
}

// Database connection settings (from env vars or defaults)
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_name = getenv('DB_NAME') ?: 'fundi_tz';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';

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
    error_log('Database connection failed: ' . $e->getMessage());
    die('Service unavailable. Please contact the administrator.');
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => (int)(getenv('SESSION_LIFETIME') ?: 7200),
        'path' => '/',
        'domain' => '',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_name('FUNDITZ_SESSION');
    session_start();
}

// Environment-based error reporting
$isDev = getenv('APP_ENV') === 'development';
error_reporting($isDev ? E_ALL : 0);
ini_set('display_errors', $isDev ? '1' : '0');

// Set default language if not set
if (!isset($_SESSION['lang'])) $_SESSION['lang'] = 'sw'; // Default to Swahili

// Get current language code
$lang_code = $_SESSION['lang'] ?? 'sw';

// Load translations from single JSON source
$lang = [];
$jsonFile = __DIR__ . '/../languages/translations.json';
if (file_exists($jsonFile)) {
    $allTranslations = json_decode(file_get_contents($jsonFile), true);
    if (isset($allTranslations[$lang_code])) {
        $lang = $allTranslations[$lang_code];
    } elseif (isset($allTranslations['sw'])) {
        $lang = $allTranslations['sw'];
    }
}

// Translation helper function
function t($key) {
    global $lang;
    return $lang[$key] ?? $key;
}

// Define Base URL for asset linking
$appUrl = getenv('APP_URL');
if (!empty($appUrl)) {
    define('BASE_URL', rtrim($appUrl, '/'));
} else {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
    $projectRoot = str_replace('\\', '/', __DIR__ . '/..');
    $basePath = str_replace($docRoot, '', $projectRoot);
    define('BASE_URL', rtrim($protocol . '://' . $host . $basePath, '/'));
}

// End of config.php
?>
