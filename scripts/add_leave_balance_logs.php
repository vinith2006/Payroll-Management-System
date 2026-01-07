<?php
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();

try {
    $db->beginTransaction();

    $db->exec("CREATE TABLE IF NOT EXISTS leave_balance_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        type_id INT NOT NULL,
        old_balance DECIMAL(8,2) NOT NULL,
        new_balance DECIMAL(8,2) NOT NULL,
        change_type VARCHAR(50) NOT NULL,
        reference_id INT NULL,
        changed_by INT NULL,
        note TEXT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $db->commit();
    echo "leave_balance_logs table created successfully.\n";
} catch (PDOException $e) {
    if ($db->inTransaction()) $db->rollBack();
    echo "Error creating leave_balance_logs table: " . $e->getMessage() . "\n";
}
