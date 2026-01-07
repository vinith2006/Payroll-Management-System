<?php
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();
try {
    $db->exec("CREATE TABLE IF NOT EXISTS rules (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        expression TEXT NOT NULL,
        precedence INT NOT NULL DEFAULT 100,
        enabled TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;");

    $db->exec("CREATE TABLE IF NOT EXISTS rule_parameters (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rule_id INT NOT NULL,
        param_name VARCHAR(128) NOT NULL,
        param_value VARCHAR(255),
        FOREIGN KEY (rule_id) REFERENCES rules(id) ON DELETE CASCADE
    ) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;");

    $db->exec("CREATE TABLE IF NOT EXISTS rule_assignments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rule_id INT NOT NULL,
        entity_type VARCHAR(32) NOT NULL COMMENT 'employee|department|global',
        entity_id INT DEFAULT NULL,
        FOREIGN KEY (rule_id) REFERENCES rules(id) ON DELETE CASCADE
    ) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;");

    $db->exec("CREATE TABLE IF NOT EXISTS rule_runs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        run_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        run_context VARCHAR(255),
        result_json LONGTEXT
    ) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;");

    echo "Payroll rules tables created successfully.\n";
} catch (PDOException $e) {
    echo "Error creating payroll rules tables: " . $e->getMessage() . "\n";
}
