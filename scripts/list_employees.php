<?php
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();
$stmt = $db->query("SELECT id, first_name, last_name, salary FROM employees LIMIT 10");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (!$rows) {
    echo "No employees found.\n";
    exit(0);
}
foreach ($rows as $r) {
    echo "ID: {$r['id']} - {$r['first_name']} {$r['last_name']} - Salary: {$r['salary']}\n";
}
