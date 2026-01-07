<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';
if ($_SESSION['role'] !== 'manager') {
    header('Location: ../employee/index.php');
    exit();
}
$database = new Database();
$db = $database->getConnection();
$query = "SELECT p.*, e.first_name, e.last_name, e.department FROM payroll p JOIN employees e ON p.employee_id = e.id ORDER BY p.month DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$payslips = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Payslips</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        <main class="content">
            <h1>All Payslips</h1>
            <?php if (empty($payslips)): ?>
                <div class="info">No payslips found.</div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Month</th>
                            <th>Net Salary</th>
                            <th>Status</th>
                            <th>Download</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payslips as $slip): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($slip['first_name'] . ' ' . $slip['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($slip['department']); ?></td>
                            <td><?php echo date('F Y', strtotime($slip['month'] . '-01')); ?></td>
                            <td>₹<?php echo number_format($slip['net_salary'], 2); ?></td>
                            <td><span class="status-<?php echo $slip['status']; ?>"><?php echo ucfirst($slip['status']); ?></span></td>
                            <td><a href="../employee/payroll_slip.php?id=<?php echo $slip['id']; ?>" class="btn-primary" target="_blank">Download</a></td>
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
