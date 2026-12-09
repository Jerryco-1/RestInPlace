<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

session_start_safe();

if (is_logged_in()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$error = '';
$info  = ($_GET['msg'] ?? '') === 'session_expired' ? 'Your session expired. Please sign in again.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (auth_login($username, $password)) {
        header('Location: ' . BASE_URL . '/dashboard.php');
        exit;
    }
    $error = 'Invalid username or password.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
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
    
 <!-- ADD THIS OUTSIDE THE FORM -->
    <hr>
    <a href="<?= BASE_URL ?>/auth/google-redirect.php"
       style="display:inline-block;padding:10px 16px;background:#4285F4;color:#fff;
              text-decoration:none;border-radius:4px;">
        Sign in with Google
    </a>

    <!-- Show error if Google login failed -->
    <?php if (($_GET['error'] ?? '') === 'oauth'): ?>
        <p style="color:red;">Google sign-in failed. Please try again.</p>
    <?php endif; ?>
    
  </div>
</div>


</body>
</html>

