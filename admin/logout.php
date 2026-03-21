<?php
require_once __DIR__ . '/../includes/helpers.php';
// Issue #4: Secure cookie params before session_start
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Strict',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
// Issue #17: Security headers
send_security_headers();
session_unset();
session_destroy();
setcookie(session_name(), '', [
    'expires'  => time() - 3600,
    'path'     => '/',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Strict',
]);
header('Location: /admin/login.php');
exit;
