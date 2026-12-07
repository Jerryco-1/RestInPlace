<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

session_start_safe();
require_role('admin');
$page_title = 'Audit Log';

$f_user    = clean($_GET['user']   ?? '');
$f_module  = clean($_GET['module'] ?? '');
$f_date    = clean($_GET['date']   ?? '');

$page     = max(1, (int)($_GET['p'] ?? 1));
$per_page = 50;
$offset   = ($page - 1) * $per_page;

$where = '1=1'; $params = [];
if ($f_user)   { $where .= ' AND username LIKE ?'; $params[] = '%'.$f_user.'%'; }
if ($f_module) { $where .= ' AND module=?'; $params[] = $f_module; }
if ($f_date)   { $where .= ' AND DATE(created_at)=?'; $params[] = $f_date; }

$total_row = db_fetch_one("SELECT COUNT(*) AS cnt FROM audit_log WHERE {$where}", $params);
$total = (int)($total_row['cnt'] ?? 0);
$pages = max(1, (int)ceil($total / $per_page));

$logs = db_fetch_all("SELECT * FROM audit_log WHERE {$where} ORDER BY created_at DESC LIMIT {$per_page} OFFSET {$offset}", $params);

$modules = db_fetch_all('SELECT DISTINCT module FROM audit_log ORDER BY module');

require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div><h2>Audit Log</h2><p>Full history of all system actions.</p></div>
</div>