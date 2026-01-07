<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if ($_SESSION['role'] != 'manager' && $_SESSION['role'] != 'admin') {
    header("Location: ../employee/index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get attendance records for manager's department
$query = "SELECT a.*, e.first_name, e.last_name, e.department 
          FROM attendance a 
          JOIN employees e ON a.employee_id = e.id 
          WHERE e.department IN ('HR', 'IT')  -- Manager's departments
          ORDER BY a.date DESC, e.first_name 
          LIMIT 50";
$stmt = $db->prepare($query);
$stmt->execute();
$attendance_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - Manager Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <h1>Department Attendance</h1>
            <p>View attendance records for employees in your departments.</p>
            
            <?php if (empty($attendance_records)): ?>
                <div class="info">No attendance records found.</div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Date</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Hours</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attendance_records as $record): ?>
                        <tr>
                            <td><?php echo $record['first_name'] . ' ' . $record['last_name']; ?></td>
                            <td><?php echo $record['department']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($record['date'])); ?></td>
                            <td><?php echo $record['check_in'] ?: 'Not checked in'; ?></td>
                            <td><?php echo $record['check_out'] ?: 'Not checked out'; ?></td>
                            <td><?php echo $record['hours_worked'] ? number_format($record['hours_worked'], 2) . ' hrs' : '0 hrs'; ?></td>
                            <td>
                                <span class="status-<?php echo strtolower($record['status']); ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $record['status'])); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </main>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>