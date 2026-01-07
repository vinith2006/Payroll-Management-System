<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="employee_data.csv"');

$database = new Database();
$db = $database->getConnection();

$output = fopen('php://output', 'w');
fputcsv($output, ['Employee ID', 'First Name', 'Last Name', 'Email', 'Phone', 'Department', 'Position', 'Salary', 'Hire Date']);

$query = "SELECT id, first_name, last_name, email, phone, department, position, salary, hire_date FROM employees ORDER BY hire_date DESC";
$stmt = $db->prepare($query);
$stmt->execute();
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, [
        $row['id'],
        $row['first_name'],
        $row['last_name'],
        $row['email'],
        $row['phone'],
        $row['department'],
        $row['position'],
        $row['salary'],
        $row['hire_date']
    ]);
}
fclose($output);
exit;
