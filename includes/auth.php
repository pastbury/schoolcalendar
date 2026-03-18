<?php
session_start();
require_once __DIR__ . '/db.php';

function is_admin_logged_in() {
    return !empty($_SESSION['admin_user_id']);
}

function require_admin() {
    if (!is_admin_logged_in()) {
        header('Location: /admin/login.php');
        exit;
    }
}

function get_admin_user() {
    global $pdo;
    if (!is_admin_logged_in()) return null;
    $stmt = $pdo->prepare('SELECT id, username FROM admin_users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['admin_user_id']]);
    return $stmt->fetch();
}

function login_admin($username, $password) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT id, password_hash FROM admin_users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if (!$user) return false;
    if (!password_verify($password, $user['password_hash'])) return false;
    $_SESSION['admin_user_id'] = $user['id'];
    return true;
}

function logout_admin() {
    session_unset();
    session_destroy();
}
