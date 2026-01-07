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

// Get employee ID
$employee_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($employee_id <= 0) {
    die('Invalid employee ID');
}

// Fetch employee details
$query = "SELECT e.*, u.username, u.email FROM employees e JOIN users u ON e.user_id = u.id WHERE e.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $employee_id);
$stmt->execute();
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employee) {
    die('Employee not found');
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_employee'])) {
    // CSRF validation
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid form submission (CSRF).';
    } else {
        $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $department = $_POST['department'];
    $position = $_POST['position'];
    $salary = $_POST['salary'];
    $phone = $_POST['phone'];

    $update_query = "UPDATE employees SET first_name = :first_name, last_name = :last_name, department = :department, position = :position, salary = :salary, phone = :phone WHERE id = :id";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->bindParam(':first_name', $first_name);
    $update_stmt->bindParam(':last_name', $last_name);
    $update_stmt->bindParam(':department', $department);
    $update_stmt->bindParam(':position', $position);
    $update_stmt->bindParam(':salary', $salary);
    $update_stmt->bindParam(':phone', $phone);
    $update_stmt->bindParam(':id', $employee_id);

    if ($update_stmt->execute()) {
        $success = "Employee updated successfully!";
        // Refresh employee data
        $stmt->execute();
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);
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
    <title>Edit Employee</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        <main class="content">
            <h1>Edit Employee</h1>
            <?php if (isset($success)): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <label>First Name: <input type="text" name="first_name" value="<?php echo htmlspecialchars($employee['first_name']); ?>" required></label><br>
                <label>Last Name: <input type="text" name="last_name" value="<?php echo htmlspecialchars($employee['last_name']); ?>" required></label><br>
                <label>Department: <input type="text" name="department" value="<?php echo htmlspecialchars($employee['department']); ?>" required></label><br>
                <label>Position: <input type="text" name="position" value="<?php echo htmlspecialchars($employee['position']); ?>" required></label><br>
                <label>Salary: <input type="number" name="salary" value="<?php echo htmlspecialchars($employee['salary']); ?>" required></label><br>
                <label>Phone: <input type="text" name="phone" value="<?php echo htmlspecialchars($employee['phone']); ?>"></label><br>
                <button type="submit" name="update_employee" class="btn-primary">Update</button>
                <a href="employees.php" class="btn-secondary">Cancel</a>
            </form>
        </main>
    </div>
    <?php include '../../includes/footer.php'; ?>
</body>
</html>
