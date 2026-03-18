<?php
$config = require __DIR__ . '/config.php';
try {
    $pdo = new PDO('mysql:host='.$config['db']['host'].';charset='.$config['db']['charset'], $config['db']['user'], $config['db']['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$config['db']['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    $pdo->exec("USE `{$config['db']['name']}`;");
    $pdo->exec(file_get_contents(__DIR__.'/schema.sql'));

    // Issue #6: Generate a random password instead of hardcoding 'admin123'
    $plain_pwd = bin2hex(random_bytes(12));
    $pwd = password_hash($plain_pwd, PASSWORD_DEFAULT);
    // Use INSERT IGNORE so that re-running seed does not overwrite an existing admin password
    $pdo->exec("INSERT IGNORE INTO admin_users (username, password_hash, is_active) VALUES ('admin', '{$pwd}', 1);");

    $defaultCategories = [
        ['School holidays','school-holidays','#0f7cff','Days when school is closed',1,10,1],
        ['Legal days off','legal-days','#f59e0b','National/legal closures',1,20,1],
        ['CPD days','cpd-days','#10b981','Staff professional development',1,30,1],
        ['Open days','open-days','#8b5cf6','School open days',0,40,1],
        ['Big school events','big-events','#ef4444','Major institutional events',0,50,1],
        ['Traditional school events','traditional','#0ea5e9','Cultural and traditional events',0,60,1],
        ['Student-led conferences','student-conferences','#f97316','Student conferences',0,70,1],
        ['Work experience','work-experience','#14b8a6','Placement and career days',0,80,1],
        ['Summer school','summer-school','#a855f7','Summer programs',0,90,1],
        ['Assessment windows','assessment','#f43f5e','Exam and assessment periods',0,100,1],
        ['UNESCO school events','unesco','#22c55e','UNESCO calendar events',0,110,1],
        ['Miscellaneous events','misc','#64748b','Other events',0,120,1],
    ];
    $insert = $pdo->prepare('INSERT INTO categories (name,slug,colour,description,visible_by_default,sort_order,is_active,created_at,updated_at) VALUES (?,?,?,?,?,?,?,NOW(),NOW()) ON DUPLICATE KEY UPDATE description=VALUES(description), visible_by_default=VALUES(visible_by_default), sort_order=VALUES(sort_order), is_active=VALUES(is_active), updated_at=NOW();');
    foreach ($defaultCategories as $c) { $insert->execute($c); }
    $sample = $pdo->query("SELECT id FROM categories WHERE slug='school-holidays' LIMIT 1")->fetchColumn();
    if ($sample) {
        $pdo->exec("INSERT INTO events (title,short_title,description,start_date,end_date,all_day,category_id,display_type,visibility,location_or_notes,is_featured,is_active,created_at,updated_at) VALUES ('First day of term','Term starts','Students return to school', '2026-09-01','2026-09-01',1,{$sample},'single_day','public','Main campus',1,1,NOW(),NOW()) ON DUPLICATE KEY UPDATE updated_at=NOW();");
    }
    // Issue #6: Print the generated password once to stdout
    echo "Seed complete. Admin username: admin\n";
    echo "Admin password: {$plain_pwd}\n";
    echo "IMPORTANT: Save this password now - it will not be shown again.\n";
} catch (Exception $e) {
    echo "Seed failed: " . $e->getMessage();
}
