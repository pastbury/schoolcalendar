<?php
require_once __DIR__ . '/../../includes/helpers.php';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_start();
send_security_headers();

if (empty($_SESSION['admin_user_id'])) {
    json_response(['success' => false, 'error' => 'Unauthorized'], 401);
}

// Ensure CSRF token exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

json_response(['success' => true, 'csrf_token' => $_SESSION['csrf_token']]);
