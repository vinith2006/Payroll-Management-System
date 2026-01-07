<?php
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();
try {
    $dsl = "dsl:overtime = max(0, hours - 40) * rate;";
    $stmt = $db->prepare('UPDATE rules SET expression = :expr, enabled = 1 WHERE name = :name');
    $stmt->execute([':expr' => $dsl, ':name' => 'Overtime Pay']);
    if ($stmt->rowCount() > 0) echo "Demo rule converted to DSL.\n";
    else echo "No rule named 'Overtime Pay' found; you may insert it instead.\n";
} catch (PDOException $e) {
    echo "Error updating rule: " . $e->getMessage() . "\n";
}
