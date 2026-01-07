<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if ($_SESSION['role'] != 'admin') {
    header("Location: ../employee/index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT ll.*, u.username, u.role, u.email, e.first_name, e.last_name 
              FROM login_logs ll 
              JOIN users u ON ll.user_id = u.id 
              LEFT JOIN employees e ON u.id = e.user_id 
              WHERE DATE(ll.login_time) BETWEEN :start_date AND :end_date 
              ORDER BY ll.login_time DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':start_date', $start_date);
    $stmt->bindParam(':end_date', $end_date);
    $stmt->execute();
    $login_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=login_reports_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8
    fputs($output, $bom = (chr(0xEF) . chr(0xBB) . chr(0xBF)));
    
    // CSV header
    fputcsv($output, ['Name', 'Username', 'Email', 'Role', 'Login Time', 'IP Address', 'User Agent']);
    
    // CSV data
    foreach ($login_logs as $log) {
        $name = $log['first_name'] ? $log['first_name'] . ' ' . $log['last_name'] : 'N/A';
        fputcsv($output, [
            $name,
            $log['username'],
            $log['email'],
            ucfirst($log['role']),
            $log['login_time'],
            $log['ip_address'],
            $log['user_agent']
        ]);
    }
    
    fclose($output);
    exit();
}
?>