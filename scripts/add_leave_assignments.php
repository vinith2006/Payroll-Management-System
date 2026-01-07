<?php
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();

try {
    $db->beginTransaction();

    $db->exec("CREATE TABLE IF NOT EXISTS leave_assignments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        type_id INT NOT NULL,
        accrual_per_month DECIMAL(8,2) DEFAULT NULL,
        max_balance DECIMAL(8,2) DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_user_type (user_id, type_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $db->commit();
    echo "Leave assignments table created successfully.\n";
} catch (PDOException $e) {
    if ($db->inTransaction()) $db->rollBack();
    echo "Error creating leave_assignments table: " . $e->getMessage() . "\n";
}
