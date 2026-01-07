
<?php
date_default_timezone_set('Asia/Kolkata'); // Set to your local timezone
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Ensure CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

// Get employee ID
$query = "SELECT id FROM employees WHERE user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$employee = $stmt->fetch(PDO::FETCH_ASSOC);
$employee_id = $employee['id'];

// Check if already marked attendance today
$today = date('Y-m-d');
$check_query = "SELECT * FROM attendance WHERE employee_id = :employee_id AND date = :date";
$check_stmt = $db->prepare($check_query);
$check_stmt->bindParam(':employee_id', $employee_id);
$check_stmt->bindParam(':date', $today);
$check_stmt->execute();
$today_attendance = $check_stmt->fetch(PDO::FETCH_ASSOC);

// Mark attendance
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['mark_attendance'])) {
    // CSRF validation
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request (CSRF).';
    } elseif (!$today_attendance) {
        $date = date('Y-m-d');
        $check_in = date('H:i:s');
        
        // Determine status based on check-in time
        $status = 'present';
        $check_in_time = strtotime($check_in);
        if ($check_in_time > strtotime('09:15:00')) {
            $status = 'late';
        }
        
        $query = "INSERT INTO attendance (employee_id, date, check_in, status) 
                  VALUES (:employee_id, :date, :check_in, :status)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':employee_id', $employee_id);
        $stmt->bindParam(':date', $date);
        $stmt->bindParam(':check_in', $check_in);
        $stmt->bindParam(':status', $status);
        
        if ($stmt->execute()) {
            $success = "Attendance marked successfully! Checked in at " . $check_in;
            // Refresh today's attendance
            $check_stmt->execute();
            $today_attendance = $check_stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $error = "Failed to mark attendance!";
        }
    } else {
        $error = "Attendance already marked for today!";
        }
}

// Check out functionality
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['check_out'])) {
    // CSRF validation
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request (CSRF).';
    } elseif ($today_attendance && empty($today_attendance['check_out'])) {
        $check_out = date('H:i:s');
        
        // Calculate hours worked
        $check_in_time = strtotime($today_attendance['check_in']);
        $check_out_time = strtotime($check_out);
        $hours_worked = round(($check_out_time - $check_in_time) / 3600, 2);
        
        $query = "UPDATE attendance SET check_out = :check_out, hours_worked = :hours_worked WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':check_out', $check_out);
        $stmt->bindParam(':hours_worked', $hours_worked);
        $stmt->bindParam(':id', $today_attendance['id']);
        
        if ($stmt->execute()) {
            $success = "Checked out successfully at " . $check_out . ". Hours worked: " . $hours_worked;
            // Refresh today's attendance
            $check_stmt->execute();
            $today_attendance = $check_stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $error = "Failed to check out!";
        }
    } else {
        $error = "Already checked out or no attendance record found!";
    }
}

// Get attendance history
$query = "SELECT * FROM attendance WHERE employee_id = :employee_id ORDER BY date DESC LIMIT 10";
$stmt = $db->prepare($query);
$stmt->bindParam(':employee_id', $employee_id);
$stmt->execute();
$attendance_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - Employee Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="dashboard">
        <?php 
        // Include sidebar based on role
        if ($_SESSION['role'] == 'employee') {
            include 'sidebar.php';
        } elseif ($_SESSION['role'] == 'manager') {
            include '../manager/sidebar.php';
        } elseif ($_SESSION['role'] == 'admin') {
            include '../admin/sidebar.php';
        }
        ?>
        
        <main class="content">
            <h1>Attendance Management</h1>
            
            <?php if (isset($success)): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="attendance-section">
                <div class="attendance-actions">
                    <?php if (!$today_attendance): ?>
                    <form method="POST" style="display: inline-block;">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <button type="submit" name="mark_attendance" class="btn-primary">Check In</button>
                    </form>
                    <?php elseif ($today_attendance && empty($today_attendance['check_out'])): ?>
                    <div class="attendance-status">
                        <p>Checked in today at: <strong><?php echo $today_attendance['check_in']; ?></strong></p>
                        <form method="POST" style="display: inline-block;">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <button type="submit" name="check_out" class="btn-secondary">Check Out</button>
                        </form>
                    </div>
                    <?php else: ?>
                    <div class="attendance-status">
                        <p>Today's attendance completed. Checked in at <strong><?php echo $today_attendance['check_in']; ?></strong>, 
                        checked out at <strong><?php echo isset($today_attendance['check_out']) ? $today_attendance['check_out'] : 'Not available'; ?></strong></p>
                    </div>
                    <?php endif; ?>
                </div>
                
                <h2>Attendance History (Last 10 Records)</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Hours Worked</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($attendance_history)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center;">No attendance records found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($attendance_history as $record): ?>
                            <tr>
                                <td><?php echo $record['date']; ?></td>
                                <td><?php echo !empty($record['check_in']) ? $record['check_in'] : 'Not checked in'; ?></td>
                                <td><?php echo !empty($record['check_out']) ? $record['check_out'] : 'Not checked out'; ?></td>
                                <td><?php echo !empty($record['hours_worked']) ? number_format($record['hours_worked'], 2) . ' hrs' : '0 hrs'; ?></td>
                                <td>
                                    <span class="status-<?php echo strtolower($record['status']); ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $record['status'])); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>