<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
session_start();
$input = json_decode(file_get_contents('php://input'), true);
$username = trim($input['username'] ?? '');
$password = $input['password'] ?? '';
if (!$username || !$password) {
    json_response(['success' => false, 'error' => 'Username and password required'], 400);
}
$stmt = $pdo->prepare('SELECT id, password_hash FROM admin_users WHERE username = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$username]);
$user = $stmt->fetch();
if (!$user || !password_verify($password, $user['password_hash'])) {
    json_response(['success' => false, 'error' => 'Invalid login'], 401);
}
$_SESSION['admin_user_id'] = $user['id'];
json_response(['success' => true]);