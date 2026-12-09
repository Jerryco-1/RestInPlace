<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'cemetery_db');

// config/config.php

define('DB_HOST', $_ENV['DB_HOST']);
define('DB_NAME', $_ENV['DB_NAME']);
define('DB_USER', $_ENV['DB_USER']);
define('DB_PASS', $_ENV['DB_PASS']);

// Application settings
define('APP_NAME', 'Cemetery Reservation System');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/cemeterytest');

// Session lifetime (seconds)
define('SESSION_LIFETIME', 3600);

// ---- Google OAuth ----

define('GOOGLE_CLIENT_ID',     $_ENV['GOOGLE_CLIENT_ID']     ?? '');
define('GOOGLE_CLIENT_SECRET', $_ENV['GOOGLE_CLIENT_SECRET'] ?? '');
define('GOOGLE_REDIRECT_URI',  $_ENV['GOOGLE_REDIRECT_URI']  ?? BASE_URL . '/auth/google-callback.php');


// Timezone
date_default_timezone_set('Asia/Manila');
