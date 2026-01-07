<?php
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();

$stmt = $db->query("SHOW TABLES LIKE 'expense%'");
$rows = $stmt ? $stmt->fetchAll(PDO::FETCH_NUM) : [];

if (empty($rows)) {
    echo "No expense tables found\n";
} else {
    foreach ($rows as $r) {
        echo $r[0] . "\n";
    }
}
