<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if ($_SESSION['role'] != 'admin') {
    header("Location: ../employee/index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Ensure CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

// Get all employees with user details
$query = "SELECT e.*, u.username, u.email as user_email, u.created_at as user_created 
          FROM employees e 
          JOIN users u ON e.user_id = u.id 
          ORDER BY e.first_name, e.last_name";
$stmt = $db->prepare($query);
$stmt->execute();
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Delete employee
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_employee'])) {
    // CSRF validation
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request (CSRF).';
    } else {
        $employee_id = $_POST['employee_id'];
    
    // Get user_id first
    $user_query = "SELECT user_id FROM employees WHERE id = :id";
    $user_stmt = $db->prepare($user_query);
    $user_stmt->bindParam(':id', $employee_id);
    $user_stmt->execute();
    $employee = $user_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($employee) {
        // Delete user (this will cascade delete employee due to foreign key)
        $delete_query = "DELETE FROM users WHERE id = :user_id";
        $delete_stmt = $db->prepare($delete_query);
        $delete_stmt->bindParam(':user_id', $employee['user_id']);
        
        if ($delete_stmt->execute()) {
            $success = "Employee deleted successfully!";
            // Refresh employees list
            $stmt->execute();
            $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $error = "Failed to delete employee!";
        }
    }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Employees - Admin Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <h1>Manage Employees</h1>
            <div class="action-bar">
                <a href="register_employee.php" class="btn-primary">Register New Employee</a>
            </div>
            
            <?php if (isset($success)): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (empty($employees)): ?>
                <div class="info">No employees found. <a href="register_employee.php">Register the first employee</a></div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Position</th>
                            <th>Salary</th>
                            <th>Hire Date</th>
                            <th>User Since</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employees as $employee): ?>
                        <tr>
                            <td>
                                <strong><?php echo $employee['first_name'] . ' ' . $employee['last_name']; ?></strong>
                                <?php if (!empty($employee['phone'])): ?>
                                    <br><small>📞 <?php echo $employee['phone']; ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $employee['username']; ?></td>
                            <td><?php echo $employee['email']; ?></td>
                            <td><?php echo $employee['department']; ?></td>
                            <td><?php echo $employee['position']; ?></td>
                            <td>₹<?php echo number_format($employee['salary'], 2); ?></td>
                            <td><?php echo date('M d, Y', strtotime($employee['hire_date'])); ?></td>
                            <td><?php echo date('M d, Y', strtotime($employee['user_created'])); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="employee_details.php?id=<?php echo $employee['id']; ?>" class="btn-primary">View</a>
                                    <a href="edit_employee.php?id=<?php echo $employee['id']; ?>" class="btn-secondary">Edit</a>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this employee?')">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                        <input type="hidden" name="employee_id" value="<?php echo $employee['id']; ?>">
                                        <button type="submit" name="delete_employee" class="btn-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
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
            background: #f0f4ff;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(67,206,162,0.08);
            animation: fadeInUp 1.2s;
        }
        .action-bar {
            margin-bottom: 1.5rem;
        }
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        .btn-primary {
            background: linear-gradient(90deg, #43cea2 0%, #185a9d 100%);
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 0.4rem 1rem;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
        }
        .btn-primary:hover {
            background: linear-gradient(90deg, #185a9d 0%, #43cea2 100%);
            transform: scale(1.05);
        }
        .btn-secondary {
            background: #fffbe7;
            color: #fbb13c;
            border: none;
            border-radius: 6px;
            padding: 0.4rem 1rem;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
        }
        .btn-secondary:hover {
            background: #fbb13c;
            color: #fffbe7;
            transform: scale(1.05);
        }
        .btn-danger {
            background: #f7d6e0;
            color: #d7263d;
            padding: 0.25rem 0.7rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 600;
            transition: background 0.2s, color 0.2s, transform 0.2s;
        }
        .btn-danger:hover {
            background: #d7263d;
            color: #fff;
            transform: scale(1.05);
        }
        table {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(67,206,162,0.08);
            animation: fadeInUp 1.4s;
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
        table small {
            color: #666;
            font-size: 0.8rem;
        }
    </style>
</body>
</html>