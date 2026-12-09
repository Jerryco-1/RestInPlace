
<?php

// Load Composer autoloader
$autoload = __DIR__ . '/../vendor/autoload.php';

if (file_exists($autoload)) {
    require_once $autoload;

    // Load environment variables
    if (class_exists(\Dotenv\Dotenv::class)) {
        \Dotenv\Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();
    }
}

// Database configuration
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'cemetery_db');

// Application settings
define('APP_NAME', 'Cemetery Reservation System');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/RestInPlace');

// Session lifetime
define('SESSION_LIFETIME', 3600);

// Google OAuth
define('GOOGLE_CLIENT_ID', $_ENV['GOOGLE_CLIENT_ID'] ?? '');
define('GOOGLE_CLIENT_SECRET', $_ENV['GOOGLE_CLIENT_SECRET'] ?? '');
define(
    'GOOGLE_REDIRECT_URI',
    $_ENV['GOOGLE_REDIRECT_URI'] ?? BASE_URL . '/auth/google-callback.php'
);

// Timezone
date_default_timezone_set('Asia/Manila');
