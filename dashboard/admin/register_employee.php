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

$departments = ['IT', 'HR', 'Finance', 'Marketing', 'Sales', 'Operations', 'Support'];
$positions = [
    'IT' => ['Software Developer', 'System Administrator', 'Network Engineer', 'IT Support'],
    'HR' => ['HR Manager', 'Recruiter', 'HR Specialist'],
    'Finance' => ['Accountant', 'Financial Analyst', 'Finance Manager'],
    'Marketing' => ['Marketing Manager', 'Digital Marketer', 'Content Writer'],
    'Sales' => ['Sales Manager', 'Sales Executive', 'Account Executive'],
    'Operations' => ['Operations Manager', 'Operations Specialist'],
    'Support' => ['Customer Support', 'Technical Support']
];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register_employee'])) {
    // CSRF validation
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid form submission (CSRF).';
    }
    // Get form data
    $username = trim($_POST['username']);
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $role = 'employee';
    $email = trim($_POST['email']);

    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $department = $_POST['department'];
    $position = $_POST['position'];
    $salary = $_POST['salary'];
    $hire_date = $_POST['hire_date'];
    $date_of_birth = $_POST['date_of_birth'];
    $gender = $_POST['gender'];
    $emergency_contact = trim($_POST['emergency_contact']);

    // Validate password confirmation
    if (!isset($_POST['confirm_password']) || $_POST['confirm_password'] !== $password) {
        $error = 'Passwords do not match.';
    }

    // Check username/email uniqueness and specify which is duplicated
    if (!isset($error)) {
        $checkUser = $db->prepare("SELECT id FROM users WHERE username = :username");
        $checkUser->bindParam(':username', $username);
        $checkUser->execute();
        $checkEmail = $db->prepare("SELECT id FROM users WHERE email = :email");
        $checkEmail->bindParam(':email', $email);
        $checkEmail->execute();
        if ($checkUser->rowCount() > 0 && $checkEmail->rowCount() > 0) {
            $error = 'Both username and email already exist.';
        } elseif ($checkUser->rowCount() > 0) {
            $error = 'Username already exists.';
        } elseif ($checkEmail->rowCount() > 0) {
            $error = 'Email already exists.';
        }
    }

    if (!isset($error)) {
        try {
            $db->beginTransaction();

            // Create user account (store password as provided)
            $user_query = "INSERT INTO users (username, password, role, email) 
                       VALUES (:username, :password, :role, :email)";
    $user_stmt = $db->prepare($user_query);
    $user_stmt->bindParam(':username', $username);
    $user_stmt->bindParam(':password', $password);
    $user_stmt->bindParam(':role', $role);
    $user_stmt->bindParam(':email', $email);
    $user_stmt->execute();
        
        $user_id = $db->lastInsertId();

        // Create employee record
        $employee_query = "INSERT INTO employees 
                          (user_id, first_name, last_name, email, phone, address, department, position, salary, hire_date, date_of_birth, gender, emergency_contact) 
                          VALUES (:user_id, :first_name, :last_name, :email, :phone, :address, :department, :position, :salary, :hire_date, :date_of_birth, :gender, :emergency_contact)";
        $employee_stmt = $db->prepare($employee_query);
        $employee_stmt->bindParam(':user_id', $user_id);
        $employee_stmt->bindParam(':first_name', $first_name);
        $employee_stmt->bindParam(':last_name', $last_name);
        $employee_stmt->bindParam(':email', $email);
        $employee_stmt->bindParam(':phone', $phone);
        $employee_stmt->bindParam(':address', $address);
        $employee_stmt->bindParam(':department', $department);
        $employee_stmt->bindParam(':position', $position);
        $employee_stmt->bindParam(':salary', $salary);
        $employee_stmt->bindParam(':hire_date', $hire_date);
        $employee_stmt->bindParam(':date_of_birth', $date_of_birth);
        $employee_stmt->bindParam(':gender', $gender);
        $employee_stmt->bindParam(':emergency_contact', $emergency_contact);
        $employee_stmt->execute();

        $db->commit();
    $success = "Employee registered successfully! Username: " . $username;
        
        // Clear form
        $_POST = array();
        
    } catch (PDOException $e) {
        $db->rollBack();
        $error = "Error: " . $e->getMessage();
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Employee - Admin Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <h1>Register New Employee</h1>
            
            <?php if (isset($success)): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="register-form">
                <form method="POST" id="employeeForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Username *</label>
                            <input type="text" name="username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Password *</label>
                            <input type="password" name="password" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label>Confirm Password *</label>
                            <input type="password" name="confirm_password" required minlength="6">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>First Name *</label>
                            <input type="text" name="first_name" value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Last Name *</label>
                            <input type="text" name="last_name" value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="text" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label>Emergency Contact</label>
                            <input type="text" name="emergency_contact" value="<?php echo isset($_POST['emergency_contact']) ? htmlspecialchars($_POST['emergency_contact']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Address</label>
                        <textarea name="address"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Department *</label>
                            <select name="department" id="department" required>
                                <option value="">Select Department</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept; ?>" <?php echo (isset($_POST['department']) && $_POST['department'] == $dept) ? 'selected' : ''; ?>>
                                        <?php echo $dept; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Position *</label>
                            <select name="position" id="position" required>
                                <option value="">Select Position</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Salary *</label>
                            <input type="number" name="salary" step="0.01" value="<?php echo isset($_POST['salary']) ? htmlspecialchars($_POST['salary']) : ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Hire Date *</label>
                            <input type="date" name="hire_date" value="<?php echo isset($_POST['hire_date']) ? htmlspecialchars($_POST['hire_date']) : date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Date of Birth</label>
                            <input type="date" name="date_of_birth" value="<?php echo isset($_POST['date_of_birth']) ? htmlspecialchars($_POST['date_of_birth']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label>Gender</label>
                            <select name="gender">
                                <option value="">Select Gender</option>
                                <option value="Male" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- No default password note needed -->
    <script>
    // Password match validation
    document.getElementById('employeeForm').addEventListener('submit', function(e) {
        var pwd = document.querySelector('input[name="password"]').value;
        var cpwd = document.querySelector('input[name="confirm_password"]').value;
        if (pwd !== cpwd) {
            alert('Passwords do not match.');
            e.preventDefault();
        }
    });
    </script>
                    
                    <button type="submit" name="register_employee" class="btn-primary">Register Employee</button>
                    <a href="employees.php" class="btn-secondary">Back to Employees</a>
                </form>
            </div>
        </main>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
    
    <script>
        const positions = <?php echo json_encode($positions); ?>;
        
        document.getElementById('department').addEventListener('change', function() {
            const department = this.value;
            const positionSelect = document.getElementById('position');
            positionSelect.innerHTML = '<option value="">Select Position</option>';
            
            if (department && positions[department]) {
                positions[department].forEach(position => {
                    const option = document.createElement('option');
                    option.value = position;
                    option.textContent = position;
                    positionSelect.appendChild(option);
                });
            }
        });
        
        // Trigger change on page load if department is already selected
        const initialDept = document.getElementById('department').value;
        if (initialDept) {
            document.getElementById('department').dispatchEvent(new Event('change'));
        }
    </script>
</body>
</html>