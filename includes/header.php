<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
require_login();
$user = current_user();

$current_page = basename($_SERVER['PHP_SELF'], '.php');

function nav_link(string $href, string $icon, string $label): string {
    global $current_page;
    $file   = basename(parse_url($href, PHP_URL_PATH), '.php');
    $active = ($current_page === $file) ? ' active' : '';
    return "<a href=\"{$href}\" class=\"nav-link{$active}\">{$icon} {$label}</a>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($page_title ?? 'Dashboard') ?> — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<!-- ── Top navbar ── -->
<header class="topnav">
  <div class="topnav-brand">
    <span class="topnav-icon">⚰</span>
    <span class="topnav-name"><?= APP_NAME ?></span>
  </div>

  <nav class="topnav-links">
    <?= nav_link(BASE_URL . '/dashboard.php', '🏠', 'Dashboard') ?>

    <?php if (is_manager()): ?>
      <?= nav_link(BASE_URL . '/manager/plots.php',        '🗺', 'Plots') ?>
      <?= nav_link(BASE_URL . '/manager/reservations.php', '📋', 'Reservations') ?>
    <?php endif; ?>

    <?php if (is_admin()): ?>
      <?= nav_link(BASE_URL . '/admin/users.php', '👥', 'Users') ?>
      <?= nav_link(BASE_URL . '/admin/audit.php', '📜', 'Audit Log') ?>
    <?php endif; ?>
  </nav>

  <div class="topnav-user">
    <span class="topnav-username"><?= h($user['full_name']) ?></span>
    <span class="topnav-role"><?= ucfirst(h($user['role'])) ?></span>
    <a href="<?= BASE_URL ?>/logout.php" class="topnav-signout">⏏ Sign out</a>
  </div>
</header>

<!-- ── Page wrapper ── -->
<div class="page-wrap">
  <div class="page-content">
    <?= flash() ?>
