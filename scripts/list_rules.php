<?php
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();
$rows = $db->query('SELECT id,name,description,expression,precedence,enabled FROM rules ORDER BY precedence ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);
if (!$rows) {
    echo "No rules found.\n";
    exit(0);
}
echo str_pad('ID',6) . str_pad('EN',4) . str_pad('PREC',6) . str_pad('NAME',30) . "EXPRESSION\n";
foreach ($rows as $r) {
    echo str_pad($r['id'],6) . str_pad($r['enabled'] ? 'Y' : 'N',4) . str_pad($r['precedence'],6) . str_pad(substr($r['name'],0,28),30) . $r['expression'] . "\n";
}
