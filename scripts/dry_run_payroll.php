<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/rules_helper.php';

$db = (new Database())->getConnection();

// Optional: pass month and payment_date via argv
$month = $argv[1] ?? date('Y-m');
$payment_date = $argv[2] ?? date('Y-m-d', strtotime('+5 days'));

$stmt = $db->prepare("SELECT id, first_name, last_name, salary FROM employees ORDER BY id ASC");
$stmt->execute();
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

$out = [];
foreach ($employees as $employee) {
    $basic_salary = $employee['salary'];
    $allowances = $basic_salary * 0.10;
    $deductions = $basic_salary * 0.15;
    $context = ['employee'=>$employee, 'hours'=>45, 'rate'=> $employee['salary']/160, 'base_pay'=>$employee['salary'], 'taxable_income'=>$employee['salary']];
    $rule_results = evaluate_rules_for_context($db, $context);
    $overtime = 0;
    $adjustments = [];
    foreach ($rule_results as $rr) {
        if ($rr['ok'] && isset($rr['result']) && is_array($rr['result'])) {
            foreach ($rr['result'] as $k=>$v) {
                if (!isset($adjustments[$k])) $adjustments[$k] = 0;
                if (is_numeric($v)) $adjustments[$k] += $v; else $adjustments[$k] = $v;
            }
            if (isset($rr['result']['overtime'])) $overtime += $rr['result']['overtime'];
        }
    }
    $net_salary = $basic_salary + $allowances + $overtime - $deductions;
    $out[] = [
        'employee_id' => $employee['id'],
        'employee_name' => $employee['first_name'].' '.$employee['last_name'],
        'basic_salary' => $basic_salary,
        'allowances' => $allowances,
        'deductions' => $deductions,
        'overtime' => $overtime,
        'net_salary' => $net_salary,
        'adjustments' => $adjustments,
    ];
}

echo json_encode($out, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
