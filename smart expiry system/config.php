<?php
/**
 * Smart Inventory and Expiry Tracker - Configuration
 * Database: MariaDB 10.4.32
 */

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'smart_inventory');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application settings
define('APP_NAME', 'Smart Expiry Tracker');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/smart%20expiry%20system/');
define('TIMEZONE', 'Africa/Lagos');
define('SESSION_LIFETIME', 7200); // 2 hours

// Alert thresholds
define('DEFAULT_EXPIRY_THRESHOLD', 7); // days

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set(TIMEZONE);

// Session configuration
ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
ini_set('session.cookie_lifetime', SESSION_LIFETIME);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection using PDO
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET . " COLLATE utf8mb4_unicode_ci"
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

