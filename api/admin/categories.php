<?php
require_once __DIR__ . '/../../includes/helpers.php';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_start();
// Issue #17: Security headers
send_security_headers();
require_once __DIR__ . '/../../includes/db.php';

if (empty($_SESSION['admin_user_id'])) {
    json_response(['success' => false, 'error' => 'Unauthorized'], 401);
}

// Issue #3: CSRF validation for non-GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET' &&
    ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '') !== ($_SESSION['csrf_token'] ?? '')) {
    json_response(['error' => 'Invalid CSRF token'], 403);
}

$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    // Issue #15: Safety cap of 500 records
    $stmt = $pdo->query('SELECT * FROM categories ORDER BY sort_order ASC, name ASC LIMIT 500');
    json_response(['success' => true, 'data' => $stmt->fetchAll()]);
}

$input = get_json_body();

if ($method === 'POST') {
    // Issue #10: Validate required fields not empty after trim
    $name = trim($input['name'] ?? '');
    $slug = trim($input['slug'] ?? '');
    if ($name === '') {
        json_response(['success' => false, 'error' => 'name is required'], 400);
    }
    if ($slug === '') {
        json_response(['success' => false, 'error' => 'slug is required'], 400);
    }
    // Issue #25: Validate slug format
    if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
        json_response(['success' => false, 'error' => 'slug must contain only lowercase letters, digits, and hyphens'], 400);
    }
    // Issue #9: Validate colour format
    $colour = $input['colour'] ?? '#2f54eb';
    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $colour)) {
        json_response(['success' => false, 'error' => 'colour must be a valid hex colour (#rrggbb)'], 400);
    }
    // Issue #22: Default sort_order as MAX(sort_order) + 10
    $default_sort = $pdo->query('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM categories')->fetchColumn();
    $sort_order = isset($input['sort_order']) ? intval($input['sort_order']) : intval($default_sort);

    $stmt = $pdo->prepare('INSERT INTO categories (name, slug, colour, description, visible_by_default, sort_order, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())');
    $stmt->execute([
        $name,
        $slug,
        $colour,
        $input['description'] ?? '',
        !empty($input['visible_by_default']) ? 1 : 0,
        $sort_order,
        !empty($input['is_active']) ? 1 : 0,
    ]);
    json_response(['success' => true, 'id' => $pdo->lastInsertId()]);
}

if ($method === 'PUT' && !empty($_GET['id'])) {
    $id = intval($_GET['id']);
    // Issue #10: Validate required fields not empty after trim
    $name = trim($input['name'] ?? '');
    $slug = trim($input['slug'] ?? '');
    if ($name === '') {
        json_response(['success' => false, 'error' => 'name is required'], 400);
    }
    if ($slug === '') {
        json_response(['success' => false, 'error' => 'slug is required'], 400);
    }
    // Issue #25: Validate slug format
    if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
        json_response(['success' => false, 'error' => 'slug must contain only lowercase letters, digits, and hyphens'], 400);
    }
    // Issue #9: Validate colour format
    $colour = $input['colour'] ?? '#2f54eb';
    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $colour)) {
        json_response(['success' => false, 'error' => 'colour must be a valid hex colour (#rrggbb)'], 400);
    }
    // Issue #22: Default sort_order as MAX + 10
    $default_sort = $pdo->query('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM categories')->fetchColumn();
    $sort_order = isset($input['sort_order']) ? intval($input['sort_order']) : intval($default_sort);

    $stmt = $pdo->prepare('UPDATE categories SET name=?, slug=?, colour=?, description=?, visible_by_default=?, sort_order=?, is_active=?, updated_at=NOW() WHERE id=?');
    $stmt->execute([
        $name,
        $slug,
        $colour,
        $input['description'] ?? '',
        !empty($input['visible_by_default']) ? 1 : 0,
        $sort_order,
        !empty($input['is_active']) ? 1 : 0,
        $id,
    ]);
    json_response(['success' => true]);
}

if ($method === 'DELETE' && !empty($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare('DELETE FROM categories WHERE id=?');
    $stmt->execute([$id]);
    json_response(['success' => true]);
}

json_response(['success' => false, 'error' => 'Unsupported method'], 405);
