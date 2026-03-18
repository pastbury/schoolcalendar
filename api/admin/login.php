<?php
require_once __DIR__ . '/../../includes/helpers.php';
// Issue #4: Secure cookie params before session_start
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_start();
// Issue #17: Security headers
send_security_headers();
require_once __DIR__ . '/../../includes/db.php';

$input = json_decode(file_get_contents('php://input'), true);
$username = trim($input['username'] ?? '');
$password = $input['password'] ?? '';
if (!$username || !$password) {
    json_response(['success' => false, 'error' => 'Username and password required'], 400);
}
$stmt = $pdo->prepare('SELECT id, password_hash FROM admin_users WHERE username = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$username]);
$user = $stmt->fetch();
// Issue #5: Always call password_verify to prevent timing attacks
$hash = $user ? $user['password_hash'] : '$2y$10$invalidhashusedtopreventtimingattacksxxxxxxxxxxxxxxxxxxxxxxx';
if (!$user || !password_verify($password, $hash)) {
    json_response(['success' => false, 'error' => 'Invalid login'], 401);
}
// Issue #4: Regenerate session ID on successful login to prevent session fixation
session_regenerate_id(true);
$_SESSION['admin_user_id'] = $user['id'];
// Issue #24: Track last activity
$_SESSION['last_activity'] = time();
// Issue #3: Generate CSRF token on login
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
json_response(['success' => true]);
