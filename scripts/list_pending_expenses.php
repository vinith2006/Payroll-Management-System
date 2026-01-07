<?php
require_once __DIR__ . '/../config/database.php';

$db = (new Database())->getConnection();

$stmt = $db->prepare("SELECT e.id, e.user_id, u.username, e.total, e.currency, e.status, e.created_at
FROM expenses e
LEFT JOIN users u ON e.user_id = u.id
WHERE e.status = 'pending'
ORDER BY e.created_at ASC");
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($rows) === 0) {
    echo "No pending expenses found.\n";
    exit(0);
}

foreach ($rows as $r) {
    echo "ID: " . $r['id'] . "\n";
    echo "User ID: " . $r['user_id'] . "\n";
    echo "Username: " . ($r['username'] ?? '(unknown)') . "\n";
    echo "Total: " . $r['total'] . " " . $r['currency'] . "\n";
    echo "Status: " . $r['status'] . "\n";
    echo "Created: " . $r['created_at'] . "\n";
    echo str_repeat('-', 40) . "\n";
}
