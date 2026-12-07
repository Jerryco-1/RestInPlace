<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

session_start_safe();
$page_title = 'Dashboard';

// ── Stats ────────────────────────────────────────────────────
$plot_stats = db_fetch_one('
    SELECT
        SUM(status = "available")  AS available,
        SUM(status = "reserved")   AS reserved,
        SUM(status = "occupied")   AS occupied
    FROM plots
');

$recent_reservations = db_fetch_all('
    SELECT r.id, r.reservation_no, r.reservation_date, r.status, r.total_amount, r.balance,
           c.full_name AS client_name, p.plot_code
    FROM   reservations r
    JOIN   clients c ON c.id = r.client_id
    JOIN   plots   p ON p.id = r.plot_id
    ORDER  BY r.created_at DESC
    LIMIT  10
');

require __DIR__ . '/includes/header.php';
?>