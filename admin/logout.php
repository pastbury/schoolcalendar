<?php
require_once __DIR__ . '/../includes/helpers.php';
// Issue #4: Secure cookie params before session_start
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_start();
// Issue #17: Security headers
send_security_headers();
session_unset();
session_destroy();
header('Location: /admin/login.php');
exit;
