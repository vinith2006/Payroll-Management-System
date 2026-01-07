<?php
// Usage: php generate_payroll.php [month] [payment_date] [--commit]
// Example dry-run: php generate_payroll.php 2025-11 2025-11-30
// To actually insert: php generate_payroll.php 2025-11 2025-11-30 --commit

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/rules_helper.php';

$month = $argv[1] ?? date('Y-m');
$payment_date = $argv[2] ?? date('Y-m-d', strtotime('+5 days'));
$yes = in_array('--yes', $argv, true);
$commit = in_array('--commit', $argv, true);

$db = (new Database())->getConnection();

echo "Payroll generator\n";
echo "Month: $month\n";
echo "Payment date: $payment_date\n";
echo $commit ? "Mode: COMMIT (will insert rows)\n" : "Mode: DRY-RUN (no DB writes)\n";

$stmt = $db->prepare("SELECT id, first_name, last_name, salary FROM employees ORDER BY id ASC");
$stmt->execute();
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

$generated = 0;
$skipped = 0;
$inserted_ids = [];
$confirmationAsked = false;

foreach ($employees as $employee) {
    // Check exists
    $check = $db->prepare('SELECT id FROM payroll WHERE employee_id = :employee_id AND month = :month');
    $check->execute([':employee_id'=>$employee['id'], ':month'=>$month]);
    if ($check->rowCount() > 0) { $skipped++; continue; }

    $basic_salary = $employee['salary'];
    $allowances = $basic_salary * 0.10;
    $deductions = $basic_salary * 0.15;

    $context = ['employee'=>$employee, 'hours'=>45, 'rate'=> $employee['salary']/160, 'base_pay'=>$employee['salary'], 'taxable_income'=>$employee['salary']];
    $rule_results = evaluate_rules_for_context($db, $context);
    $overtime = 0; $adjustments = [];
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

    if ($commit) {
        // prompt for confirmation once unless --yes provided
        if (!$confirmationAsked && !$yes) {
            echo "About to INSERT payroll rows for month $month. Proceed? (y/N): ";
            $handle = fopen('php://stdin', 'r');
            $line = fgets($handle);
            $ans = trim(strtolower($line));
            if ($ans !== 'y' && $ans !== 'yes') {
                echo "Aborted by user. No changes made.\n";
                exit(1);
            }
            $confirmationAsked = true;
        }

        $insert = $db->prepare("INSERT INTO payroll (employee_id, month, basic_salary, allowances, deductions, overtime, net_salary, payment_date, status, adjustments) VALUES (:employee_id, :month, :basic_salary, :allowances, :deductions, :overtime, :net_salary, :payment_date, 'pending', :adjustments)");
        $ins_params = [
            ':employee_id' => $employee['id'],
            ':month' => $month,
            ':basic_salary' => $basic_salary,
            ':allowances' => $allowances,
            ':deductions' => $deductions,
            ':overtime' => $overtime,
            ':net_salary' => $net_salary,
            ':payment_date' => $payment_date,
            ':adjustments' => json_encode($adjustments),
        ];
        $insert->execute($ins_params);
        $pid = $db->lastInsertId();
        $inserted_ids[] = $pid;

        // insert audit rows for each rule result
        $audit = $db->prepare('INSERT INTO payroll_rule_runs (payroll_id, employee_id, rule_id, rule_name, result_json, run_by) VALUES (:payroll_id, :employee_id, :rule_id, :rule_name, :result_json, :run_by)');
        foreach ($rule_results as $rr) {
            $audit->execute([
                ':payroll_id' => $pid,
                ':employee_id' => $employee['id'],
                ':rule_id' => $rr['rule_id'] ?? null,
                ':rule_name' => $rr['rule'] ?? null,
                ':result_json' => isset($rr['result']) ? json_encode($rr['result']) : json_encode(['ok'=>$rr['ok'] ?? false, 'error'=>$rr['error'] ?? null]),
                ':run_by' => 'cli'
            ]);
        }
    }

    $generated++;
    // print summary per employee
    echo sprintf("%3d: %s %s — basic=%s overtime=%s net=%s\n",
        $employee['id'], $employee['first_name'], $employee['last_name'], $basic_salary, $overtime, $net_salary
    );
}

echo "\nSummary:\n";
echo "Generated: $generated\n";
echo "Skipped (already exists): $skipped\n";
if ($commit) echo "Inserted payroll IDs: " . implode(', ', $inserted_ids) . "\n";
