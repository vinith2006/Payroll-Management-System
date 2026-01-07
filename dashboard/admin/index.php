<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if ($_SESSION['role'] != 'admin') {
    header("Location: ../employee/index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get statistics
$stats_query = "SELECT 
    (SELECT COUNT(*) FROM users) as total_users,
    (SELECT COUNT(*) FROM employees) as total_employees,
    (SELECT COUNT(*) FROM payroll WHERE status = 'paid') as paid_payrolls,
    (SELECT COUNT(*) FROM attendance WHERE date = CURDATE()) as today_attendance,
    (SELECT SUM(net_salary) FROM payroll WHERE month = DATE_FORMAT(CURDATE(), '%Y-%m')) as monthly_salary,
    (SELECT COUNT(*) FROM login_logs WHERE DATE(login_time) = CURDATE()) as today_logins";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get recent activities
$activities_query = "SELECT 'user' as type, username as title, created_at as date FROM users 
                     UNION ALL 
                     SELECT 'payroll' as type, CONCAT('Payroll - ', month) as title, payment_date as date FROM payroll 
                     WHERE payment_date IS NOT NULL
                     UNION ALL
                     SELECT 'login' as type, CONCAT('Login - ', username) as title, login_time as date 
                     FROM login_logs ll JOIN users u ON ll.user_id = u.id
                     ORDER BY date DESC LIMIT 10";
$activities_stmt = $db->prepare($activities_query);
$activities_stmt->execute();
$recent_activities = $activities_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get role distribution
$role_query = "SELECT role, COUNT(*) as count FROM users GROUP BY role";
$role_stmt = $db->prepare($role_query);
$role_stmt->execute();
$role_stats = $role_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <h1>Admin Dashboard</h1>
            <p>Welcome to the administration portal. Manage the entire system from here.</p>
            
            <!-- Statistics -->
            <div class="stats">
                <div class="stat-card">
                    <h3>Total Users</h3>
                    <p><?php echo $stats['total_users']; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Total Employees</h3>
                    <p><?php echo $stats['total_employees']; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Paid Payrolls</h3>
                    <p><?php echo $stats['paid_payrolls']; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Today's Attendance</h3>
                    <p><?php echo $stats['today_attendance']; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Monthly Salary</h3>
                    <p>₹<?php echo number_format($stats['monthly_salary'], 2); ?></p>
                </div>
                <div class="stat-card">
                    <h3>Today's Logins</h3>
                    <p><?php echo $stats['today_logins']; ?></p>
                </div>
            </div>
            
            <div class="dashboard-sections">
                <div class="section">
                    <h2>User Role Distribution</h2>
                    <?php if (empty($role_stats)): ?>
                        <div class="info">No user data available.</div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Role</th>
                                    <th>Count</th>
                                    <th>Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total_users = $stats['total_users'];
                                foreach ($role_stats as $role): 
                                    $percentage = round(($role['count'] / $total_users) * 100, 1);
                                ?>
                                <tr>
                                    <td><?php echo ucfirst($role['role']); ?></td>
                                    <td><?php echo $role['count']; ?></td>
                                    <td><?php echo $percentage; ?>%</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
                
                <div class="section">
                    <h2>Recent Activities</h2>
                    <?php if (empty($recent_activities)): ?>
                        <div class="info">No recent activities.</div>
                    <?php else: ?>
                        <div class="activities-list">
                            <?php foreach ($recent_activities as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-type <?php echo $activity['type']; ?>">
                                    <?php echo ucfirst($activity['type']); ?>
                                </div>
                                <div class="activity-details">
                                    <strong><?php echo $activity['title']; ?></strong>
                                    <span><?php echo date('M d, Y H:i', strtotime($activity['date'])); ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
    
    <style>
        .activities-list {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .activity-item {
            display: flex;
            align-items: center;
            padding: 0.75rem;
            border-bottom: 1px solid #eee;
        }
        
        .activity-type {
            background: #667eea;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            margin-right: 1rem;
            min-width: 60px;
            text-align: center;
        }
        
        .activity-type.user { background: #28a745; }
        .activity-type.payroll { background: #ffc107; color: #000; }
        .activity-type.login { background: #17a2b8; }
        
        .activity-details {
            flex: 1;
        }
        
        .activity-details strong {
            display: block;
            margin-bottom: 0.25rem;
        }
        
        .activity-details span {
            font-size: 0.8rem;
            color: #666;
        }
    </style>
</body>
</html>