<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if ($_SESSION['role'] != 'manager' && $_SESSION['role'] != 'admin') {
    header("Location: ../employee/index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Auto-update payroll status: mark as paid when payment_date has passed or is today
try {
    $updatePaid = "UPDATE payroll SET status = 'paid', paid_at = NOW(), paid_by = :user_id
                   WHERE payment_date IS NOT NULL AND DATE(payment_date) <= CURDATE() AND status <> 'paid'";
    $stmtUpdate = $db->prepare($updatePaid);
    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    $stmtUpdate->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmtUpdate->execute();
} catch (PDOException $e) {
    // Log or ignore; do not break the page
}

// Get payroll records for manager's department or all if admin
if ($_SESSION['role'] == 'admin') {
    $query = "SELECT p.*, e.first_name, e.last_name, e.department 
              FROM payroll p 
              JOIN employees e ON p.employee_id = e.id 
              ORDER BY p.month DESC, e.department, e.first_name";
} else {
    // For manager, get employees from their department
    $query = "SELECT p.*, e.first_name, e.last_name, e.department 
              FROM payroll p 
              JOIN employees e ON p.employee_id = e.id 
              WHERE e.department IN ('HR', 'IT')  -- Manager's departments
              ORDER BY p.month DESC, e.first_name";
}

$stmt = $db->prepare($query);
$stmt->execute();
$payroll_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll - Manager Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <h1>Payroll Management</h1>
            <p>View and manage payroll records for your department.</p>
            
            <?php if (empty($payroll_records)): ?>
                <div class="info">No payroll records found.</div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Month</th>
                            <th>Basic Salary</th>
                            <th>Allowances</th>
                            <th>Deductions</th>
                            <th>Overtime</th>
                            <th>Net Salary</th>
                            <th>Status</th>
                            <th>Payment Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payroll_records as $record): ?>
                        <tr>
                            <td><?php echo $record['first_name'] . ' ' . $record['last_name']; ?></td>
                            <td><?php echo $record['department']; ?></td>
                            <td><?php echo date('F Y', strtotime($record['month'] . '-01')); ?></td>
                            <td>₹<?php echo number_format($record['basic_salary'], 2); ?></td>
                            <td>₹<?php echo number_format($record['allowances'], 2); ?></td>
                            <td>₹<?php echo number_format($record['deductions'], 2); ?></td>
                            <td>₹<?php echo number_format($record['overtime'], 2); ?></td>
                            <td><strong>₹<?php echo number_format($record['net_salary'], 2); ?></strong></td>
                            <td>
                                <span class="status-<?php echo $record['status']; ?>">
                                    <?php echo ucfirst($record['status']); ?>
                                </span>
                            </td>
                            <td><?php echo $record['payment_date'] ? date('d M Y', strtotime($record['payment_date'])) : 'Not paid'; ?></td>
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