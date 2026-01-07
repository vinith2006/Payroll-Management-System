<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

// Optional ?month=YYYY-MM to export a single month
$month = isset($_GET['month']) ? trim($_GET['month']) : null;
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="payroll_data' . ($month ? '_' . $month : '') . '.csv"');

$database = new Database();
$db = $database->getConnection();

$output = fopen('php://output', 'w');
fputcsv($output, ['Payroll ID', 'Employee Name', 'Month', 'Basic Salary', 'Allowances', 'Overtime', 'Deductions', 'Net Salary']);

if ($month) {
    $query = "SELECT p.id, e.first_name, e.last_name, p.month, p.basic_salary, p.allowances, p.overtime, p.deductions, p.net_salary FROM payroll p JOIN employees e ON p.employee_id = e.id WHERE p.month = :month ORDER BY e.first_name";
    $stmt = $db->prepare($query);
    $stmt->execute([':month'=>$month]);
} else {
    $query = "SELECT p.id, e.first_name, e.last_name, p.month, p.basic_salary, p.allowances, p.overtime, p.deductions, p.net_salary FROM payroll p JOIN employees e ON p.employee_id = e.id ORDER BY p.month DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
}
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, [
        $row['id'],
        $row['first_name'] . ' ' . $row['last_name'],
        $row['month'],
        $row['basic_salary'],
        $row['allowances'],
        $row['overtime'],
        $row['deductions'],
        $row['net_salary']
    ]);
}
fclose($output);
exit;
