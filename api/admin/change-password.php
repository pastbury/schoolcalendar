<?php
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
send_security_headers();

if (empty($_SESSION['admin_user_id'])) {
    json_response(['success' => false, 'error' => 'Unauthorized'], 401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Method not allowed'], 405);
}
if (($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '') !== ($_SESSION['csrf_token'] ?? '')) {
    json_response(['success' => false, 'error' => 'Invalid CSRF token'], 403);
}

$input = get_json_body();
$current  = $input['current_password'] ?? '';
$new      = $input['new_password'] ?? '';
$confirm  = $input['confirm_password'] ?? '';

if (!$current || !$new || !$confirm) {
    json_response(['success' => false, 'error' => 'All fields are required'], 400);
}
if ($new !== $confirm) {
    json_response(['success' => false, 'error' => 'New passwords do not match'], 400);
}
if (strlen($new) < 8) {
    json_response(['success' => false, 'error' => 'New password must be at least 8 characters'], 400);
}

$stmt = $pdo->prepare('SELECT password_hash FROM admin_users WHERE id = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$_SESSION['admin_user_id']]);
$user = $stmt->fetch();

if (!$user || !password_verify($current, $user['password_hash'])) {
    json_response(['success' => false, 'error' => 'Current password is incorrect'], 403);
}

$hash = password_hash($new, PASSWORD_DEFAULT);
$stmt = $pdo->prepare('UPDATE admin_users SET password_hash = ?, updated_at = NOW() WHERE id = ?');
$stmt->execute([$hash, $_SESSION['admin_user_id']]);

json_response(['success' => true]);
