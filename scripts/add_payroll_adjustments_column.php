<?php
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();
try {
    $sql = "ALTER TABLE payroll ADD COLUMN adjustments TEXT NULL";
    $db->exec($sql);
    echo "Added column adjustments to payroll table.\n";
} catch (PDOException $e) {
    echo "Error adding adjustments column: " . $e->getMessage() . "\n";
}

echo "Done.\n";
