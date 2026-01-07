<?php
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();
$month = $argv[1] ?? '';
$pid = $argv[2] ?? '';
$where = [];
$params = [];
if ($month !== '') { $where[] = "p.month = :month"; $params[':month'] = $month; }
if ($pid !== '') { $where[] = "prr.payroll_id = :pid"; $params[':pid'] = $pid; }
$sql = 'SELECT prr.*, p.month as payroll_month FROM payroll_rule_runs prr LEFT JOIN payroll p ON prr.payroll_id = p.id';
if (!empty($where)) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY prr.run_at DESC LIMIT 50';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "SQL: $sql\n";
if (empty($rows)) { echo "No rows\n"; exit; }
foreach ($rows as $r) {
    echo sprintf("id=%d payroll_id=%s payroll_month=%s rule=%s run_at=%s\n", $r['id'], $r['payroll_id'], $r['payroll_month'], $r['rule_name'], $r['run_at']);
}
