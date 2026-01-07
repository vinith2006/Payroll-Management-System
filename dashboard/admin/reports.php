<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if ($_SESSION['role'] != 'admin') {
    header("Location: ../employee/index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Date filters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Get payroll summary
$payroll_query = "SELECT 
    COUNT(*) as total_payrolls,
    SUM(net_salary) as total_salary,
    AVG(net_salary) as avg_salary,
    COUNT(DISTINCT employee_id) as employees_paid
    FROM payroll 
    WHERE month BETWEEN :start_month AND :end_month";
$payroll_stmt = $db->prepare($payroll_query);
$payroll_stmt->bindValue(':start_month', date('Y-m', strtotime($start_date)));
$payroll_stmt->bindValue(':end_month', date('Y-m', strtotime($end_date)));
$payroll_stmt->execute();
$payroll_stats = $payroll_stmt->fetch(PDO::FETCH_ASSOC);

// Get attendance summary
$attendance_query = "SELECT 
    COUNT(*) as total_records,
    COUNT(DISTINCT employee_id) as employees,
    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
    SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
    SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days
    FROM attendance 
    WHERE date BETWEEN :start_date AND :end_date";
$attendance_stmt = $db->prepare($attendance_query);
$attendance_stmt->bindParam(':start_date', $start_date);
$attendance_stmt->bindParam(':end_date', $end_date);
$attendance_stmt->execute();
$attendance_stats = $attendance_stmt->fetch(PDO::FETCH_ASSOC);

// Get department-wise salary
$dept_salary_query = "SELECT 
    e.department,
    COUNT(*) as employee_count,
    AVG(e.salary) as avg_salary,
    SUM(e.salary) as total_salary
    FROM employees e 
    GROUP BY e.department 
    ORDER BY total_salary DESC";
$dept_salary_stmt = $db->prepare($dept_salary_query);
$dept_salary_stmt->execute();
$department_salaries = $dept_salary_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Reports - Admin Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <h1>System Reports</h1>
            
            <!-- Date Filter -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Start Date</label>
                            <input type="date" name="start_date" value="<?php echo $start_date; ?>">
                        </div>
                        <div class="form-group">
                            <label>End Date</label>
                            <input type="date" name="end_date" value="<?php echo $end_date; ?>">
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn-primary">Generate Report</button>
                            <a href="reports.php" class="btn-secondary">Reset</a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Payroll Statistics -->
            <div class="report-section">
                <h2>Payroll Summary (<?php echo date('F Y', strtotime($start_date)); ?> - <?php echo date('F Y', strtotime($end_date)); ?>)</h2>
                <div class="stats">
                    <div class="stat-card">
                        <h3>Total Payrolls</h3>
                        <p><?php echo $payroll_stats['total_payrolls']; ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Total Salary Paid</h3>
                        <p>₹<?php echo number_format($payroll_stats['total_salary'], 2); ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Average Salary</h3>
                        <p>₹<?php echo number_format($payroll_stats['avg_salary'], 2); ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Employees Paid</h3>
                        <p><?php echo $payroll_stats['employees_paid']; ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Attendance Statistics -->
            <div class="report-section">
                <h2>Attendance Summary (<?php echo date('M d, Y', strtotime($start_date)); ?> - <?php echo date('M d, Y', strtotime($end_date)); ?>)</h2>
                <div class="stats">
                    <div class="stat-card">
                        <h3>Total Records</h3>
                        <p><?php echo $attendance_stats['total_records']; ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Employees Tracked</h3>
                        <p><?php echo $attendance_stats['employees']; ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Present Days</h3>
                        <p><?php echo $attendance_stats['present_days']; ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Absent Days</h3>
                        <p><?php echo $attendance_stats['absent_days']; ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Late Days</h3>
                        <p><?php echo $attendance_stats['late_days']; ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Department-wise Salary -->
            <div class="report-section">
                <h2>Department Salary Analysis</h2>
                <?php if (empty($department_salaries)): ?>
                    <div class="info">No department data available.</div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Department</th>
                                <th>Employees</th>
                                <th>Average Salary</th>
                                <th>Total Salary</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($department_salaries as $dept): ?>
                            <tr>
                                <td><?php echo $dept['department']; ?></td>
                                <td><?php echo $dept['employee_count']; ?></td>
                                <td>₹<?php echo number_format($dept['avg_salary'], 2); ?></td>
                                <td><strong>₹<?php echo number_format($dept['total_salary'], 2); ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            
            <!-- Export Options -->
            <div class="export-section">
                <center><h2>Export Reports</h2></center>
                <div class="export-options">
                    <a href="export_payroll.php?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="btn-primary">Export Payroll Data</a>
                    <a href="export_attendance.php?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="btn-primary">Export Attendance Data</a>
                    <a href="export_employees.php" class="btn-primary">Export Employee Data</a>
                </div>
            </div>
        </main>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
    
    <style>
        .dashboard {
            background: linear-gradient(135deg, #43cea2 0%, #185a9d 100%);
            min-height: 100vh;
            animation: fadeInUp 1s cubic-bezier(.39,.575,.565,1.000);
        }
        @keyframes fadeInUp {
            0% {
                opacity: 0;
                transform: translateY(40px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .content {
            background: #fffbe7;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(245,124,0,0.08);
            animation: fadeInUp 1.2s;
        }
        .report-section {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #eee;
            animation: fadeInUp 1.4s;
        }
        .stats {
            display: flex;
            gap: 1.5rem;
            flex-wrap: wrap;
        }
        .stat-card {
            background: #f0f4ff;
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(67,206,162,0.08);
            padding: 1.2rem 2rem;
            text-align: center;
            min-width: 160px;
            animation: fadeInUp 1.6s;
        }
        .stat-card h3 {
            color: #185a9d;
            font-size: 1rem;
            margin-bottom: 0.5rem;
        }
        .stat-card p {
            font-size: 1.3rem;
            font-weight: bold;
            color: #43cea2;
        }
        table {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(245,124,0,0.08);
            animation: fadeInUp 1.8s;
        }
        table th {
            background: #43cea2;
            color: #fff;
            font-weight: 600;
            padding: 0.7rem;
        }
        table td {
            padding: 0.7rem;
        }
        table tr:nth-child(even) {
            background: #f0f4ff;
        }
        .export-options {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-top: 1rem;
        }
        .btn-primary {
            background: linear-gradient(90deg, #43cea2 0%, #185a9d 100%);
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 0.6rem 1.2rem;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
        }
        .btn-primary:hover {
            background: linear-gradient(90deg, #185a9d 0%, #43cea2 100%);
            transform: scale(1.05);
        }
    </style>
</body>
</html>