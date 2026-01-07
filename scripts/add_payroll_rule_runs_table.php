<?php
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();
try {
    $sql = "CREATE TABLE IF NOT EXISTS payroll_rule_runs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        payroll_id INT NULL,
        employee_id INT NOT NULL,
        rule_id INT NULL,
        rule_name VARCHAR(255) NULL,
        result_json TEXT NULL,
        run_by VARCHAR(100) NULL,
        run_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX (payroll_id),
        INDEX (employee_id),
        INDEX (rule_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $db->exec($sql);
    echo "Created payroll_rule_runs table.\n";
} catch (PDOException $e) {
    echo "Error creating payroll_rule_runs: " . $e->getMessage() . "\n";
}

echo "Done.\n";
