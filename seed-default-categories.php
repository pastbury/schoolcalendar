<?php
$config = require __DIR__ . '/config.php';

try {
    $pdo = new PDO(
        'mysql:host='.$config['db']['host'].';dbname='.$config['db']['name'].';charset='.$config['db']['charset'], 
        $config['db']['user'], 
        $config['db']['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $categories = [
        ['School Holidays', 'school-holidays', '#0f7cff', 'Days when school is closed', 1],
        ['Summer School', 'summer-school', '#a855f7', 'Summer academic programs', 0],
        ['Assessment Windows', 'assessment-windows', '#f43f5e', 'Exam and assessment periods', 0],
        ['Cambridge Assessments', 'cambridge-assessments', '#1d4ed8', 'Cambridge external assessment events', 0],
        ['Traditional School Events', 'traditional-school-events', '#0ea5e9', 'Cultural and traditional celebrations', 0],
        ['UNESCO Events', 'unesco-events', '#22c55e', 'UNESCO recognised events', 0],
        ['Legal Days Off', 'legal-days-off', '#f59e0b', 'Statutory public holidays and closures', 1],
        ['Miscellaneous Events', 'miscellaneous-events', '#64748b', 'Other school events', 0],
        ['Open Days', 'open-days', '#8b5cf6', 'Admissions open days', 0],
        ['CPD Days', 'cpd-days', '#10b981', 'Professional development days for staff', 1],
        ['Big School Events', 'big-school-events', '#ef4444', 'Large scale school-wide events', 0],
        ['Study Leave', 'study-leave', '#9333ea', 'Study leave periods', 0],
        ['Work Experience', 'work-experience', '#14b8a6', 'Work experience placements', 0],
    ];

    $stmt = $pdo->prepare(
        'INSERT INTO categories (name, slug, colour, description, visible_by_default, sort_order, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, 1, NOW(), NOW()) '
        . 'ON DUPLICATE KEY UPDATE colour = VALUES(colour), description = VALUES(description), visible_by_default = VALUES(visible_by_default), sort_order = VALUES(sort_order), is_active = 1, updated_at = NOW()'
    );

    $order = 10;
    foreach ($categories as $cat) {
        $stmt->execute([$cat[0], $cat[1], $cat[2], $cat[3], $cat[4], $order]);
        $order += 10;
    }

    echo "Default categories seeded successfully.\n";
} catch (Exception $e) {
    echo "Error seeding default categories: " . $e->getMessage() . "\n";
    exit(1);
}
