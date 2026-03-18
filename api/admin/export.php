<?php
require_once __DIR__ . '/../../includes/helpers.php';
// Issue #16: Consistent auth pattern - require auth.php (which handles session_start)
require_once __DIR__ . '/../../includes/auth.php';
// Issue #17: Security headers
send_security_headers();
// db.php is already loaded transitively via auth.php -> db.php

if (empty($_SESSION['admin_user_id'])) {
    // Issue #18: Return JSON error instead of plain text when auth fails
    json_response(['success' => false, 'error' => 'Unauthorized'], 401);
}

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="events-export.csv"');
$output = fopen('php://output', 'w');
fputcsv($output, ['title', 'short_title', 'description', 'start_date', 'end_date', 'all_day', 'category', 'display_type', 'visibility', 'location_or_notes', 'is_featured', 'is_active']);
$stmt = $pdo->query('SELECT e.*, c.name AS category_name FROM events e JOIN categories c ON e.category_id = c.id ORDER BY e.start_date ASC');
while ($row = $stmt->fetch()) {
    fputcsv($output, [
        $row['title'],
        $row['short_title'],
        $row['description'],
        $row['start_date'],
        $row['end_date'],
        $row['all_day'] ? '1' : '0',
        $row['category_name'],
        $row['display_type'],
        $row['visibility'],
        $row['location_or_notes'],
        $row['is_featured'] ? '1' : '0',
        $row['is_active'] ? '1' : '0',
    ]);
}
exit;
