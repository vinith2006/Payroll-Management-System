<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

// Get payroll record ID
$payroll_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($payroll_id <= 0) {
    die('Invalid payroll record ID');
}

$database = new Database();
$db = $database->getConnection();

// Fetch payroll record
$query = "SELECT p.*, e.first_name, e.last_name, e.position, e.department FROM payroll p JOIN employees e ON p.employee_id = e.id WHERE p.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $payroll_id);
$stmt->execute();
$payroll = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payroll) {
    die('Payroll record not found');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
<style>
body {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f5f7fa;
    margin: 0;
}
.payslip-content {
    max-width: 400px;
    width: 100%;
    padding: 1.5rem 1rem;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 24px rgba(67,206,162,0.08);
    margin: 0 auto;
    text-align: center;
}
.payslip-content table {
    width: 100%;
    border-collapse: collapse;
    margin: 0 auto;
    font-size: 1rem;
    text-align: left;
}
.payslip-content th, .payslip-content td {
    padding: 0.5em 0.8em;
    font-weight: 500;
}
.payslip-content th {
    background: #43cea2;
    color: #fff;
    font-weight: 700;
    width: 45%;
}
.payslip-content td {
    color: #222;
    background: #f8fafd;
    width: 55%;
}
.payslip-content tr:nth-child(even) td {
    background: #eaf6ff;
}
.payslip-content tr:hover td {
    background: #d0f0e0;
}
@media (max-width: 600px) {
    .payslip-content {
        max-width: 98vw;
        padding: 1rem 0.2rem;
    }
    .payslip-content table {
        font-size: 0.95rem;
    }
}
@media print {
    body { background: #fff !important; }
    .btn-secondary, .btn-download { display: none !important; }
    .payslip-content { box-shadow: none !important; border: 1px solid #ccc; }
}
.btn-download {
    background: #43cea2;
    color: #fff;
    border: none;
    border-radius: 5px;
    padding: 0.6em 1.2em;
    font-size: 1rem;
    cursor: pointer;
    margin-bottom: 1em;
    margin-right: 0.5em;
}
.btn-download:hover { background: #2fa07a; }
</style>
</head>
<body>
    <div class="payslip-container">
        <div class="payslip-header">
            <center><h2>Payslip</h2></center>
            <br>
            <p><strong><?php echo htmlspecialchars($payroll['first_name'] . ' ' . $payroll['last_name']); ?></strong></p>
            <p><?php echo htmlspecialchars($payroll['position']); ?>, <?php echo htmlspecialchars($payroll['department']); ?></p>
        </div>
        <button class="btn-download" onclick="window.print()">Download PDF</button>
        <table class="payslip-table">
            <tr><th>Payroll ID</th><td><?php echo $payroll['id']; ?></td></tr>
            <tr><th>Basic Salary</th><td>₹<?php echo number_format($payroll['basic_salary'], 2); ?></td></tr>
            <tr><th>Allowances</th><td>₹<?php echo number_format($payroll['allowances'], 2); ?></td></tr>
            <tr><th>Overtime</th><td>₹<?php echo number_format($payroll['overtime'], 2); ?></td></tr>
            <tr><th>Deductions</th><td>₹<?php echo number_format($payroll['deductions'], 2); ?></td></tr>
            <tr><th>Net Salary</th><td>₹<?php echo number_format($payroll['net_salary'], 2); ?></td></tr>
            <tr><th>Pay Month</th><td><?php echo date('M Y', strtotime($payroll['month'])); ?></td></tr>
        </table>
        <div style="text-align:center; margin-top:24px;">
            <a href="payroll.php" class="btn-secondary">Back to Payroll</a>
        </div>
    </div>
</body>
</html>
