<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="attendance_data.csv"');

$database = new Database();
$db = $database->getConnection();

$output = fopen('php://output', 'w');
fputcsv($output, ['Attendance ID', 'Employee Name', 'Check In', 'Check Out', 'Hours Worked']);

$query = "SELECT a.id, e.first_name, e.last_name, a.check_in_time, a.check_out_time, a.hours_worked FROM attendance a JOIN employees e ON a.user_id = e.user_id ORDER BY a.check_in_time DESC";
$stmt = $db->prepare($query);
$stmt->execute();
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, [
        $row['id'],
        $row['first_name'] . ' ' . $row['last_name'],
        $row['check_in_time'],
        $row['check_out_time'],
        $row['hours_worked']
    ]);
}
fclose($output);
exit;
