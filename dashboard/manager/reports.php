<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if ($_SESSION['role'] != 'manager' && $_SESSION['role'] != 'admin') {
    header("Location: ../employee/index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get department statistics
$dept_query = "SELECT 
    department,
    COUNT(*) as employee_count,
    AVG(salary) as avg_salary,
    SUM(salary) as total_salary
    FROM employees 
    WHERE department IN ('HR', 'IT')  -- Manager's departments
    GROUP BY department";
$dept_stmt = $db->prepare($dept_query);
$dept_stmt->execute();
$department_stats = $dept_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get attendance summary
$attendance_query = "SELECT 
    COUNT(*) as total_records,
    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
    SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
    SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days
    FROM attendance a
    JOIN employees e ON a.employee_id = e.id
    WHERE e.department IN ('HR', 'IT')
    AND a.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
$attendance_stmt = $db->prepare($attendance_query);
$attendance_stmt->execute();
$attendance_stats = $attendance_stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Manager Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <h1>Department Reports</h1>
            
            <!-- Department Statistics -->
            <div class="report-section">
                <h2>Department Overview</h2>
                <?php if (empty($department_stats)): ?>
                    <div class="info">No department data available.</div>
                <?php else: ?>
                    <div class="stats">
                        <?php foreach ($department_stats as $dept): ?>
                        <div class="stat-card">
                            <h3><?php echo $dept['department']; ?> Department</h3>
                            <p>Employees: <?php echo $dept['employee_count']; ?></p>
                            <p>Avg Salary: ₹<?php echo number_format($dept['avg_salary'], 2); ?></p>
                            <p>Total: ₹<?php echo number_format($dept['total_salary'], 2); ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Attendance Statistics -->
            <div class="report-section">
                <h2>Attendance Summary (Last 30 Days)</h2>
                <div class="stats">
                    <div class="stat-card">
                        <h3>Total Records</h3>
                        <p><?php echo $attendance_stats['total_records']; ?></p>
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
            
            <!-- Employee List -->
            <div class="report-section">
                <h2>Department Employees</h2>
                <?php
                $employees_query = "SELECT * FROM employees WHERE department IN ('HR', 'IT') ORDER BY department, first_name";
                $employees_stmt = $db->prepare($employees_query);
                $employees_stmt->execute();
                $employees = $employees_stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                
                <?php if (empty($employees)): ?>
                    <div class="info">No employees found in your departments.</div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Department</th>
                                <th>Position</th>
                                <th>Salary</th>
                                <th>Hire Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $employee): ?>
                            <tr>
                                <td><?php echo $employee['first_name'] . ' ' . $employee['last_name']; ?></td>
                                <td><?php echo $employee['department']; ?></td>
                                <td><?php echo $employee['position']; ?></td>
                                <td>₹<?php echo number_format($employee['salary'], 2); ?></td>
                                <td><?php echo date('M d, Y', strtotime($employee['hire_date'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>