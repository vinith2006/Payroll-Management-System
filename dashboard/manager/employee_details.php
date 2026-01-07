<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if ($_SESSION['role'] != 'manager' && $_SESSION['role'] != 'admin') {
    header("Location: ../employee/index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get employee ID from URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: employees.php");
    exit();
}

$employee_id = $_GET['id'];

// Get employee details
$query = "SELECT e.*, u.username, u.email as user_email, u.created_at as user_created 
          FROM employees e 
          JOIN users u ON e.user_id = u.id 
          WHERE e.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $employee_id);
$stmt->execute();
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employee) {
    header("Location: employees.php");
    exit();
}

// Get employee attendance
$attendance_query = "SELECT * FROM attendance 
                     WHERE employee_id = :employee_id 
                     ORDER BY date DESC 
                     LIMIT 10";
$attendance_stmt = $db->prepare($attendance_query);
$attendance_stmt->bindParam(':employee_id', $employee_id);
$attendance_stmt->execute();
$attendance_records = $attendance_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get employee payroll
$payroll_query = "SELECT * FROM payroll 
                  WHERE employee_id = :employee_id 
                  ORDER BY month DESC 
                  LIMIT 6";
$payroll_stmt = $db->prepare($payroll_query);
$payroll_stmt->bindParam(':employee_id', $employee_id);
$payroll_stmt->execute();
$payroll_records = $payroll_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Details - Manager Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <div class="content-header">
                <h1>Employee Details</h1>
                <a href="employees.php" class="btn-secondary">← Back to Employees</a>
            </div>
            
            <!-- Employee Information -->
            <div class="employee-profile">
                <div class="profile-header">
                    <h2><?php echo $employee['first_name'] . ' ' . $employee['last_name']; ?></h2>
                    <span class="employee-id">ID: <?php echo $employee['id']; ?></span>
                </div>
                
                <div class="profile-details">
                    <div class="detail-section">
                        <h3>Personal Information</h3>
                        <div class="detail-grid">
                            <div class="detail-item">
                                <label>Username:</label>
                                <span><?php echo $employee['username']; ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Email:</label>
                                <span><?php echo $employee['email']; ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Phone:</label>
                                <span><?php echo $employee['phone'] ?: 'Not provided'; ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Emergency Contact:</label>
                                <span><?php echo $employee['emergency_contact'] ?: 'Not provided'; ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Date of Birth:</label>
                                <span><?php echo $employee['date_of_birth'] ? date('M d, Y', strtotime($employee['date_of_birth'])) : 'Not provided'; ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Gender:</label>
                                <span><?php echo $employee['gender'] ?: 'Not provided'; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="detail-section">
                        <h3>Employment Information</h3>
                        <div class="detail-grid">
                            <div class="detail-item">
                                <label>Department:</label>
                                <span><?php echo $employee['department']; ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Position:</label>
                                <span><?php echo $employee['position']; ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Salary:</label>
                                <span>₹<?php echo number_format($employee['salary'], 2); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Hire Date:</label>
                                <span><?php echo date('M d, Y', strtotime($employee['hire_date'])); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>User Since:</label>
                                <span><?php echo date('M d, Y', strtotime($employee['user_created'])); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="detail-section">
                        <h3>Address Information</h3>
                        <div class="address-display">
                            <?php if ($employee['address_line1']): ?>
                                <p><?php echo $employee['address_line1']; ?></p>
                                <?php if ($employee['address_line2']): ?>
                                    <p><?php echo $employee['address_line2']; ?></p>
                                <?php endif; ?>
                                <p>
                                    <?php echo $employee['city']; ?>, 
                                    <?php echo $employee['state']; ?> - 
                                    <?php echo $employee['postal_code']; ?>
                                </p>
                                <p><?php echo $employee['country']; ?></p>
                            <?php else: ?>
                                <p>Address not provided</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Attendance -->
            <div class="section">
                <h3>Recent Attendance (Last 10 Records)</h3>
                <?php if (empty($attendance_records)): ?>
                    <div class="info">No attendance records found.</div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Hours</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendance_records as $record): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($record['date'])); ?></td>
                                <td><?php echo $record['check_in'] ?: 'Not checked in'; ?></td>
                                <td><?php echo $record['check_out'] ?: 'Not checked out'; ?></td>
                                <td><?php echo $record['hours_worked'] ? number_format($record['hours_worked'], 2) . ' hrs' : '0 hrs'; ?></td>
                                <td>
                                    <span class="status-<?php echo strtolower($record['status']); ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $record['status'])); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            
            <!-- Recent Payroll -->
            <div class="section">
                <h3>Recent Payroll (Last 6 Months)</h3>
                <?php if (empty($payroll_records)): ?>
                    <div class="info">No payroll records found.</div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th>Basic Salary</th>
                                <th>Allowances</th>
                                <th>Deductions</th>
                                <th>Overtime</th>
                                <th>Net Salary</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payroll_records as $record): ?>
                            <tr>
                                <td><?php echo date('F Y', strtotime($record['month'] . '-01')); ?></td>
                                <td>₹<?php echo number_format($record['basic_salary'], 2); ?></td>
                                <td>₹<?php echo number_format($record['allowances'], 2); ?></td>
                                <td>₹<?php echo number_format($record['deductions'], 2); ?></td>
                                <td>₹<?php echo number_format($record['overtime'], 2); ?></td>
                                <td><strong>₹<?php echo number_format($record['net_salary'], 2); ?></strong></td>
                                <td>
                                    <span class="status-<?php echo $record['status']; ?>">
                                        <?php echo ucfirst($record['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
    
    <style>
        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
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
        .employee-profile {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(67,206,162,0.08);
            overflow: hidden;
            margin-bottom: 2rem;
            animation: fadeInUp 1.4s;
        }
        .profile-header {
            background: linear-gradient(90deg, #43cea2 0%, #185a9d 100%);
            color: #fff;
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top-left-radius: 16px;
            border-top-right-radius: 16px;
        }
        .profile-header h2 {
            margin: 0;
            color: #fff;
        }
        
        .employee-id {
            background: rgba(255,255,255,0.2);
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.9rem;
        }
        
        .profile-details {
            padding: 1.5rem;
        }
        
        .detail-section {
            margin-bottom: 2rem;
        }
        
        .detail-section h3 {
            color: #333;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #f8f9fa;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }
        
        .detail-item {
            display: flex;
            flex-direction: column;
        }
        
        .detail-item label {
            font-weight: bold;
            color: #666;
            margin-bottom: 0.25rem;
            font-size: 0.9rem;
        }
        
        .detail-item span {
            color: #333;
        }
        
        .address-display {
            line-height: 1.6;
        }
        
        .address-display p {
            margin: 0.25rem 0;
        }
    </style>
</body>
</html>