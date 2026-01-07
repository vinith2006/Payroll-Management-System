<?php
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();
try {
    $sql = "CREATE TABLE IF NOT EXISTS keystore (
        id INT AUTO_INCREMENT PRIMARY KEY,
        private_key TEXT NOT NULL,
        public_key TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $db->exec($sql);

    $sql2 = "CREATE TABLE IF NOT EXISTS payslip_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        token VARCHAR(128) NOT NULL UNIQUE,
        payroll_id INT NOT NULL,
        employee_id INT NOT NULL,
        file_path VARCHAR(1024) NOT NULL,
        signature TEXT NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX (payroll_id), INDEX (employee_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $db->exec($sql2);

    $sql3 = "CREATE TABLE IF NOT EXISTS payslip_audit (
        id INT AUTO_INCREMENT PRIMARY KEY,
        token_id INT NOT NULL,
        action VARCHAR(50) NOT NULL,
        ip_address VARCHAR(100) NULL,
        user_agent TEXT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX (token_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $db->exec($sql3);

    echo "Created payslip tables (keystore, payslip_tokens, payslip_audit)\n";
} catch (PDOException $e) {
    echo "Error creating payslip tables: " . $e->getMessage() . "\n";
}

echo "Done.\n";
