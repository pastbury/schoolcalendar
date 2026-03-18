<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
// Issue #17: Security headers
send_security_headers();

$stmt = $pdo->query('SELECT id, name, slug, colour, description, visible_by_default, sort_order, is_active FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC');
$categories = $stmt->fetchAll();
json_response(['success' => true, 'data' => $categories]);
