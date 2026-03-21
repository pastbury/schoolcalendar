<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
// Issue #17: Security headers
send_security_headers();

$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$from = isset($_GET['from']) ? trim($_GET['from']) : null;
$to = isset($_GET['to']) ? trim($_GET['to']) : null;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$upcoming = isset($_GET['upcoming']) ? filter_var($_GET['upcoming'], FILTER_VALIDATE_BOOLEAN) : false;
$include_past = isset($_GET['include_past']) ? filter_var($_GET['include_past'], FILTER_VALIDATE_BOOLEAN) : false;

$query = 'SELECT e.*, c.name AS category_name, c.slug AS category_slug, c.colour AS category_colour FROM events e JOIN categories c ON e.category_id = c.id WHERE e.is_active = 1 AND e.visibility = \'public\'';
$params = [];

if ($category !== '') {
    $query .= ' AND c.slug = ?';
    $params[] = $category;
}

if ($search !== '') {
    // Escape SQL LIKE wildcards so % and _ are treated as literals
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
    $query .= ' AND (e.title LIKE ? OR e.short_title LIKE ? OR e.description LIKE ?)';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$today = (new DateTime())->format('Y-m-d');
// Merge $upcoming and $include_past into a single condition to avoid duplicate params
if ($upcoming || !$include_past) {
    $query .= ' AND e.end_date >= ?';
    $params[] = $today;
}

if ($from) {
    // Validate before passing to SQL so MySQL doesn't silently coerce bad values
    $fromDate = DateTime::createFromFormat('Y-m-d', $from);
    if (!$fromDate || $fromDate->format('Y-m-d') !== $from) {
        json_response(['success' => false, 'error' => 'Invalid from date'], 400);
    }
    $query .= ' AND e.start_date >= ?';
    $params[] = $from;
}
if ($to) {
    $toDate = DateTime::createFromFormat('Y-m-d', $to);
    if (!$toDate || $toDate->format('Y-m-d') !== $to) {
        json_response(['success' => false, 'error' => 'Invalid to date'], 400);
    }
    $query .= ' AND e.start_date <= ?';
    $params[] = $to;
}

$query .= ' ORDER BY e.start_date ASC, e.end_date ASC LIMIT 1000';
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$events = $stmt->fetchAll();
json_response(['success' => true, 'data' => $events]);
