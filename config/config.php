<?php
/**
 * TrashWise Global Configuration
 */

// Environment: 'development' | 'production'
define('APP_ENV', 'development');
define('APP_NAME', 'TrashWise');
define('APP_VERSION', '1.0.0');

// config/config.php
define('BASE_URL', '/TrashWise-2.0');

// Database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'trashwise');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Upload limits (bytes)
define('MAX_IMAGE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

// Barangay configuration
define('BARANGAY_NAME', 'Barangay Cadulawan');
define('MUNICIPALITY', 'Minglanilla, Cebu');
define('TOTAL_PUROKS', 18);

// Session lifetime (seconds)
define('SESSION_LIFETIME', 3600);

// Timezone
date_default_timezone_set('Asia/Manila');

// Error reporting
if (APP_ENV === 'development') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}

// Log file for errors
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../logs/error.log');