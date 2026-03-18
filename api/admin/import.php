<?php
require_once __DIR__ . '/../../includes/db.php';
session_start();
if (empty($_SESSION['admin_user_id'])) { json_response(['success'=>false,'error'=>'Unauthorized'],401); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { json_response(['success'=>false,'error'=>'Use POST with file'],405); }
if (empty($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
    json_response(['success'=>false,'error'=>'CSV upload failed'],400);
}
$rows = [];
$handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
if (!$handle) { json_response(['success'=>false,'error'=>'Could not read CSV file'],400); }
$headers = fgetcsv($handle);
$required = ['title','short_title','description','start_date','end_date','all_day','category','display_type','visibility','location_or_notes','is_featured'];
if (!$headers || array_diff($required, $headers)) {
    json_response(['success'=>false,'error'=>'CSV header should include: '.implode(', ', $required)],400);
}
$map = array_flip($headers);
$errors = [];
$inserted = 0;
while (($line = fgetcsv($handle)) !== false) {
    if (count(array_filter($line)) === 0) continue;
    $row = [];
    foreach ($required as $col) {
        $row[$col] = trim($line[$map[$col]] ?? '');
    }
    $lineNo = $inserted + 2;
    if (!$row['title'] || !$row['start_date'] || !$row['end_date'] || !$row['category']) {
        $errors[] = "Row $lineNo: missing required field";
        continue;
    }
    $categoryStmt = $pdo->prepare('SELECT id FROM categories WHERE name = ? LIMIT 1');
    $categoryStmt->execute([$row['category']]);
    $cat = $categoryStmt->fetch();
    if (!$cat) {
        $errors[] = "Row $lineNo: category not found - {$row['category']}";
        continue;
    }
    $stmt = $pdo->prepare('INSERT INTO events (title, short_title, description, start_date, end_date, all_day, category_id, display_type, visibility, location_or_notes, is_featured, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())');
    $stmt->execute([
        $row['title'], $row['short_title'], $row['description'], $row['start_date'], $row['end_date'], $row['all_day'] === '1' ? 1 : 0, $cat['id'], $row['display_type'] ?: 'single_day', $row['visibility'] ?: 'public', $row['location_or_notes'], $row['is_featured'] === '1' ? 1 : 0
    ]);
    $inserted++;
}
fclose($handle);
json_response(['success'=>true,'inserted'=>$inserted,'errors'=>$errors]);