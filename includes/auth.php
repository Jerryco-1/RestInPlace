<?php
require_once __DIR__ . '/db.php';

function session_start_safe(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => false,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}

function auth_login(string $username, string $password): bool {
    $user = db_fetch_one(
        'SELECT id, username, password, full_name, role, is_active FROM users WHERE username = ?',
        [$username]
    );
    if (!$user || !$user['is_active']) return false;
    if (!password_verify($password, $user['password'])) return false;

    $_SESSION['user_id']    = $user['id'];
    $_SESSION['username']   = $user['username'];
    $_SESSION['full_name']  = $user['full_name'];
    $_SESSION['role']       = $user['role'];
    $_SESSION['login_time'] = time();

    audit_log('login', 'auth', 'User logged in');
    return true;
}

function auth_logout(): void {
    session_start_safe();
    // Only audit if session has a valid user_id
    if (!empty($_SESSION['user_id'])) {
        audit_log('logout', 'auth', 'User logged out');
    }
    $_SESSION = [];
    session_destroy();
}

function is_logged_in(): bool {
    session_start_safe();
    if (empty($_SESSION['user_id'])) return false;
    if (time() - ($_SESSION['login_time'] ?? 0) > SESSION_LIFETIME) {
        // Expired — just clear and return false without writing an audit entry
        $_SESSION = [];
        session_destroy();
        return false;
    }
    return true;
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: ' . BASE_URL . '/index.php?msg=session_expired');
        exit;
    }
}

function require_role(string $role): void {
    require_login();
    if ($_SESSION['role'] !== $role) {
        header('Location: ' . BASE_URL . '/dashboard.php?err=unauthorized');
        exit;
    }
}

function current_user(): array {
    return [
        'id'        => $_SESSION['user_id']   ?? 0,
        'username'  => $_SESSION['username']  ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'role'      => $_SESSION['role']      ?? '',
    ];
}

function is_admin(): bool {
    return ($_SESSION['role'] ?? '') === 'admin';
}

function is_manager(): bool {
    return in_array($_SESSION['role'] ?? '', ['admin', 'manager'], true);
}

function audit_log(string $action, string $module, string $description = ''): void {
    if (empty($_SESSION['user_id'])) return;

    // Verify the user still exists in the DB to avoid FK constraint violations
    // from stale sessions pointing to deleted/non-existent users
    $exists = db_fetch_one('SELECT id FROM users WHERE id = ?', [(int)$_SESSION['user_id']]);
    if (!$exists) {
        // Stale session — silently clear it
        $_SESSION = [];
        return;
    }

    db_query(
        'INSERT INTO audit_log (user_id, username, action, module, description, ip_address) VALUES (?,?,?,?,?,?)',
        [
            (int)$_SESSION['user_id'],
            $_SESSION['username'] ?? '',
            $action,
            $module,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? '',
        ]
    );
}
