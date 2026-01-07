<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if ($_SESSION['role'] != 'admin') {
    header("Location: ../employee/index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get employee ID
$employee_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($employee_id <= 0) {
    die('Invalid employee ID');
}

// Fetch employee details
$query = "SELECT e.*, u.username, u.email FROM employees e JOIN users u ON e.user_id = u.id WHERE e.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $employee_id);
$stmt->execute();
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employee) {
    die('Employee not found');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Details</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
    body.payroll-bg {
        background-size: cover;
        background-repeat: no-repeat;
        background-position: center center;
        min-height: 100vh;
    }
    .details-table {
        background: rgba(255,255,255,0.92);
        border-radius: 12px;
        box-shadow: 0 4px 24px rgba(0,0,0,0.08);
        padding: 24px;
        margin-top: 32px;
    }
    </style>
</head>
<body>
    <?php
    // Choose background image based on payroll
    $salary = isset($employee['salary']) ? (float)$employee['salary'] : 0;
    if ($salary >= 100000) {
        $bgImage = '../../assets/img/premium-bg.jpg';
    } elseif ($salary >= 50000) {
        $bgImage = '../../assets/img/standard-bg.jpg';
    } else {
        $bgImage = '../../assets/img/basic-bg.jpg';
    }
    ?>
    <body class="payroll-bg" style="background-image: url('<?php echo $bgImage; ?>');">
    <?php include '../../includes/header.php'; ?>
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        <main class="content">
            <h1>Employee Details</h1>
            <table class="details-table">
                <tr><th>Name</th><td><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></td></tr>
                <tr><th>Username</th><td><?php echo htmlspecialchars($employee['username']); ?></td></tr>
                <tr><th>Email</th><td><?php echo htmlspecialchars($employee['email']); ?></td></tr>
                <tr><th>Department</th><td><?php echo htmlspecialchars($employee['department']); ?></td></tr>
                <tr><th>Position</th><td><?php echo htmlspecialchars($employee['position']); ?></td></tr>
                <tr><th>Salary</th><td>₹<?php echo number_format($employee['salary'], 2); ?></td></tr>
                <tr><th>Hire Date</th><td><?php echo date('M d, Y', strtotime($employee['hire_date'])); ?></td></tr>
                <tr><th>Phone</th><td><?php echo htmlspecialchars($employee['phone']); ?></td></tr>
            </table>
            <a href="employees.php" class="btn-secondary">Back to Employees</a>
        </main>
    </div>
    <?php include '../../includes/footer.php'; ?>
</body>
</html>
