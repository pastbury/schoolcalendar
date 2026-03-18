<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
session_start();
if (empty($_SESSION['admin_user_id'])) { json_response(['success'=>false,'error'=>'Unauthorized'],401);} 
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    $stmt = $pdo->query('SELECT e.*, c.name AS category_name, c.slug AS category_slug, c.colour AS category_colour FROM events e JOIN categories c ON e.category_id = c.id ORDER BY e.start_date ASC');
    json_response(['success'=>true,'data'=>$stmt->fetchAll()]);
}
$input = get_json_body();
if ($method === 'POST') {
    $fields = [
        'title','short_title','description','start_date','end_date','all_day','category_id','display_type','visibility','location_or_notes','is_featured','is_active'
    ];
    $values = [];
    foreach ($fields as $f) {
        if ($f === 'all_day' || $f === 'is_featured' || $f === 'is_active') {
            $values[] = !empty($input[$f]) ? 1 : 0;
        } else {
            $values[] = $input[$f] ?? null;
        }
    }
    $stmt = $pdo->prepare('INSERT INTO events (title, short_title, description, start_date, end_date, all_day, category_id, display_type, visibility, location_or_notes, is_featured, is_active, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())');
    $stmt->execute($values);
    json_response(['success'=>true,'id'=>$pdo->lastInsertId()]);
}
if ($method === 'PUT' && !empty($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare('UPDATE events SET title=?, short_title=?, description=?, start_date=?, end_date=?, all_day=?, category_id=?, display_type=?, visibility=?, location_or_notes=?, is_featured=?, is_active=?, updated_at=NOW() WHERE id=?');
    $stmt->execute([
        $input['title'] ?? '',
        $input['short_title'] ?? '',
        $input['description'] ?? '',
        $input['start_date'] ?? '',
        $input['end_date'] ?? '',
        !empty($input['all_day']) ? 1 : 0,
        intval($input['category_id'] ?? 0),
        $input['display_type'] ?? 'single_day',
        $input['visibility'] ?? 'public',
        $input['location_or_notes'] ?? '',
        !empty($input['is_featured']) ? 1 : 0,
        !empty($input['is_active']) ? 1 : 0,
        $id,
    ]);
    json_response(['success'=>true]);
}
if ($method === 'DELETE' && !empty($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare('DELETE FROM events WHERE id=?');
    $stmt->execute([$id]);
    json_response(['success'=>true]);
}
json_response(['success'=>false,'error'=>'Unsupported method'],405);