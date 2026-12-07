<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

session_start_safe();
require_login();
$page_title = 'Reservations';

$action = clean($_GET['action'] ?? 'list');
$id     = (int)($_GET['id'] ?? 0);
$error  = '';