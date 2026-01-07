<?php
require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->getConnection();

try {
    $sql1 = "ALTER TABLE payroll ADD COLUMN paid_at DATETIME NULL";
    $db->exec($sql1);
    echo "Added column paid_at\n";
} catch (PDOException $e) {
    echo "paid_at: " . $e->getMessage() . "\n";
}

try {
    $sql2 = "ALTER TABLE payroll ADD COLUMN paid_by INT NULL";
    $db->exec($sql2);
    echo "Added column paid_by\n";
} catch (PDOException $e) {
    echo "paid_by: " . $e->getMessage() . "\n";
}

echo "Done.\n";