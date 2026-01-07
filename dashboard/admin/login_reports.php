<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if ($_SESSION['role'] != 'admin') {
    header("Location: ../employee/index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Date filter
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Get login reports
$query = "SELECT ll.*, u.username, u.role, e.first_name, e.last_name 
          FROM login_logs ll 
          JOIN users u ON ll.user_id = u.id 
          LEFT JOIN employees e ON u.id = e.user_id 
          WHERE DATE(ll.login_time) BETWEEN :start_date AND :end_date 
          ORDER BY ll.login_time DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':start_date', $start_date);
$stmt->bindParam(':end_date', $end_date);
$stmt->execute();
$login_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total_logins,
                COUNT(DISTINCT user_id) as unique_users,
                u.role,
                COUNT(*) as role_count
                FROM login_logs ll 
                JOIN users u ON ll.user_id = u.id 
                WHERE DATE(ll.login_time) BETWEEN :start_date AND :end_date 
                GROUP BY u.role";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->bindParam(':start_date', $start_date);
$stats_stmt->bindParam(':end_date', $end_date);
$stats_stmt->execute();
$stats = $stats_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Reports - Admin Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <h1>Login Activity Reports</h1>
            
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
                            <button type="submit" class="btn-primary">Filter</button>
                            <a href="login_reports.php" class="btn-secondary">Reset</a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Statistics -->
            <div class="stats">
                <?php foreach ($stats as $stat): ?>
                <div class="stat-card">
                    <h3><?php echo ucfirst($stat['role']); ?> Logins</h3>
                    <p><?php echo $stat['role_count']; ?></p>
                </div>
                <?php endforeach; ?>
                <div class="stat-card">
                    <h3>Total Logins</h3>
                    <p><?php echo count($login_logs); ?></p>
                </div>
                <div class="stat-card">
                    <h3>Unique Users</h3>
                    <p><?php echo !empty($stats) ? array_sum(array_column($stats, 'role_count')) : 0; ?></p>
                </div>
            </div>
            
            <!-- Login Logs Table -->
            <div class="table-section">
                <h2>Login Details</h2>
                <?php if (empty($login_logs)): ?>
                    <div class="info">No login records found for the selected period.</div>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Role</th>
                                    <th>Login Time</th>
                                    <th>IP Address</th>
                                    <th>Device Info</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($login_logs as $log): ?>
                                <tr>
                                    <td>
                                        <?php 
                                        if ($log['first_name']) {
                                            echo htmlspecialchars($log['first_name'] . ' ' . $log['last_name']) . '<br>';
                                        }
                                        echo '<small>(' . htmlspecialchars($log['username']) . ')</small>';
                                        ?>
                                    </td>
                                    <td>
                                        <span class="role-<?php echo $log['role']; ?>">
                                            <?php echo ucfirst($log['role']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y g:i A', strtotime($log['login_time'])); ?></td>
                                    <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                    <td>
                                        <small><?php 
                                            $user_agent = $log['user_agent'];
                                            if (strpos($user_agent, 'Windows') !== false) echo 'Windows';
                                            elseif (strpos($user_agent, 'Mac') !== false) echo 'Mac';
                                            elseif (strpos($user_agent, 'Linux') !== false) echo 'Linux';
                                            elseif (strpos($user_agent, 'Android') !== false) echo 'Android';
                                            elseif (strpos($user_agent, 'iPhone') !== false) echo 'iPhone';
                                            else echo 'Unknown';
                                        ?></small>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Export Button -->
                    <div class="export-section">
                        <form method="POST" action="export_login_reports.php">
                            <input type="hidden" name="start_date" value="<?php echo $start_date; ?>">
                            <input type="hidden" name="end_date" value="<?php echo $end_date; ?>">
                            <button type="submit" class="btn-primary">Export to CSV</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>