<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

session_start_safe();

// Already logged in → go to dashboard
if (is_logged_in()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$error = '';



if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$password) {
        $error = 'Please enter both username and password.';
    } elseif (!auth_login($username, $password)) {
        $error = 'Invalid username or password, or account is inactive.';
    } else {
        header('Location: ' . BASE_URL . '/dashboard.php');
        exit;
    }
}



$msg_map = [
    'session_expired' => 'Your session expired. Please log in again.',
];
$info = $msg_map[$_GET['msg'] ?? ''] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-box">
    <div class="login-logo">
      <h1>⚰ <?= APP_NAME ?></h1>
      <p>Sign in to continue</p>
    </div>

    

    <?php if ($info): ?>
      <div class="alert alert-warning"><?= h($info) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= h($error) ?></div>
    <?php endif; ?>

    

    <form method="post" autocomplete="off">
      <div class="form-group mb-2">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="<?= h($_POST['username'] ?? '') ?>"
               required autofocus placeholder="Enter username">
      </div>

      <div class="form-group mb-2">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required placeholder="Enter password">
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:8px;">
        Sign In
      </button>
    </form>

    

    <p class="text-muted mt-2" style="text-align:center;font-size:11px;">
      Default credentials: <strong>admin</strong> / <strong>admin123</strong>
    </p>
  </div>
</div>
</body>
</html>