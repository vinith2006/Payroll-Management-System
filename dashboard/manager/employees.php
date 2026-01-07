<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if ($_SESSION['role'] != 'manager' && $_SESSION['role'] != 'admin') {
    header("Location: ../employee/index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Ensure CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

// Get all employees
$query = "SELECT e.*, u.username, u.email as user_email 
          FROM employees e 
          JOIN users u ON e.user_id = u.id 
          ORDER BY e.first_name, e.last_name";
$stmt = $db->prepare($query);
$stmt->execute();
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Update employee
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_employee'])) {
    // CSRF validation
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request (CSRF).';
    } else {
        $employee_id = $_POST['employee_id'];
        $department = $_POST['department'];
        $position = $_POST['position'];
        $salary = $_POST['salary'];
    
    $update_query = "UPDATE employees SET department = :department, position = :position, salary = :salary WHERE id = :id";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->bindParam(':department', $department);
    $update_stmt->bindParam(':position', $position);
    $update_stmt->bindParam(':salary', $salary);
    $update_stmt->bindParam(':id', $employee_id);
    
    if ($update_stmt->execute()) {
        $success = "Employee updated successfully!";
        // Refresh employees list
        $stmt->execute();
        $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $error = "Failed to update employee!";
    }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Employees - Manager Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <h1>Manage Employees</h1>
            
            <?php if (isset($success)): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (empty($employees)): ?>
                <div class="info">No employees found.</div>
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
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employees as $employee): ?>
                        <tr>
                            <td><?php echo $employee['first_name'] . ' ' . $employee['last_name']; ?></td>
                            <td><?php echo $employee['username']; ?></td>
                            <td><?php echo $employee['user_email']; ?></td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="employee_id" value="<?php echo $employee['id']; ?>">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <select name="department" onchange="this.form.submit()">
                                        <option value="IT" <?php echo $employee['department'] == 'IT' ? 'selected' : ''; ?>>IT</option>
                                        <option value="HR" <?php echo $employee['department'] == 'HR' ? 'selected' : ''; ?>>HR</option>
                                        <option value="Finance" <?php echo $employee['department'] == 'Finance' ? 'selected' : ''; ?>>Finance</option>
                                        <option value="Marketing" <?php echo $employee['department'] == 'Marketing' ? 'selected' : ''; ?>>Marketing</option>
                                        <option value="Sales" <?php echo $employee['department'] == 'Sales' ? 'selected' : ''; ?>>Sales</option>
                                        <option value="Operations" <?php echo $employee['department'] == 'Operations' ? 'selected' : ''; ?>>Operations</option>
                                        <option value="Support" <?php echo $employee['department'] == 'Support' ? 'selected' : ''; ?>>Support</option>
                                    </select>
                                    <input type="hidden" name="position" value="<?php echo $employee['position']; ?>">
                                    <input type="hidden" name="salary" value="<?php echo $employee['salary']; ?>">
                                    <input type="hidden" name="update_employee" value="1">
                                </form>
                            </td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="employee_id" value="<?php echo $employee['id']; ?>">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="department" value="<?php echo $employee['department']; ?>">
                                    <input type="text" name="position" value="<?php echo $employee['position']; ?>" 
                                           style="width: 120px;" onchange="this.form.submit()">
                                    <input type="hidden" name="salary" value="<?php echo $employee['salary']; ?>">
                                    <input type="hidden" name="update_employee" value="1">
                                </form>
                            </td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="employee_id" value="<?php echo $employee['id']; ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="department" value="<?php echo $employee['department']; ?>">
                                    <input type="hidden" name="position" value="<?php echo $employee['position']; ?>">
                                    <input type="number" name="salary" value="<?php echo $employee['salary']; ?>" 
                                           step="0.01" style="width: 100px;" onchange="this.form.submit()">
                                    <input type="hidden" name="update_employee" value="1">
                                </form>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($employee['hire_date'])); ?></td>
                            <td>
                                <a href="employee_details.php?id=<?php echo $employee['id']; ?>" class="btn-primary">View</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </main>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>