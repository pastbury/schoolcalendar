<?php
// Issue #4: Secure session cookie params before session_start
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Strict',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
require_once __DIR__ . '/db.php';

// Issue #24: Session timeout constant (30 minutes)
define('SESSION_TIMEOUT', 1800);

function is_admin_logged_in() {
    if (empty($_SESSION['admin_user_id'])) {
        return false;
    }
    // Issue #24: Check session timeout
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        return false;
    }
    $_SESSION['last_activity'] = time();
    return true;
}

function require_admin() {
    if (!is_admin_logged_in()) {
        header('Location: /admin/login.php');
        exit;
    }
    // Issue #3: Ensure CSRF token exists for admin pages
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function get_admin_user() {
    global $pdo;
    if (!is_admin_logged_in()) return null;
    $stmt = $pdo->prepare('SELECT id, username FROM admin_users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['admin_user_id']]);
    $user = $stmt->fetch();
    // Issue #20: If user no longer exists in DB, destroy session
    if (!$user) {
        session_unset();
        session_destroy();
        return null;
    }
    return $user;
}

function login_admin($username, $password) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT id, password_hash FROM admin_users WHERE username = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    // Issue #5: Always call password_verify to prevent timing attacks
    $hash = $user ? $user['password_hash'] : '$2y$10$invalidhashusedtopreventtimingattacksxxxxxxxxxxxxxxxxxxxxxxx';
    if (!$user || !password_verify($password, $hash)) return false;
    // Issue #4: Regenerate session ID on login to prevent session fixation
    session_regenerate_id(true);
    $_SESSION['admin_user_id'] = $user['id'];
    // Issue #24: Set last activity timestamp
    $_SESSION['last_activity'] = time();
    // Issue #3: Generate CSRF token on login
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return true;
}

function logout_admin() {
    session_unset();
    session_destroy();
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
}
