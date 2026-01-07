<?php
require_once '../../includes/auth_check.php';
if ($_SESSION['role'] !== 'employee') {
    header('Location: ../admin/index.php');
    exit();
}

function calculate_tax($salary) {
    // Example: simple slabs for demo
    if ($salary <= 250000) return 0;
    if ($salary <= 500000) return ($salary - 250000) * 0.05;
    if ($salary <= 1000000) return 12500 + ($salary - 500000) * 0.2;
    return 112500 + ($salary - 1000000) * 0.3;
}

$tax = null;
$salary = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $salary = floatval($_POST['salary']);
    $tax = calculate_tax($salary);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Calculator</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        <main class="content">
            <h1>Tax Calculator</h1>
            <form method="POST" style="max-width:400px;">
                <div class="form-group">
                    <label>Enter Annual Salary (₹):</label>
                    <input type="number" name="salary" step="0.01" min="0" value="<?php echo htmlspecialchars($salary ?? ''); ?>" required>
                </div>
                <button type="submit" class="btn-primary">Calculate Tax</button>
            </form>
            <?php if ($tax !== null): ?>
                <div class="info" style="margin-top:1rem;">
                    Estimated Tax: <strong>₹<?php echo number_format($tax, 2); ?></strong>
                </div>
            <?php endif; ?>
            <section style="margin-top:2rem;">
                <h2>Tax Compliance Info</h2>
                <ul>
                    <li>Tax slabs are for demo only. Check with your HR or government portal for latest rules.</li>
                    <li>Declare investments and deductions to reduce taxable income.</li>
                    <li>Submit PAN and other compliance documents to payroll/admin.</li>
                </ul>
            </section>
        </main>
    </div>
    <?php include '../../includes/footer.php'; ?>
</body>
</html>
