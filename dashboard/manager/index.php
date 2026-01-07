<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if ($_SESSION['role'] != 'manager' && $_SESSION['role'] != 'admin') {
    header("Location: ../employee/index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total_employees,
    SUM(salary) as total_salary,
    AVG(salary) as avg_salary,
    COUNT(DISTINCT department) as total_departments
    FROM employees";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get recent employees
$employees_query = "SELECT * FROM employees ORDER BY hire_date DESC LIMIT 5";
$employees_stmt = $db->prepare($employees_query);
$employees_stmt->execute();
$recent_employees = $employees_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get department-wise employee count
$dept_query = "SELECT department, COUNT(*) as count FROM employees GROUP BY department";
$dept_stmt = $db->prepare($dept_query);
$dept_stmt->execute();
$department_stats = $dept_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get pending expenses count for manager approvals quick link
$pending_q = $db->prepare("SELECT COUNT(*) as pending FROM expenses WHERE status = 'pending'");
$pending_q->execute();
$pending_row = $pending_q->fetch(PDO::FETCH_ASSOC);
$pending_count = $pending_row ? (int)$pending_row['pending'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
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
        background: #f0f4ff;
        border-radius: 16px;
        box-shadow: 0 8px 32px rgba(67,206,162,0.08);
        animation: fadeInUp 1.2s;
    }
    .stats {
        display: flex;
        gap: 1.5rem;
        flex-wrap: wrap;
        margin-bottom: 2rem;
    }
    .stat-card {
        background: #fffbe7;
        border-radius: 12px;
        box-shadow: 0 4px 24px rgba(245,124,0,0.08);
        padding: 1.2rem 2rem;
        text-align: center;
        min-width: 160px;
        animation: fadeInUp 1.4s;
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
    .dashboard-sections {
        display: flex;
        gap: 2rem;
        flex-wrap: wrap;
        margin-top: 2rem;
    }
    .section {
        background: #f0f4ff;
        border-radius: 12px;
        box-shadow: 0 4px 24px rgba(67,206,162,0.08);
        padding: 1.2rem 2rem;
        flex: 1;
        min-width: 320px;
        animation: fadeInUp 1.6s;
    }
    table {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 4px 24px rgba(67,206,162,0.08);
        animation: fadeInUp 1.8s;
        width: 100%;
        margin-top: 1rem;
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
    </style>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <h1>Manager Dashboard</h1>
            <p>Welcome to the management portal. Here you can manage employees and view reports.</p>
            
            <!-- Statistics -->
            <div class="stats">
                <div class="stat-card">
                    <h3>Total Employees</h3>
                    <p><?php echo $stats['total_employees']; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Total Salary</h3>
                    <p>₹<?php echo number_format($stats['total_salary'], 2); ?></p>
                </div>
                <div class="stat-card">
                    <h3>Avg Salary</h3>
                    <p>₹<?php echo number_format($stats['avg_salary'], 2); ?></p>
                </div>
                <div class="stat-card">
                    <h3>Departments</h3>
                    <p><?php echo $stats['total_departments']; ?></p>
                </div>
            </div>
            
            <div class="dashboard-sections">
                <div class="section">
                    <h2>Recent Employees</h2>
                    <?php if (empty($recent_employees)): ?>
                        <div class="info">No employees found.</div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Department</th>
                                    <th>Position</th>
                                    <th>Hire Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_employees as $employee): ?>
                                <tr>
                                    <td><?php echo $employee['first_name'] . ' ' . $employee['last_name']; ?></td>
                                    <td><?php echo $employee['department']; ?></td>
                                    <td><?php echo $employee['position']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($employee['hire_date'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
                
                <div class="section">
                    <h2>Department Overview</h2>
                    <?php if (empty($department_stats)): ?>
                        <div class="info">No department data available.</div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Department</th>
                                    <th>Employees</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($department_stats as $dept): ?>
                                <tr>
                                    <td><?php echo $dept['department']; ?></td>
                                    <td><?php echo $dept['count']; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                    <?php endif; ?>
                    <div class="section" style="margin-top:1rem;">
                        <h2>Expense Approvals</h2>
                        <div class="info">Pending claims: <strong><?php echo $pending_count; ?></strong></div>
                        <p><a class="btn-primary" href="expense_approvals.php">Open Approvals Queue</a></p>
                    </div>
            </div>
        </main>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>