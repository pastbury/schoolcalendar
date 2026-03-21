<?php
require_once __DIR__ . '/../../includes/helpers.php';
// Issue #16: Consistent auth pattern - require auth.php (which handles session_start)
require_once __DIR__ . '/../../includes/auth.php';
// Issue #17: Security headers
send_security_headers();
// db.php is already loaded transitively via auth.php -> db.php

if (empty($_SESSION['admin_user_id'])) {
    json_response(['success' => false, 'error' => 'Unauthorized'], 401);
}

// Issue #3: CSRF validation
if ($_SERVER['REQUEST_METHOD'] !== 'GET' &&
    ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '') !== ($_SESSION['csrf_token'] ?? '')) {
    json_response(['error' => 'Invalid CSRF token'], 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Use POST with file'], 405);
}
if (empty($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
    json_response(['success' => false, 'error' => 'CSV upload failed'], 400);
}
if ($_FILES['csv_file']['size'] > 2 * 1024 * 1024) {
    json_response(['success' => false, 'error' => 'CSV file must be 2 MB or smaller'], 413);
}

// Issue #8/#26: Allowed ENUM values
$allowed_display_types = ['single_day', 'date_range', 'recurring_annual'];
$allowed_visibility = ['public', 'private'];

$rows = [];
$handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
if (!$handle) {
    json_response(['success' => false, 'error' => 'Could not read CSV file'], 400);
}
// Strip UTF-8 BOM if present (common with Excel-exported CSVs)
$bom = fread($handle, 3);
if ($bom !== "\xEF\xBB\xBF") {
    rewind($handle);
}
$headers = fgetcsv($handle);
if ($headers) {
    $headers = array_map('trim', $headers);
}
$required = ['title', 'short_title', 'description', 'start_date', 'end_date', 'all_day', 'category', 'display_type', 'visibility', 'is_featured'];
if (!$headers || array_diff($required, $headers)) {
    json_response(['success' => false, 'error' => 'CSV header should include: ' . implode(', ', $required)], 400);
}
$map = array_flip($headers);
$errors = [];
$inserted = 0;
$lineNo = 1;

// Pre-load all categories into a name → id map to avoid N+1 queries per row
$catRows = $pdo->query('SELECT id, name FROM categories')->fetchAll();
$catMap = array_column($catRows, 'id', 'name');

while (($line = fgetcsv($handle)) !== false) {
    $lineNo++;
    if (count(array_filter($line)) === 0) continue;
    $row = [];
    // Issue #12: Check isset before accessing $line[$map[$col]]
    $missing_cols = [];
    foreach ($required as $col) {
        if (!isset($map[$col]) || !isset($line[$map[$col]])) {
            $missing_cols[] = $col;
        } else {
            $row[$col] = trim($line[$map[$col]]);
        }
    }
    if (!empty($missing_cols)) {
        $errors[] = "Row $lineNo: missing columns: " . implode(', ', $missing_cols);
        continue;
    }

    if (!$row['title'] || !$row['start_date'] || !$row['end_date'] || !$row['category']) {
        $errors[] = "Row $lineNo: missing required field";
        continue;
    }

    // Issue #8/#26: Validate ENUM fields
    $display_type = $row['display_type'] ?: 'single_day';
    if (!in_array($display_type, $allowed_display_types, true)) {
        $errors[] = "Row $lineNo: invalid display_type '{$display_type}'";
        continue;
    }
    $visibility = $row['visibility'] ?: 'public';
    if (!in_array($visibility, $allowed_visibility, true)) {
        $errors[] = "Row $lineNo: invalid visibility '{$visibility}'";
        continue;
    }

    // Issue #7: Validate date formats
    $sd = DateTime::createFromFormat('Y-m-d', $row['start_date']);
    $ed = DateTime::createFromFormat('Y-m-d', $row['end_date']);
    if (!$sd || $sd->format('Y-m-d') !== $row['start_date']) {
        $errors[] = "Row $lineNo: invalid start_date '{$row['start_date']}'";
        continue;
    }
    if (!$ed || $ed->format('Y-m-d') !== $row['end_date']) {
        $errors[] = "Row $lineNo: invalid end_date '{$row['end_date']}'";
        continue;
    }
    if ($ed < $sd) {
        $errors[] = "Row $lineNo: end_date must be >= start_date";
        continue;
    }

    $catId = $catMap[$row['category']] ?? null;
    if ($catId === null) {
        $errors[] = "Row $lineNo: category not found - {$row['category']}";
        continue;
    }
    $stmt = $pdo->prepare('INSERT INTO events (title, short_title, description, start_date, end_date, all_day, category_id, display_type, visibility, is_featured, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())');
    $stmt->execute([
        $row['title'],
        $row['short_title'],
        $row['description'],
        $row['start_date'],
        $row['end_date'],
        $row['all_day'] === '1' ? 1 : 0,
        $catId,
        $display_type,
        $visibility,
        $row['is_featured'] === '1' ? 1 : 0,
    ]);
    $inserted++;
}
fclose($handle);

// Issue #11: Return 422 if nothing inserted but errors exist
if ($inserted === 0 && !empty($errors)) {
    json_response(['success' => false, 'error' => 'No rows were imported', 'errors' => $errors], 422);
}

json_response(['success' => true, 'inserted' => $inserted, 'errors' => $errors]);
