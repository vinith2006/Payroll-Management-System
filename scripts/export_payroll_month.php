<?php
// Usage: php export_payroll_month.php 2025-11
require_once __DIR__ . '/../config/database.php';

$month = $argv[1] ?? null;
if (!$month) {
    echo "Usage: php export_payroll_month.php YYYY-MM\n";
    exit(1);
}

$db = (new Database())->getConnection();
$stmt = $db->prepare("SELECT p.id, p.employee_id, e.first_name, e.last_name, p.month, p.basic_salary, p.allowances, p.deductions, p.overtime, p.net_salary, p.status, p.payment_date, p.adjustments FROM payroll p JOIN employees e ON p.employee_id = e.id WHERE p.month = :month ORDER BY e.first_name, e.last_name");
$stmt->execute([':month'=>$month]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($rows)) {
    echo "No payroll rows found for month $month\n";
    exit(0);
}

$csvFile = __DIR__ . "/payroll_{$month}.csv";
$fp = fopen($csvFile, 'w');
fputcsv($fp, ['id','employee_id','first_name','last_name','month','basic_salary','allowances','deductions','overtime','net_salary','status','payment_date','adjustments']);
foreach ($rows as $r) {
    fputcsv($fp, [$r['id'],$r['employee_id'],$r['first_name'],$r['last_name'],$r['month'],$r['basic_salary'],$r['allowances'],$r['deductions'],$r['overtime'],$r['net_salary'],$r['status'],$r['payment_date'],$r['adjustments']]);
}
fclose($fp);

echo "Exported " . count($rows) . " rows to $csvFile\n";
foreach ($rows as $r) {
    echo sprintf("%3d %-20s %-20s basic=%s overtime=%s net=%s\n", $r['id'], $r['first_name'], $r['last_name'], $r['basic_salary'], $r['overtime'], $r['net_salary']);
}

?>
