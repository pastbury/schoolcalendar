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
    $query .= ' AND (e.title LIKE ? OR e.short_title LIKE ? OR e.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$today = (new DateTime())->format('Y-m-d');
if ($upcoming) {
    $query .= ' AND e.end_date >= ?';
    $params[] = $today;
}

if (!$include_past) {
    $query .= ' AND e.end_date >= ?';
    $params[] = $today;
}

if ($from) {
    $query .= ' AND e.start_date >= ?';
    $params[] = $from;
}
if ($to) {
    $query .= ' AND e.start_date <= ?';
    $params[] = $to;
}

$query .= ' ORDER BY e.start_date ASC, e.end_date ASC';
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$events = $stmt->fetchAll();
json_response(['success' => true, 'data' => $events]);
