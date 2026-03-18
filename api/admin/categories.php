<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
session_start();
if (empty($_SESSION['admin_user_id'])) { json_response(['success'=>false,'error'=>'Unauthorized'],401);} 
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    $stmt = $pdo->query('SELECT * FROM categories ORDER BY sort_order ASC, name ASC');
    json_response(['success'=>true,'data'=>$stmt->fetchAll()]);
}
$input = get_json_body();
if ($method === 'POST') {
    $stmt = $pdo->prepare('INSERT INTO categories (name, slug, colour, description, visible_by_default, sort_order, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())');
    $stmt->execute([
        $input['name'] ?? '',
        $input['slug'] ?? '',
        $input['colour'] ?? '#2f54eb',
        $input['description'] ?? '',
        !empty($input['visible_by_default']) ? 1 : 0,
        intval($input['sort_order'] ?? 100),
        !empty($input['is_active']) ? 1 : 0,
    ]);
    json_response(['success'=>true,'id'=>$pdo->lastInsertId()]);
}
if ($method === 'PUT' && !empty($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare('UPDATE categories SET name=?, slug=?, colour=?, description=?, visible_by_default=?, sort_order=?, is_active=?, updated_at=NOW() WHERE id=?');
    $stmt->execute([
        $input['name'] ?? '',
        $input['slug'] ?? '',
        $input['colour'] ?? '#2f54eb',
        $input['description'] ?? '',
        !empty($input['visible_by_default'])?1:0,
        intval($input['sort_order'] ?? 100),
        !empty($input['is_active'])?1:0,
        $id,
    ]);
    json_response(['success'=>true]);
}
if ($method === 'DELETE' && !empty($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare('DELETE FROM categories WHERE id=?');
    $stmt->execute([$id]);
    json_response(['success'=>true]);
}
json_response(['success'=>false,'error'=>'Unsupported method'],405);