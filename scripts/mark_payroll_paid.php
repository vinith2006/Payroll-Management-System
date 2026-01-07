<?php
// Usage: php mark_payroll_paid.php [user_id]
require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->getConnection();

$userId = isset($argv[1]) ? (int)$argv[1] : null;

try {
    $sql = "UPDATE payroll SET status = 'paid', paid_at = NOW(), paid_by = :user_id
            WHERE payment_date IS NOT NULL
              AND DATE(payment_date) <= CURDATE()
              AND status <> 'paid'";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->execute();

    echo "Marked " . $stmt->rowCount() . " payroll(s) as paid.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
