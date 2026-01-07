<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get employee details
$query = "SELECT e.* FROM employees e WHERE e.user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

// Get recent attendance (last 5 records)
$attendance_query = "SELECT * FROM attendance 
                     WHERE employee_id = (SELECT id FROM employees WHERE user_id = :user_id) 
                     ORDER BY date DESC 
                     LIMIT 5";
$attendance_stmt = $db->prepare($attendance_query);
$attendance_stmt->bindParam(':user_id', $_SESSION['user_id']);
$attendance_stmt->execute();
$recent_attendance = $attendance_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent payroll (last 3 records)
$payroll_query = "SELECT * FROM payroll 
                  WHERE employee_id = (SELECT id FROM employees WHERE user_id = :user_id) 
                  ORDER BY month DESC 
                  LIMIT 3";
$payroll_stmt = $db->prepare($payroll_query);
$payroll_stmt->bindParam(':user_id', $_SESSION['user_id']);
$payroll_stmt->execute();
$recent_payroll = $payroll_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get today's attendance status
$today = date('Y-m-d');
$today_attendance_query = "SELECT * FROM attendance 
                           WHERE employee_id = (SELECT id FROM employees WHERE user_id = :user_id) 
                           AND date = :today";
$today_attendance_stmt = $db->prepare($today_attendance_query);
$today_attendance_stmt->bindParam(':user_id', $_SESSION['user_id']);
$today_attendance_stmt->bindParam(':today', $today);
$today_attendance_stmt->execute();
$today_attendance = $today_attendance_stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .welcome-section {
            background: linear-gradient(135deg, #43cea2 0%, #185a9d 100%);
            color: #fff;
            padding: 2rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            box-shadow: 0 12px 36px rgba(67,206,162,0.15);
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
        
        .welcome-section h1 {
            margin: 0;
            font-size: 2rem;
        }
        
        .welcome-section p {
            margin: 0.5rem 0 0 0;
            opacity: 0.9;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            animation: fadeInUp 1.2s;
        }
        
        .activities-section {
            background: #f0f4ff;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 8px 32px rgba(67,206,162,0.08);
            animation: fadeInUp 1.4s;
        }
        
        .info-section {
            background: #fffbe7;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 8px 32px rgba(245,124,0,0.08);
            animation: fadeInUp 1.6s;
        }
        
        .activity-list {
            margin-top: 1rem;
        }
        
        .activity-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #f8f9fa;
            transition: background-color 0.3s, transform 0.2s;
            animation: fadeInUp 1.8s;
        }
        .activity-item:hover {
            background: #f8f9fa;
            transform: scale(1.02);
        }
        
        .activity-item:hover {
            background: #f8f9fa;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-size: 1.2rem;
        }
        
    .attendance-icon { background: #b2f7ef; color: #185a9d; }
    .payroll-icon { background: #f7d6e0; color: #d7263d; }
    .info-icon { background: #fffbe7; color: #fbb13c; }
        
        .activity-details {
            flex: 1;
        }
        
        .activity-title {
            font-weight: bold;
            margin-bottom: 0.25rem;
        }
        
        .activity-time {
            font-size: 0.8rem;
            color: #666;
        }
        
        .activity-status {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
    .status-present { background: #b2f7ef; color: #185a9d; }
    .status-late { background: #fffbe7; color: #fbb13c; }
    .status-absent { background: #f7d6e0; color: #d7263d; }
    .status-paid { background: #b2f7ef; color: #185a9d; }
    .status-pending { background: #fffbe7; color: #fbb13c; }
        
        .today-status {
            background: #f0f4ff;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            border-left: 6px solid #43cea2;
        }
        
        .empty-state {
            text-align: center;
            padding: 2rem;
            color: #666;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #ddd;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .quick-action {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        
        .quick-action:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
            transform: translateY(-2px);
        }
        
        .quick-action i {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            display: block;
        }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="dashboard">
        <aside class="sidebar">
            <ul>
                <li><a href="index.php" class="active">Dashboard</a></li>
                <li><a href="attendance.php">Mark Attendance</a></li>
                <li><a href="payroll.php">My Payroll</a></li>
                <li><a href="profile.php">My Profile</a></li>
                <li><a href="leaves.php">My Leaves</a></li>
                <li><a href="payslips.php">Payslips</a></li>
                <li><a href="tax_calculator.php">Tax Calculator</a></li>
                <li><a href="expenses.php">My Expenses</a></li>
                <li><a href="../../auth/logout.php">Logout</a></li>
            </ul>
        </aside>
        
        <main class="content">
            <!-- Welcome Section -->
            <div class="welcome-section">
                <h1>Welcome, <?php echo $employee['first_name'] . ' ' . $employee['last_name']; ?>! 👋</h1>
                <p>Here's your dashboard overview for today</p>
            </div>
            
            <!-- Today's Status -->
            <?php if ($today_attendance): ?>
                <div class="today-status">
                    <h3>Today's Attendance</h3>
                    <p>
                        <strong>Status:</strong> 
                        <span class="activity-status status-<?php echo strtolower($today_attendance['status']); ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $today_attendance['status'])); ?>
                        </span>
                    </p>
                    <p><strong>Check-in:</strong> <?php echo $today_attendance['check_in'] ?: 'Not checked in'; ?></p>
                    <?php if ($today_attendance['check_out']): ?>
                        <p><strong>Check-out:</strong> <?php echo $today_attendance['check_out']; ?></p>
                        <p><strong>Hours worked:</strong> <?php echo $today_attendance['hours_worked']; ?> hours</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="today-status">
                    <h3>Today's Attendance</h3>
                    <p>You haven't marked attendance for today.</p>
                    <a href="attendance.php" class="btn-primary">Mark Attendance Now</a>
                </div>
            <?php endif; ?>
            
            <div class="dashboard-grid">
                <!-- Recent Activities -->
                <div class="activities-section">
                    <h2>Recent Activities</h2>
                    
                    <?php if (empty($recent_attendance) && empty($recent_payroll)): ?>
                        <div class="empty-state">
                            <div>📊</div>
                            <h3>No Recent Activities</h3>
                            <p>Your recent activities will appear here once you start using the system.</p>
                        </div>
                    <?php else: ?>
                        <div class="activity-list">
                            <!-- Payroll Activities -->
                            <?php foreach ($recent_payroll as $payroll): ?>
                            <div class="activity-item">
                                <div class="activity-icon payroll-icon">💰</div>
                                <div class="activity-details">
                                    <div class="activity-title">Salary for <?php echo date('F Y', strtotime($payroll['month'] . '-01')); ?></div>
                                    <div class="activity-time">Processed on <?php echo $payroll['payment_date'] ? date('M d, Y', strtotime($payroll['payment_date'])) : 'Pending'; ?></div>
                                </div>
                                <div class="activity-status status-<?php echo $payroll['status']; ?>">
                                    <?php echo ucfirst($payroll['status']); ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            
                            <!-- Attendance Activities -->
                            <?php foreach ($recent_attendance as $attendance): ?>
                            <div class="activity-item">
                                <div class="activity-icon attendance-icon">⏰</div>
                                <div class="activity-details">
                                    <div class="activity-title">Attendance - <?php echo date('l, M d, Y', strtotime($attendance['date'])); ?></div>
                                    <div class="activity-time">
                                        <?php if ($attendance['check_in']): ?>
                                            Checked in at <?php echo date('g:i A', strtotime($attendance['check_in'])); ?>
                                            <?php if ($attendance['check_out']): ?>
                                                • Checked out at <?php echo date('g:i A', strtotime($attendance['check_out'])); ?>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            Marked as <?php echo $attendance['status']; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="activity-status status-<?php echo strtolower($attendance['status']); ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $attendance['status'])); ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Employee Information -->
                <div class="info-section">
                    <h2>Employee Information</h2>
                    
                    <div class="employee-stats">
                        <div class="stat-item">
                            <label>Employee ID</label>
                            <span>EMP<?php echo str_pad($employee['id'], 4, '0', STR_PAD_LEFT); ?></span>
                        </div>
                        <div class="stat-item">
                            <label>Department</label>
                            <span><?php echo $employee['department']; ?></span>
                        </div>
                        <div class="stat-item">
                            <label>Position</label>
                            <span><?php echo $employee['position']; ?></span>
                        </div>
                        <div class="stat-item">
                            <label>Salary</label>
                            <span>₹<?php echo number_format($employee['salary'], 2); ?></span>
                        </div>
                        <div class="stat-item">
                            <label>Hire Date</label>
                            <span><?php echo date('M d, Y', strtotime($employee['hire_date'])); ?></span>
                        </div>
                        <?php if ($employee['phone']): ?>
                        <div class="stat-item">
                            <label>Phone</label>
                            <span><?php echo $employee['phone']; ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="quick-actions">
                        <a href="attendance.php" class="quick-action">
                            <div>⏰</div>
                            Mark Attendance
                        </a>
                        <a href="payroll.php" class="quick-action">
                            <div>💰</div>
                            View Payroll
                        </a>
                        <a href="profile.php" class="quick-action">
                            <div>👤</div>
                            My Profile
                        </a>
                        <a href="../../auth/logout.php" class="quick-action">
                            <div>🚪</div>
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
    
    <style>
        .employee-stats {
            margin: 1rem 0;
        }
        
        .stat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f8f9fa;
        }
        
        .stat-item:last-child {
            border-bottom: none;
        }
        
        .stat-item label {
            font-weight: bold;
            color: #666;
        }
        
        .stat-item span {
            color: #333;
            font-weight: 500;
        }
        
        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>