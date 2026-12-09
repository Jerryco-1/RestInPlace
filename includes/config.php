<?php
// Load .env if Composer's autoloader exists (optional)
$autoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
    Dotenv\Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();
}

// Database configuration (falls back to XAMPP defaults)
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'cemetery_db');

// Application settings
define('APP_NAME', 'Cemetery Reservation System');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/Restinplace');

// Session lifetime (seconds)
define('SESSION_LIFETIME', 3600);

// Timezone
date_default_timezone_set('Asia/Manila');