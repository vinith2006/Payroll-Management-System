<?php
require_once __DIR__ . '/../config/database.php';

// Simple runner: apply enabled rules to a context for one employee and print result.
// Usage: php scripts/run_payroll_rules.php <employee_id> [sandbox]

$employee_id = isset($argv[1]) ? (int)$argv[1] : null;
$sandbox = isset($argv[2]) && $argv[2] === 'sandbox';

$db = (new Database())->getConnection();

if (!$employee_id) {
    echo "Usage: php run_payroll_rules.php <employee_id> [sandbox]\n";
    exit(1);
}

// Fetch employee basic data (simple fields: id, salary)
$emp = $db->prepare("SELECT id, first_name, last_name, salary FROM employees WHERE id = :id");
$emp->execute([':id'=>$employee_id]);
$employee = $emp->fetch(PDO::FETCH_ASSOC);
if (!$employee) { echo "Employee not found\n"; exit(1); }

// Build a payroll context example
$context = [
    'employee' => $employee,
    'hours' => 45, // example
    'rate' => $employee['salary'] / 160, // very rough hourly
    'base_pay' => $employee['salary'],
    'taxable_income' => $employee['salary'],
];

// Fetch enabled rules ordered by precedence
require_once __DIR__ . '/rules_helper.php';
$results = evaluate_rules_for_context($db, $context);

// Save run if not sandbox
$run_data = ['employee_id'=>$employee_id,'context'=>$context,'results'=>$results];
if (!$sandbox) {
    $stmt = $db->prepare("INSERT INTO rule_runs (run_context, result_json) VALUES (:ctx, :res)");
    $stmt->execute([':ctx'=>json_encode(['employee_id'=>$employee_id]), ':res'=>json_encode($results)]);
    echo "Run saved.\n";
}

// Print preview
echo "Payroll Rules Preview for {$employee['first_name']} {$employee['last_name']} (ID: {$employee_id})\n";
echo "Context:\n" . json_encode($context, JSON_PRETTY_PRINT) . "\n\n";
foreach ($results as $r) {
    if ($r['ok']) {
        echo "Rule: {$r['rule']} -> ";
        echo json_encode($r['result']) . "\n";
    } else {
        echo "Rule: {$r['rule']} ERROR -> {$r['error']}\n";
    }
}
