<?php
require_once __DIR__ . '/../../includes/db.php';
session_start();
if (empty($_SESSION['admin_user_id'])) { http_response_code(401); echo 'Unauthorized'; exit; }
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="events-export.csv"');
$output = fopen('php://output', 'w');
fputcsv($output, ['title','short_title','description','start_date','end_date','all_day','category','display_type','visibility','location_or_notes','is_featured','is_active']);
$stmt = $pdo->query('SELECT e.*, c.name AS category_name FROM events e JOIN categories c ON e.category_id = c.id ORDER BY e.start_date ASC');
while ($row = $stmt->fetch()) {
    fputcsv($output, [
        $row['title'], $row['short_title'], $row['description'], $row['start_date'], $row['end_date'], $row['all_day'] ? '1':'0', $row['category_name'], $row['display_type'], $row['visibility'], $row['location_or_notes'], $row['is_featured'] ? '1':'0', $row['is_active'] ? '1':'0'
    ]);
}
exit;