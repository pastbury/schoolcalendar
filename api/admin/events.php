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

// Issue #8: Allowed ENUM values
$allowed_display_types = ['single_day', 'date_range', 'recurring_annual'];
$allowed_visibility = ['public', 'private'];

$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    // Issue #15: Safety cap of 500 records
    $stmt = $pdo->query('SELECT e.*, c.name AS category_name, c.slug AS category_slug, c.colour AS category_colour FROM events e JOIN categories c ON e.category_id = c.id ORDER BY e.start_date ASC LIMIT 500');
    json_response(['success' => true, 'data' => $stmt->fetchAll()]);
}

$input = get_json_body();

if ($method === 'POST') {
    // Issue #10: Validate required fields not empty after trim
    $title = trim($input['title'] ?? '');
    if ($title === '') {
        json_response(['success' => false, 'error' => 'title is required'], 400);
    }
    // Issue #7: Validate dates
    $start_date = trim($input['start_date'] ?? '');
    $end_date = trim($input['end_date'] ?? '');
    $sd = DateTime::createFromFormat('Y-m-d', $start_date);
    $ed = DateTime::createFromFormat('Y-m-d', $end_date);
    if (!$sd || $sd->format('Y-m-d') !== $start_date) {
        json_response(['success' => false, 'error' => 'Invalid start_date, expected YYYY-MM-DD'], 400);
    }
    if (!$ed || $ed->format('Y-m-d') !== $end_date) {
        json_response(['success' => false, 'error' => 'Invalid end_date, expected YYYY-MM-DD'], 400);
    }
    if ($ed < $sd) {
        json_response(['success' => false, 'error' => 'end_date must be >= start_date'], 400);
    }
    // Issue #8: Validate ENUM fields
    $display_type = $input['display_type'] ?? 'single_day';
    if (!in_array($display_type, $allowed_display_types, true)) {
        json_response(['success' => false, 'error' => 'Invalid display_type'], 400);
    }
    $visibility = $input['visibility'] ?? 'public';
    if (!in_array($visibility, $allowed_visibility, true)) {
        json_response(['success' => false, 'error' => 'Invalid visibility'], 400);
    }
    // Issue #27: Validate category_id exists
    $category_id = intval($input['category_id'] ?? 0);
    if ($category_id < 1) {
        json_response(['success' => false, 'error' => 'category_id is required'], 400);
    }
    $catCheck = $pdo->prepare('SELECT id FROM categories WHERE id = ? LIMIT 1');
    $catCheck->execute([$category_id]);
    if (!$catCheck->fetch()) {
        json_response(['success' => false, 'error' => 'category_id does not exist'], 400);
    }

    $fields = [
        'title', 'short_title', 'description', 'start_date', 'end_date', 'all_day',
        'category_id', 'display_type', 'visibility', 'location_or_notes', 'is_featured', 'is_active'
    ];
    $values = [
        $title,
        $input['short_title'] ?? null,
        $input['description'] ?? null,
        $start_date,
        $end_date,
        !empty($input['all_day']) ? 1 : 0,
        $category_id,
        $display_type,
        $visibility,
        $input['location_or_notes'] ?? null,
        !empty($input['is_featured']) ? 1 : 0,
        !empty($input['is_active']) ? 1 : 0,
    ];
    $stmt = $pdo->prepare('INSERT INTO events (title, short_title, description, start_date, end_date, all_day, category_id, display_type, visibility, location_or_notes, is_featured, is_active, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())');
    $stmt->execute($values);
    json_response(['success' => true, 'id' => $pdo->lastInsertId()]);
}

if ($method === 'PUT' && !empty($_GET['id'])) {
    $id = intval($_GET['id']);
    // Issue #10: Validate required fields not empty after trim
    $title = trim($input['title'] ?? '');
    if ($title === '') {
        json_response(['success' => false, 'error' => 'title is required'], 400);
    }
    // Issue #7: Validate dates
    $start_date = trim($input['start_date'] ?? '');
    $end_date = trim($input['end_date'] ?? '');
    $sd = DateTime::createFromFormat('Y-m-d', $start_date);
    $ed = DateTime::createFromFormat('Y-m-d', $end_date);
    if (!$sd || $sd->format('Y-m-d') !== $start_date) {
        json_response(['success' => false, 'error' => 'Invalid start_date, expected YYYY-MM-DD'], 400);
    }
    if (!$ed || $ed->format('Y-m-d') !== $end_date) {
        json_response(['success' => false, 'error' => 'Invalid end_date, expected YYYY-MM-DD'], 400);
    }
    if ($ed < $sd) {
        json_response(['success' => false, 'error' => 'end_date must be >= start_date'], 400);
    }
    // Issue #8: Validate ENUM fields
    $display_type = $input['display_type'] ?? 'single_day';
    if (!in_array($display_type, $allowed_display_types, true)) {
        json_response(['success' => false, 'error' => 'Invalid display_type'], 400);
    }
    $visibility = $input['visibility'] ?? 'public';
    if (!in_array($visibility, $allowed_visibility, true)) {
        json_response(['success' => false, 'error' => 'Invalid visibility'], 400);
    }
    // Issue #27: Validate category_id exists
    $category_id = intval($input['category_id'] ?? 0);
    if ($category_id < 1) {
        json_response(['success' => false, 'error' => 'category_id is required'], 400);
    }
    $catCheck = $pdo->prepare('SELECT id FROM categories WHERE id = ? LIMIT 1');
    $catCheck->execute([$category_id]);
    if (!$catCheck->fetch()) {
        json_response(['success' => false, 'error' => 'category_id does not exist'], 400);
    }

    $stmt = $pdo->prepare('UPDATE events SET title=?, short_title=?, description=?, start_date=?, end_date=?, all_day=?, category_id=?, display_type=?, visibility=?, location_or_notes=?, is_featured=?, is_active=?, updated_at=NOW() WHERE id=?');
    $stmt->execute([
        $title,
        $input['short_title'] ?? '',
        $input['description'] ?? '',
        $start_date,
        $end_date,
        !empty($input['all_day']) ? 1 : 0,
        $category_id,
        $display_type,
        $visibility,
        $input['location_or_notes'] ?? '',
        !empty($input['is_featured']) ? 1 : 0,
        !empty($input['is_active']) ? 1 : 0,
        $id,
    ]);
    json_response(['success' => true]);
}

if ($method === 'DELETE' && !empty($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare('DELETE FROM events WHERE id=?');
    $stmt->execute([$id]);
    json_response(['success' => true]);
}

json_response(['success' => false, 'error' => 'Unsupported method'], 405);
