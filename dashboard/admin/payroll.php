<?php

require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

// ...existing code...
if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'manager') {
    header("Location: ../employee/index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Ensure CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

// Auto-update payroll status: mark as paid when payment_date has passed or is today
try {
    $updatePaid = "UPDATE payroll SET status = 'paid', paid_at = NOW(), paid_by = :user_id
                   WHERE payment_date IS NOT NULL AND DATE(payment_date) <= CURDATE() AND status <> 'paid'";
    $stmtUpdate = $db->prepare($updatePaid);
    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    $stmtUpdate->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmtUpdate->execute();
} catch (PDOException $e) {
    // ignore logging here to avoid breaking UI
}

// Generate payroll for all employees
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['generate_payroll'])) {
    // CSRF validation
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request (CSRF).';
    } else {
        $month = $_POST['month'];
        $payment_date = $_POST['payment_date'];
    
    // Get all active employees
    // users table stores login info; employee names are in `employees`. Select employee fields and user's email.
    $query = "SELECT e.*, u.email as user_email FROM employees e JOIN users u ON e.user_id = u.id WHERE u.role = 'employee'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $generated_count = 0;
    // $notified_count removed (no email notification)
    
            foreach ($employees as $employee) {
        // Check if payroll already exists for this month
        $check_query = "SELECT id FROM payroll WHERE employee_id = :employee_id AND month = :month";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':employee_id', $employee['id']);
        $check_stmt->bindParam(':month', $month);
        $check_stmt->execute();
        
            if ($check_stmt->rowCount() == 0) {
            // Calculate payroll components
            $basic_salary = $employee['salary'];
            $allowances = $basic_salary * 0.10; // 10% of basic as allowances
                $deductions = $basic_salary * 0.15; // 15% as deductions (PF, Tax, etc.)
                // Build context and evaluate rules for overrides (overtime, allowances etc.)
                require_once __DIR__ . '/../../scripts/rules_helper.php';
                $context = ['employee'=>$employee, 'hours'=>45, 'rate'=> $employee['salary']/160, 'base_pay'=>$employee['salary'], 'taxable_income'=>$employee['salary']];
                $rule_results = evaluate_rules_for_context($db, $context);
                $overtime = 0;
                $adjustments = [];
                foreach ($rule_results as $rr) {
                    if ($rr['ok'] && isset($rr['result']) && is_array($rr['result'])) {
                        // merge numeric adjustments and keep named values
                        foreach ($rr['result'] as $k=>$v) {
                            if (!isset($adjustments[$k])) $adjustments[$k] = 0;
                            // if numeric, sum; otherwise overwrite
                            if (is_numeric($v)) $adjustments[$k] += $v;
                            else $adjustments[$k] = $v;
                        }
                        if (isset($rr['result']['overtime'])) {
                            $overtime += $rr['result']['overtime'];
                        }
                    }
                }
            $net_salary = $basic_salary + $allowances + $overtime - $deductions;
            
            $insert_query = "INSERT INTO payroll (employee_id, month, basic_salary, allowances, deductions, overtime, net_salary, payment_date, status, adjustments) 
                            VALUES (:employee_id, :month, :basic_salary, :allowances, :deductions, :overtime, :net_salary, :payment_date, 'pending', :adjustments)";
            $insert_stmt = $db->prepare($insert_query);
            $insert_stmt->bindParam(':employee_id', $employee['id']);
            $insert_stmt->bindParam(':month', $month);
            $insert_stmt->bindParam(':basic_salary', $basic_salary);
            $insert_stmt->bindParam(':allowances', $allowances);
            $insert_stmt->bindParam(':deductions', $deductions);
            $insert_stmt->bindParam(':overtime', $overtime);
            $insert_stmt->bindParam(':net_salary', $net_salary);
            $adjustments_json = json_encode($adjustments);
            $insert_stmt->bindParam(':payment_date', $payment_date);
            $insert_stmt->bindParam(':adjustments', $adjustments_json);
            $insert_stmt->execute();
            
            $pid = $db->lastInsertId();
            // record audit rows for this payroll
            try {
                $audit = $db->prepare('INSERT INTO payroll_rule_runs (payroll_id, employee_id, rule_id, rule_name, result_json, run_by) VALUES (:payroll_id, :employee_id, :rule_id, :rule_name, :result_json, :run_by)');
                foreach ($rule_results as $rr) {
                    $audit->execute([
                        ':payroll_id' => $pid,
                        ':employee_id' => $employee['id'],
                        ':rule_id' => $rr['rule_id'] ?? null,
                        ':rule_name' => $rr['rule'] ?? null,
                        ':result_json' => isset($rr['result']) ? json_encode($rr['result']) : json_encode(['ok'=>$rr['ok'] ?? false, 'error'=>$rr['error'] ?? null]),
                        ':run_by' => isset($_SESSION['user_id']) ? (string)$_SESSION['user_id'] : 'web',
                    ]);
                }
            } catch (Exception $e) {
                // don't break payroll generation if audit insert fails
            }

            $generated_count++;

            // Email notification removed
        }
    }
    
        $success = "Payroll generated for $generated_count employees for $month.";
    }
}

// Get all payroll records
$query = "SELECT p.*, e.first_name, e.last_name, e.department 
          FROM payroll p 
          JOIN employees e ON p.employee_id = e.id 
          ORDER BY p.month DESC, e.first_name";
$stmt = $db->prepare($query);
$stmt->execute();
$all_payroll_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Payroll - Admin Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <h1>Payroll Management</h1>
            
            <?php if (isset($success)): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <!-- Generate Payroll Form -->
            <div class="form-section" style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
                <h3>Generate Monthly Payroll</h3>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Month</label>
                            <input type="month" name="month" value="<?php echo date('Y-m'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Payment Date</label>
                            <input type="date" name="payment_date" value="<?php echo date('Y-m-d', strtotime('+5 days')); ?>" required>
                        </div>
                        <div class="form-group">
                            <button type="submit" name="generate_payroll" class="btn-primary">Generate Payroll</button>
                        </div>
                    </div>
                </form>
                <form method="GET" action="export_payroll.php" style="margin-top:0.5rem; display:flex; gap:0.5rem; align-items:center;">
                    <label style="margin:0;">Export Month</label>
                    <input type="month" name="month" value="<?php echo date('Y-m'); ?>" required>
                    <button type="submit" class="btn-secondary">Export CSV</button>
                    <a class="btn-tertiary" href="payroll_rule_runs.php" style="margin-left:1rem;text-decoration:none;padding:0.5rem 0.75rem;border-radius:4px;background:#eee;color:#333;">View Rule Runs</a>
                </form>
            </div>
            
            <!-- All Payroll Records -->
            <h2>All Payroll Records</h2>
            <?php if (empty($all_payroll_records)): ?>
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
                            <th>Adjustments</th>
                            <th>Audit</th>
                            <th>Status</th>
                            <th>Payment Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_payroll_records as $record): ?>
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
                                <?php if (!empty($record['adjustments'])): ?>
                                    <?php $adj = json_decode($record['adjustments'], true); ?>
                                    <?php if (json_last_error() !== JSON_ERROR_NONE || !is_array($adj)): ?>
                                        <pre><?php echo htmlspecialchars($record['adjustments']); ?></pre>
                                    <?php else: ?>
                                        <ul style="list-style:none;padding-left:0;margin:0;max-width:320px;">
                                        <?php foreach ($adj as $k=>$v): ?>
                                            <li><strong><?php echo htmlspecialchars($k); ?>:</strong>
                                                <?php if (is_numeric($v)): ?>
                                                    ₹<?php echo number_format($v,2); ?>
                                                <?php else: ?>
                                                    <?php echo htmlspecialchars((string)$v); ?>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="payroll_rule_runs.php?payroll_id=<?php echo urlencode($record['id']); ?>" target="_blank" rel="noopener">View runs</a>
                            </td>
                            <td>
                                <span class="status-<?php echo $record['status']; ?>">
                                    <?php echo ucfirst($record['status']); ?>
                                </span>
                            </td>
                            <td><?php echo $record['payment_date'] ? date('d M Y', strtotime($record['payment_date'])) : 'Not set'; ?></td>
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