<?php
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();
$stmt = $db->query("SHOW COLUMNS FROM payroll");
$cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($cols as $c) {
    echo $c['Field'] . '\t' . $c['Type'] . '\t' . ($c['Null']) . '\t' . ($c['Default']===null? 'NULL': $c['Default']) . "\n";
}
