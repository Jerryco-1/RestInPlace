<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

session_start_safe();

function oauth_fail(): never {
    header('Location: ' . BASE_URL . '/index.php?error=oauth');
    exit;
}

if (empty($_GET['state']) || empty($_SESSION['oauth_state'])
    || !hash_equals($_SESSION['oauth_state'], $_GET['state'])) {
    oauth_fail();
}
unset($_SESSION['oauth_state']);
if (empty($_GET['code'])) oauth_fail();

try {
    $client = new Google\Client();
    $client->setClientId(GOOGLE_CLIENT_ID);
    $client->setClientSecret(GOOGLE_CLIENT_SECRET);
    $client->setRedirectUri(GOOGLE_REDIRECT_URI);

    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    if (isset($token['error'])) throw new Exception($token['error']);

    $payload = $client->verifyIdToken();
    if (!$payload || empty($payload['email_verified'])) throw new Exception('Unverified account');

    $googleId = $payload['sub'];
    $email    = $payload['email'];
    $avatar   = $payload['picture'] ?? null;

    // 1) already linked?
    $user = db_fetch_one('SELECT * FROM users WHERE google_id=? LIMIT 1', [$googleId]);

    // 2) existing local account with the same email -> link it
    if (!$user) {
        $user = db_fetch_one('SELECT * FROM users WHERE email=? LIMIT 1', [$email]);
        if ($user) {
            db_query('UPDATE users SET google_id=?, auth_provider="google", avatar_url=? WHERE id=?',
                     [$googleId, $avatar, $user['id']]);
        }
    }

    // 3) no matching account -> not allowed (staff-only system)
    if (!$user || !$user['is_active']) oauth_fail();

    session_regenerate_id(true);
    $_SESSION['user_id']    = (int)$user['id'];
    $_SESSION['username']   = $user['username'];
    $_SESSION['full_name']  = $user['full_name'];
    $_SESSION['role']       = $user['role'];
    $_SESSION['login_time'] = time();

    audit_log('login', 'auth', 'User logged in via Google');
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;

} catch (Throwable $e) {
    error_log('Google OAuth: ' . $e->getMessage());
    oauth_fail();
}