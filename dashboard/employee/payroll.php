<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get employee ID
$query = "SELECT id, first_name, last_name, salary FROM employees WHERE user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();

$employee = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$employee) {
    echo '<div class="error">Employee record not found. Please contact admin.</div>';
    exit();
}
$employee_id = $employee['id'];

// Get payroll records
$query = "SELECT p.*, e.first_name, e.last_name 
          FROM payroll p 
          JOIN employees e ON p.employee_id = e.id 
          WHERE p.employee_id = :employee_id 
          ORDER BY p.month DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':employee_id', $employee_id);
$stmt->execute();
$payroll_records = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$total_earnings = 0;
$total_deductions = 0;
$total_net_salary = 0;

foreach ($payroll_records as $record) {
    $total_earnings += $record['basic_salary'] + $record['allowances'] + $record['overtime'];
    $total_deductions += $record['deductions'];
    $total_net_salary += $record['net_salary'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Payroll - Employee Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .payroll-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin: 2rem 0;
        }
        
        .summary-card {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
            border-top: 4px solid #667eea;
        }
        
        .summary-card h3 {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }
        
        .summary-card .amount {
            font-size: 1.5rem;
            font-weight: bold;
            color: #333;
        }
        
        .payroll-details {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .payroll-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .payroll-table th {
            background: #f8f9fa;
            padding: 1rem;
            text-align: left;
            font-weight: bold;
            color: #333;
            border-bottom: 2px solid #dee2e6;
        }
        
        .payroll-table td {
            padding: 1rem;
            border-bottom: 1px solid #dee2e6;
        }
        
        .payroll-table tr:hover {
            background: #f8f9fa;
        }
        
        .salary-breakdown {
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
            color: #666;
            margin-top: 0.5rem;
        }
        
        .earnings { color: #28a745; }
        .deductions { color: #dc3545; }
        
        .no-records {
            text-align: center;
            padding: 3rem;
            color: #666;
        }
        
        .no-records i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #ddd;
        }
        
        .download-btn {
            background: #28a745;
            color: white;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .download-btn:hover {
            background: #218838;
        }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <div class="content-header">
                <h1>My Payroll Records</h1>
                <p>View your salary details and payment history</p>
            </div>
            
            <?php if (empty($payroll_records)): ?>
                <div class="no-records">
                    <div>📄</div>
                    <h3>No Payroll Records Found</h3>
                    <p>Your payroll records will appear here once they are processed.</p>
                    <p>Contact HR or your manager for more information.</p>
                </div>
            <?php else: ?>
                <!-- Payroll Summary -->
                <div class="payroll-summary">
                    <div class="summary-card">
                        <h3>Total Earnings</h3>
                        <div class="amount earnings">₹<?php echo number_format($total_earnings, 2); ?></div>
                    </div>
                    <div class="summary-card">
                        <h3>Total Deductions</h3>
                        <div class="amount deductions">₹<?php echo number_format($total_deductions, 2); ?></div>
                    </div>
                    <div class="summary-card">
                        <h3>Net Salary Received</h3>
                        <div class="amount">₹<?php echo number_format($total_net_salary, 2); ?></div>
                    </div>
                    <div class="summary-card">
                        <h3>Total Records</h3>
                        <div class="amount"><?php echo count($payroll_records); ?></div>
                    </div>
                </div>
                
                <!-- Payroll Details -->
                <div class="payroll-details">
                    <table class="payroll-table">
                        <thead>
                            <tr>
                                <th>Payment Month</th>
                                <th>Basic Salary</th>
                                <th>Allowances</th>
                                <th>Deductions</th>
                                <th>Overtime</th>
                                <th>Net Salary</th>
                                <th>Payment Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payroll_records as $record): ?>
                            <tr>
                                <td>
                                    <strong><?php echo date('F Y', strtotime($record['month'] . '-01')); ?></strong>
                                </td>
                                <td>₹<?php echo number_format($record['basic_salary'], 2); ?></td>
                                <td class="earnings">+ ₹<?php echo number_format($record['allowances'], 2); ?></td>
                                <td class="deductions">- ₹<?php echo number_format($record['deductions'], 2); ?></td>
                                <td class="earnings">+ ₹<?php echo number_format($record['overtime'], 2); ?></td>
                                <td>
                                    <strong>₹<?php echo number_format($record['net_salary'], 2); ?></strong>
                                    <div class="salary-breakdown">
                                        <span class="earnings">+₹<?php echo number_format($record['basic_salary'] + $record['allowances'] + $record['overtime'], 2); ?></span>
                                        <span class="deductions">-₹<?php echo number_format($record['deductions'], 2); ?></span>
                                    </div>
                                </td>
                                <td><?php echo $record['payment_date'] ? date('d M Y', strtotime($record['payment_date'])) : 'Pending'; ?></td>
                                <td>
                                    <span class="status-<?php echo $record['status']; ?>">
                                        <?php echo ucfirst($record['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <button onclick="viewPayrollSlip(<?php echo $record['id']; ?>)" class="download-btn">
                                        📄 View Slip
                                    </button>
                                    </td>
                                    <td>
                                        <a href="download_payslip.php?payroll_id=<?php echo $record['id']; ?>">Download Payslip</a>
                                    </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Current Salary Information -->
                <div class="current-salary" style="margin-top: 2rem; padding: 1.5rem; background: #f8f9fa; border-radius: 8px;">
                    <h3>Current Salary Structure</h3>
                    <div class="salary-structure">
                        <p><strong>Basic Salary:</strong> ₹<?php echo number_format($employee['salary'], 2); ?> per month</p>
                        <p><strong>Employee:</strong> <?php echo $employee['first_name'] . ' ' . $employee['last_name']; ?></p>
                        <p><strong>Note:</strong> Actual salary may vary based on allowances, deductions, and overtime.</p>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
    
    <script>
        function viewPayrollSlip(payrollId) {
            // Open the payslip page in a new tab
            window.open('payroll_slip.php?id=' + payrollId, '_blank');
        }
        
        // Add some interactive features
        document.addEventListener('DOMContentLoaded', function() {
            const tableRows = document.querySelectorAll('.payroll-table tbody tr');
            tableRows.forEach(row => {
                row.addEventListener('click', function() {
                    this.classList.toggle('expanded');
                });
            });
        });
    </script>
</body>
</html>