<?php
require_once __DIR__ . '/../../includes/helpers.php';
// auth.php handles session_set_cookie_params + session_start + db.php
require_once __DIR__ . '/../../includes/auth.php';
// Issue #17: Security headers
send_security_headers();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Method not allowed'], 405);
}

$input = get_json_body();
$username = trim($input['username'] ?? '');
$password = $input['password'] ?? '';
if (!$username || !$password) {
    json_response(['success' => false, 'error' => 'Username and password required'], 400);
}
// login_admin handles: is_active check, timing-safe password_verify, session regeneration, CSRF token
if (!login_admin($username, $password)) {
    json_response(['success' => false, 'error' => 'Invalid login'], 401);
}
json_response(['success' => true]);
